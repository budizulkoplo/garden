<div class="salary-fields">
    <div class="form-group"><label>Tanggal aktif</label><input name="effective_date" type="date" class="form-control" value="{{ old('effective_date',$salary?->effective_date?->format('Y-m-d')) }}" required></div>
    <div class="form-group"><label>Jenis pegawai</label><select name="payroll_type" class="form-control salary-payroll-type" required><option value="staff" @selected(old('payroll_type',$salary?->payroll_type ?? 'staff')==='staff')>Staff</option><option value="freelance" @selected(old('payroll_type',$salary?->payroll_type ?? 'staff')==='freelance')>Freelance</option></select></div>
    <div class="form-group salary-staff-field"><label>Gaji pokok</label><input name="base_salary" type="number" min="0" step="1000" class="form-control" value="{{ old('base_salary',$salary?->base_salary) }}"></div>
    <div class="form-group salary-staff-field"><label>Masa kerja</label><input name="tenure_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('tenure_allowance',$salary?->tenure_allowance) }}"></div>
    <div class="form-group salary-staff-field"><label>Komunikasi &amp; akomodasi</label><input name="communication_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('communication_allowance',$salary?->communication_allowance) }}"></div>
    <div class="form-group salary-staff-field"><label>Transportasi</label><input name="transport_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('transport_allowance',$salary?->transport_allowance) }}"></div>
    <div class="form-group salary-staff-field"><label>Konsumsi</label><input name="meal_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('meal_allowance',$salary?->meal_allowance) }}"></div>
    <div class="form-group salary-staff-field"><label>Tunjangan jabatan</label><input name="position_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('position_allowance',$salary?->position_allowance) }}"></div>
    <div class="form-group salary-staff-field"><label>Lembur</label><input name="overtime_allowance" type="number" min="0" step="1000" class="form-control" value="0" disabled><small class="text-muted">Diinput manual pada payroll bulanan.</small></div>
    <div class="form-group"><label>Nominal setiap hadir hari Minggu</label><input name="sunday_attendance_amount" type="number" min="0" step="1000" class="form-control" value="{{ old('sunday_attendance_amount',$salary?->sunday_attendance_amount) }}"><small class="text-muted">Dikalikan jumlah kehadiran Minggu.</small></div>
    <div class="form-group salary-freelance-field"><label>Nominal setiap hadir hari biasa</label><input name="weekday_attendance_amount" type="number" min="0" step="1000" class="form-control" value="{{ old('weekday_attendance_amount',$salary?->weekday_attendance_amount) }}"><small class="text-muted">Hanya untuk freelance.</small></div>
    <div class="form-group"><label>Potongan asuransi</label><input name="insurance_deduction" type="number" min="0" step="1000" class="form-control" value="{{ old('insurance_deduction',$salary?->insurance_deduction) }}"></div>
    <div class="form-group"><label>Potongan zakat</label><input name="zakat_deduction" type="number" min="0" step="1000" class="form-control" value="{{ old('zakat_deduction',$salary?->zakat_deduction) }}"></div>
    <div class="form-group"><label>Verifikasi</label><select name="is_verified" class="form-control"><option value="0" @selected(!old('is_verified',$salary?->is_verified ?? false))>Belum terverifikasi</option><option value="1" @selected(old('is_verified',$salary?->is_verified ?? false))>Terverifikasi</option></select></div>
    <div class="form-group salary-notes"><label>Catatan</label><input name="notes" class="form-control" maxlength="2000" value="{{ old('notes',$salary?->notes) }}"></div>
</div>
<div class="salary-dynamic-panel salary-freelance-field">
    <div class="salary-dynamic-head"><strong>Komponen hasil kerja freelance</strong><button type="button" class="btn btn-default btn-xs salary-add-component"><i class="fa fa-plus"></i> Tambah komponen</button></div>
    <div class="salary-dynamic-list">
        @foreach((array) old('dynamic_components',$salary?->dynamic_components ?? [] ) as $component)
            <div class="salary-dynamic-row"><input name="dynamic_components[][name]" class="form-control" placeholder="Nama komponen" value="{{ $component['name'] ?? '' }}" maxlength="255"><input name="dynamic_components[][rate]" type="number" min="0" step="1000" class="form-control" placeholder="Nominal per satuan" value="{{ $component['rate'] ?? 0 }}"><button type="button" class="btn btn-danger btn-xs salary-remove-component"><i class="fa fa-trash"></i></button></div>
        @endforeach
    </div>
</div>
