@extends('mobile.layout')

@section('title', 'Pengajuan izin | Garden Mobile')

@section('content')
    <header class="mobile-page-heading">
        <h1>Pengajuan izin</h1>
        <p>Kirim pengajuan izin, sakit, atau cuti dan pantau statusnya.</p>
    </header>

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Buat pengajuan</h2></div>
        <form method="POST" action="{{ route('mobile.leave-requests.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mobile-form-group">
                <label for="leaveType">Jenis pengajuan</label>
                <select id="leaveType" class="mobile-input" name="leave_type" required>
                    <option value="">Pilih jenis</option>
                    <option value="permission" @selected(old('leave_type') === 'permission')>Izin</option>
                    <option value="sick" @selected(old('leave_type') === 'sick')>Sakit</option>
                    <option value="leave" @selected(old('leave_type') === 'leave')>Cuti</option>
                </select>
            </div>
            <div class="mobile-meta">
                <div class="mobile-form-group">
                    <label for="leaveStart">Tanggal mulai</label>
                    <input id="leaveStart" class="mobile-input" type="date" name="start_date" value="{{ old('start_date') }}" required>
                </div>
                <div class="mobile-form-group">
                    <label for="leaveEnd">Tanggal selesai</label>
                    <input id="leaveEnd" class="mobile-input" type="date" name="end_date" value="{{ old('end_date') }}" required>
                </div>
            </div>
            <div class="mobile-form-group">
                <label for="leaveReason">Alasan</label>
                <textarea id="leaveReason" class="mobile-input" name="reason" maxlength="500" required>{{ old('reason') }}</textarea>
            </div>
            <div class="mobile-form-group">
                <label for="leaveAttachment">Lampiran (opsional)</label>
                <input id="leaveAttachment" class="mobile-input" type="file" name="attachment" accept="image/jpeg,image/png,application/pdf">
                <small class="mobile-help">Format JPG, PNG, atau PDF; maksimal 5 MB.</small>
            </div>
            <button type="submit" class="mobile-button mobile-button-block">Kirim pengajuan</button>
        </form>
    </section>

    <section class="mobile-card">
        <div class="mobile-card-heading"><h2>Riwayat pengajuan</h2></div>
        @forelse ($requests as $leaveRequest)
            @php
                $leaveTypeLabels = ['permission' => 'Izin', 'sick' => 'Sakit', 'leave' => 'Cuti'];
                $leaveStatusLabels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
            @endphp
            <article class="mobile-row">
                <div class="mobile-row-copy">
                    <strong>{{ $leaveTypeLabels[$leaveRequest->leave_type] ?? ucfirst($leaveRequest->leave_type) }} · {{ $leaveRequest->start_date->format('d/m/Y') }}@if($leaveRequest->end_date->toDateString() !== $leaveRequest->start_date->toDateString()) – {{ $leaveRequest->end_date->format('d/m/Y') }}@endif</strong>
                    <small>{{ $leaveRequest->reason }}</small>
                    @if ($leaveRequest->review_notes)<small>Catatan: {{ $leaveRequest->review_notes }}</small>@endif
                    @if ($leaveRequest->attachment_path)
                        <small><a href="{{ asset('storage/'.$leaveRequest->attachment_path) }}" target="_blank" rel="noopener">Lihat lampiran</a></small>
                    @endif
                </div>
                <span class="mobile-pill {{ $leaveRequest->status === 'pending' ? 'is-pending' : ($leaveRequest->status === 'rejected' ? 'is-rejected' : '') }}">{{ $leaveStatusLabels[$leaveRequest->status] ?? ucfirst($leaveRequest->status) }}</span>
            </article>
        @empty
            <div class="mobile-empty">Belum ada pengajuan izin.</div>
        @endforelse
        @if ($requests->hasPages())
            <div class="mobile-pagination">{{ $requests->links() }}</div>
        @endif
    </section>
@endsection
