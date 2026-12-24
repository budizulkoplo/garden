@extends('layouts.app')

@section('title', 'Plotting Absensi Pegawai')

@section('content')
<div class="wrapper wrapper-content animated fadeInRight attendance-page">
    <div class="attendance-page-heading"><h2><i class="fa fa-calendar-check-o"></i> Plotting Absensi Pegawai</h2></div>
    <section class="ibox attendance-filter-card">
        <div class="ibox-content">
            <form id="attendanceFilter" class="attendance-filter-form">
                <div class="form-group"><label for="attendanceMonth">Bulan</label><select id="attendanceMonth" class="form-control">
                    @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $index => $monthName)
                        <option value="{{ $index + 1 }}" @selected($bulan === $index + 1)>{{ $monthName }}</option>
                    @endforeach
                </select></div>
                <div class="form-group"><label for="attendanceYear">Tahun</label><select id="attendanceYear" class="form-control">
                    @for($year = now()->year - 2; $year <= now()->year + 2; $year++)<option value="{{ $year }}" @selected($tahun === $year)>{{ $year }}</option>@endfor
                </select></div>
                <button class="btn btn-primary" type="submit"><i class="fa fa-search"></i> Tampilkan</button>
            </form>
        </div>
    </section>

    <section class="ibox attendance-table-card">
        <div class="ibox-content">
            <div class="attendance-table-toolbar"><input type="search" id="attendanceSearch" class="form-control" placeholder="Cari nama pegawai atau unit..." aria-label="Cari pegawai"></div>
            <div id="attendanceLoading" class="attendance-loading" hidden><i class="fa fa-spinner fa-spin"></i> Memuat data absensi...</div>
            <div class="attendance-table-scroll">
                <table class="table table-bordered attendance-table" id="attendanceTable">
                    <thead><tr id="attendanceHead"><th>No</th><th>Nama / Unit</th></tr></thead>
                    <tbody id="attendanceBody"><tr><td colspan="2" class="text-center text-muted">Pilih periode untuk memuat data.</td></tr></tbody>
                </table>
            </div>
            <div class="attendance-legend"><span><i class="attendance-legend-in">IN</i> Absen masuk</span><span><i class="attendance-legend-out">OUT</i> Absen pulang</span><span><i class="fa fa-map-marker"></i> Lokasi</span><span><i class="fa fa-camera"></i> Foto</span></div>
        </div>
    </section>
</div>
@endsection

@section('scripts')@parent
<style>
.attendance-page{padding-top:12px}.attendance-page-heading{margin:0 0 14px}.attendance-page-heading h2{margin:0;color:#173c31;font-size:24px;font-weight:600}.attendance-page-heading h2 i{margin-right:8px;color:#07865f}.attendance-filter-card,.attendance-table-card{border-top:3px solid #20b6c7;border-radius:6px;box-shadow:0 2px 8px rgba(28,61,47,.08)}.attendance-filter-form{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.attendance-filter-form .form-group{width:190px;margin:0}.attendance-filter-form label{display:block;margin-bottom:5px}.attendance-filter-form .btn{height:34px}.attendance-table-toolbar{width:min(100%,360px);margin-bottom:9px}.attendance-table-scroll{max-width:100%;overflow:auto;border:1px solid #d7e0e5}.attendance-table{width:max-content;min-width:100%;margin:0;border-collapse:separate;border-spacing:0;font-size:12px}.attendance-table th,.attendance-table td{min-width:118px;padding:5px 7px;text-align:center;vertical-align:middle;white-space:nowrap;border-color:#d7e0e5}.attendance-table thead th{position:sticky;top:0;z-index:3;background:#d7f4f8;color:#102f3a;font-weight:700}.attendance-table th:first-child,.attendance-table td:first-child{position:sticky;left:0;z-index:2;width:54px;min-width:54px;background:#f6f8f9}.attendance-table th:nth-child(2),.attendance-table td:nth-child(2){position:sticky;left:54px;z-index:2;width:210px;min-width:210px;text-align:left;background:#f6f8f9}.attendance-table thead th:first-child,.attendance-table thead th:nth-child(2){z-index:4;background:#d7f4f8}.attendance-employee-name{display:block;max-width:210px;overflow:hidden;color:#173c31;font-weight:700;text-overflow:ellipsis}.attendance-employee-subtitle{display:block;max-width:210px;overflow:hidden;color:#75847d;font-size:11px;text-overflow:ellipsis}.attendance-mark{display:flex;align-items:center;justify-content:flex-start;gap:5px;min-height:19px;margin:1px 0;text-align:left;font-size:11px}.attendance-mark-label{display:inline-block;min-width:48px;padding:2px 5px;border-radius:12px;color:#fff;font-size:9px;font-weight:700;text-align:center}.attendance-mark-label.in{background:#148c5a}.attendance-mark-label.out{background:#e73149}.attendance-mark time{color:#243a32}.attendance-mark a{color:#657b70;text-decoration:none}.attendance-mark a:hover{color:#07865f}.attendance-empty-day{color:#333}.attendance-legend{display:flex;flex-wrap:wrap;gap:14px;margin-top:10px;color:#64736b;font-size:11px}.attendance-legend span{display:inline-flex;align-items:center;gap:5px}.attendance-legend i{font-style:normal}.attendance-legend-in,.attendance-legend-out{min-width:32px;padding:2px 6px;border-radius:12px;color:#fff;font-size:9px;font-weight:700;text-align:center}.attendance-legend-in{background:#148c5a}.attendance-legend-out{background:#e73149}.attendance-legend .fa-map-marker{color:#1679c4}.attendance-legend .fa-camera{color:#687c72}.attendance-loading{padding:12px;color:#60736a}.attendance-loading[hidden]{display:none}@media(max-width:600px){.attendance-page-heading h2{font-size:20px}.attendance-filter-form{align-items:stretch;flex-direction:column}.attendance-filter-form .form-group{width:100%}.attendance-filter-form .btn{width:100%}.attendance-table th:nth-child(2),.attendance-table td:nth-child(2){width:165px;min-width:165px;left:54px}.attendance-employee-name,.attendance-employee-subtitle{max-width:160px}}
.attendance-employee-summary{display:flex;flex-direction:column;gap:1px;margin-top:6px;color:#60736a;font-size:10px;line-height:1.25}.attendance-employee-summary span{display:block}.attendance-mark-label{display:inline-block;min-width:48px;padding:2px 5px;border-radius:12px;color:#fff;font-size:9px;font-weight:700;text-align:center}.attendance-mark-label.in{background:#148c5a}.attendance-mark-label.out{background:#e73149}.attendance-mark time{color:#243a32}.attendance-mark a{color:#657b70;text-decoration:none}.attendance-mark a:hover{color:#07865f}.attendance-empty-day{color:#333}.attendance-legend{display:flex;flex-wrap:wrap;gap:14px;margin-top:10px;color:#64736b;font-size:11px}.attendance-legend span{display:inline-flex;align-items:center;gap:5px}.attendance-legend i{font-style:normal}.attendance-legend-in,.attendance-legend-out{min-width:32px;padding:2px 6px;border-radius:12px;color:#fff;font-size:9px;font-weight:700;text-align:center}.attendance-legend-in{background:#148c5a}.attendance-legend-out{background:#e73149}.attendance-legend .fa-map-marker{color:#1679c4}.attendance-legend .fa-camera{color:#687c72}.attendance-loading{padding:12px;color:#60736a}.attendance-loading[hidden]{display:none}@media(max-width:600px){.attendance-page-heading h2{font-size:20px}.attendance-filter-form{align-items:stretch;flex-direction:column}.attendance-filter-form .form-group{width:100%}.attendance-filter-form .btn{width:100%}.attendance-table th:nth-child(2),.attendance-table td:nth-child(2){width:165px;min-width:165px;left:54px}.attendance-employee-name,.attendance-employee-subtitle{max-width:160px}}
</style>
<script>
(function(){
    const form=document.getElementById('attendanceFilter');
    const month=document.getElementById('attendanceMonth');
    const year=document.getElementById('attendanceYear');
    const head=document.getElementById('attendanceHead');
    const body=document.getElementById('attendanceBody');
    const loading=document.getElementById('attendanceLoading');
    const search=document.getElementById('attendanceSearch');
    let employees=[];
    const escapeHtml=(value)=>String(value??'').replace(/[&<>"']/g,(char)=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const renderHead=(days)=>'<th>No</th><th>Nama / Unit</th>'+days.map((day)=>`<th>${day.nomor}<br><small>${escapeHtml(day.hari)}</small></th>`).join('');
    const mapLink=(lat,lng)=>lat!==null&&lat!==''&&lng!==null&&lng!==''?`https://www.google.com/maps?q=${encodeURIComponent(`${lat},${lng}`)}`:null;
    function renderMark(type,time,photo,lat,lng){
        if(!time&&!photo&&!mapLink(lat,lng))return '';
        const label=type==='in'?'IN':'OUT';
        const photoLink=photo?`<a href="${escapeHtml(photo)}" target="_blank" rel="noopener" title="Lihat foto absen ${type==='in'?'masuk':'pulang'}"><i class="fa fa-camera"></i></a>`:'';
        const location=mapLink(lat,lng);
        const locationLink=location?`<a href="${escapeHtml(location)}" target="_blank" rel="noopener" title="Lihat titik koordinat"><i class="fa fa-map-marker"></i></a>`:'';
        return `<div class="attendance-mark"><span class="attendance-mark-label ${type}">${label}</span><time>${escapeHtml(time||'—')}</time>${locationLink}${photoLink}</div>`;
    }
    function filterRows(){
        const keyword=search.value.trim().toLocaleLowerCase('id');
        body.querySelectorAll('tr[data-employee-row]').forEach((row)=>row.hidden=!row.dataset.searchText.includes(keyword));
    }
    function renderBody(days){
        body.innerHTML=employees.map((employee)=>`<tr data-employee-row data-search-text="${escapeHtml(`${employee.nama} ${employee.unitkerja} ${employee.nomor_pegawai}`.toLocaleLowerCase('id'))}">
            <td>${employee.no}</td><td><strong class="attendance-employee-name" title="${escapeHtml(employee.nama)}">${escapeHtml(employee.nama)}</strong><small class="attendance-employee-subtitle" title="${escapeHtml(employee.unitkerja)}">${escapeHtml(employee.unitkerja)} · ${escapeHtml(employee.nomor_pegawai)}</small><small class="attendance-employee-summary"><span>Total jml hari masuk = ${employee.ringkasan_absensi?.total_masuk ?? 0}</span><span>Jml hari biasa masuk = ${employee.ringkasan_absensi?.hari_biasa_masuk ?? 0}</span><span>Jml hari minggu masuk = ${employee.ringkasan_absensi?.hari_minggu_masuk ?? 0}</span></small></td>
            ${days.map((day)=>{const record=employee.hari.find((item)=>item.tgl===day.tgl);if(!record)return '<td class="attendance-empty-day">-</td>';const marks=renderMark('in',record.in,record.in_photo,record.in_latitude,record.in_longitude)+renderMark('out',record.out,record.out_photo,record.out_latitude,record.out_longitude);return `<td>${marks||'<span class="attendance-empty-day">-</span>'}</td>`}).join('')}
        </tr>`).join('')||`<tr><td colspan="${days.length+2}" class="text-center text-muted">Belum ada data pegawai.</td></tr>`;
        filterRows();
    }
    function loadData(){
        loading.hidden=false;
        fetch(`{{ route('hris.attendance.data') }}?bulan=${encodeURIComponent(month.value)}&tahun=${encodeURIComponent(year.value)}`,{headers:{'Accept':'application/json'}})
            .then((response)=>{if(!response.ok)throw new Error('Gagal mengambil data absensi.');return response.json()})
            .then((result)=>{const days=result.days||[];employees=result.data||[];head.innerHTML=renderHead(days);renderBody(days)})
            .catch(()=>{body.innerHTML='<tr><td colspan="35" class="text-center text-danger">Data absensi gagal dimuat. Coba tampilkan kembali.</td></tr>'})
            .finally(()=>{loading.hidden=true});
    }
    form.addEventListener('submit',(event)=>{event.preventDefault();loadData()});
    search.addEventListener('input',filterRows);
    loadData();
}());
</script>
@endsection
