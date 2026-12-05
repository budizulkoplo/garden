<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeaveRequest;
use App\Models\EmployeePayroll;
use App\Models\EmployeeWorkSchedule;
use App\Models\PosPreOrder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    public function login(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('login')) {
            $user = User::query()->with(['employee', 'companyUnit'])->find($request->session()->get('user_id'));
            if (
                $user?->is_active
                && ! $user->is_system_admin
                && $user->employee?->employment_status === 'active'
                && $user->companyUnit?->is_active
            ) {
                return redirect()->route('mobile.dashboard');
            }
        }

        return view('mobile.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('username', trim($credentials['username']))
            ->where('is_active', true)
            ->where('is_system_admin', false)
            ->whereNotNull('company_unit_id')
            ->with(['employee', 'companyUnit'])
            ->first();

        if (
            ! $user
            || ! Hash::check($credentials['password'], $user->password)
            || ! $user->employee
            || $user->employee->employment_status !== 'active'
            || ! $user->companyUnit?->is_active
        ) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah, atau akun pegawai belum aktif.');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put([
            'login' => true,
            'user_id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'level' => $user->level,
            'foto' => $user->foto,
            'email' => $user->email,
            'company_unit_id' => $user->company_unit_id,
        ]);
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('mobile.dashboard')->with('success', 'Selamat datang di Garden Mobile.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('mobile.login')->with('success', 'Anda berhasil keluar.');
    }

    public function dashboard(Request $request): View
    {
        $employee = $this->employee($request);
        $today = now(self::BUSINESS_TIMEZONE)->toDateString();
        $unitId = (int) $request->session()->get('company_unit_id');

        return view('mobile.dashboard', [
            'employee' => $employee,
            'todayAttendance' => EmployeeAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $today)
                ->first(),
            'todaySchedule' => EmployeeWorkSchedule::query()
                ->with('shift')
                ->where('employee_id', $employee->id)
                ->whereDate('work_date', $today)
                ->first(),
            'pendingLeaveCount' => EmployeeLeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->where('status', 'pending')
                ->count(),
            'latestPayroll' => EmployeePayroll::query()
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['finalized', 'paid'])
                ->orderByDesc('period')
                ->first(),
            'upcomingPreOrders' => PosPreOrder::query()
                ->with(['items', 'customItems'])
                ->where('company_unit_id', $unitId)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->orderBy('pickup_at')
                ->limit(4)
                ->get(),
        ]);
    }

    public function attendance(Request $request): View
    {
        $employee = $this->employee($request);

        return view('mobile.attendance', [
            'employee' => $employee,
            'todayAttendance' => EmployeeAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', now(self::BUSINESS_TIMEZONE)->toDateString())
                ->first(),
            'attendanceHistory' => EmployeeAttendance::query()
                ->where('employee_id', $employee->id)
                ->orderByDesc('attendance_date')
                ->limit(31)
                ->get(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $data = $this->validateAttendance($request);
        $employee = $this->employee($request);
        $today = now(self::BUSINESS_TIMEZONE)->toDateString();

        if (EmployeeAttendance::query()->where('employee_id', $employee->id)->whereDate('attendance_date', $today)->exists()) {
            throw ValidationException::withMessages(['attendance' => 'Presensi masuk hari ini sudah tercatat.']);
        }

        $photoPath = $request->file('photo')->store('hris/attendance', 'public');
        EmployeeAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $today,
            'check_in_at' => now(),
            'check_in_latitude' => $data['latitude'],
            'check_in_longitude' => $data['longitude'],
            'check_in_photo_path' => $photoPath,
            'status' => 'present',
            'source' => 'mobile',
        ]);

        return back()->with('success', 'Presensi masuk berhasil dicatat.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $data = $this->validateAttendance($request);
        $employee = $this->employee($request);
        $attendance = EmployeeAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', now(self::BUSINESS_TIMEZONE)->toDateString())
            ->first();

        if (! $attendance || ! $attendance->check_in_at) {
            throw ValidationException::withMessages(['attendance' => 'Presensi masuk belum tercatat hari ini.']);
        }
        if ($attendance->check_out_at) {
            throw ValidationException::withMessages(['attendance' => 'Presensi pulang hari ini sudah tercatat.']);
        }

        $photoPath = $request->file('photo')->store('hris/attendance', 'public');
        $attendance->update([
            'check_out_at' => now(),
            'check_out_latitude' => $data['latitude'],
            'check_out_longitude' => $data['longitude'],
            'check_out_photo_path' => $photoPath,
        ]);

        return back()->with('success', 'Presensi pulang berhasil dicatat.');
    }

    public function leaveRequests(Request $request): View
    {
        $employee = $this->employee($request);

        return view('mobile.leave-requests', [
            'employee' => $employee,
            'requests' => EmployeeLeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->latest('start_date')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function storeLeaveRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'leave_type' => ['required', Rule::in(['permission', 'sick', 'leave'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $employee = $this->employee($request);
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('hris/leave-requests', 'public');
        }
        unset($data['attachment']);
        $data['employee_id'] = $employee->id;

        EmployeeLeaveRequest::query()->create($data);

        return redirect()->route('mobile.leave-requests')->with('success', 'Pengajuan izin berhasil dikirim.');
    }

    public function preOrders(Request $request): View
    {
        $unitId = (int) $request->session()->get('company_unit_id');

        return view('mobile.preorders', [
            'employee' => $this->employee($request),
            'orders' => PosPreOrder::query()
                ->with(['items', 'customItems'])
                ->where('company_unit_id', $unitId)
                ->orderByDesc('pickup_at')
                ->paginate(15),
        ]);
    }

    public function payroll(Request $request): View
    {
        $employee = $this->employee($request);

        return view('mobile.payroll', [
            'employee' => $employee,
            'payrolls' => EmployeePayroll::query()
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['finalized', 'paid'])
                ->orderByDesc('period')
                ->paginate(12),
        ]);
    }

    public function payrollSlip(Request $request, EmployeePayroll $payroll): View
    {
        $employee = $this->employee($request);
        $payroll = EmployeePayroll::query()
            ->with('employee')
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['finalized', 'paid'])
            ->findOrFail($payroll->id);

        return view('mobile.payroll-slip', [
            'employee' => $employee,
            'payroll' => $payroll,
        ]);
    }

    private function employee(Request $request): Employee
    {
        return $request->attributes->get('mobileEmployee');
    }

    private function validateAttendance(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }
}
