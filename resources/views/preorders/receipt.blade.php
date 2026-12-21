@php
    $statusLabels = [
        'reserved' => 'Dipesan',
        'confirmed' => 'Dikonfirmasi',
        'ready' => 'Siap diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
    $paymentStatusLabels = [
        'unpaid' => 'Belum dibayar',
        'dp' => 'Sudah DP',
        'paid' => 'Lunas',
    ];
    $paymentTypeLabels = [
        'dp' => 'Uang muka',
        'settlement' => 'Pelunasan',
        'cash' => 'Pembayaran',
    ];
    $paymentMethodLabels = [
        'cash' => 'Tunai',
        'transfer' => 'Transfer',
        'card' => 'Kartu',
        'qris' => 'QRIS',
        'ewallet' => 'E-wallet',
    ];
    $discountLabel = $order->discount_type === 'percent' && $order->discount_value !== null
        ? 'Diskon (' . rtrim(rtrim(number_format((float) $order->discount_value, 2, ',', '.'), '0'), ',') . '%)'
        : 'Diskon';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#087f5b">
    <title>Bukti Pre-order {{ $order->order_number }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:18px 10px;background:#f3f6f4;color:#17251f;font-family:Arial,Helvetica,sans-serif}
        .receipt{width:58mm;max-width:100%;margin:0 auto;padding:4mm 3mm;background:#fff;font-size:9px;line-height:1.4}
        .receipt-head{padding-bottom:8px;border-bottom:1px dashed #68756f;text-align:center}
        .receipt-head img{display:block;max-width:34mm;max-height:18mm;margin:0 auto 5px;object-fit:contain}
        .receipt-head h1{margin:0 0 3px;font-size:13px;line-height:1.2}
        .receipt-head p{margin:3px 0 0;color:#53625b}
        .receipt-type{display:block;margin-top:7px;font-size:11px;font-weight:800;letter-spacing:.5px}
        .receipt-meta{padding:7px 0;border-bottom:1px dashed #68756f}
        .meta-row,.receipt-total-row{display:flex;justify-content:space-between;gap:5px;padding:2px 0}
        .meta-row strong{flex:0 0 auto}
        .meta-row span{min-width:0;text-align:right;overflow-wrap:anywhere}
        .receipt-status{margin:7px 0;padding:5px;border-radius:5px;background:#eaf7f0;color:#075d46;text-align:center;font-weight:700}
        .receipt-status.is-cancelled{background:#fff0f1;color:#a23c45}
        .section-title{margin:8px 0 4px;font-size:9px;font-weight:800}
        .item{padding:5px 0;border-bottom:1px dotted #b9c2bd;overflow-wrap:anywhere}
        .item-name{font-weight:700}
        .reference-photo{display:block;width:100%;max-height:300px;object-fit:contain}
        .item-note{margin-top:2px;color:#52615a;white-space:pre-line}
        .item-calc{display:flex;justify-content:space-between;gap:4px;margin-top:3px;color:#37463f}
        .receipt-total{padding-top:6px;border-bottom:1px dashed #68756f}
        .receipt-total-row span:first-child{overflow-wrap:anywhere}
        .receipt-total-row span:last-child{flex:0 0 auto;text-align:right}
        .grand{margin-top:3px;padding-top:4px;border-top:1px solid #64736b;font-size:12px;font-weight:700}
        .payment-row{padding:5px 0;border-bottom:1px dotted #b9c2bd}
        .payment-row strong,.payment-row small{display:block}
        .payment-row small{margin-top:2px;color:#52615a}
        .receipt-notice{margin-top:8px;padding:7px;border:1px solid #dce9e2;border-radius:6px;background:#f4faf6;color:#385748}
        .receipt-notice.is-warning{border-color:#f0dfab;background:#fff9e8;color:#705719}
        .thanks{margin:10px 0 0;text-align:center}
        .no-print{width:min(760px,100%);margin:14px auto;text-align:center}
        .no-print .button{display:inline-block;margin:3px;padding:10px 13px;border:0;border-radius:6px;background:#087f5b;color:#fff;text-decoration:none;font-size:13px;cursor:pointer}
        .no-print .button-secondary{background:#eef3f0;color:#294238}
        .notice{max-width:760px;margin:0 auto 10px;padding:10px 12px;border:1px solid;border-radius:8px;font-size:13px;line-height:1.45}
        .notice-error{border-color:#f0c7ca;background:#fff1f2;color:#963941}
        .notice-success{border-color:#bfe7ce;background:#edf9f1;color:#286341}
        @page{size:58mm auto;margin:0}
        @media print{
            html,body{width:58mm;margin:0;padding:0;background:#fff}
            .receipt{width:58mm;max-width:none;margin:0;padding:3mm}
            .no-print{display:none!important}
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="receipt-head">
            @if ($order->companyUnit->logo_url)
                <img src="{{ $order->companyUnit->logo_url }}" alt="{{ $order->companyUnit->name }} logo">
            @endif
            <h1>{{ $order->companyUnit->name }}</h1>
            @if ($order->companyUnit->address)<p>{{ $order->companyUnit->address }}</p>@endif
            @if ($order->companyUnit->phone)<p>{{ $order->companyUnit->phone }}</p>@endif
            <span class="receipt-type">BUKTI PRE-ORDER</span>
        </header>

        <section class="receipt-meta">
            <div class="meta-row"><strong>No. pre-order</strong><span>{{ $order->order_number }}</span></div>
            <div class="meta-row"><strong>Dibuat</strong><span>{{ $order->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</span></div>
            <div class="meta-row"><strong>Pengambilan</strong><span>{{ $order->pickup_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</span></div>
            <div class="meta-row"><strong>Customer</strong><span>{{ $order->customer_name }}</span></div>
            <div class="meta-row"><strong>Telepon</strong><span>{{ $order->customer_phone ?: '-' }}</span></div>
        </section>

        <div class="receipt-status {{ $order->status === 'cancelled' ? 'is-cancelled' : '' }}">
            {{ $statusLabels[$order->status] ?? ucfirst($order->status) }} · {{ $paymentStatusLabels[$order->payment_status] ?? ucfirst($order->payment_status) }}
        </div>

        <section>
            <h2 class="section-title">Rincian pesanan</h2>
            @if ($order->items->isEmpty() && $order->customItems->isEmpty() && $order->order_type === 'custom')
                <div class="item">
                    <div class="item-name">{{ $order->title }}</div>
                    @if ($order->description)<div class="item-note">{{ $order->description }}</div>@endif
                    @if ($order->specifications)<div class="item-note">Spesifikasi: {{ $order->specifications }}</div>@endif
                    <div class="item-calc"><span>Estimasi pesanan</span><strong>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</strong></div>
                </div>
            @else
                @foreach ($order->items as $item)
                    <div class="item">
                        <div class="item-name">{{ $item->product_name }}</div>
                        <div class="item-calc">
                            <span>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span>
                            <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                @endforeach
                @foreach ($order->customItems as $item)
                    <div class="item">
                        <div class="item-name">{{ $item->name }}</div>
                        @if ($item->description)<div class="item-note">{{ $item->description }}</div>@endif
                        @if ($item->specifications)<div class="item-note">Spesifikasi: {{ $item->specifications }}</div>@endif
                        <div class="item-calc">
                            <span>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span>
                            <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                @endforeach
            @endif
        </section>

        @if ($order->reference_photo_path)
            <section>
                <h2 class="section-title">Foto contoh produk</h2>
                <img class="reference-photo" src="{{ asset('storage/'.$order->reference_photo_path) }}" alt="Foto contoh produk pre-order">
            </section>
        @endif

        <section class="receipt-total">
            <div class="receipt-total-row"><span>Subtotal</span><span>Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</span></div>
            <div class="receipt-total-row"><span>{{ $discountLabel }}</span><span>- Rp {{ number_format((float) $order->discount, 0, ',', '.') }}</span></div>
            <div class="receipt-total-row grand"><span>TOTAL NOTA</span><span>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</span></div>
            <div class="receipt-total-row"><span>Total dibayar</span><span>Rp {{ number_format((float) $order->amount_paid, 0, ',', '.') }}</span></div>
            <div class="receipt-total-row"><strong>Sisa pembayaran</strong><strong>Rp {{ number_format((float) $order->balance_due, 0, ',', '.') }}</strong></div>
        </section>

        @if ($order->payments->isNotEmpty())
            <section>
                <h2 class="section-title">Riwayat pembayaran</h2>
                @foreach ($order->payments as $payment)
                    <div class="payment-row">
                        <strong>{{ $paymentTypeLabels[$payment->payment_type] ?? 'Pembayaran' }} · Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong>
                        <small>{{ $paymentMethodLabels[$payment->payment_method] ?? strtoupper($payment->payment_method) }} · {{ $payment->paid_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</small>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($order->status === 'cancelled')
            <div class="receipt-notice">Pre-order ini telah dibatalkan.</div>
        @elseif ((float) $order->balance_due > 0)
            <div class="receipt-notice is-warning">Tunjukkan bukti ini saat pengambilan. Sisa pembayaran dilunasi saat pesanan diambil.</div>
        @else
            <div class="receipt-notice">Pembayaran pesanan telah lunas.</div>
        @endif

        @if ($order->notes)<div class="receipt-notice"><strong>Catatan:</strong> {{ $order->notes }}</div>@endif
        <p class="thanks">Terima kasih telah memesan.</p>
    </main>

    <div class="no-print">
        @if (session('error'))
            <div class="notice notice-error" role="alert">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="notice notice-success" role="status">{{ session('success') }}</div>
        @endif
        <button class="button" type="button" onclick="window.print()">Cetak / Cetak ulang nota order</button>
        @if (in_array($order->status, ['reserved', 'confirmed', 'ready'], true))
            <a class="button button-secondary" href="{{ route('preorders.edit', $order) }}">Ubah order</a>
        @endif
        @if ($order->sale)
            <a class="button button-secondary" href="{{ route('pos.receipt', $order->sale) }}">Nota pelunasan</a>
        @endif
        <a class="button button-secondary" href="{{ route('preorders.index', ['month' => $order->pickup_at->month, 'year' => $order->pickup_at->year]) }}">Kembali ke pre-order</a>
    </div>
</body>
</html>
