<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Halaman admin: Ringkasan, Affiliator Performance, dan Penarikan Saldo (hanya riwayat/pantauan,
 * tanpa persetujuan). Semua route dibatasi middleware `admin`.
 *
 * Komisi = revenue x commission_rate / 100 (commission_rate dikunci backend per transaksi),
 * sama dengan halaman Saldo dan Transaksi milik affiliator.
 */
class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    // ------------------------------------------------------------------ Ringkasan

    public function summary(Request $request)
    {
        [$periods, $selected, $start, $end, $label] = $this->period($request);

        $rows = $this->performanceRows($start, $end);

        $totalAffiliator = $rows->count();
        $aktif = $rows->where('aktif', true)->count();

        $penarikan = $this->withdrawalBase()
            ->whereBetween('w.created_at', [$start, $end])
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(w.amount),0) as total')
            ->first();

        $terbaru = $this->withdrawalQuery()->orderBy('w.created_at', 'desc')->limit(5)->get()
            ->map(fn ($r) => $this->decorateWithdrawal($r));

        return view('admin.summary', [
            'periods' => $periods,
            'selected' => $selected,
            'label' => $label,
            'kpi' => [
                'omset' => (float) $rows->sum('omset'),
                'komisi' => (int) $rows->sum('komisi'),
                'trx' => (int) $rows->sum('beli'),
                'pendaftar' => (int) $rows->sum('pendaftar'),
                'aktif' => $aktif,
                'total_affiliator' => $totalAffiliator,
                'penarikan_n' => (int) $penarikan->n,
                'penarikan_total' => (float) $penarikan->total,
            ],
            'top' => $rows->sortByDesc('omset')->take(6)->values(),
            'terbaru' => $terbaru,
        ]);
    }

    // ------------------------------------------------------------------ Affiliator Performance

    public function performance(Request $request)
    {
        [$periods, $selected, $start, $end, $label] = $this->period($request);

        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : 'semua';

        $all = $this->performanceRows($start, $end);
        $rows = $all->filter(function ($r) use ($status) {
            return $status === 'semua' || ($status === 'aktif' ? $r->aktif : !$r->aktif);
        })->sortByDesc('omset')->values();

        if ($request->query('export') === 'csv') {
            return $this->csv('affiliator-performance-' . $selected . '.csv',
                ['Nama', 'Kode', 'Kunjungan', 'Pendaftar', 'Pembeli', 'Konversi (%)', 'Omset', 'Komisi', 'Penarikan', 'Sisa Saldo'],
                $rows->map(fn ($r) => [$r->name, $r->referral_code, $r->kunjungan, $r->pendaftar, $r->beli, $r->konversi, $r->omset, $r->komisi, $r->penarikan, $r->saldo])->all());
        }

        return view('admin.performance', [
            'periods' => $periods,
            'selected' => $selected,
            'label' => $label,
            'status' => $status,
            'rows' => $rows,
            'summary' => [
                'affiliator' => $all->count(),
                'aktif' => $all->where('aktif', true)->count(),
                'omset' => $all->sum('omset'),
                'komisi' => $all->sum('komisi'),
                'saldo' => $all->sum(fn ($r) => max(0, $r->saldo)),
            ],
        ]);
    }

    // ------------------------------------------------------------------ Penarikan Saldo

    public function withdrawals(Request $request)
    {
        // Semua riwayat penarikan (tanpa filter periode/status).
        $rows = $this->withdrawalQuery()->orderBy('w.created_at', 'desc')->get()
            ->map(fn ($r) => $this->decorateWithdrawal($r));

        if ($request->query('export') === 'csv') {
            return $this->csv('penarikan-saldo.csv',
                ['Tanggal', 'Affiliator', 'Kode', 'Bank', 'No. Rekening', 'Atas Nama', 'Jumlah', 'Status'],
                $rows->map(fn ($r) => [$r->created_at, $r->name, $r->referral_code, $r->bank_name, $r->account_number, $r->account_name, $r->amount, $r->status])->all());
        }

        $pending = $rows->filter(fn ($r) => strtoupper((string) $r->status) === 'PENDING');

        [$availableByCode, $withdrawnByAff] = $this->balances();
        $saldoTersedia = 0;
        foreach ($this->affiliatorsQuery()->get() as $a) {
            $saldoTersedia += max(0, (float) ($availableByCode[$this->key($a->referral_code)] ?? 0) - (float) ($withdrawnByAff[$a->id] ?? 0));
        }

        return view('admin.withdrawals', [
            'rows' => $rows,
            'summary' => [
                'total' => $rows->sum('amount'),
                'jumlah' => $rows->count(),
                'affiliator' => $rows->pluck('affiliate_id')->unique()->count(),
                'pending_n' => $pending->count(),
                'pending_total' => $pending->sum('amount'),
                'saldo_tersedia' => $saldoTersedia,
            ],
        ]);
    }

    // ------------------------------------------------------------------ Saldo belum ditarik

    /**
     * Daftar affiliator beserta sisa saldo (saldo tersedia = komisi sampai akhir bulan lalu dikurangi
     * seluruh penarikan, sama dengan "Bisa ditarik" di dashboard affiliator). Hanya saldo > 0.
     */
    public function unwithdrawn(Request $request)
    {
        [$availableByCode, $withdrawnByAff] = $this->balances();

        $rows = $this->affiliatorsQuery()->get()->map(function ($a) use ($availableByCode, $withdrawnByAff) {
            return (object) [
                'name' => $a->name,
                'referral_code' => $a->referral_code,
                'saldo' => (float) ($availableByCode[$this->key($a->referral_code)] ?? 0) - (float) ($withdrawnByAff[$a->id] ?? 0),
            ];
        })->filter(fn ($r) => $r->saldo > 0)->sortByDesc('saldo')->values();

        if ($request->query('export') === 'csv') {
            return $this->csv('saldo-belum-ditarik.csv', ['Nama', 'Kode', 'Sisa Saldo'],
                $rows->map(fn ($r) => [$r->name, $r->referral_code, $r->saldo])->all());
        }

        return view('admin.balances', ['rows' => $rows, 'total' => $rows->sum('saldo')]);
    }

    // ------------------------------------------------------------------ Helper

    /**
     * Periode dari ?periode=<id affiliate_time_dimensions>|all. Default: periode terbaru yang sudah mulai.
     * Mengembalikan [daftar periode, nilai terpilih, awal, akhir, label].
     */
    private function period(Request $request): array
    {
        $periods = DB::table('affiliate_time_dimensions')
            ->where('start_date', '<', Carbon::now())
            ->orderBy('start_date', 'desc')
            ->get(['id', 'nama_periode', 'start_date', 'end_date']);

        $param = (string) $request->query('periode');

        if ($param === 'all') {
            return [$periods, 'all', Carbon::parse('2024-01-01')->startOfDay(), Carbon::now()->endOfDay(), 'Semua waktu'];
        }

        $period = $periods->firstWhere('id', (int) $param) ?? $periods->first();

        if (!$period) {
            return [$periods, 'all', Carbon::parse('2024-01-01')->startOfDay(), Carbon::now()->endOfDay(), 'Semua waktu'];
        }

        return [
            $periods,
            (string) $period->id,
            Carbon::parse($period->start_date)->startOfDay(),
            Carbon::parse($period->end_date)->endOfDay(),
            $period->nama_periode,
        ];
    }

    /**
     * Hanya role affiliator yang ditampilkan ke admin (is_show_to_admin = 1). Omset, komisi, dan
     * jumlah di halaman admin dihitung dari kelompok ini saja.
     */
    private function affiliatorsQuery()
    {
        return DB::table('affiliate_users')
            ->where('role', 'affiliator')
            ->where('is_show_to_admin', 1)
            ->whereNotNull('referral_code')
            ->select('id', 'name', 'referral_code');
    }

    /**
     * Saldo tersedia sama dengan yang dilihat affiliator: komisi sampai akhir bulan lalu dikurangi
     * seluruh penarikan. Mengembalikan [komisi tersedia per kode referral, penarikan per id affiliator].
     */
    private function balances(): array
    {
        $cutoff = Carbon::now()->startOfMonth();

        $available = [];
        $rows = DB::table('affiliate_commissions')
            ->where('paid_at', '<', $cutoff)
            ->groupBy('source_id')
            ->selectRaw('source_id, SUM(revenue * commission_rate / 100) as komisi')
            ->get();
        foreach ($rows as $row) {
            $k = $this->key($row->source_id);
            $available[$k] = ($available[$k] ?? 0) + $row->komisi;
        }
        $available = array_map(fn ($v) => ceil($v), $available);

        $withdrawn = DB::table('affiliate_withdrawals')
            ->groupBy('affiliate_id')
            ->selectRaw('affiliate_id, SUM(amount) as total')
            ->pluck('total', 'affiliate_id')
            ->all();

        return [$available, $withdrawn];
    }

    /** Satu baris per affiliator dengan angka pada rentang waktu. Hanya query teragregasi (tanpa N+1). */
    private function performanceRows(Carbon $start, Carbon $end)
    {
        $affiliators = $this->affiliatorsQuery()->get();

        // Kunci dinormalkan (huruf kecil, tanpa spasi tepi) karena MySQL membandingkan `=` tanpa
        // membedakan huruf besar/kecil, sedangkan kode referral pada source_id bisa diketik pembeli.
        // Tanpa ini, baris dengan huruf berbeda hilang dari tabel padahal masuk ke dashboard affiliator.
        $commissions = [];
        $commRows = DB::table('affiliate_commissions')
            ->whereBetween('paid_at', [$start, $end])
            ->groupBy('source_id')
            ->selectRaw('source_id, COUNT(*) as beli, SUM(revenue) as omset, SUM(revenue * commission_rate / 100) as komisi')
            ->get();
        foreach ($commRows as $row) {
            $k = $this->key($row->source_id);
            $commissions[$k] ??= (object) ['beli' => 0, 'omset' => 0, 'komisi' => 0];
            $commissions[$k]->beli += $row->beli;
            $commissions[$k]->omset += $row->omset;
            $commissions[$k]->komisi += $row->komisi;
        }

        $registered = $this->countByKey(DB::table('users')
            ->whereNotNull('referenced_by')
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('referenced_by')
            ->selectRaw('referenced_by as k, COUNT(*) as n')
            ->get());

        $visits = $this->countByKey(DB::table('linktree_events')
            ->where('event_type', 'page_view')
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('affiliator_id')
            ->selectRaw('affiliator_id as k, COUNT(*) as n')
            ->get());

        $withdrawnPeriod = DB::table('affiliate_withdrawals')
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('affiliate_id')
            ->selectRaw('affiliate_id, SUM(amount) as total')
            ->pluck('total', 'affiliate_id');

        [$available, $withdrawnAll] = $this->balances();

        return $affiliators->map(function ($a) use ($commissions, $registered, $visits, $withdrawnPeriod, $available, $withdrawnAll) {
            $code = $a->referral_code;
            $k = $this->key($code);
            $c = $commissions[$k] ?? null;
            $beli = (int) ($c->beli ?? 0);
            $kunjungan = (int) ($visits[$k] ?? 0);
            $pendaftar = (int) ($registered[$k] ?? 0);

            return (object) [
                'id' => $a->id,
                'name' => $a->name,
                'referral_code' => $code,
                'kunjungan' => $kunjungan,
                'pendaftar' => $pendaftar,
                'beli' => $beli,
                'konversi' => $kunjungan > 0 ? round($beli / $kunjungan * 100, 1) : 0,
                'omset' => (float) ($c->omset ?? 0),
                'komisi' => (int) ceil($c->komisi ?? 0),
                'penarikan' => (float) ($withdrawnPeriod[$a->id] ?? 0),
                'saldo' => (float) ($available[$k] ?? 0) - (float) ($withdrawnAll[$a->id] ?? 0),
                'aktif' => $pendaftar > 0 || $beli > 0,
            ];
        })->values();
    }

    /** Penarikan milik affiliator (role affiliator, is_show_to_admin = 1) (tanpa kolom terpilih, untuk agregat). */
    /** Kunci pencocokan kode referral: huruf kecil dan tanpa spasi tepi. */
    private function key($code): string
    {
        return strtolower(trim((string) $code));
    }

    /** Jumlahkan hasil agregat (kolom k, n) per kunci yang sudah dinormalkan. */
    private function countByKey($rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $k = $this->key($row->k);
            $out[$k] = ($out[$k] ?? 0) + $row->n;
        }

        return $out;
    }

    private function withdrawalBase()
    {
        return DB::table('affiliate_withdrawals as w')
            ->join('affiliate_users as u', 'u.id', '=', 'w.affiliate_id')
            ->where('u.role', 'affiliator')
            ->where('u.is_show_to_admin', 1);
    }

    private function withdrawalQuery()
    {
        return $this->withdrawalBase()
            ->select('w.id', 'w.affiliate_id', 'w.amount', 'w.status', 'w.bank_account', 'w.created_at', 'u.name', 'u.referral_code');
    }

    private function decorateWithdrawal($row)
    {
        $bank = is_string($row->bank_account) ? (json_decode($row->bank_account, true) ?: []) : (array) $row->bank_account;
        $number = (string) ($bank['account_number'] ?? '');

        $row->bank_name = $bank['bank_name'] ?? '-';
        $row->account_number = $number;
        $row->account_masked = $number !== '' ? '····' . substr($number, -4) : '';
        $row->account_name = $bank['account_name'] ?? '-';
        $row->amount = (float) $row->amount;

        return $row;
    }

    private function csv(string $filename, array $header, array $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, $header);
            foreach ($rows as $row) {
                // Cegah formula injection di Excel pada sel teks.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
