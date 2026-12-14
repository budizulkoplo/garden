<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 2mm; }
        * { box-sizing: border-box; }
        body { width:54mm; margin:0; color:#17251f; font-family:DejaVu Sans,sans-serif; font-size:8pt; line-height:1.3; }
        .center { text-align:center; }
        .brand { display:block; max-width:34mm; max-height:18mm; margin:0 auto 5px; }
        h1 { margin:0 0 3px; color:#064e3b; font-size:11pt; line-height:1.2; }
        .wrap { overflow-wrap:anywhere; }
        .rule { border-bottom:1px dashed #68756f; margin:7px 0; }
        .meta-row,.sum-row { display:flex; justify-content:space-between; gap:4px; padding:1px 0; }
        .meta-row strong { flex:0 0 auto; }
        .meta-row span { min-width:0; text-align:right; overflow-wrap:anywhere; }
        .custom-details { margin:6px 0; padding:5px 0; border-bottom:1px dashed #68756f; overflow-wrap:anywhere; }
        table { width:100%; margin:4px 0; border-collapse:collapse; }
        td { padding:4px 0; border-bottom:1px dotted #b9c2bd; vertical-align:top; }
        .item-title { font-weight:bold; overflow-wrap:anywhere; }
        .item-note,.item-code { color:#52615a; white-space:pre-line; overflow-wrap:anywhere; }
        .item-calc { display:flex; justify-content:space-between; gap:4px; }
        .sum-row span:first-child { overflow-wrap:anywhere; }
        .sum-row span:last-child { flex:0 0 auto; text-align:right; }
        .grand { margin-top:3px; padding-top:4px; border-top:1px solid #64736b; color:#064e3b; font-size:10pt; font-weight:bold; }
        .thanks { margin-top:9px; text-align:center; }
    </style>
</head>
<body>
    <div class="center wrap">
        @if ($logoDataUri)<img class="brand" src="{{ $logoDataUri }}" alt="">@endif
        <h1>{{ $sale->companyUnit->name }}</h1>
        @if ($sale->companyUnit->address)<div>{{ $sale->companyUnit->address }}</div>@endif
        @if ($sale->companyUnit->phone)<div>{{ $sale->companyUnit->phone }}</div>@endif
    </div>
    <div class="rule"></div>
    <div class="meta-row"><strong>No. transaksi</strong><span>{{ $sale->invoice_number }}</span></div>
    <div class="meta-row"><strong>Tanggal</strong><span>{{ $sale->sale_date->format('d/m/Y H:i') }}</span></div>
    <div class="meta-row"><strong>Kasir</strong><span>{{ $sale->cashier?->name ?? '-' }}</span></div>
    <div class="meta-row"><strong>Customer</strong><span>{{ $sale->customer?->name ?? $preOrder?->customer_name ?? 'Umum' }}</span></div>
    <div class="meta-row"><strong>Pembayaran</strong><span>{{ strtoupper($sale->payment_method) }}</span></div>
    @if ($preOrder)<div class="meta-row"><strong>Pre-order</strong><span>{{ $preOrder->order_number }}</span></div>@endif
    @if ($preOrder?->order_type === 'custom' && $preOrder->customItems->isEmpty())
        <div class="custom-details"><strong>{{ $preOrder->title }}</strong><br>{{ $preOrder->description }}<br>{{ $preOrder->specifications }}</div>
    @endif
    <table><tbody>
        @foreach ($sale->items as $item)
            <tr><td>
                <div class="item-title">{{ $item->product_name }}</div>
                @if ($item->item_description)<div class="item-note">{{ $item->item_description }}</div>@endif
                <div class="item-code">{{ $item->sku }}</div>
                <div class="item-calc"><span>{{ number_format((float) $item->quantity, 3, ',', '.') }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></div>
            </td></tr>
        @endforeach
    </tbody></table>
    <div class="rule"></div>
    <div class="sum-row"><span>Subtotal</span><span>Rp {{ number_format((float) $sale->subtotal, 0, ',', '.') }}</span></div>
    <div class="sum-row"><span>Diskon{{ $sale->discount_type === 'percent' && $sale->discount_value !== null ? ' (' . rtrim(rtrim(number_format((float) $sale->discount_value, 2, ',', '.'), '0'), ',') . '%)' : '' }}</span><span>- Rp {{ number_format((float) $sale->discount, 0, ',', '.') }}</span></div>
    <div class="sum-row grand"><span>TOTAL NOTA</span><span>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</span></div>
    @if ($preOrder)
        @foreach ($preOrder->payments as $payment)
            <div class="sum-row"><span>{{ $payment->payment_type === 'dp' ? 'DP' : ($payment->payment_type === 'settlement' ? 'Pelunasan' : 'Pembayaran') }} ({{ strtoupper($payment->payment_method) }})</span><span>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span></div>
        @endforeach
        <div class="sum-row"><span>Total dibayar</span><span>Rp {{ number_format((float) $preOrder->amount_paid, 0, ',', '.') }}</span></div>
    @else
        <div class="sum-row"><span>Dibayar</span><span>Rp {{ number_format((float) $sale->amount_received, 0, ',', '.') }}</span></div>
    @endif
    @if ($sale->payment_method === 'cash')<div class="sum-row"><span>Kembalian</span><span>Rp {{ number_format((float) $sale->change_amount, 0, ',', '.') }}</span></div>@endif
    <div class="thanks">Terima kasih telah berbelanja.</div>
</body>
</html>
