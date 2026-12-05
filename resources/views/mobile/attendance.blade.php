@extends('mobile.layout')

@section('title', 'Presensi | Garden Mobile')

@section('content')
    <header class="mobile-page-heading">
        <h1>Presensi</h1>
        <p>Catat kehadiran dengan foto kamera langsung dan lokasi GPS.</p>
    </header>

    @include('mobile._attendance-actions', ['todayAttendance' => $todayAttendance])

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Riwayat presensi</h2><small>31 hari terakhir</small></div>
        @forelse ($attendanceHistory as $attendance)
            <div class="mobile-row">
                <div class="mobile-row-copy">
                    <strong>{{ $attendance->attendance_date->locale('id')->translatedFormat('l, d M Y') }}</strong>
                    <small>Masuk {{ $attendance->check_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '—' }} · Pulang {{ $attendance->check_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? '—' }}</small>
                </div>
                <span class="mobile-pill">{{ ucfirst($attendance->status) }}</span>
            </div>
        @empty
            <div class="mobile-empty">Belum ada riwayat presensi.</div>
        @endforelse
    </section>
@endsection
