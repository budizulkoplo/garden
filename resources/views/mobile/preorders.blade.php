@extends('mobile.layout')

@section('title', 'Pre-order | Garden Mobile')

@section('content')
    <header class="mobile-page-heading">
        <h1>Data pre-order</h1>
        <p>Daftar pre-order pada unit {{ $employee->user?->companyUnit?->name ?? 'toko' }}.</p>
    </header>

    @forelse ($orders as $order)
        @php
            $statusLabels = ['reserved' => 'Dipesan', 'confirmed' => 'Dikonfirmasi', 'ready' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
            $paymentLabels = ['unpaid' => 'Belum DP', 'dp' => 'DP', 'paid' => 'Lunas'];
        @endphp
        <article class="mobile-card">
            <div class="mobile-card-heading">
                <div class="mobile-row-copy">
                    <h2>{{ $order->order_number }}</h2>
                    <small>{{ $order->customer_name }}</small>
                </div>
                <span class="mobile-pill">{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</span>
            </div>
            <div class="mobile-meta">
                <div><small>Pengambilan</small><strong>{{ $order->pickup_at->format('d/m/Y H:i') }}</strong></div>
                <div><small>Pembayaran</small><strong>{{ $paymentLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}</strong></div>
            </div>
            <ul class="mobile-item-list">
                @if ($order->order_type === 'custom')
                    @forelse ($order->customItems as $item)
                        <li><span>{{ $item->name }} × {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</span><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></li>
                    @empty
                        <li><span>{{ $order->title }}</span><strong>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</strong></li>
                    @endforelse
                @else
                    @foreach ($order->items as $item)
                        <li><span>{{ $item->product_name }} × {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</span><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></li>
                    @endforeach
                @endif
            </ul>
            <div class="mobile-row">
                <div class="mobile-row-copy"><strong>Total Rp {{ number_format((float) $order->total, 0, ',', '.') }}</strong><small>Sudah dibayar Rp {{ number_format((float) $order->amount_paid, 0, ',', '.') }}</small></div>
                <span class="mobile-pill {{ $order->balance_due > 0 ? 'is-pending' : 'is-paid' }}">Sisa Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</span>
            </div>
        </article>
    @empty
        <section class="mobile-card"><div class="mobile-empty">Belum ada data pre-order pada unit ini.</div></section>
    @endforelse

    @if ($orders->hasPages())
        <div class="mobile-pagination">{{ $orders->links() }}</div>
    @endif
@endsection
