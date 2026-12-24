@extends('mobile.layout')

@section('title', 'Slip gaji | Garden Mobile')

@section('content')
    @php
        $periodName = \Carbon\Carbon::createFromFormat('Y-m', $payroll->period)->locale('id')->translatedFormat('F Y');
        $income = [
            'Gaji pokok' => $payroll->base_salary,
            'Hadir hari biasa' => $payroll->weekday_attendance_amount,
            'Hadir hari Minggu' => $payroll->sunday_attendance_amount,
            'Tunjangan masa kerja' => $payroll->tenure_allowance,
            'Tunjangan komunikasi' => $payroll->communication_allowance,
            'Tunjangan transportasi' => $payroll->transport_allowance,
            'Tunjangan makan' => $payroll->meal_allowance,
            'Tunjangan asuransi' => $payroll->insurance_allowance,
            'Tunjangan jabatan' => $payroll->position_allowance,
            'Lembur' => $payroll->overtime_amount,
            'Tambahan lain' => $payroll->other_additions,
            'Bonus' => $payroll->bonus_total,
        ];
        $deductions = [
            'Potongan pinjaman' => $payroll->loan_deduction,
            'Potongan asuransi' => $payroll->insurance_deduction,
            'Zakat' => $payroll->zakat_deduction,
            'Potongan lain' => $payroll->other_deductions,
        ];
    @endphp

    <header class="mobile-page-heading">
        <h1>Slip gaji</h1>
        <p>Rincian payroll {{ $periodName }}.</p>
    </header>

    <div class="mobile-print-actions">
        <a class="mobile-button mobile-button-secondary" href="{{ route('mobile.payroll') }}">Kembali</a>
        <button class="mobile-button" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <section class="mobile-card">
        <div class="mobile-card-heading">
            <div><h2>{{ $employee->name }}</h2><small>{{ $employee->employee_number }} · {{ $employee->position ?: 'Karyawan' }}</small></div>
            <span class="mobile-pill {{ $payroll->status === 'paid' ? 'is-paid' : '' }}">{{ $payroll->status === 'paid' ? 'Dibayar' : 'Final' }}</span>
        </div>
        <div class="mobile-row"><div class="mobile-row-copy"><strong>Periode</strong><small>{{ $periodName }}</small></div></div>
        <div class="mobile-meta">
            <div><small>Hari hadir</small><strong>{{ $payroll->attendance_days }} hari</strong></div>
            <div><small>Hari izin</small><strong>{{ $payroll->leave_days }} hari</strong></div>
        </div>
    </section>

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Pendapatan</h2></div>
        @foreach ($income as $label => $amount)
            @if ((float) $amount !== 0.0)
                <div class="mobile-row"><div class="mobile-row-copy"><strong>{{ $label }}</strong></div><strong>Rp {{ number_format((float) $amount, 0, ',', '.') }}</strong></div>
            @endif
        @endforeach
        @foreach ($payroll->dynamic_components ?? [] as $component)
            @if ((float) ($component['total'] ?? 0) !== 0.0)
                <div class="mobile-row"><div class="mobile-row-copy"><strong>{{ $component['name'] }}</strong><small>{{ $component['quantity'] }} x Rp {{ number_format((float) $component['rate'], 0, ',', '.') }}</small></div><strong>Rp {{ number_format((float) $component['total'], 0, ',', '.') }}</strong></div>
            @endif
        @endforeach
        <div class="mobile-row"><div class="mobile-row-copy"><strong>Total pendapatan</strong></div><strong>Rp {{ number_format((float) $payroll->gross_total, 0, ',', '.') }}</strong></div>
    </section>

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Potongan</h2></div>
        @foreach ($deductions as $label => $amount)
            @if ((float) $amount !== 0.0)
                <div class="mobile-row"><div class="mobile-row-copy"><strong>{{ $label }}</strong></div><strong>Rp {{ number_format((float) $amount, 0, ',', '.') }}</strong></div>
            @endif
        @endforeach
        <div class="mobile-row"><div class="mobile-row-copy"><strong>Total potongan</strong></div><strong>Rp {{ number_format((float) $payroll->deduction_total, 0, ',', '.') }}</strong></div>
    </section>

    <section class="mobile-card" style="border-color:#cfe8d9;background:#f4fbf6">
        <div class="mobile-row" style="padding:0;border:0"><div class="mobile-row-copy"><strong>Gaji bersih</strong></div><strong style="color:#087f5b;font-size:19px">Rp {{ number_format((float) $payroll->net_total, 0, ',', '.') }}</strong></div>
        @if ($payroll->notes)<small class="mobile-help">{{ $payroll->notes }}</small>@endif
    </section>
@endsection
