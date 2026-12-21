@extends('layouts.app')
@section('css')
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.10.21/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/fixedheader/3.1.7/css/fixedHeader.bootstrap4.min.css">

@stop
@section('content')
<div class="pagetitle">
    <h1>Transaksi</h1>
</div><!-- End Page Title -->
<section class="section">
    <div class="row">
        <div class="col-12 mb-3">
            <form method="GET" action="{{ route('transaksi') }}" class="d-flex align-items-center gap-2" id="formBulan">
                @if($prevMonth)
                    <a class="btn btn-outline-secondary" href="{{ route('transaksi', ['bulan' => $prevMonth]) }}" title="Bulan sebelumnya">&lsaquo;</a>
                @else
                    <button type="button" class="btn btn-outline-secondary" disabled>&lsaquo;</button>
                @endif
                <select name="bulan" class="form-select w-auto" onchange="this.form.submit()" aria-label="Pilih bulan">
                    @foreach($months as $value => $label)
                        <option value="{{ $value }}" {{ $value === $selected ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($nextMonth)
                    <a class="btn btn-outline-secondary" href="{{ route('transaksi', ['bulan' => $nextMonth]) }}" title="Bulan berikutnya">&rsaquo;</a>
                @else
                    <button type="button" class="btn btn-outline-secondary" disabled>&rsaquo;</button>
                @endif
                <noscript><button class="btn btn-primary">Tampilkan</button></noscript>
            </form>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <h6 class="card-title pb-1">Total Transaksi</h6>
                <h3 id="sumTrx">{{ number_format($summary['total_transaksi'], 0, ',', '.') }}</h3>
                <span class="text-muted small">{{ $selectedLabel }}</span>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <h6 class="card-title pb-1">Penjualan Bersih</h6>
                <h3 id="sumRevenue">@money($summary['penjualan_bersih'])</h3>
                <span class="text-muted small">{{ $selectedLabel }}</span>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <h6 class="card-title pb-1">Total Komisi</h6>
                <h3 id="sumKomisi">@money($summary['total_komisi'])</h3>
                <span class="text-muted small">{{ $selectedLabel }}</span>
            </div></div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    {{-- <h5 class="card-title">Datatables</h5>
                    <p>Add lightweight datatables to your project with using the <a href="https://github.com/fiduswriter/Simple-DataTables" target="_blank">Simple DataTables</a> library. Just add <code>.datatable</code> class name to any table you wish to conver to a datatable. Check for <a href="https://fiduswriter.github.io/simple-datatables/demos/" target="_blank">more examples</a>.</p>
     --}}
                    <!-- Table with stripped rows -->
                    <table class="table datatable">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Telp</th>
                                {{-- <th>Email</th> --}}                                                                
                                <th>Sumber</th>
                                <th>Nama Produk</th>
                                <th>Penjualan Bersih</th>
                                <th>Pendapatan</th>
                                <th>Tanggal Pembayaran</th>                 
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($data as $item)
                            <tr>
                                <td>{{$item->user_name}}</td>
                                <td>{{$item->telp}}</td>                                
                                <td>{{$item->source}} ({{$item->source_id}})</td>
                                {{-- <td>{{$item->email}}</td> --}}
                                <td>{{$item->product_name}}</td>
                                <td>@money($item->revenue) <br><span class="badge bg-primary">{{$item->payment_channel}}</span></td>
                                <td>@money($item->komisi) <br><span class="badge bg-primary">{{$item->commission_rate}}%</span></td></td>
                                <td>{{$item->paid_at}}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@stop
