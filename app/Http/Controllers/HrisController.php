<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrisController extends Controller
{
    private const SECTIONS = [
        'work-hours' => ['title' => 'Jam Kerja', 'icon' => 'fa-clock-o', 'description' => 'Atur jam masuk, jam pulang, dan aturan waktu kerja pegawai.'],
        'attendance' => ['title' => 'Data Absensi', 'icon' => 'fa-fingerprint', 'description' => 'Pantau dan kelola catatan kehadiran pegawai.'],
        'schedules' => ['title' => 'Jadwal Kerja', 'icon' => 'fa-calendar', 'description' => 'Susun jadwal kerja pegawai berdasarkan unit kerja pada akun mereka.'],
        'leave-requests' => ['title' => 'Pengajuan Izin', 'icon' => 'fa-calendar-check-o', 'description' => 'Tinjau pengajuan izin, sakit, dan cuti pegawai.'],
        'salary-masters' => ['title' => 'Master Gaji', 'icon' => 'fa-money', 'description' => 'Kelola komponen dan nilai gaji pegawai.'],
        'payroll' => ['title' => 'Payroll', 'icon' => 'fa-briefcase', 'description' => 'Siapkan perhitungan dan pencatatan pembayaran gaji.'],
        'bonuses' => ['title' => 'Bonus', 'icon' => 'fa-gift', 'description' => 'Catat bonus dan insentif pegawai.'],
    ];

    public function employees(): View
    {
        return view('hris.employees', [
            'employees' => Employee::query()->with('user.companyUnit')->orderBy('name')->get(),
            'users' => User::query()->with('employee')->where('is_active', true)->where('is_system_admin', false)->orderBy('name')->get(),
        ]);
    }

    public function attendance(Request $request): View
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        return view('hris.attendance', [
            'bulan' => (int) ($validated['bulan'] ?? now()->month),
            'tahun' => (int) ($validated['tahun'] ?? now()->year),
        ]);
    }

    public function attendanceData(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $start = Carbon::createFromDate((int) $validated['tahun'], (int) $validated['bulan'], 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $employees = Employee::query()->with('user.companyUnit')->orderBy('name')->get();
        $records = EmployeeAttendance::query()
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (EmployeeAttendance $record) => $record->employee_id . '_' . $record->attendance_date->toDateString());

        $days = [];
        $weekdayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        for ($day = 1; $day <= $start->daysInMonth; $day++) {
            $date = $start->copy()->day($day);
            $days[] = [
                'tgl' => $date->toDateString(),
                'nomor' => $day,
                'hari' => $weekdayNames[$date->dayOfWeek],
            ];
        }

        $data = $employees->values()->map(function (Employee $employee, int $index) use ($days, $records): array {
            $attendanceDays = [];
            $totalAttendanceDays = 0;
            $weekdayAttendanceDays = 0;
            $sundayAttendanceDays = 0;
            foreach ($days as $day) {
                $record = $records->get($employee->id . '_' . $day['tgl']);
                $attendanceDays[] = [
                    'tgl' => $day['tgl'],
                    'in' => $record?->check_in_at?->format('H:i:s'),
                    'out' => $record?->check_out_at?->format('H:i:s'),
                    'in_latitude' => $record?->check_in_latitude,
                    'in_longitude' => $record?->check_in_longitude,
                    'in_photo' => $record?->check_in_photo_path ? Storage::disk('public')->url($record->check_in_photo_path) : null,
                    'out_latitude' => $record?->check_out_latitude,
                    'out_longitude' => $record?->check_out_longitude,
                    'out_photo' => $record?->check_out_photo_path ? Storage::disk('public')->url($record->check_out_photo_path) : null,
                    'status' => $record?->status,
                ];

                if ($record?->check_in_at) {
                    $totalAttendanceDays++;
                    if (Carbon::parse($day['tgl'])->isSunday()) {
                        $sundayAttendanceDays++;
                    } else {
                        $weekdayAttendanceDays++;
                    }
                }
            }

            return [
                'no' => $index + 1,
                'nama' => $employee->name,
                'nomor_pegawai' => $employee->employee_number,
                'unitkerja' => $employee->user?->companyUnit?->name ?? 'Unit belum ditautkan',
                'ringkasan_absensi' => [
                    'total_masuk' => $totalAttendanceDays,
                    'hari_biasa_masuk' => $weekdayAttendanceDays,
                    'hari_minggu_masuk' => $sundayAttendanceDays,
                ],
                'hari' => $attendanceDays,
            ];
        });

        return response()->json(['data' => $data, 'days' => $days]);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $this->validateEmployee($request);
        Employee::query()->create($validated);

        return back()->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    public function updateEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $this->validateEmployee($request, $employee);
        $employee->update($validated);

        return back()->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroyEmployee(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return back()->with('success', 'Data pegawai berhasil dihapus. Akun login tetap tersedia.');
    }

    public function section(string $module): View
    {
        abort_unless(isset(self::SECTIONS[$module]), 404);

        return view('hris.section', [
            'section' => self::SECTIONS[$module],
            'module' => $module,
        ]);
    }

    private function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        $userExists = Rule::exists('users', 'id')->where('is_active', true)->where('is_system_admin', false);

        return $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                $userExists,
                Rule::unique('employees', 'user_id')->ignore($employee?->id),
            ],
            'employee_number' => ['required', 'string', 'max:50', Rule::unique('employees', 'employee_number')->ignore($employee?->id)],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'hired_at' => ['nullable', 'date'],
            'employment_status' => ['required', Rule::in(['active', 'inactive', 'resigned'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
