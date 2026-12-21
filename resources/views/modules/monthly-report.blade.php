@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        @include('modules.partials.report-print')
        <div class="report-heading">
            <span>LAPORAN</span>
            <h2>Laporan Bulanan</h2>
            <p>Ringkasan per tanggal. Penjualan memuat omzet POS dan pelunasan PO, sedangkan DP ditampilkan terpisah. Omzet sudah memperhitungkan diskon dan material talangan; diskon ditampilkan sebagai informasi. Belanja mengikuti tanggal faktur, dan total bersih adalah penjualan + DP − belanja − pengeluaran.</p>
        </div>

        <form method="GET" action="{{ route('reports.monthly') }}" class="monthly-report-filter">
            <div class="form-group">
                <label for="monthlyReportMonth">Bulan</label>
                <select id="monthlyReportMonth" name="month" class="form-control" required>
                    @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $monthNumber => $monthName)
                        <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="monthlyReportYear">Tahun</label>
                <input id="monthlyReportYear" type="number" name="year" class="form-control" min="2000" max="2100" value="{{ $year }}" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Tampilkan</button>
        </form>

        <div class="ibox">
            <div class="ibox-title">
                <h5>Ringkasan {{ \Carbon\Carbon::createFromDate($year, $month, 1)->locale('id')->translatedFormat('F Y') }}</h5>
                <small class="text-muted">{{ $dailyRows->count() }} hari</small>
            </div>
            <div class="ibox-content table-responsive">
                <table class="table table-hover monthly-report-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th class="text-right">Penjualan</th>
                            <th class="text-right">DP</th>
                            <th class="text-right">Diskon</th>
                            <th class="text-right">Belanja</th>
                            <th class="text-right">Pengeluaran</th>
                            <th class="text-right">Total bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($dailyRows as $row)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                            <td class="text-right">Rp {{ number_format($row['sales'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($row['dp'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($row['discount'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($row['purchases'], 0, ',', '.') }}</td>
                            <td class="text-right">Rp {{ number_format($row['expenses'], 0, ',', '.') }}</td>
                            <td class="text-right"><strong>Rp {{ number_format($row['net_total'], 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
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
        .report-heading p{max-width:1000px;color:#71827a}
        .monthly-report-filter{display:flex;align-items:flex-end;gap:12px;margin:0 0 16px;padding:14px;border:1px solid #e6eee9;border-radius:10px;background:#fff}
        .monthly-report-filter .form-group{width:200px;margin:0}
        .monthly-report-filter .btn{height:34px}
        .monthly-report-table th{white-space:nowrap}
        @media(max-width:600px){.monthly-report-filter{align-items:stretch;flex-direction:column}.monthly-report-filter .form-group{width:100%}}
    </style>
@endsection
