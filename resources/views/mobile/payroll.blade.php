@extends('mobile.layout')

@section('title', 'Slip gaji | Garden Mobile')

@section('content')
    <header class="mobile-page-heading">
        <h1>Slip gaji</h1>
        <p>Hanya payroll finalized dan sudah dibayar yang ditampilkan.</p>
    </header>

    <section class="mobile-card">
        @forelse ($payrolls as $payroll)
            @php
                $periodName = \Carbon\Carbon::createFromFormat('Y-m', $payroll->period)->locale('id')->translatedFormat('F Y');
            @endphp
            <a class="mobile-row" href="{{ route('mobile.payroll.slip', $payroll) }}" style="color:inherit">
                <div class="mobile-row-copy">
                    <strong>{{ $periodName }}</strong>
                    <small>Gaji bersih Rp {{ number_format((float) $payroll->net_total, 0, ',', '.') }}</small>
                </div>
                <span class="mobile-pill {{ $payroll->status === 'paid' ? 'is-paid' : '' }}">{{ $payroll->status === 'paid' ? 'Dibayar' : 'Final' }}</span>
            </a>
        @empty
            <div class="mobile-empty">Belum ada slip gaji finalized.</div>
        @endforelse
        @if ($payrolls->hasPages())
            <div class="mobile-pagination">{{ $payrolls->links() }}</div>
        @endif
    </section>
@endsection
