@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="report-heading">
            <span>LAPORAN</span>
            <h2>Penjualan</h2>
            <p>Ringkasan transaksi dan penjualan pada unit aktif.</p>
        </div>
        <div class="row">
            <div class="col-md-4"><div class="report-metric"><small>Total transaksi lunas</small><strong>{{ number_format($salesCount) }}</strong></div></div>
            <div class="col-md-4"><div class="report-metric"><small>Total penjualan</small><strong>Rp {{ number_format((float) $salesTotal, 0, ',', '.') }}</strong></div></div>
            <div class="col-md-4"><div class="report-metric"><small>Produk aktif</small><strong>{{ number_format($productCount) }}</strong></div></div>
        </div>
        <div class="ibox">
            <div class="ibox-title"><h5>Penjualan Terbaru</h5></div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Tanggal</th><th>Invoice</th><th>Customer</th><th>Kasir</th><th>Pembayaran</th><th>Total</th></tr></thead>
                    <tbody>
                    @forelse ($recentSales as $sale)
                        <tr>
                            <td>{{ $sale->sale_date->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('pos.receipt', $sale) }}">{{ $sale->invoice_number }}</a></td>
                            <td>{{ $sale->customer?->name ?? '-' }}</td>
                            <td>{{ $sale->cashier?->name ?? '-' }}</td>
                            <td>{{ strtoupper($sale->payment_method) }}</td>
                            <td>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada transaksi penjualan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .report-heading { padding:8px 0 16px; }
        .report-heading > span { color:#07845f; font-size:11px; font-weight:700; letter-spacing:1px; }
        .report-heading h2 { margin:5px 0; color:#164e3b; font-weight:700; }
        .report-heading p { color:#71827a; }
        .report-metric { display:flex; flex-direction:column; gap:7px; padding:16px 18px; margin-bottom:18px; border:1px solid #e6eee9; border-radius:10px; background:#fff; }
        .report-metric small { color:#71827a; }
        .report-metric strong { color:#065f46; font-size:22px; }
    </style>
@endsection
