<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak rekapan</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:18px 10px;background:#f3f6f4;color:#17251f;font-family:Arial,Helvetica,sans-serif}
        .receipt{width:58mm;max-width:100%;margin:0 auto;padding:4mm 3mm;background:#fff;font-size:9px;line-height:1.35}
        .receipt-head{padding-bottom:8px;border-bottom:1px dashed #68756f;text-align:center}
        .receipt-head h1{margin:0 0 4px;font-size:13px;line-height:1.2}
        .receipt-method{padding:6px 0;border-bottom:1px dashed #68756f;break-inside:avoid}
        .receipt-method>strong{display:block;margin-bottom:3px;font-size:10px;text-transform:uppercase}
        .receipt-row,.receipt-grand-total{display:flex;justify-content:space-between;gap:4px;padding:1px 0}
        .receipt-row span:first-child{min-width:0}
        .receipt-row span:last-child{flex:0 0 auto;text-align:right;white-space:nowrap}
        .receipt-method-total{margin-top:2px;padding-top:3px;border-top:1px dotted #87918c;font-weight:700}
        .receipt-grand-total{padding-top:7px;font-size:10px;font-weight:700}
        .receipt-grand-total span:last-child{white-space:nowrap}
        .receipt-section{padding:7px 0;border-bottom:1px dashed #68756f;break-inside:avoid}
        .receipt-section h2{margin:0 0 4px;font-size:10px;text-transform:uppercase}
        .receipt-section table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:8px}
        .receipt-section th,.receipt-section td{padding:3px 1px;border-bottom:1px dotted #b1bab5;vertical-align:top}
        .receipt-section th:last-child,.receipt-section td:last-child{width:30%;text-align:right;white-space:nowrap}
        .receipt-section tfoot td{font-weight:700;border-top:1px solid #68756f;border-bottom:0}
        .receipt-detail{overflow-wrap:anywhere}
        .no-print{width:min(760px,100%);margin:14px auto;text-align:center}
        .no-print button,.no-print a{display:inline-block;margin:3px;padding:10px 13px;border:0;border-radius:6px;background:#087f5b;color:#fff;text-decoration:none;font-size:13px;cursor:pointer}
        .no-print a{background:#eef3f0;color:#294238}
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
            <h1>{{ $companyUnit?->name ?? config('app.name', 'Garden System') }}</h1>
            <div>Rekapan Pembayaran</div>
            <div>{{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</div>
        </header>
        @foreach ($paymentMethodRows as $row)
            <section class="receipt-method">
                <strong>{{ $row['label'] }}</strong>
                <div class="receipt-row"><span>POS · {{ number_format($row['pos_count']) }} transaksi</span><span>Rp {{ number_format($row['pos_total'], 0, ',', '.') }}</span></div>
                <div class="receipt-row"><span>PO · {{ number_format($row['preorder_count']) }} pembayaran</span><span>Rp {{ number_format($row['preorder_total'], 0, ',', '.') }}</span></div>
                <div class="receipt-row receipt-method-total"><span>Jumlah · {{ number_format($row['total_count']) }} transaksi</span><span>Rp {{ number_format($row['total'], 0, ',', '.') }}</span></div>
            </section>
        @endforeach
        <footer class="receipt-grand-total">
            <span>Total seluruh metode</span>
            <span>Rp {{ number_format($paymentMethodRows->sum('total'), 0, ',', '.') }}</span>
        </footer>
        <section class="receipt-section">
            <h2>Rincian pendapatan</h2>
            <table>
                <thead><tr><th>Transaksi</th><th>Jumlah</th></tr></thead>
                <tbody>
                    @forelse ($transactions->where('recognized_revenue', '>', 0) as $transaction)
                        <tr>
                            <td class="receipt-detail">
                                {{ $transaction['type'] }} · {{ $transaction['reference'] }}<br>
                                {{ $transaction['description'] }}
                            </td>
                            <td>Rp {{ number_format($transaction['recognized_revenue'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2">Tidak ada pendapatan diakui.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><td>Total pendapatan</td><td>Rp {{ number_format($recognizedSalesTotal, 0, ',', '.') }}</td></tr></tfoot>
            </table>
        </section>
        <section class="receipt-section">
            <h2>Rincian pengeluaran dan belanja</h2>
            <table>
                <thead><tr><th>Transaksi</th><th>Jumlah</th></tr></thead>
                <tbody>
                    @forelse ($transactions->whereIn('type', ['Belanja stok', 'Pengeluaran operasional']) as $transaction)
                        <tr>
                            <td class="receipt-detail">
                                {{ $transaction['type'] }} · {{ $transaction['reference'] }}<br>
                                {{ $transaction['description'] }}
                            </td>
                            <td>Rp {{ number_format($transaction['amount'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2">Tidak ada pengeluaran atau belanja.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr><td>Total belanja stok</td><td>Rp {{ number_format($purchasesTotal, 0, ',', '.') }}</td></tr>
                    <tr><td>Total operasional</td><td>Rp {{ number_format($operationalExpensesTotal, 0, ',', '.') }}</td></tr>
                    <tr><td>Total pengeluaran</td><td>Rp {{ number_format($purchasesTotal + $operationalExpensesTotal, 0, ',', '.') }}</td></tr>
                </tfoot>
            </table>
        </section>
        <footer class="receipt-grand-total">
            <span>Sisa pendapatan bersih</span>
            <span>Rp {{ number_format($dailyNetTotal, 0, ',', '.') }}</span>
        </footer>
    </main>
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak rekapan</button>
        <a href="{{ route('reports.daily', ['date' => $date]) }}">Kembali ke laporan</a>
    </div>
</body>
</html>
