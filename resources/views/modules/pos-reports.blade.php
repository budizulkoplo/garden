@extends('layouts.app')
@section('title', $pageTitle)
@section('content')
<div class="wrapper wrapper-content animated fadeInRight">
    @include('modules.partials.report-print')
    <div class="report-heading"><span>LAPORAN</span><h2>Penjualan</h2><p>Omzet pre-order mengikuti tanggal DP/pelunasan. Material talangan tidak dihitung sebagai omzet.</p></div>
    @include('modules.partials.report-period-filter')
    <table class="report-print-summary">
        <thead><tr><th colspan="2">Ringkasan laporan</th></tr><tr><th>Jenis</th><th>Nilai</th></tr></thead>
        <tbody>
            <tr><td>Transaksi / pembayaran</td><td>{{ number_format($salesCount) }}</td></tr>
            <tr><td>Omzet kotor</td><td>Rp {{ number_format($grossSales, 0, ',', '.') }}</td></tr>
            <tr><td>Diskon</td><td>Rp {{ number_format($salesDiscount, 0, ',', '.') }}</td></tr>
            <tr><td>Penjualan bersih</td><td>Rp {{ number_format($salesTotal, 0, ',', '.') }}</td></tr>
        </tbody>
    </table>
    <div class="row">
        <div class="col-md-3"><div class="report-metric"><small>Transaksi / pembayaran</small><strong>{{ number_format($salesCount) }}</strong></div></div>
        <div class="col-md-3"><div class="report-metric"><small>Omzet kotor</small><strong>Rp {{ number_format($grossSales, 0, ',', '.') }}</strong></div></div>
        <div class="col-md-3"><div class="report-metric"><small>Diskon</small><strong>Rp {{ number_format($salesDiscount, 0, ',', '.') }}</strong></div></div>
        <div class="col-md-3"><div class="report-metric"><small>Penjualan bersih</small><strong>Rp {{ number_format($salesTotal, 0, ',', '.') }}</strong></div></div>
    </div>
    <div class="ibox"><div class="ibox-title"><h5>Omzet Harian</h5></div><div class="ibox-content table-responsive">
        <table class="table table-hover js-datatable"><thead><tr><th>Tanggal</th><th>Transaksi / pembayaran</th><th>Kotor</th><th>Diskon</th><th>Omzet</th></tr></thead><tbody>
        @forelse($dailyRows as $row)<tr><td>{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td><td>{{ $row['transactions'] }}</td><td>Rp {{ number_format($row['gross_sales'],0,',','.') }}</td><td>Rp {{ number_format($row['discount'],0,',','.') }}</td><td>Rp {{ number_format($row['sales'],0,',','.') }}</td></tr>@empty<tr><td colspan="5" class="text-center">Belum ada penjualan pada periode ini.</td></tr>@endforelse
        </tbody></table>
    </div></div>
    <div class="row">
        <div class="col-md-6"><div class="ibox"><div class="ibox-title"><h5>Produk Terlaris</h5></div><div class="ibox-content table-responsive"><table class="table table-hover js-datatable"><thead><tr><th>Produk</th><th>Kategori</th><th>Qty</th><th>Penjualan</th><th>HPP</th></tr></thead><tbody>
        @forelse($productRows as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['category'] }}</td><td>{{ number_format($row['quantity'],3,',','.') }}</td><td>Rp {{ number_format($row['sales'],0,',','.') }}</td><td>Rp {{ number_format($row['cost'],0,',','.') }}</td></tr>@empty<tr><td colspan="5" class="text-center">Belum ada rincian produk.</td></tr>@endforelse
        </tbody></table></div></div></div>
        <div class="col-md-6"><div class="ibox"><div class="ibox-title"><h5>Penjualan per Kategori</h5></div><div class="ibox-content table-responsive"><table class="table table-hover js-datatable"><thead><tr><th>Kategori</th><th>Qty</th><th>Penjualan</th></tr></thead><tbody>
        @forelse($categoryRows as $row)<tr><td>{{ $row['name'] }}</td><td>{{ number_format($row['quantity'],3,',','.') }}</td><td>Rp {{ number_format($row['sales'],0,',','.') }}</td></tr>@empty<tr><td colspan="3" class="text-center">Belum ada data kategori.</td></tr>@endforelse
        </tbody></table></div></div></div>
    </div>
</div>
@endsection
@section('scripts')@parent<style>.report-heading{padding:8px 0 16px}.report-heading>span{color:#07845f;font-size:11px;font-weight:700;letter-spacing:1px}.report-heading h2{margin:5px 0;color:#164e3b;font-weight:700}.report-heading p{color:#71827a}.report-metric{display:flex;flex-direction:column;gap:7px;padding:16px 18px;margin-bottom:18px;border:1px solid #e6eee9;border-radius:10px;background:#fff}.report-metric small{color:#71827a}.report-metric strong{color:#065f46;font-size:19px}</style>@endsection
