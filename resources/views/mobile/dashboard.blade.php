@extends('mobile.layout')

@section('title', 'Beranda | Garden Mobile')

@section('content')
    <header class="mobile-page-heading">
        <h1>Halo, {{ $employee->name }}</h1>
        <p>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }} · {{ $employee->position ?: 'Karyawan' }}</p>
    </header>

    <div class="mobile-stat-grid">
        <div class="mobile-stat"><small>Presensi hari ini</small><strong>{{ $todayAttendance?->check_in_at ? ($todayAttendance->check_out_at ? 'Lengkap' : 'Sudah masuk') : 'Belum masuk' }}</strong></div>
        <div class="mobile-stat"><small>Pengajuan izin menunggu</small><strong>{{ $pendingLeaveCount }}</strong></div>
    </div>

    @include('mobile._attendance-actions', ['todayAttendance' => $todayAttendance])

    <section class="mobile-card">
        <div class="mobile-card-heading">
            <h2>Jadwal kerja</h2>
            @if ($todaySchedule)
                <span class="mobile-pill">{{ $todaySchedule->status === 'scheduled' ? 'Terjadwal' : ucfirst($todaySchedule->status) }}</span>
            @endif
        </div>
        @if ($todaySchedule)
            <div class="mobile-row">
                <div class="mobile-row-copy">
                    <strong>{{ $todaySchedule->shift?->name ?? 'Jadwal kerja' }}</strong>
                    <small>{{ $todaySchedule->shift ? substr($todaySchedule->shift->start_time, 0, 5).'–'.substr($todaySchedule->shift->end_time, 0, 5) : 'Jam kerja belum ditentukan' }}</small>
                </div>
            </div>
        @else
            <div class="mobile-empty">Belum ada jadwal kerja untuk hari ini.</div>
        @endif
    </section>

    <section class="mobile-card">
        <div class="mobile-card-heading">
            <h2>Pre-order mendatang</h2>
            <a href="{{ route('mobile.preorders') }}">Lihat semua</a>
        </div>
        @forelse ($upcomingPreOrders as $order)
            <div class="mobile-row">
                <div class="mobile-row-copy">
                    <strong>{{ $order->order_number }} · {{ $order->customer_name }}</strong>
                    <small>{{ $order->pickup_at->format('d/m/Y H:i') }} · {{ ucfirst($order->status) }}</small>
                    <small>
                        @if ($order->order_type === 'custom')
                            {{ $order->customItems->pluck('name')->implode(', ') ?: $order->title }}
                        @else
                            {{ $order->items->pluck('product_name')->implode(', ') }}
                        @endif
                    </small>
                </div>
                <span class="mobile-pill">{{ $order->payment_status === 'paid' ? 'Lunas' : 'DP' }}</span>
            </div>
        @empty
            <div class="mobile-empty">Tidak ada pre-order mendatang.</div>
        @endforelse
    </section>

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Slip gaji terbaru</h2><a href="{{ route('mobile.payroll') }}">Lihat semua</a></div>
        @if ($latestPayroll)
            <div class="mobile-row">
                <div class="mobile-row-copy">
                    <strong>Periode {{ \Carbon\Carbon::createFromFormat('Y-m', $latestPayroll->period)->locale('id')->translatedFormat('F Y') }}</strong>
                    <small>Gaji bersih Rp {{ number_format((float) $latestPayroll->net_total, 0, ',', '.') }}</small>
                </div>
                <a class="mobile-pill" href="{{ route('mobile.payroll.slip', $latestPayroll) }}">Lihat slip</a>
            </div>
        @else
            <div class="mobile-empty">Belum ada slip gaji yang dipublikasikan.</div>
        @endif
    </section>
@endsection
