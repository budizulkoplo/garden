<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeBonus;
use App\Models\EmployeeLeaveRequest;
use App\Models\EmployeePayroll;
use App\Models\EmployeeSalaryMaster;
use App\Models\EmployeeWorkSchedule;
use App\Models\WorkShift;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrisOperationsController extends Controller
{
    public function workHours(): View
    {
        return view('hris.work-hours', ['shifts' => WorkShift::query()->orderBy('name')->get()]);
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:work_shifts,name'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
        ]);
        WorkShift::query()->create($data + ['is_active' => true]);

        return back()->with('success', 'Jam kerja berhasil ditambahkan.');
    }

    public function updateShift(Request $request, WorkShift $workShift): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('work_shifts', 'name')->ignore($workShift->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'is_active' => ['required', 'boolean'],
        ]);
        $workShift->update($data);

        return back()->with('success', 'Jam kerja berhasil diperbarui.');
    }

    public function destroyShift(WorkShift $workShift): RedirectResponse
    {
        if ($workShift->schedules()->exists()) {
            return back()->with('error', 'Jam kerja masih digunakan pada jadwal pegawai.');
        }
        $workShift->delete();

        return back()->with('success', 'Jam kerja berhasil dihapus.');
    }

    public function schedules(Request $request): View
    {
        $period = $this->validatedPeriod($request);
        $start = Carbon::createFromDate($period['year'], $period['month'], 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $employees = Employee::query()->with('user.companyUnit')->where('employment_status', 'active')->orderBy('name')->get();
        $schedules = EmployeeWorkSchedule::query()->with('shift')->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])->get()
            ->keyBy(fn (EmployeeWorkSchedule $schedule) => $schedule->employee_id . '_' . $schedule->work_date->toDateString());
        $days = collect(range(1, $start->daysInMonth))->map(fn (int $day) => $start->copy()->day($day));

        return view('hris.schedules', [
            'month' => $period['month'], 'year' => $period['year'], 'employees' => $employees,
            'shifts' => WorkShift::query()->where('is_active', true)->orderBy('name')->get(),
            'schedules' => $schedules, 'days' => $days,
        ]);
    }

    public function saveSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'work_date' => ['required', 'date'],
            'work_shift_id' => ['nullable', 'integer', 'exists:work_shifts,id'],
            'status' => ['required', Rule::in(['scheduled', 'off'])],
        ]);
        $data['work_shift_id'] = $data['status'] === 'off' ? null : ($data['work_shift_id'] ?? null);
        EmployeeWorkSchedule::query()->updateOrCreate(
            ['employee_id' => $data['employee_id'], 'work_date' => $data['work_date']],
            ['work_shift_id' => $data['work_shift_id'], 'status' => $data['status']]
        );

        return back()->with('success', 'Jadwal kerja berhasil disimpan.');
    }

    public function leaveRequests(): View
    {
        return view('hris.leave-requests', [
            'employees' => Employee::query()->where('employment_status', 'active')->orderBy('name')->get(),
            'requests' => EmployeeLeaveRequest::query()->with('employee.user.companyUnit')->latest('start_date')->latest('id')->get(),
        ]);
    }

    public function storeLeaveRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type' => ['required', Rule::in(['permission', 'sick', 'leave'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('hris/leave-requests', 'public');
        }
        unset($data['attachment']);
        EmployeeLeaveRequest::query()->create($data);

        return back()->with('success', 'Pengajuan izin berhasil dicatat.');
    }

    public function reviewLeaveRequest(Request $request, EmployeeLeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);
        $leaveRequest->update($data + ['reviewed_by' => (int) $request->session()->get('user_id'), 'reviewed_at' => now()]);

        return back()->with('success', 'Status pengajuan izin berhasil diperbarui.');
    }

    public function destroyLeaveRequest(EmployeeLeaveRequest $leaveRequest): RedirectResponse
    {
        if ($leaveRequest->attachment_path) {
            Storage::disk('public')->delete($leaveRequest->attachment_path);
        }
        $leaveRequest->delete();

        return back()->with('success', 'Pengajuan izin berhasil dihapus.');
    }

    public function salaryMasters(): View
    {
        return view('hris.salary-masters', [
            'employees' => Employee::query()->where('employment_status', 'active')->orderBy('name')->get(),
            'salaryMasters' => EmployeeSalaryMaster::query()->with('employee.user.companyUnit')->orderByDesc('effective_date')->orderBy('employee_id')->get(),
        ]);
    }

    public function storeSalaryMaster(Request $request): RedirectResponse
    {
        $data = $this->validateSalaryMaster($request);
        EmployeeSalaryMaster::query()->create($data);

        return back()->with('success', 'Riwayat master gaji berhasil ditambahkan.');
    }

    public function updateSalaryMaster(Request $request, EmployeeSalaryMaster $salaryMaster): RedirectResponse
    {
        $salaryMaster->update($this->validateSalaryMaster($request, false));

        return back()->with('success', 'Master gaji berhasil diperbarui.');
    }

    public function destroySalaryMaster(EmployeeSalaryMaster $salaryMaster): RedirectResponse
    {
        if (EmployeePayroll::query()->where('employee_id', $salaryMaster->employee_id)->where('period', '>=', $salaryMaster->effective_date->format('Y-m'))->exists()) {
            return back()->with('error', 'Riwayat gaji sudah digunakan payroll dan tidak dapat dihapus.');
        }
        $salaryMaster->delete();

        return back()->with('success', 'Riwayat master gaji berhasil dihapus.');
    }

    public function payroll(Request $request): View
    {
        $period = $this->validatedPeriod($request);
        $periodKey = sprintf('%04d-%02d', $period['year'], $period['month']);

        return view('hris.payroll', [
            'month' => $period['month'], 'year' => $period['year'], 'period' => $periodKey,
            'payrolls' => EmployeePayroll::query()->with('employee.user.companyUnit')->where('period', $periodKey)->orderBy('employee_id')->get(),
        ]);
    }

    public function generatePayroll(Request $request): RedirectResponse
    {
        $period = $this->validatedPeriod($request, true);
        $periodKey = sprintf('%04d-%02d', $period['year'], $period['month']);
        $periodEnd = Carbon::createFromDate($period['year'], $period['month'], 1)->endOfMonth();

        DB::transaction(function () use ($periodKey, $periodEnd, $request): void {
            $employees = Employee::query()->where('employment_status', 'active')->orderBy('id')->get();
            foreach ($employees as $employee) {
                $salary = EmployeeSalaryMaster::query()->where('employee_id', $employee->id)
                    ->whereDate('effective_date', '<=', $periodEnd->toDateString())->orderByDesc('effective_date')->first();
                if (! $salary) continue;

                $payroll = EmployeePayroll::query()->where('employee_id', $employee->id)->where('period', $periodKey)->lockForUpdate()->first();
                if ($payroll && $payroll->status !== 'draft') continue;

                $attendanceDays = EmployeeAttendance::query()->where('employee_id', $employee->id)
                    ->whereBetween('attendance_date', [$periodKey . '-01', $periodEnd->toDateString()])->whereNotNull('check_in_at')->count();
                $monthStart = Carbon::createFromFormat('Y-m-d', $periodKey . '-01')->startOfDay();
                $attendanceRows = EmployeeAttendance::query()->where('employee_id', $employee->id)
                    ->whereBetween('attendance_date', [$monthStart->toDateString(), $periodEnd->toDateString()])
                    ->whereNotNull('check_in_at')->get(['attendance_date', 'check_in_at']);
                $weekdayAttendanceDays = $attendanceRows->filter(fn (EmployeeAttendance $attendance): bool => ! $attendance->attendance_date->isSunday())->count();
                $sundayAttendanceDays = $attendanceRows->filter(fn (EmployeeAttendance $attendance): bool => $attendance->attendance_date->isSunday())->count();
                $scheduleRows = EmployeeWorkSchedule::query()->with('shift:id,start_time')
                    ->where('employee_id', $employee->id)
                    ->whereBetween('work_date', [$monthStart->toDateString(), $periodEnd->toDateString()])
                    ->where('status', 'scheduled')->get()->keyBy(fn (EmployeeWorkSchedule $schedule) => $schedule->work_date->toDateString());
                $lateMinutes = $attendanceRows->sum(function (EmployeeAttendance $attendance) use ($scheduleRows): int {
                    $shift = $scheduleRows->get($attendance->attendance_date->toDateString())?->shift;
                    if (! $shift) return 0;
                    $scheduledStart = Carbon::parse($attendance->attendance_date->toDateString() . ' ' . $shift->start_time);
                    return $attendance->check_in_at->greaterThan($scheduledStart)
                        ? (int) $scheduledStart->diffInMinutes($attendance->check_in_at)
                        : 0;
                });
                $leaveDays = EmployeeLeaveRequest::query()->where('employee_id', $employee->id)->where('status', 'approved')
                    ->whereDate('start_date', '<=', $periodEnd->toDateString())->whereDate('end_date', '>=', $monthStart->toDateString())->get()
                    ->sum(function (EmployeeLeaveRequest $leave) use ($monthStart, $periodEnd): int {
                        $overlapStart = $leave->start_date->greaterThan($monthStart) ? $leave->start_date : $monthStart;
                        $overlapEnd = $leave->end_date->lessThan($periodEnd) ? $leave->end_date : $periodEnd;
                        return max(0, $overlapStart->diffInDays($overlapEnd) + 1);
                    });
                $bonus = (float) EmployeeBonus::query()->where('employee_id', $employee->id)->where('period', $periodKey)->sum('amount');
                $dynamicComponents = collect($salary->dynamic_components ?? [])
                    ->map(function (array $component): array {
                        return [
                            'name' => (string) ($component['name'] ?? ''),
                            'rate' => (float) ($component['rate'] ?? 0),
                            'quantity' => 0,
                            'total' => 0,
                        ];
                    })
                    ->filter(fn (array $component): bool => $component['name'] !== '')
                    ->values()
                    ->all();
                if ($payroll?->dynamic_components) {
                    $existingComponents = collect($payroll->dynamic_components)->keyBy('name');
                    $dynamicComponents = collect($dynamicComponents)->map(function (array $component) use ($existingComponents): array {
                        $existing = $existingComponents->get($component['name']);
                        $component['quantity'] = (float) ($existing['quantity'] ?? 0);
                        $component['total'] = (float) ($component['quantity'] * $component['rate']);
                        return $component;
                    })->all();
                }
                $fields = [
                    'attendance_days' => $attendanceDays,
                    'weekday_attendance_days' => $weekdayAttendanceDays,
                    'sunday_attendance_days' => $sundayAttendanceDays,
                    'leave_days' => $leaveDays,
                    'late_minutes' => $lateMinutes,
                    'payroll_type' => $salary->payroll_type,
                    'base_salary' => $salary->payroll_type === 'staff' ? $salary->base_salary : 0,
                    'tenure_allowance' => $salary->tenure_allowance,
                    'communication_allowance' => $salary->communication_allowance,
                    'transport_allowance' => $salary->transport_allowance,
                    'meal_allowance' => $salary->meal_allowance,
                    'insurance_allowance' => $salary->insurance_allowance,
                    'position_allowance' => $salary->position_allowance,
                    'weekday_attendance_amount' => $salary->payroll_type === 'freelance'
                        ? round($weekdayAttendanceDays * (float) $salary->weekday_attendance_amount, 2)
                        : 0,
                    'sunday_attendance_amount' => round($sundayAttendanceDays * (float) $salary->sunday_attendance_amount, 2),
                    'insurance_deduction' => $salary->insurance_deduction,
                    'zakat_deduction' => $salary->zakat_deduction,
                    'dynamic_components' => $dynamicComponents,
                    'bonus_total' => $payroll?->status === 'draft' ? (float) $payroll->bonus_total : $bonus,
                    'generated_by' => (int) $request->session()->get('user_id'),
                ];
                $payroll ??= new EmployeePayroll(['employee_id' => $employee->id, 'period' => $periodKey]);
                $payroll->fill($fields);
                $this->recalculatePayroll($payroll);
                $payroll->save();
            }
        });

        return redirect()->route('hris.payroll.index', ['bulan' => $period['month'], 'tahun' => $period['year']])->with('success', 'Payroll draft berhasil dibuat atau diperbarui untuk pegawai yang memiliki master gaji aktif.');
    }

    public function updatePayroll(Request $request, EmployeePayroll $payroll): RedirectResponse
    {
        abort_if($payroll->status !== 'draft', 422, 'Payroll yang sudah difinalisasi tidak dapat diedit.');
        $data = $request->validate([
            'overtime_amount' => ['nullable', 'numeric', 'min:0'],
            'other_additions' => ['nullable', 'numeric', 'min:0'],
            'bonus_total' => ['nullable', 'numeric', 'min:0'],
            'loan_deduction' => ['nullable', 'numeric', 'min:0'],
            'zakat_deduction' => ['nullable', 'numeric', 'min:0'],
            'other_deductions' => ['nullable', 'numeric', 'min:0'],
            'dynamic_components' => ['nullable', 'array'],
            'dynamic_components.*.name' => ['required', 'string', 'max:255'],
            'dynamic_components.*.rate' => ['required', 'numeric', 'min:0'],
            'dynamic_components.*.quantity' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        if (! empty($data['dynamic_components'])) {
            $data['dynamic_components'] = collect($data['dynamic_components'])
                ->map(function (array $component): array {
                    $quantity = (float) $component['quantity'];
                    $rate = (float) $component['rate'];
                    return [
                        'name' => $component['name'],
                        'rate' => $rate,
                        'quantity' => $quantity,
                        'total' => round($quantity * $rate, 2),
                    ];
                })->values()->all();
        }
        $payroll->fill($data);
        $this->recalculatePayroll($payroll);
        $payroll->save();

        return back()->with('success', 'Komponen payroll berhasil diperbarui.');
    }

    public function updatePayrollStatus(Request $request, EmployeePayroll $payroll): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['finalized', 'paid'])]]);
        if ($data['status'] === 'paid' && $payroll->status !== 'finalized') {
            return back()->with('error', 'Payroll harus difinalisasi sebelum ditandai dibayar.');
        }
        $payroll->update(['status' => $data['status']]);

        return back()->with('success', 'Status payroll berhasil diperbarui.');
    }

    public function bonuses(Request $request): View
    {
        $period = $this->validatedPeriod($request);
        $periodKey = sprintf('%04d-%02d', $period['year'], $period['month']);

        return view('hris.bonuses', [
            'month' => $period['month'], 'year' => $period['year'], 'period' => $periodKey,
            'employees' => Employee::query()->where('employment_status', 'active')->orderBy('name')->get(),
            'bonuses' => EmployeeBonus::query()->with('employee.user.companyUnit')->where('period', $periodKey)->orderByDesc('id')->get(),
        ]);
    }

    public function storeBonus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'period' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['required', 'string', 'max:255'],
        ]);
        $data['created_by'] = (int) $request->session()->get('user_id');
        EmployeeBonus::query()->create($data);

        return back()->with('success', 'Bonus berhasil dicatat.');
    }

    public function updateBonus(Request $request, EmployeeBonus $bonus): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'description' => ['required', 'string', 'max:255']]);
        $bonus->update($data);

        return back()->with('success', 'Bonus berhasil diperbarui.');
    }

    public function destroyBonus(EmployeeBonus $bonus): RedirectResponse
    {
        if (EmployeePayroll::query()->where('employee_id', $bonus->employee_id)->where('period', $bonus->period)->where('status', '!=', 'draft')->exists()) {
            return back()->with('error', 'Bonus ini sudah termasuk payroll final dan tidak dapat dihapus.');
        }
        $bonus->delete();

        return back()->with('success', 'Bonus berhasil dihapus. Generate ulang payroll draft untuk memperbarui total bonus.');
    }

    private function validateSalaryMaster(Request $request, bool $includeEmployee = true): array
    {
        $rules = [
            'effective_date' => ['required', 'date'],
            'payroll_type' => ['required', Rule::in(['staff', 'freelance'])],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'tenure_allowance' => ['nullable', 'numeric', 'min:0'],
            'communication_allowance' => ['nullable', 'numeric', 'min:0'],
            'transport_allowance' => ['nullable', 'numeric', 'min:0'],
            'meal_allowance' => ['nullable', 'numeric', 'min:0'],
            'insurance_allowance' => ['nullable', 'numeric', 'min:0'],
            'position_allowance' => ['nullable', 'numeric', 'min:0'],
            'sunday_attendance_amount' => ['nullable', 'numeric', 'min:0'],
            'weekday_attendance_amount' => ['nullable', 'numeric', 'min:0'],
            'insurance_deduction' => ['nullable', 'numeric', 'min:0'],
            'zakat_deduction' => ['nullable', 'numeric', 'min:0'],
            'dynamic_components' => ['nullable', 'array'],
            'dynamic_components.*.name' => ['required', 'string', 'max:255'],
            'dynamic_components.*.rate' => ['required', 'numeric', 'min:0'],
            'is_verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
        if ($includeEmployee) {
            $rules['employee_id'] = ['required', 'integer', 'exists:employees,id'];
        }
        $data = $request->validate($rules);
        $data['is_verified'] = (bool) ($data['is_verified'] ?? false);
        $data['base_salary'] = (float) ($data['base_salary'] ?? 0);
        $data['dynamic_components'] = collect($data['dynamic_components'] ?? [])
            ->filter(fn (array $component): bool => trim($component['name']) !== '')
            ->map(fn (array $component): array => [
                'name' => trim($component['name']),
                'rate' => (float) $component['rate'],
            ])
            ->values()->all();

        return $data;
    }

    private function validatedPeriod(Request $request, bool $required = false): array
    {
        $data = $request->validate([
            'bulan' => [$required ? 'required' : 'nullable', 'integer', 'between:1,12'],
            'tahun' => [$required ? 'required' : 'nullable', 'integer', 'between:2000,2100'],
        ]);

        return ['month' => (int) ($data['bulan'] ?? now()->month), 'year' => (int) ($data['tahun'] ?? now()->year)];
    }

    private function recalculatePayroll(EmployeePayroll $payroll): void
    {
        $dynamicTotal = collect($payroll->dynamic_components ?? [])
            ->sum(fn (array $component): float => (float) ($component['total'] ?? ((float) ($component['quantity'] ?? 0) * (float) ($component['rate'] ?? 0))));
        $payroll->gross_total = round(
            (float) $payroll->base_salary + (float) $payroll->weekday_attendance_amount + (float) $payroll->sunday_attendance_amount
            + (float) $payroll->tenure_allowance + (float) $payroll->communication_allowance
            + (float) $payroll->transport_allowance + (float) $payroll->meal_allowance + (float) $payroll->insurance_allowance
            + (float) $payroll->position_allowance + (float) $payroll->overtime_amount + (float) $payroll->other_additions
            + (float) $payroll->bonus_total + $dynamicTotal,
            2
        );
        $payroll->deduction_total = round(
            (float) $payroll->loan_deduction + (float) $payroll->insurance_deduction + (float) $payroll->zakat_deduction + (float) $payroll->other_deductions,
            2
        );
        $payroll->net_total = max(0, round((float) $payroll->gross_total - (float) $payroll->deduction_total, 2));
    }
}
