@extends('layouts.app')
@section('content')
<div class="pagetitle">
    <h1>Tambah Affiliator</h1>
    <p class="text-muted small mb-0">Buat akun affiliator baru. Role otomatis affiliator.</p>
</div>
<section class="section">
    @if(session('created'))
        @php($c = session('created'))
        <div class="alert alert-success" role="status">
            <b>Akun {{ $c['name'] }} berhasil dibuat.</b>
            <ul class="mb-0 mt-2">
                <li>Email: {{ $c['email'] }}</li>
                <li>Kode referral: {{ $c['referral_code'] }}</li>
                @if($c['password'])
                    <li>Password sementara: <code>{{ $c['password'] }}</code> (hanya tampil sekali, salin sekarang)</li>
                @endif
            </ul>
            <div class="mt-2">
                <a href="{{ route('admin.affiliator-dashboard', $c['referral_code']) }}">Lihat dashboard</a> ·
                <a href="{{ route('affiliator-performance') }}">Kembali ke daftar</a>
            </div>
        </div>
    @endif

    <div class="card"><div class="card-body pt-3">
        <form method="POST" action="{{ route('admin.affiliators.store') }}" class="row g-3" autocomplete="off">
            @csrf
            <div class="col-md-6">
                <label for="name" class="form-label">Nama</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required maxlength="255">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required maxlength="255">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="referral_code" class="form-label">Kode referral</label>
                <input type="text" id="referral_code" name="referral_code" value="{{ old('referral_code') }}" class="form-control @error('referral_code') is-invalid @enderror" required maxlength="64" pattern="[A-Za-z0-9_\-]+">
                <div class="form-text">Dipakai di link <code>/u/KODE</code> dan sebagai penanda komisi. Jangan diubah setelah dipakai, karena komisi lama tercatat dengan kode ini.</div>
                @error('referral_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="commission" class="form-label">Komisi (%)</label>
                <input type="number" id="commission" name="commission" value="{{ old('commission') }}" class="form-control @error('commission') is-invalid @enderror" required min="0" max="100" step="0.01">
                <div class="form-text">Persentase komisi dasar affiliator ini (dikalikan bagian produk oleh backend saat transaksi dibayar).</div>
                @error('commission')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="password" class="form-label">Password (opsional)</label>
                <input type="text" id="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" maxlength="100">
                <div class="form-text">Kosongkan untuk dibuat otomatis dan ditampilkan sekali setelah disimpan.</div>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Buat akun</button>
                <a href="{{ route('affiliator-performance') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div></div>
</section>
@stop
