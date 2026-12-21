@extends('layouts.app')
@section('content')
<div class="pagetitle">
    <h1>Affiliator Performance</h1>
    <p class="text-muted small mb-0">Performa semua affiliator. Klik nama untuk melihat profilnya.</p>
    <a class="btn btn-primary btn-sm mt-2" href="{{ route('admin.affiliators.create') }}">+ Tambah affiliator</a>
</div>
<section class="section">
    @include('admin._period', [
        'routeName' => 'affiliator-performance',
        'csvRoute' => true,
        'statusOptions' => ['semua' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Tidak aktif'],
    ])

    <div class="row">
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Affiliator</h6>
            <h3>{{ $summary['affiliator'] }}</h3>
            <span class="text-muted small">{{ $summary['aktif'] }} aktif pada {{ $label }}</span>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Total omset</h6>
            <h3>@money($summary['omset'])</h3>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Total komisi</h6>
            <h3>@money($summary['komisi'])</h3>
        </div></div></div>
        <div class="col-md-6 col-xl-3"><div class="card"><div class="card-body">
            <h6 class="card-title pb-1">Total sisa saldo</h6>
            <h3>@money($summary['saldo'])</h3>
            <span class="text-muted small">Kewajiban ke semua affiliator (saldo tersedia)</span>
        </div></div></div>
    </div>

    <div class="card"><div class="card-body pt-3">
        <table class="table datatable">
            <thead>
                <tr>
                    <th>Affiliator</th><th>Kunjungan</th><th>Pendaftar</th><th>Konversi</th><th>Beli</th>
                    <th>Omset</th><th>Komisi</th><th>Penarikan</th><th>Sisa saldo</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    <td><a href="{{ url('/affiliator-profile/' . $r->referral_code) }}" target="_blank" rel="noopener noreferrer">{{ $r->name }}</a><br><span class="text-muted small">{{ $r->referral_code }}</span> · <a class="small" href="{{ route('admin.affiliator-dashboard', $r->referral_code) }}">Lihat dashboard</a></td>
                    <td>{{ number_format($r->kunjungan, 0, ',', '.') }}</td>
                    <td>{{ number_format($r->pendaftar, 0, ',', '.') }}</td>
                    <td>{{ number_format($r->konversi, 1, ',', '.') }}%</td>
                    <td>{{ $r->beli }}</td>
                    <td>@money($r->omset)</td>
                    <td>@money($r->komisi)</td>
                    <td>@money($r->penarikan)</td>
                    <td>@money($r->saldo)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="text-muted small mb-0">Konversi = pembeli ÷ kunjungan halaman. Sisa saldo = komisi sampai akhir bulan lalu dikurangi seluruh penarikan.</p>
    </div></div>
</section>
@stop
