@extends('layouts.app')
@section('content')
<div class="pagetitle">
    <h1>Penarikan Saldo</h1>
    <p class="text-muted small mb-0">Riwayat permintaan penarikan semua affiliator. Hanya untuk dipantau, tanpa persetujuan.</p>
</div>
<section class="section">
    <div class="d-flex justify-content-between mb-3">
        <a class="btn btn-outline-primary" href="{{ route('admin.balances') }}">Saldo belum ditarik</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.withdrawals', ['export' => 'csv']) }}">Ekspor CSV</a>
    </div>

    <div class="row">
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Total ditarik</h6>
            <h3>@money($summary['total'])</h3>
            <span class="text-muted small">Semua waktu</span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Jumlah permintaan</h6>
            <h3>{{ $summary['jumlah'] }}</h3>
            <span class="text-muted small">dari {{ $summary['affiliator'] }} affiliator</span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Status Pending</h6>
            <h3>{{ $summary['pending_n'] }}</h3>
            <span class="text-muted small">@money($summary['pending_total'])</span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Saldo tersedia semua affiliator</h6>
            <h3>@money($summary['saldo_tersedia'])</h3>
            <span class="text-muted small">Belum ditarik</span>
        </div></div></div>
    </div>

    <div class="card"><div class="card-body pt-3">
        <table class="table datatable">
            <thead><tr><th>Tanggal</th><th>Affiliator</th><th>Rekening tujuan</th><th>Jumlah</th><th>Status</th></tr></thead>
            <tbody>
            @foreach($rows as $w)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($w->created_at)->format('d M Y H:i') }}</td>
                    <td>{{ $w->name }}<br><span class="text-muted small">{{ $w->referral_code }}</span></td>
                    <td>{{ $w->bank_name }} {{ $w->account_masked }}<br><span class="text-muted small">a.n. {{ $w->account_name }}</span></td>
                    <td>@money($w->amount)</td>
                    <td><span class="badge bg-secondary">{{ $w->status }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="text-muted small mb-0">Status mengikuti kolom status yang ada (saat ini hanya PENDING saat diajukan). Nomor rekening hanya menampilkan 4 digit terakhir; ekspor CSV memuat nomor lengkap.</p>
    </div></div>
</section>
@stop
