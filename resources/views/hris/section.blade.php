@extends('layouts.app')

@section('title', $section['title'])

@section('content')
<div class="wrapper wrapper-content animated fadeInRight hris-page">
    <div class="ibox">
        <div class="ibox-title hris-page-title"><div><h5><i class="fa {{ $section['icon'] }} text-primary"></i> {{ $section['title'] }}</h5><small class="text-muted">HRIS · Unit kerja mengikuti unit yang dipilih pada akun pengguna.</small></div></div>
        <div class="ibox-content">
            <div class="hris-placeholder">
                <span class="hris-placeholder-icon"><i class="fa {{ $section['icon'] }}"></i></span>
                <h3>{{ $section['title'] }}</h3>
                <p>{{ $section['description'] }}</p>
                <p class="text-muted">Data pegawai dan relasi akun login sudah tersedia. Pengelolaan {{ strtolower($section['title']) }} dapat dilanjutkan pada tahap berikutnya.</p>
                <a href="{{ route('hris.employees.index') }}" class="btn btn-default"><i class="fa fa-id-card-o"></i> Buka data pegawai</a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')@parent
<style>
.hris-placeholder{max-width:680px;margin:10px auto;padding:42px 24px;text-align:center;border:1px dashed #cbd9d0;border-radius:10px;background:#f9fcfa}.hris-placeholder-icon{display:grid;place-items:center;width:58px;height:58px;margin:0 auto 14px;border-radius:16px;background:#e5f5ed;color:#07835f;font-size:24px}.hris-placeholder h3{margin:0 0 10px;color:#174d3b}.hris-placeholder p{color:#63736b;line-height:1.6}.hris-placeholder .btn{margin-top:8px}@media(max-width:600px){.hris-placeholder{padding:30px 16px}}
</style>
@endsection
