@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-content dashboard-hero">
                        <div class="row">
                            <div class="col-sm-8">
                                <span class="dashboard-kicker">Unit aktif</span>
                                <h2>{{ $unit->name }}</h2>
                                <p class="m-b-none">Ringkasan penjualan dan stok untuk unit toko ini.</p>
                            </div>
                            <div class="col-sm-4 text-right">
                                <a href="{{ route('pos.index') }}" class="btn btn-primary btn-lg"><i class="fa fa-shopping-cart"></i> Buka Kasir</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($overduePickupCount || $todayPickupCount || $pickupNotifications->isNotEmpty())
            <div class="row">
                <div class="col-lg-12">
                    <div class="ibox pickup-notification-box">
                        <div class="ibox-title">
                            <h5><i class="fa fa-bell"></i> Pengingat pengambilan pre-order</h5>
                            <div class="ibox-tools"><a href="{{ route('preorders.index') }}">Buka kalender</a></div>
                        </div>
                        <div class="ibox-content">
                            @if ($overduePickupCount)
                                <div class="alert alert-danger">
                                    <strong>{{ $overduePickupCount }} pesanan terlambat diambil.</strong>
                                    Segera hubungi customer.
                                </div>
                            @elseif ($todayPickupCount)
                                <div class="alert alert-warning">
                                    <strong>{{ $todayPickupCount }} pesanan dijadwalkan diambil hari ini.</strong>
                                </div>
                            @endif
                            @forelse ($pickupNotifications as $order)
                                <div class="pickup-notification-row">
                                    <div>
                                        <strong>{{ $order->customer_name }}</strong>
                                        <span class="text-muted">{{ $order->customer_phone ?: 'Tanpa nomor telepon' }}</span>
                                        <small>{{ $order->order_number }} · {{ $order->pickup_at->format('d/m/Y H:i') }}</small>
                                        <small>
                                            @if ($order->order_type === 'custom')
                                                @if ($order->customItems->isNotEmpty())
                                                    @foreach ($order->customItems as $item)
                                                        {{ $item->name }} × {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}@if (! $loop->last), @endif
                                                    @endforeach
                                                @else
                                                    Custom: {{ $order->title }}
                                                @endif
                                            @else
                                            @foreach ($order->items as $item)
                                                {{ $item->product_name }} × {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}@if (! $loop->last), @endif
                                            @endforeach
                                            @endif
                                        </small>
                                        <small>Pembayaran: {{ $order->payment_status === 'dp' ? 'DP' : ($order->payment_status === 'paid' ? 'Lunas' : 'Belum DP') }} · Sisa Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</small>
                                    </div>
                                    <span class="label {{ $order->pickup_at->isPast() ? 'label-danger' : ($order->pickup_at->isToday() ? 'label-warning' : 'label-primary') }}">
                                        {{ $order->pickup_at->isPast() ? 'Terlambat' : ($order->pickup_at->isToday() ? 'Hari ini' : 'Mendatang') }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-muted m-b-none">Tidak ada pengambilan terjadwal dalam tiga hari ke depan.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="ibox"><div class="ibox-content"><h5>Transaksi Hari Ini</h5><h2>{{ number_format($todaySalesCount) }}</h2></div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="ibox"><div class="ibox-content"><h5>Penjualan Hari Ini</h5><h2>Rp {{ number_format((float) $todaySalesTotal, 0, ',', '.') }}</h2></div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="ibox"><div class="ibox-content"><h5>Penjualan Bulan Ini</h5><h2>Rp {{ number_format((float) $monthSalesTotal, 0, ',', '.') }}</h2></div></div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="ibox"><div class="ibox-content"><h5>Stok Menipis</h5><h2 class="{{ $lowStockCount ? 'text-warning' : 'text-success' }}">{{ number_format($lowStockCount) }}</h2></div></div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="ibox">
                    <div class="ibox-title"><h5>Transaksi Terbaru</h5><div class="ibox-tools"><a href="{{ route('reports.index') }}">Lihat laporan</a></div></div>
                    <div class="ibox-content table-responsive">
                        <table class="table table-hover js-datatable">
                            <thead><tr><th>Tanggal</th><th>No. Transaksi</th><th>Kasir</th><th>Pembayaran</th><th>Total</th></tr></thead>
                            <tbody>
                            @forelse ($recentSales as $sale)
                                <tr>
                                    <td>{{ $sale->sale_date->format('d/m/Y H:i') }}</td>
                                    <td><a href="{{ route('pos.receipt', $sale) }}">{{ $sale->invoice_number }}</a></td>
                                    <td>{{ $sale->cashier?->name ?? '-' }}</td>
                                    <td>{{ strtoupper($sale->payment_method) }}</td>
                                    <td>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi pada unit ini.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ibox">
                    <div class="ibox-title"><h5>Ringkasan Master</h5></div>
                    <div class="ibox-content">
                        <div class="unit-summary-row"><span>Produk aktif</span><strong>{{ number_format($productCount) }}</strong></div>
                        <div class="unit-summary-row"><span>Customer aktif</span><strong>{{ number_format($customerCount) }}</strong></div>
                        <a href="{{ route('products.index') }}" class="btn btn-primary btn-block m-t-md">Kelola Produk & Stok</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .dashboard-hero { padding:28px; border-radius:12px; color:#fff; background:linear-gradient(135deg,#064e3b,#059669); }
        .dashboard-hero h2 { margin:8px 0; color:#fff; }
        .dashboard-hero p, .dashboard-kicker { color:rgba(255,255,255,.82); }
        .dashboard-kicker { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .unit-summary-row { display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid #edf2ef; }
        .unit-summary-row:last-of-type { border-bottom:0; }
        .pickup-notification-row { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:12px 0; border-bottom:1px solid #edf2ef; }
        .pickup-notification-row:last-child { border-bottom:0; }
        .pickup-notification-row small { display:block; margin-top:4px; }
    </style>
@endsection
