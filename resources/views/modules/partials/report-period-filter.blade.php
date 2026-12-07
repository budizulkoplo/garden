<form method="GET" action="{{ url()->current() }}" class="report-period-filter">
    <div class="report-period-filter__fields">
        <div class="form-group">
            <label for="reportPeriod">Periode</label>
            <select id="reportPeriod" name="period" class="form-control">
                <option value="daily" @selected($period === 'daily')>Harian</option>
                <option value="weekly" @selected($period === 'weekly')>Mingguan</option>
                <option value="monthly" @selected($period === 'monthly')>Bulanan</option>
            </select>
        </div>
        <div class="form-group">
            <label for="reportDate">Tanggal acuan</label>
            <input id="reportDate" type="date" name="date" class="form-control" value="{{ $date }}" required>
        </div>
        <button class="btn btn-primary" type="submit"><i class="fa fa-filter"></i> Tampilkan</button>
    </div>
    <small class="report-period-filter__range">Periode laporan: {{ \Carbon\Carbon::parse($rangeStart)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($rangeEnd)->format('d/m/Y') }}</small>
</form>

<style>
    .report-period-filter { display:flex; align-items:flex-end; justify-content:space-between; gap:14px; padding:14px 16px; margin:0 0 18px; border:1px solid #e6eee9; border-radius:10px; background:#fff; }
    .report-period-filter__fields { display:flex; align-items:flex-end; gap:10px; }
    .report-period-filter .form-group { min-width:150px; margin:0; }
    .report-period-filter__range { color:#71827a; }
    @media (max-width:767px) { .report-period-filter,.report-period-filter__fields { align-items:stretch; flex-direction:column; } .report-period-filter .form-group { min-width:0; } }
</style>
