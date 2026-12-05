<section class="mobile-card">
    <div class="mobile-card-heading">
        <h2>Presensi hari ini</h2>
        <span class="mobile-pill">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</span>
    </div>
    @if (! $todayAttendance)
        <form method="POST" action="{{ route('mobile.attendance.check-in') }}" enctype="multipart/form-data" data-location-form>
            @csrf
            <div class="mobile-form-group">
                <label for="checkInPhoto">Foto selfie saat masuk</label>
                <input id="checkInPhoto" class="mobile-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="user" required>
            </div>
            <input type="hidden" name="latitude">
            <input type="hidden" name="longitude">
            <button class="mobile-button mobile-button-block" type="submit">Presensi masuk</button>
            <small class="mobile-help">Lokasi GPS dan foto diperlukan untuk mencatat kehadiran.</small>
            <div class="mobile-status-box" data-location-status aria-live="polite"></div>
        </form>
    @elseif (! $todayAttendance->check_out_at)
        <div class="mobile-meta">
            <div><small>Jam masuk</small><strong>{{ $todayAttendance->check_in_at->timezone('Asia/Jakarta')->format('H:i') }}</strong></div>
            <div><small>Status</small><strong>Sudah masuk</strong></div>
        </div>
        <form method="POST" action="{{ route('mobile.attendance.check-out') }}" enctype="multipart/form-data" data-location-form>
            @csrf
            <div class="mobile-form-group">
                <label for="checkOutPhoto">Foto selfie saat pulang</label>
                <input id="checkOutPhoto" class="mobile-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="user" required>
            </div>
            <input type="hidden" name="latitude">
            <input type="hidden" name="longitude">
            <button class="mobile-button mobile-button-gold mobile-button-block" type="submit">Presensi pulang</button>
            <small class="mobile-help">Lokasi GPS dan foto diperlukan untuk mencatat kepulangan.</small>
            <div class="mobile-status-box" data-location-status aria-live="polite"></div>
        </form>
    @else
        <div class="mobile-meta">
            <div><small>Jam masuk</small><strong>{{ $todayAttendance->check_in_at->timezone('Asia/Jakarta')->format('H:i') }}</strong></div>
            <div><small>Jam pulang</small><strong>{{ $todayAttendance->check_out_at->timezone('Asia/Jakarta')->format('H:i') }}</strong></div>
        </div>
        <div class="mobile-alert mobile-alert-success" style="margin:0">Presensi hari ini sudah lengkap.</div>
    @endif
</section>
