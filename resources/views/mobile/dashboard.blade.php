@extends('mobile.layout')

@section('title', 'Beranda | Garden Mobile')

@section('content')
    <header class="mobile-dashboard-hero">
        <div class="mobile-hero-topline">
            <div>
                <span class="mobile-hero-eyebrow">Garden HRIS · {{ $employee->user?->companyUnit?->name ?? 'Unit toko' }}</span>
                <h1>Halo,<br>{{ $employee->name }}</h1>
                <p>{{ $employee->position ?: 'Karyawan' }} · Semangat beraktivitas hari ini</p>
            </div>
            <div class="mobile-hero-avatar" aria-hidden="true">G</div>
        </div>
        <div class="mobile-hero-attendance">
            <div>
                <span class="mobile-hero-clock-label">Hari ini</span>
                <strong class="mobile-hero-clock" data-mobile-clock>--:--</strong>
                <span class="mobile-hero-date" data-mobile-date>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</span>
            </div>
            <div class="mobile-hero-status">
                @if ($todayAttendance?->check_in_at)
                    <span class="mobile-pill">{{ $todayAttendance->check_out_at ? 'Lengkap' : 'Sudah masuk' }}</span>
                    <a class="mobile-hero-action" href="{{ route('mobile.attendance') }}">Lihat presensi <span aria-hidden="true">›</span></a>
                @else
                    <span class="mobile-pill">Belum masuk</span>
                    <a class="mobile-hero-action" href="{{ route('mobile.attendance') }}">Mulai presensi <span aria-hidden="true">›</span></a>
                @endif
            </div>
        </div>
    </header>

    <nav class="mobile-shortcut-grid" aria-label="Menu cepat">
        <a class="mobile-shortcut" href="{{ route('mobile.attendance') }}">
            <span class="mobile-shortcut-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></span>
            <strong>Presensi</strong>
        </a>
        <a class="mobile-shortcut" href="{{ route('mobile.leave-requests') }}">
            <span class="mobile-shortcut-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg></span>
            <strong>Ajukan izin</strong>
        </a>
        <a class="mobile-shortcut" href="{{ route('mobile.preorders') }}">
            <span class="mobile-shortcut-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16l-1 13H5L4 7Z"></path><path d="M9 9V6a3 3 0 0 1 6 0v3"></path></svg></span>
            <strong>Pre-order</strong>
        </a>
        <a class="mobile-shortcut" href="{{ route('mobile.payroll') }}">
            <span class="mobile-shortcut-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"></path><path d="M9 8h6M9 12h6"></path></svg></span>
            <strong>Slip gaji</strong>
        </a>
    </nav>

    <div class="mobile-dashboard-stats">
        <div class="mobile-dashboard-stat">
            <small>Jam masuk hari ini</small>
            <strong>{{ $todayAttendance?->check_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '—' }}</strong>
        </div>
        <div class="mobile-dashboard-stat is-blue">
            <small>Izin menunggu</small>
            <strong>{{ $pendingLeaveCount }} pengajuan</strong>
        </div>
        <div class="mobile-dashboard-stat is-orange">
            <small>Pesanan terdekat</small>
            <strong>{{ $upcomingPreOrders->count() }} pesanan</strong>
        </div>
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
            <a href="{{ route('mobile.preorders') }}">Lihat semua <span aria-hidden="true">›</span></a>
        </div>
        @forelse ($upcomingPreOrders as $order)
            <div class="mobile-row">
                <div class="mobile-row-copy">
                    <strong>{{ $order->order_number }} · {{ $order->customer_name }}</strong>
                    <small>{{ $order->pickup_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} · {{ ucfirst($order->status) }}</small>
                    <small>
                        @if ($order->order_type === 'custom')
                            {{ $order->customItems->pluck('name')->implode(', ') ?: $order->title }}
                        @else
                            {{ $order->items->pluck('product_name')->implode(', ') }}
                        @endif
                    </small>
                </div>
                <span class="mobile-pill {{ $order->payment_status === 'paid' ? 'is-paid' : 'is-pending' }}">{{ $order->payment_status === 'paid' ? 'Lunas' : ($order->payment_status === 'dp' ? 'DP' : 'Belum bayar') }}</span>
            </div>
        @empty
            <div class="mobile-empty">Tidak ada pre-order mendatang.</div>
        @endforelse
    </section>

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Slip gaji terbaru</h2><a href="{{ route('mobile.payroll') }}">Lihat semua <span aria-hidden="true">›</span></a></div>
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
