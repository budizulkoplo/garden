@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        @include('modules.partials.report-print')
        <div class="report-heading">
            <span>LAPORAN</span>
            <h2>Pembelian Stok</h2>
            <p>Riwayat dan nilai belanja bahan baku pada unit aktif.</p>
        </div>
        <table class="report-print-summary">
            <thead><tr><th colspan="2">Ringkasan laporan</th></tr><tr><th>Jenis</th><th>Nilai</th></tr></thead>
            <tbody>
                <tr><td>Jumlah transaksi pembelian</td><td>{{ number_format($purchaseCount) }}</td></tr>
                <tr><td>Total nilai pembelian</td><td>Rp {{ number_format((float) $purchaseTotal, 0, ',', '.') }}</td></tr>
            </tbody>
        </table>
        <div class="row">
            <div class="col-md-6"><div class="report-metric"><small>Jumlah transaksi pembelian</small><strong>{{ number_format($purchaseCount) }}</strong></div></div>
            <div class="col-md-6"><div class="report-metric"><small>Total nilai pembelian</small><strong>Rp {{ number_format((float) $purchaseTotal, 0, ',', '.') }}</strong></div></div>
        </div>
        <div class="ibox">
            <div class="ibox-title"><h5>Riwayat Pembelian</h5><small class="text-muted">100 transaksi terakhir</small></div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Tanggal</th><th>Nomor</th><th>Supplier</th><th>Rincian item</th><th>Total</th></tr></thead>
                    <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>{{ $purchase->purchase_date->format('d-m-Y') }}</td>
                            <td><strong>{{ $purchase->invoice_number }}</strong></td>
                            <td>{{ $purchase->supplier_name ?: '-' }}</td>
                            <td>
                                @foreach ($purchase->items as $item)
                                    <span class="purchase-report-item">{{ $item->ingredient_name }} · {{ format_qty($item->qty) }} {{ $item->unit }}</span>
                                @endforeach
                            </td>
                            <td>Rp {{ number_format($purchase->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi pembelian.</td></tr>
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
        .report-heading p,.ibox-title > small { color:#71827a; }
        .report-metric { display:flex; flex-direction:column; gap:7px; padding:16px 18px; margin-bottom:18px; border:1px solid #e6eee9; border-radius:10px; background:#fff; }
        .report-metric small { color:#71827a; }
        .report-metric strong { color:#065f46; font-size:22px; }
        .purchase-report-item { display:block; white-space:nowrap; }
    </style>
@endsection
