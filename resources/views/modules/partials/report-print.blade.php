@php
    $printUnit = session('company_unit_id')
        ? \App\Models\CompanyUnit::query()->find(session('company_unit_id'))
        : null;
    $printPeriod = 'Semua periode';
    if (isset($date)) {
        $printPeriod = \Carbon\Carbon::parse($date)->format('d/m/Y');
    } elseif (isset($month, $year)) {
        $printPeriod = \Carbon\Carbon::createFromDate($year, $month, 1)->locale('id')->translatedFormat('F Y');
    } elseif (isset($rangeStart, $rangeEnd)) {
        $printPeriod = \Carbon\Carbon::parse($rangeStart)->format('d/m/Y')
            .' - '.\Carbon\Carbon::parse($rangeEnd)->format('d/m/Y');
    } elseif (isset($purchases)) {
        $printPeriod = '100 transaksi terakhir';
    }
@endphp

<div class="report-print-controls">
    <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa fa-print"></i> Cetak laporan
    </button>
</div>

<header class="report-print-header">
    <div class="report-print-brand">{{ $printUnit?->name ?? config('app.name', 'Garden System') }}</div>
    <h1>{{ $pageTitle ?? 'Laporan' }}</h1>
    <table class="report-print-meta">
        <tbody>
            <tr>
                <th>Periode</th>
                <td>{{ $printPeriod }}</td>
                <th>Tanggal cetak</th>
                <td>{{ now()->format('d/m/Y H:i') }}</td>
            </tr>
        </tbody>
    </table>
</header>

<style>
    .report-print-controls { display:flex; justify-content:flex-end; margin:0 0 14px; }
    .report-print-header,.report-print-summary { display:none; }
    @media print {
        @page { size:landscape; margin:12mm; }
        html,body,#wrapper,#page-wrapper { width:auto!important; min-height:0!important; margin:0!important; padding:0!important; background:#fff!important; color:#111!important; }
        body { font-family:Arial,sans-serif!important; font-size:10pt!important; }
        .navbar-static-side,.navbar-top-links,#page-wrapper > .border-bottom,.footer,.garden-navigation-loading,.report-print-controls,
        .report-period-filter,.daily-report-filter,.monthly-report-filter,.pagination,.report-heading,.report-metric,.report-print-hide,.alert,
        .dataTables_length,.dataTables_filter,.dataTables_info,.dataTables_paginate { display:none!important; }
        #page-wrapper { border:0!important; }
        .wrapper-content { padding:0!important; margin:0!important; }
        .report-print-header { display:block!important; margin:0 0 14px!important; padding:0 0 10px!important; border-bottom:2px solid #222!important; }
        .report-print-brand { font-size:10pt; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
        .report-print-header h1 { margin:4px 0 8px!important; color:#111!important; font-size:18pt!important; font-weight:700!important; }
        .report-print-meta { width:100%; border-collapse:collapse; font-size:9pt; }
        .report-print-meta th,.report-print-meta td { padding:3px 8px 3px 0; border:0!important; text-align:left; }
        .report-print-meta th { width:75px; font-weight:700; }
        .report-print-summary { display:table!important; width:100%!important; margin:0 0 14px!important; border-collapse:collapse!important; }
        .report-print-summary th,.report-print-summary td { padding:5px 7px!important; border:1px solid #444!important; text-align:left!important; }
        .report-print-summary th { background:#e8e8e8!important; font-weight:700!important; }
        .ibox,.ibox-title,.ibox-content { border:0!important; border-radius:0!important; background:#fff!important; box-shadow:none!important; }
        .ibox { margin:0 0 12px!important; }
        .ibox-title { min-height:0!important; padding:6px 0!important; border-bottom:1px solid #444!important; }
        .ibox-title h5 { color:#111!important; font-size:11pt!important; font-weight:700!important; }
        .ibox-content { padding:6px 0!important; }
        .table-responsive { overflow:visible!important; }
        table.table { width:100%!important; margin:0!important; border-collapse:collapse!important; table-layout:auto!important; }
        table.table > thead { display:table-header-group; }
        table.table > thead > tr > th,table.table > tbody > tr > td,table.table > tfoot > tr > th,table.table > tfoot > tr > td {
            padding:5px 6px!important;
            border:1px solid #444!important;
            color:#111!important;
            vertical-align:top!important;
        }
        table.table > thead > tr > th { background:#e8e8e8!important; font-weight:700!important; }
        tr,.ibox { break-inside:avoid; }
        td,th { overflow-wrap:anywhere; }
        .report-audit { max-width:none!important; color:#111!important; }
        a { color:inherit!important; text-decoration:none!important; }
    }
</style>

<script>
    (function () {
        let dataTables = [];

        window.addEventListener('beforeprint', function () {
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            dataTables = Array.from(document.querySelectorAll('table.js-datatable'))
                .filter((table) => jQuery.fn.DataTable.isDataTable(table))
                .map((table) => {
                    const instance = jQuery(table).DataTable();
                    const pageLength = instance.page.len();
                    instance.page.len(-1).draw();

                    return { instance, pageLength };
                });
        });

        window.addEventListener('afterprint', function () {
            dataTables.forEach(({ instance, pageLength }) => {
                instance.page.len(pageLength).draw();
            });
            dataTables = [];
        });
    }());
</script>
