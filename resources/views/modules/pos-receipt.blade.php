<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $sale->invoice_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin:0; padding:18px 10px; background:#f3f6f4; color:#17251f; font-family:Arial,Helvetica,sans-serif; }
        .receipt { width:58mm; max-width:100%; margin:0 auto; padding:4mm 3mm; background:#fff; font-size:9px; line-height:1.35; }
        .receipt-head { padding-bottom:8px; border-bottom:1px dashed #68756f; text-align:center; }
        .receipt-head img { display:block; max-width:34mm; max-height:18mm; margin:0 auto 5px; object-fit:contain; }
        .receipt-head h1 { margin:0 0 3px; font-size:13px; line-height:1.2; }
        .receipt-head div { overflow-wrap:anywhere; }
        .receipt-meta { padding:7px 0; border-bottom:1px dashed #68756f; }
        .meta-row,.receipt-total-row { display:flex; justify-content:space-between; gap:5px; padding:1px 0; }
        .meta-row strong { flex:0 0 auto; }
        .meta-row span { min-width:0; text-align:right; overflow-wrap:anywhere; }
        .custom-details { padding:6px 0; border-bottom:1px dashed #68756f; overflow-wrap:anywhere; }
        .items { width:100%; margin:5px 0; border-collapse:collapse; }
        .items tr { border-bottom:1px dotted #b9c2bd; }
        .items td { padding:4px 0; vertical-align:top; }
        .item-title { font-weight:700; overflow-wrap:anywhere; }
        .item-note,.item-code { color:#52615a; white-space:pre-line; overflow-wrap:anywhere; }
        .item-calc { display:flex; justify-content:space-between; gap:4px; color:#37463f; }
        .receipt-total { padding-top:6px; border-top:1px dashed #68756f; }
        .receipt-total-row span:first-child { overflow-wrap:anywhere; }
        .receipt-total-row span:last-child { flex:0 0 auto; text-align:right; }
        .grand { margin-top:3px; padding-top:4px; border-top:1px solid #64736b; font-size:12px; font-weight:700; }
        .thanks { margin:10px 0 0; text-align:center; }
        .no-print { width:min(760px,100%); margin:14px auto; text-align:center; }
        .no-print .btn { margin:3px; }
        .notification-alert { margin:0 0 10px; padding:10px 12px; border-radius:8px; font-size:13px; line-height:1.45; text-align:left; }
        .notification-alert-error { border:1px solid #f0c7ca; background:#fff1f2; color:#963941; }
        .notification-alert-success { border:1px solid #bfe7ce; background:#edf9f1; color:#286341; }
        @page { size:58mm auto; margin:0; }
        @media print {
            html,body { width:58mm; margin:0; padding:0; background:#fff; }
            .receipt { width:58mm; max-width:none; margin:0; padding:3mm; }
            .no-print { display:none !important; }
        }
    </style>
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet" media="screen">
</head>
<body>
    <main class="receipt">
        <header class="receipt-head">
            @if ($sale->companyUnit->logo_url)
                <img src="{{ $sale->companyUnit->logo_url }}" alt="{{ $sale->companyUnit->name }} logo">
            @endif
            <h1>{{ $sale->companyUnit->name }}</h1>
            @if ($sale->companyUnit->address)<div>{{ $sale->companyUnit->address }}</div>@endif
            @if ($sale->companyUnit->phone)<div>{{ $sale->companyUnit->phone }}</div>@endif
        </header>
        <section class="receipt-meta">
            <div class="meta-row"><strong>No. transaksi</strong><span>{{ $sale->invoice_number }}</span></div>
            <div class="meta-row"><strong>Tanggal</strong><span>{{ $sale->sale_date->format('d/m/Y H:i') }}</span></div>
            <div class="meta-row"><strong>Kasir</strong><span>{{ $sale->cashier?->name ?? '-' }}</span></div>
            <div class="meta-row"><strong>Customer</strong><span>{{ $sale->customer?->name ?? $preOrder?->customer_name ?? 'Umum' }}</span></div>
            <div class="meta-row"><strong>Pembayaran</strong><span>{{ strtoupper($sale->payment_method) }}</span></div>
            @if ($preOrder)<div class="meta-row"><strong>Pre-order</strong><span>{{ $preOrder->order_number }}</span></div>@endif
        </section>
        @if ($preOrder?->order_type === 'custom' && $preOrder->customItems->isEmpty())
            <section class="custom-details">
                <strong>{{ $preOrder->title }}</strong><br>{{ $preOrder->description }}<br>{{ $preOrder->specifications }}
            </section>
        @endif
        <table class="items">
            <tbody>
            @foreach ($sale->items as $item)
                <tr><td>
                    <div class="item-title">{{ $item->product_name }}</div>
                    @if ($item->item_description)<div class="item-note">{{ $item->item_description }}</div>@endif
                    <div class="item-code">{{ $item->sku }}</div>
                    <div class="item-calc"><span>{{ number_format((float) $item->quantity, 3, ',', '.') }} x Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span><strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong></div>
                </td></tr>
            @endforeach
            </tbody>
        </table>
        <section class="receipt-total">
            <div class="receipt-total-row"><span>Subtotal</span><span>Rp {{ number_format((float) $sale->subtotal, 0, ',', '.') }}</span></div>
            <div class="receipt-total-row"><span>Diskon{{ $sale->discount_type === 'percent' && $sale->discount_value !== null ? ' (' . rtrim(rtrim(number_format((float) $sale->discount_value, 2, ',', '.'), '0'), ',') . '%)' : '' }}</span><span>- Rp {{ number_format((float) $sale->discount, 0, ',', '.') }}</span></div>
            <div class="receipt-total-row grand"><span>TOTAL NOTA</span><span>Rp {{ number_format((float) $sale->total, 0, ',', '.') }}</span></div>
            @if ($preOrder)
                @foreach ($preOrder->payments as $payment)
                    <div class="receipt-total-row"><span>{{ $payment->payment_type === 'dp' ? 'DP' : ($payment->payment_type === 'settlement' ? 'Pelunasan' : 'Pembayaran') }} ({{ strtoupper($payment->payment_method) }})</span><span>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span></div>
                @endforeach
                <div class="receipt-total-row"><span>Total dibayar</span><span>Rp {{ number_format((float) $preOrder->amount_paid, 0, ',', '.') }}</span></div>
            @else
                <div class="receipt-total-row"><span>Dibayar</span><span>Rp {{ number_format((float) $sale->amount_received, 0, ',', '.') }}</span></div>
            @endif
            @if ($sale->payment_method === 'cash')<div class="receipt-total-row"><span>Kembalian</span><span>Rp {{ number_format((float) $sale->change_amount, 0, ',', '.') }}</span></div>@endif
        </section>
        <p class="thanks">Terima kasih telah berbelanja.</p>
    </main>
    <div class="no-print">
        @if (session('error'))
            <div class="notification-alert notification-alert-error" role="alert">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="notification-alert notification-alert-success" role="status">{{ session('success') }}</div>
        @endif
        <button class="btn btn-primary" onclick="window.print()">Cetak nota 58 mm</button>
        <a class="btn btn-success" href="{{ route('pos.receipt.pdf', $sale) }}">Download PDF 58 mm</a>
        <button class="btn btn-default" id="shareReceiptPdf" type="button" data-pdf-url="{{ route('pos.receipt.pdf', $sale) }}" data-file-name="nota-{{ $sale->invoice_number }}.pdf" data-invoice="{{ $sale->invoice_number }}">Bagikan PDF via WhatsApp</button>
        <a href="{{ route('pos.index') }}" class="btn btn-default">Kembali ke POS</a>
    </div>
    <script>
        document.getElementById('shareReceiptPdf')?.addEventListener('click', async function () {
            const button = this;
            const message = `Nota PDF transaksi ${button.dataset.invoice}.`;
            button.disabled = true;
            try {
                const response = await fetch(button.dataset.pdfUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('PDF tidak dapat diunduh.');
                const file = new File([await response.blob()], button.dataset.fileName, { type: 'application/pdf' });
                if (navigator.canShare?.({ files: [file] }) && navigator.share) {
                    await navigator.share({ files: [file], title: message, text: message });
                    return;
                }
                const downloadUrl = URL.createObjectURL(file);
                const downloadLink = document.createElement('a');
                downloadLink.href = downloadUrl;
                downloadLink.download = button.dataset.fileName;
                downloadLink.click();
                URL.revokeObjectURL(downloadUrl);
                window.open(`https://wa.me/?text=${encodeURIComponent(message + ' Silakan lampirkan PDF nota yang sudah diunduh.')}`, '_blank', 'noopener');
            } catch (error) {
                if (error.name !== 'AbortError') window.alert(error.message || 'Gagal membagikan nota.');
            } finally {
                button.disabled = false;
            }
        });
    </script>
</body>
</html>
