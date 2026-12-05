<section class="mobile-card">
    <div class="mobile-card-heading">
        <h2>Presensi hari ini</h2>
        <span class="mobile-pill">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</span>
    </div>
    <div class="mobile-attendance-visual">
        <div class="mobile-attendance-ring" aria-hidden="true">
            <svg viewBox="0 0 32 32">
                <path d="M16 5a8 8 0 0 0-8 8"></path>
                <path d="M16 8a5 5 0 0 0-5 5c0 4.5-1 8-3 11"></path>
                <path d="M16 11a2 2 0 0 0-2 2c0 5-1.1 9.1-3.1 12.5"></path>
                <path d="M19.5 9.5A5 5 0 0 1 21 13c0 5.4 1 9.1 2.8 12"></path>
                <path d="M24 13a8 8 0 0 0-3.2-6.4"></path>
                <path d="M17 14c0 5.6.7 9.7 2.1 12"></path>
            </svg>
        </div>
        <strong class="mobile-attendance-clock" data-mobile-clock>--:--</strong>
        <span class="mobile-attendance-date" data-mobile-date>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</span>
        <span class="mobile-location-chip">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
            GPS dan foto diperlukan
        </span>
    </div>
    @if (! $todayAttendance)
        <form method="POST" action="{{ route('mobile.attendance.check-in') }}" enctype="multipart/form-data" data-attendance-form>
            @csrf
            <label class="mobile-visually-hidden" for="checkInPhoto">Foto selfie saat masuk</label>
            <input id="checkInPhoto" class="mobile-input mobile-visually-hidden" type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="user" data-camera-input>
            <div class="mobile-photo-preview" data-photo-preview hidden><img alt="Pratinjau foto masuk"><span>Foto siap untuk presensi masuk</span></div>
            <input type="hidden" name="latitude">
            <input type="hidden" name="longitude">
            <button class="mobile-button mobile-button-block" type="submit">Ambil foto &amp; presensi masuk</button>
            <small class="mobile-help">Saat tombol ditekan, kamera depan akan dibuka untuk mengambil foto presensi secara langsung.</small>
            <div class="mobile-status-box" data-location-status aria-live="polite"></div>
        </form>
    @elseif (! $todayAttendance->check_out_at)
        <div class="mobile-meta">
            <div><small>Jam masuk</small><strong>{{ $todayAttendance->check_in_at->timezone('Asia/Jakarta')->format('H:i') }}</strong></div>
            <div><small>Status</small><strong>Menunggu pulang</strong></div>
        </div>
        <form method="POST" action="{{ route('mobile.attendance.check-out') }}" enctype="multipart/form-data" data-attendance-form>
            @csrf
            <label class="mobile-visually-hidden" for="checkOutPhoto">Foto selfie saat pulang</label>
            <input id="checkOutPhoto" class="mobile-input mobile-visually-hidden" type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="user" data-camera-input>
            <div class="mobile-photo-preview" data-photo-preview hidden><img alt="Pratinjau foto pulang"><span>Foto siap untuk presensi pulang</span></div>
            <input type="hidden" name="latitude">
            <input type="hidden" name="longitude">
            <button class="mobile-button mobile-button-block" type="submit">Ambil foto &amp; presensi pulang</button>
            <small class="mobile-help">Kamera depan akan dibuka untuk mengambil foto saat presensi pulang.</small>
            <div class="mobile-status-box" data-location-status aria-live="polite"></div>
        </form>
    @else
        <div class="mobile-meta">
            <div><small>Jam masuk</small><strong>{{ $todayAttendance->check_in_at->timezone('Asia/Jakarta')->format('H:i') }}</strong></div>
            <div><small>Jam pulang</small><strong>{{ $todayAttendance->check_out_at->timezone('Asia/Jakarta')->format('H:i') }}</strong></div>
        </div>
        <div class="mobile-alert mobile-alert-success" style="margin:0">Presensi hari ini sudah lengkap. Terima kasih.</div>
    @endif
</section>
