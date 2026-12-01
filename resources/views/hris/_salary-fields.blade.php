<div class="salary-fields">
    <div class="form-group"><label>Tanggal aktif</label><input name="effective_date" type="date" class="form-control" value="{{ old('effective_date',$salary?->effective_date?->format('Y-m-d')) }}" required></div>
    <div class="form-group"><label>Gaji pokok</label><input name="base_salary" type="number" min="0" step="1000" class="form-control" value="{{ old('base_salary',$salary?->base_salary ?? 0) }}" required></div>
    <div class="form-group"><label>Masa kerja</label><input name="tenure_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('tenure_allowance',$salary?->tenure_allowance ?? 0) }}"></div>
    <div class="form-group"><label>Komunikasi</label><input name="communication_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('communication_allowance',$salary?->communication_allowance ?? 0) }}"></div>
    <div class="form-group"><label>Transportasi</label><input name="transport_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('transport_allowance',$salary?->transport_allowance ?? 0) }}"></div>
    <div class="form-group"><label>Konsumsi</label><input name="meal_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('meal_allowance',$salary?->meal_allowance ?? 0) }}"></div>
    <div class="form-group"><label>Tunjangan asuransi</label><input name="insurance_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('insurance_allowance',$salary?->insurance_allowance ?? 0) }}"></div>
    <div class="form-group"><label>Tunjangan jabatan</label><input name="position_allowance" type="number" min="0" step="1000" class="form-control" value="{{ old('position_allowance',$salary?->position_allowance ?? 0) }}"></div>
    <div class="form-group"><label>Potongan asuransi</label><input name="insurance_deduction" type="number" min="0" step="1000" class="form-control" value="{{ old('insurance_deduction',$salary?->insurance_deduction ?? 0) }}"></div>
    <div class="form-group"><label>Verifikasi</label><select name="is_verified" class="form-control"><option value="0" @selected(!old('is_verified',$salary?->is_verified ?? false))>Belum terverifikasi</option><option value="1" @selected(old('is_verified',$salary?->is_verified ?? false))>Terverifikasi</option></select></div>
    <div class="form-group salary-notes"><label>Catatan</label><input name="notes" class="form-control" maxlength="2000" value="{{ old('notes',$salary?->notes) }}"></div>
</div>
