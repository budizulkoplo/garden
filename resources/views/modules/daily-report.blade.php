@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        @include('modules.partials.report-print')
        <div class="daily-report-print-actions">
            <button type="button" class="btn btn-default" onclick="window.print()"><i class="fa fa-print"></i> Cetak laporan</button>
            <a class="btn btn-primary" href="{{ route('reports.daily', ['date' => $date, 'print' => 'recap']) }}" target="_blank" rel="noopener"><i class="fa fa-print"></i> Cetak rekapan</a>
        </div>
        <div class="report-heading">
            <span>LAPORAN</span>
            <h2>Laporan Harian</h2>
            <p>Ringkasan seluruh transaksi pada tanggal yang dipilih. DP dan pelunasan PO mengikuti tanggal pembayaran, belanja stok mengikuti tanggal faktur, dan pembayaran supplier mengikuti tanggal pembayaran.</p>
        </div>

        <table class="report-print-summary">
            <thead><tr><th colspan="2">Ringkasan laporan</th></tr><tr><th>Jenis</th><th>Nominal</th></tr></thead>
            <tbody>
                @foreach ([
                    ['Total omzet diakui', $recognizedSalesTotal],
                    ['Penjualan POS', $posSalesTotal],
                    ['Omzet PO diakui', $preOrderSalesTotal],
                    ['DP PO diterima', $preOrderDpTotal],
                    ['Pelunasan PO diterima', $preOrderSettlementTotal],
                    ['Dana talangan', $materialTalanganTotal],
                    ['Diskon', $discountTotal],
                    ['Belanja stok (faktur)', $purchasesTotal],
                    ['Pembayaran supplier', $supplierPaymentsTotal],
                    ['Pengeluaran operasional', $operationalExpensesTotal],
                    ['Sisa pendapatan setelah belanja & operasional', $dailyNetTotal],
                ] as [$label, $amount])
                    <tr><td>{{ $label }}</td><td>Rp {{ number_format((float) $amount, 0, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <form method="GET" action="{{ route('reports.daily') }}" class="daily-report-filter">
            <div class="form-group">
                <label for="dailyReportDate">Tanggal transaksi</label>
                <input id="dailyReportDate" type="date" name="date" class="form-control" value="{{ $date }}" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Tampilkan</button>
        </form>

        <div class="daily-report-grid">
            @foreach ([
                ['Total omzet diakui', $recognizedSalesTotal],
                ['Penjualan POS', $posSalesTotal],
                ['Omzet PO diakui', $preOrderSalesTotal],
                ['DP PO diterima', $preOrderDpTotal],
                ['Pelunasan PO diterima', $preOrderSettlementTotal],
                ['Dana talangan', $materialTalanganTotal],
                ['Diskon', $discountTotal],
                ['Belanja stok (faktur)', $purchasesTotal],
                ['Pembayaran supplier', $supplierPaymentsTotal],
                ['Pengeluaran operasional', $operationalExpensesTotal],
                ['Sisa pendapatan setelah belanja & operasional', $dailyNetTotal],
            ] as [$label, $amount])
                <div class="report-metric">
                    <small>{{ $label }}</small>
                    <strong>Rp {{ number_format((float) $amount, 0, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>

        <div class="ibox">
            <div class="ibox-title">
                <h5>Rincian Pembayaran Penjualan berdasarkan Metode</h5>
                <small class="text-muted">Nominal POS dan pembayaran DP/pelunasan PO yang diterima pada tanggal laporan.</small>
            </div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Metode pembayaran</th>
                            <th class="text-right">Transaksi POS</th>
                            <th class="text-right">Nominal POS</th>
                            <th class="text-right">Pembayaran PO</th>
                            <th class="text-right">Nominal PO</th>
                            <th class="text-right">Jumlah transaksi</th>
                            <th class="text-right">Total pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($paymentMethodRows as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="text-right">{{ number_format($row['pos_count']) }}</td>
                            <td class="text-right">Rp {{ number_format($row['pos_total'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($row['preorder_count']) }}</td>
                            <td class="text-right">Rp {{ number_format($row['preorder_total'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format($row['total_count']) }}</td>
                            <td class="text-right">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total</th>
                            <th class="text-right">{{ number_format($paymentMethodRows->sum('pos_count')) }}</th>
                            <th class="text-right">Rp {{ number_format($paymentMethodRows->sum('pos_total'), 0, ',', '.') }}</th>
                            <th class="text-right">{{ number_format($paymentMethodRows->sum('preorder_count')) }}</th>
                            <th class="text-right">Rp {{ number_format($paymentMethodRows->sum('preorder_total'), 0, ',', '.') }}</th>
                            <th class="text-right">{{ number_format($paymentMethodRows->sum('total_count')) }}</th>
                            <th class="text-right">Rp {{ number_format($paymentMethodRows->sum('total'), 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="ibox">
            <div class="ibox-title">
                <h5>Rincian Transaksi · {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</h5>
                <small class="text-muted">{{ number_format($transactions->count()) }} transaksi</small>
            </div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Jenis transaksi</th>
                            <th>Referensi</th>
                            <th>Keterangan</th>
                            <th class="text-right">Nominal transaksi</th>
                            <th class="text-right">Dana talangan</th>
                            <th class="text-right">Diskon</th>
                            <th class="text-right">Omzet diakui</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ in_array($transaction['type'], ['Belanja stok', 'Pengeluaran operasional'], true) ? $transaction['date']->format('d/m/Y') : $transaction['date']->format('d/m/Y H:i') }}</td>
                            <td>{{ $transaction['type'] }}</td>
                            <td>{{ $transaction['reference'] }}</td>
                            <td>{{ $transaction['description'] }}</td>
                            <td class="text-right">Rp {{ number_format($transaction['amount'], 0, ',', '.') }}</td>
                            <td class="text-right">{{ $transaction['material_talangan'] > 0 ? 'Rp '.number_format($transaction['material_talangan'], 0, ',', '.') : '—' }}</td>
                            <td class="text-right">{{ $transaction['discount'] > 0 ? 'Rp '.number_format($transaction['discount'], 0, ',', '.') : '—' }}</td>
                            <td class="text-right">{{ $transaction['recognized_revenue'] > 0 ? 'Rp '.number_format($transaction['recognized_revenue'], 0, ',', '.') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">Tidak ada transaksi pada tanggal ini.</td></tr>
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
        .report-heading{padding:8px 0 16px}
        .report-heading>span{color:#07845f;font-size:11px;font-weight:700}
        .report-heading h2{margin:5px 0;color:#164e3b}
        .report-heading p{max-width:900px;color:#71827a}
        .daily-report-filter{display:flex;align-items:flex-end;gap:12px;margin:0 0 16px;padding:14px;border:1px solid #e6eee9;border-radius:10px;background:#fff}
        .daily-report-filter .form-group{width:240px;margin:0}
        .daily-report-filter .btn{height:34px}
        .daily-report-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:0 14px}
        .report-metric{display:flex;flex-direction:column;gap:7px;padding:16px;margin-bottom:14px;border:1px solid #e6eee9;border-radius:10px;background:#fff}
        .report-metric small{color:#71827a}
        .report-metric strong{color:#065f46;font-size:18px}
        .report-print-controls{display:none}
        .daily-report-print-actions{display:flex;justify-content:flex-end;gap:8px;margin:0 0 14px}
        @media(max-width:600px){.daily-report-print-actions{justify-content:stretch;flex-direction:column}.daily-report-print-actions .btn{width:100%}}
        @media print {.daily-report-print-actions{display:none!important}}
        @media(max-width:600px){.daily-report-filter{align-items:stretch;flex-direction:column}.daily-report-filter .form-group{width:100%}}
    </style>
@endsection
