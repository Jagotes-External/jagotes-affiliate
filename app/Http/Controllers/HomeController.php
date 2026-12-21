<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class HomeController extends Controller
{
   
    public function __construct()
    {
        $this->middleware('auth');
    }
    
    public function index(Request $request)
    {
        // Affiliator (bukan partner/admin) memakai halaman dashboard baru; partner dan admin tetap overview lama.
        if (!$request->ajax() && !in_array(auth()->user()->role, ['partner', 'admin'], true)) {
            return app(AffiliatorDashboardController::class)->index();
        }

        if($request->ajax()){
            $pendaftar = app('App\Http\Controllers\DataController')
                ->getPendaftarCount($request->start, $request->end);
            $sales = app('App\Http\Controllers\DataController')
                ->getSalesCount($request->start, $request->end);
            $komisi = app('App\Http\Controllers\DataController')
                ->getKomisi($request->start, $request->end);

            return response()->json(compact('pendaftar', 'sales', 'komisi'));
        }
        
        if(auth()->user()->role == 'partner'){
            $sites = \DB::table('multi_tenant_sites')
                ->where('organization', auth()->user()->organization)
                ->select('domain_1')
                ->get();
        }else{
            $sites = null;
        }

        $timeDimensions = \DB::table('affiliate_time_dimensions')
            ->where('start_date', '<', \Carbon\Carbon::now())
            ->orderBy('start_date', 'desc')->get();

        return view('page.overview.main')->with(compact('sites','timeDimensions'));
    }

    public function pendaftar(Request $request)
    {
        if($request->ajax()){
            $data =  app('App\Http\Controllers\DataController')
                ->getPendaftarData(null, \Carbon\Carbon::today());

            return \DataTables::of($data)->make(true);
        }

        $data =  app('App\Http\Controllers\DataController')
                ->getPendaftarCountByService(null, \Carbon\Carbon::today());
        

        return view('pendaftar')->with(compact('data'));
    }

    public function transaksi(Request $request)
    {
        // Default: bulan berjalan. Format ?bulan=YYYY-MM; nilai tidak valid atau di masa depan kembali ke bulan ini.
        $now = \Carbon\Carbon::now()->startOfMonth();
        $month = $now->copy();
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))) {
            $picked = \Carbon\Carbon::createFromFormat('Y-m-d', $request->query('bulan') . '-01')->startOfDay();
            if ($picked->lte($now) && $picked->year >= 2024) {
                $month = $picked;
            }
        }

        $data = app('App\Http\Controllers\DataController')
            ->getSalesData($month->toDateString(), $month->copy()->endOfMonth()->toDateString());

        foreach ($data as $e) {
            $e->komisi = $e->revenue * $e->commission_rate / 100;
        }

        $summary = [
            'total_transaksi' => $data->count(),
            'penjualan_bersih' => $data->sum('revenue'),
            'total_komisi' => (int) ceil($data->sum('komisi')),
        ];

        $months = [];
        for ($m = $now->copy(); $m->year >= 2024; $m->subMonth()) {
            $months[$m->format('Y-m')] = $m->locale('id')->translatedFormat('F Y');
        }

        $selected = $month->format('Y-m');
        $selectedLabel = $months[$selected];
        $prev = $month->copy()->subMonth();
        $prevMonth = $prev->year >= 2024 ? $prev->format('Y-m') : null;
        $nextMonth = $month->lt($now) ? $month->copy()->addMonth()->format('Y-m') : null;

        return view('transaksi')->with(compact('data', 'summary', 'months', 'selected', 'selectedLabel', 'prevMonth', 'nextMonth'));
    }

    public function saldo(Request $request)
    {
        $data =  app('App\Http\Controllers\DataController')
            ->getWithdrawalData(null, \Carbon\Carbon::today());
        $saldo = app('App\Http\Controllers\DataController')
            ->getRemainingSaldo();
            
        $pending_saldo = app('App\Http\Controllers\DataController')
            ->getPendingSaldo();

        $bank_account = \DB::table('affiliate_bank_accounts')
            ->where('affiliate_id', auth()->id())
            ->get();

        return view('saldo')->with(compact('data', 'saldo', 'bank_account', 'pending_saldo'));
    }

    public function accountSetting(Request $request)
    {
        $data = auth()->user();
        $cooldown = 0;
        return view('account')->with(compact('data','cooldown'));
    }

    public function affiliatePerformance()
    {
        if(auth()->user()->role != "admin"){
            return "unauthorize";
        }

        $data = \DB::table('affiliator_performance_new')
            ->get();

        return view('affiliator_performance')->with(compact('data'));
            

    }

    public function organizationPerformance(Request $request)
    {      
        $tenantIds = ["SEKDIN", "LPDP", "CPNS", "PPPK", "skd_bumn", "tryout-goptn", "rasionalisasi"];  
        if($request->ajax()){
            if($request->tenant_id){
                $tenantIds[] = $request->tenant_id;
            }

            if($request->start < "2025-01-01"){
                $request->start = "2025-01-01";
            }

            $data_detail =  app('App\Http\Controllers\DataController')
                    ->getOrganizationPerformance($tenantIds, $request->start, $request->end);

            
            $data_detail = $data_detail->map(function ($row) {
                $row->omset = (int) $row->omset;
                $row->paid = (int) $row->paid;
                $row->invoice_create = (int) $row->invoice_create;
                $row->registered_users = (int) $row->registered_users;
                return $row;
            });        
            
            $data_summary = $data_detail->groupBy('tenant_site_id')->map(function ($rows) {
                return [
                    'tenant_site_id' => $rows->first()->tenant_site_id,
                    'user_baru' => $rows->sum('registered_users'),
                    'invoice_create' => $rows->sum('invoice_create'),
                    'paid' => $rows->sum('paid'),
                    'omset' => $rows->sum('omset'),
                ];
            })->values();
            
            return response()->json(compact('data_detail', 'data_summary'));

        }

        return view('organization_performance')->with(compact('tenantIds'));
    }

    public function freeTryoutPerformance(Request $request)
    {
        $blueprint = ["OJK","SEKDIN", "SNBT", "LPDP", "CPNS", "PPPK", "BUMN"];

        $data =  app('App\Http\Controllers\DataController')
            ->getFreeTryoutPerformance($blueprint);

        return view('free_to')->with(compact('data'));

    }
}
