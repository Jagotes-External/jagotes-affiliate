@extends('layouts.app')
@section('content')
<div class="pagetitle">
    <h1>Saldo Belum Ditarik</h1>
    <p class="text-muted small mb-0">Sisa saldo tiap affiliator yang belum ditarik.</p>
</div>
<section class="section">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('admin.withdrawals') }}">&larr; Penarikan Saldo</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.balances', ['export' => 'csv']) }}">Ekspor CSV</a>
    </div>

    <div class="card"><div class="card-body">
        <h6 class="card-title pb-1">Total belum ditarik</h6>
        <h3>@money($total)</h3>
        <span class="text-muted small">{{ $rows->count() }} affiliator</span>
    </div></div>

    <div class="card"><div class="card-body pt-3">
        <table class="table datatable">
            <thead><tr><th>Affiliator</th><th>Sisa saldo</th></tr></thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    <td>{{ $r->name }}<br><span class="text-muted small">{{ $r->referral_code }}</span></td>
                    <td data-sort="{{ (int) $r->saldo }}">@money($r->saldo)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="text-muted small mb-0">Sisa saldo = komisi sampai akhir bulan lalu dikurangi seluruh penarikan, sama dengan "Bisa ditarik" di dashboard affiliator. Affiliator dengan saldo 0 tidak ditampilkan.</p>
    </div></div>
</section>
@stop
