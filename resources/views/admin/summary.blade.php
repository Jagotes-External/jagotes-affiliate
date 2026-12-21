@extends('layouts.app')
@section('content')
<div class="pagetitle">
    <h1>Ringkasan Admin</h1>
    <p class="text-muted small mb-0">Semua affiliator dalam satu tempat</p>
</div>
<section class="section dashboard">
    @include('admin._period', ['routeName' => 'admin.summary'])

    <div class="row">
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Omset lewat affiliate</h6>
            <h3>@money($kpi['omset'])</h3>
            <span class="text-muted small">{{ number_format($kpi['trx'], 0, ',', '.') }} transaksi · {{ $label }}</span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Komisi</h6>
            <h3>@money($kpi['komisi'])</h3>
            <span class="text-muted small">
                {{ $kpi['omset'] > 0 ? number_format($kpi['komisi'] / $kpi['omset'] * 100, 1, ',', '.') : 0 }}% dari omset
            </span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Pendaftar via affiliate</h6>
            <h3>{{ number_format($kpi['pendaftar'], 0, ',', '.') }}</h3>
            <span class="text-muted small">{{ $label }}</span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Affiliator aktif</h6>
            <h3>{{ $kpi['aktif'] }} <span class="text-muted fs-6">dari {{ $kpi['total_affiliator'] }}</span></h3>
            <span class="text-muted small">Aktif = ada pendaftar atau penjualan</span>
        </div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card"><div class="card-body">
                <h5 class="card-title">Affiliator teratas <span>| berdasarkan omset</span></h5>
                <table class="table table-borderless">
                    <thead><tr><th>Affiliator</th><th class="text-end">Kunjungan</th><th class="text-end">Daftar</th><th class="text-end">Beli</th><th class="text-end">Omset</th><th class="text-end">Komisi</th></tr></thead>
                    <tbody>
                    @forelse($top as $r)
                        <tr>
                            <td><a href="{{ route('admin.affiliator-dashboard', $r->referral_code) }}">{{ $r->name }}</a><br><span class="text-muted small">{{ $r->referral_code }}</span></td>
                            <td class="text-end">{{ number_format($r->kunjungan, 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format($r->pendaftar, 0, ',', '.') }}</td>
                            <td class="text-end">{{ $r->beli }}</td>
                            <td class="text-end">@money($r->omset)</td>
                            <td class="text-end">@money($r->komisi)</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <a href="{{ route('affiliator-performance', ['periode' => $selected]) }}">Lihat semua affiliator &rarr;</a>
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="card"><div class="card-body">
                <h5 class="card-title">Penarikan saldo terbaru</h5>
                <p class="text-muted small">{{ $kpi['penarikan_n'] }} permintaan, total @money($kpi['penarikan_total']) pada {{ $label }}</p>
                <table class="table table-borderless">
                    <tbody>
                    @forelse($terbaru as $w)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($w->created_at)->format('d M Y') }}<br><span class="text-muted small">{{ $w->name }}</span></td>
                            <td>{{ $w->bank_name }} {{ $w->account_masked }}</td>
                            <td class="text-end">@money($w->amount)<br><span class="badge bg-secondary">{{ $w->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-muted">Belum ada penarikan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <a href="{{ route('admin.withdrawals', ['periode' => $selected]) }}">Lihat semua &rarr;</a>
            </div></div>
        </div>
    </div>
</section>
@stop
