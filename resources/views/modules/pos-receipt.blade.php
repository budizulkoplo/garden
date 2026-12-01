<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $sale->invoice_number }}</title>
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        body { max-width: 760px; margin: 30px auto; padding: 20px; color: #263a33; }
        .receipt-head { text-align:center; padding-bottom:18px; border-bottom:1px dashed #9ab9ac; }
        .receipt-head h2 { margin:0 0 6px; color:#064e3b; }
        .receipt-meta { padding:16px 0; border-bottom:1px dashed #9ab9ac; }
        .receipt-total { border-top:1px dashed #9ab9ac; padding-top:12px; }
        .receipt-total .grand { color:#047857; font-size:20px; font-weight:700; }
        @media print { .no-print { display:none; } body { margin:0 auto; } }
    </style>
</head>
<body>
    <div class="receipt-head">
        @if ($sale->companyUnit->logo_url)
            <img src="{{ $sale->companyUnit->logo_url }}" alt="{{ $sale->companyUnit->name }} logo" style="max-width:120px;max-height:100px;object-fit:contain;margin-bottom:12px">
        @endif
        <h2>{{ $sale->companyUnit->name }}</h2>
        <div>{{ $sale->companyUnit->address }}</div>
        <div>{{ $sale->companyUnit->phone }}</div>
    </div>
    <div class="receipt-meta">
        <div><strong>No. transaksi:</strong> {{ $sale->invoice_number }}</div>
        <div><strong>Tanggal:</strong> {{ $sale->sale_date->format('d/m/Y H:i') }}</div>
        <div><strong>Kasir:</strong> {{ $sale->cashier?->name ?? '-' }}</div>
        <div><strong>Customer:</strong> {{ $sale->customer?->name ?? 'Umum' }}</div>
        <div><strong>Metode pembayaran:</strong> {{ strtoupper($sale->payment_method) }}</div>
        @if ($preOrder)
            <div><strong>No. pre-order:</strong> {{ $preOrder->order_number }}</div>
        @endif
    </div>
    @if ($preOrder?->order_type === 'custom')
        <div class="receipt-meta">
            <div><strong>Order custom:</strong> {{ $preOrder->title }}</div>
            <div><strong>Deskripsi:</strong> {{ $preOrder->description }}</div>
            <div><strong>Spesifikasi:</strong> {{ $preOrder->specifications }}</div>
        </div>
    @endif
    <table class="table">
        <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($sale->items as $item)
            <tr>
                <td>
                    {{ $item->product_name }}<br>
                    @if ($item->item_description)<small style="white-space:pre-line">{{ $item->item_description }}</small><br>@endif
                    <small>{{ $item->item_type === 'ingredient' ? 'Bahan baku' : ($item->item_type === 'custom' ? 'Order custom' : 'Produk') }} · {{ $item->sku }}</small>
                </td>
                <td class="text-right">{{ number_format((float) $item->quantity, 3, ',', '.') }}</td>
                <td class="text-right">{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="receipt-total">
        <div class="text-right">Subtotal: Rp {{ number_format((float) $sale->subtotal, 0, ',', '.') }}</div>
        <div class="text-right">Diskon: Rp {{ number_format((float) $sale->discount, 0, ',', '.') }}</div>
        <div class="text-right grand">Total: Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</div>
        @if ($preOrder)
            @foreach ($preOrder->payments as $payment)
                <div class="text-right">
                    {{ $payment->payment_type === 'dp' ? 'DP' : ($payment->payment_type === 'settlement' ? 'Pelunasan' : 'Pembayaran') }}
                    ({{ strtoupper($payment->payment_method) }}): Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                </div>
            @endforeach
            <div class="text-right">Total dibayar: Rp {{ number_format((float) $preOrder->amount_paid, 0, ',', '.') }}</div>
        @else
            <div class="text-right">Dibayar: Rp {{ number_format((float) $sale->amount_received, 0, ',', '.') }}</div>
        @endif
        @if ($sale->payment_method === 'cash')
            <div class="text-right">Kembalian: Rp {{ number_format((float) $sale->change_amount, 0, ',', '.') }}</div>
        @endif
    </div>
    <p class="text-center" style="margin-top:24px">Terima kasih telah berbelanja.</p>
    <div class="text-center no-print">
        <button class="btn btn-primary" onclick="window.print()">Cetak nota</button>
        <a href="{{ route('pos.index') }}" class="btn btn-default">Kembali ke POS</a>
    </div>
</body>
</html>
