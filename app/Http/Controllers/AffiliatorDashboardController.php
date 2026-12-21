<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard affiliator baru: /dashboard (halaman) dan /dashboard/data (JSON).
 *
 * Definisi angka sengaja sama dengan DataController::affiliatorPerformanceOverview
 * (yang dipakai /home) supaya angkanya tidak berbeda antar halaman:
 *  - user baru   : users.referenced_by = kode, created_at di periode, premium_until kosong
 *  - ikut tryout : users.referenced_by = kode, last_tryout_at di periode, premium_until kosong
 *  - beli premium: baris affiliate_commissions (source_id = kode) dengan paid_at di periode
 *  - komisi      : SUM(revenue x commission_rate / 100), sama dengan halaman Saldo dan Transaksi
 * Bedanya, filter tanggal memakai rentang (>= awal, < akhir + 1 hari), bukan DATE(kolom),
 * supaya indeks terpakai.
 */
class AffiliatorDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // Partner punya overview sendiri.
        if (auth()->user()->role == 'partner') {
            return redirect()->route('home');
        }

        return $this->page(auth()->user(), route('dashboard.data'), false);
    }

    public function data(Request $request)
    {
        if (auth()->user()->role == 'partner') {
            abort(403);
        }

        return $this->payload($request, auth()->user());
    }

    /** Admin melihat dashboard seorang affiliator (read-only). Route dibatasi middleware admin. */
    public function adminIndex(string $code)
    {
        $affiliator = $this->visibleAffiliator($code);

        return $this->page($affiliator, route('admin.affiliator-dashboard.data', $affiliator->referral_code), true);
    }

    public function adminData(Request $request, string $code)
    {
        return $this->payload($request, $this->visibleAffiliator($code));
    }

    /** Hanya affiliator (role affiliator) yang ditampilkan ke admin; selain itu 404. */
    private function visibleAffiliator(string $code)
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin', 403);

        $affiliator = DB::table('affiliate_users')
            ->where('referral_code', $code)
            ->where('role', 'affiliator')
            ->where('is_show_to_admin', 1)
            ->first(['id', 'name', 'referral_code', 'role']);

        abort_unless($affiliator, 404);

        return $affiliator;
    }

    private function page($affiliator, string $dataUrl, bool $readOnly)
    {
        $periods = DB::table('affiliate_time_dimensions')
            ->where('start_date', '<', Carbon::now())
            ->orderBy('start_date', 'desc')
            ->get(['id', 'nama_periode', 'start_date', 'end_date']);

        $code = $affiliator->referral_code;

        return view('page.dashboard.affiliator', [
            'periods' => $periods,
            'landingUrl' => 'https://bio.jagotes.id/u/' . $code . '/cpns',
            'biolinkUrl' => 'https://bio.jagotes.id/u/' . $code,
            'name' => $affiliator->name,
            'code' => $code,
            'dataUrl' => $dataUrl,
            'readOnly' => $readOnly,
            'affiliators' => $readOnly
                ? DB::table('affiliate_users')->where('role', 'affiliator')->where('is_show_to_admin', 1)
                    ->whereNotNull('referral_code')->orderBy('name')->get(['name', 'referral_code'])
                : collect(),
        ]);
    }

    private function payload(Request $request, $affiliator)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $code = $affiliator->referral_code;
        $start = Carbon::parse($request->start_date)->startOfDay();
        $end = Carbon::parse($request->end_date)->startOfDay()->addDay(); // eksklusif

        // Periode pembanding: rentang yang sama panjangnya, tepat sebelum periode ini.
        $days = max(1, $start->diffInDays($end));
        $prevStart = $start->copy()->subDays($days);
        $prevEnd = $start->copy();

        $current = $this->metrics($code, $start, $end);
        $previous = $this->metrics($code, $prevStart, $prevEnd);

        return response()->json([
            'current' => $current,
            'previous' => $previous,
            'funnel' => $this->funnel($code, $start, $end, $current),
            'saldo' => $this->saldo($affiliator),
            'transaksi' => $this->recentTransactions($code),
        ]);
    }

    /**
     * Saldo sama dengan DataController::getRemainingSaldo/getPendingSaldo untuk affiliator biasa:
     * tersedia = komisi sejak 2024 sampai akhir bulan lalu dikurangi seluruh penarikan;
     * pending = komisi bulan berjalan.
     */
    private function saldo($affiliator): array
    {
        $monthStart = Carbon::now()->startOfMonth();
        $komisi = function (Carbon $from, Carbon $to) use ($affiliator) {
            return (int) ceil(DB::table('affiliate_commissions')
                ->where('source_id', $affiliator->referral_code)
                ->where('paid_at', '>=', $from)->where('paid_at', '<', $to)
                ->sum(DB::raw('revenue * commission_rate / 100')));
        };

        $withdrawn = (float) DB::table('affiliate_withdrawals')->where('affiliate_id', $affiliator->id)->sum('amount');

        return [
            'tersedia' => $komisi(Carbon::parse('2024-01-01'), $monthStart) - $withdrawn,
            'pending' => $komisi($monthStart, $monthStart->copy()->addMonth()),
        ];
    }

    /** Angka performa satu periode [start, end). */
    public function metrics(string $code, Carbon $start, Carbon $end): array
    {
        $newUsers = DB::table('users')
            ->where('referenced_by', $code)
            ->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->whereNull('premium_until')
            ->count();

        $tryout = DB::table('users')
            ->where('referenced_by', $code)
            ->where('last_tryout_at', '>=', $start)->where('last_tryout_at', '<', $end)
            ->whereNull('premium_until')
            ->count();

        $commissions = DB::table('affiliate_commissions')
            ->where('source_id', $code)
            ->where('paid_at', '>=', $start)->where('paid_at', '<', $end);

        $premium = (clone $commissions)->count();
        $revenue = (float) (clone $commissions)->sum('revenue');
        $komisi = (int) ceil((clone $commissions)->sum(DB::raw('revenue * commission_rate / 100')));

        return [
            'new_users' => $newUsers,
            'tryout' => $tryout,
            'premium' => $premium,
            'revenue' => $revenue,
            'komisi' => $komisi,
        ];
    }

    /** Kunjungan dan klik dari tabel linktree_events (tracking biolink dan landing). */
    private function funnel(string $code, Carbon $start, Carbon $end, array $current): array
    {
        $events = DB::table('linktree_events')
            ->where('affiliator_id', $code)
            ->where('event_date', '>=', $start->toDateString())
            ->where('event_date', '<', $end->toDateString());

        $visits = (clone $events)->where('event_type', 'page_view')->count();
        $visitors = (clone $events)->where('event_type', 'page_view')->distinct()->count('visitor_token');
        $checkoutClicks = (clone $events)->where('event_type', 'link_click')
            ->where(function ($q) {
                // /langganan = halaman beli sekarang; /checkout = link lama sebelum landing diganti.
                $q->where('link_url', 'like', '%/langganan%')->orWhere('link_url', 'like', '%/checkout%');
            })->count();

        return [
            'visits' => $visits,
            'visitors' => $visitors,
            'checkout_clicks' => $checkoutClicks,
            'signups' => $current['new_users'],
            'tryout' => $current['tryout'],
            'premium' => $current['premium'],
        ];
    }

    private function recentTransactions(string $code): array
    {
        return DB::table('affiliate_commissions')
            ->join('transactions', 'affiliate_commissions.transaction_ref', '=', 'transactions.reference')
            ->join('users', 'transactions.user_id', '=', 'users.user_id')
            ->join('multi_tenant_products', 'transactions.product_id', '=', 'multi_tenant_products.id')
            ->where('affiliate_commissions.source_id', $code)
            ->orderBy('transactions.paid_at', 'desc')
            ->limit(5)
            ->get([
                'users.user_name',
                'multi_tenant_products.name as product_name',
                'transactions.paid_at',
                'affiliate_commissions.revenue',
                'affiliate_commissions.commission_rate',
            ])
            ->map(fn ($r) => [
                'buyer' => $r->user_name,
                'product' => $r->product_name,
                'paid_at' => $r->paid_at,
                'komisi' => (int) round($r->revenue * $r->commission_rate / 100),
            ])
            ->all();
    }
}
