<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeaveRequest;
use App\Models\EmployeePayroll;
use App\Models\PosPreOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeMobilePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_visiting_mobile_dashboard_is_redirected_to_mobile_login(): void
    {
        $this->get(route('mobile.dashboard'))
            ->assertRedirect(route('mobile.login'));
    }

    public function test_mobile_subdomain_login_uses_existing_employee_login_actions(): void
    {
        [, $user] = $this->createEmployeeAccount('MOBILE-SUBDOMAIN', 'mobile-subdomain');
        $subdomainLoginUrl = 'https://mobile.gardensystem.web.id/login';

        $this->get($subdomainLoginUrl)
            ->assertOk()
            ->assertSee('Masuk Garden Mobile')
            ->assertSee('/mobile/login', false);

        $response = $this->post($subdomainLoginUrl, [
            'username' => $user->username,
            'password' => 'employee-password',
        ])->assertRedirect()->assertSessionHas('login', true);

        $this->assertStringContainsString('/mobile', $response->headers->get('Location'));
    }

    public function test_mobile_login_rejects_accounts_without_an_active_employee_link(): void
    {
        [, $inactiveUser, $inactiveEmployee] = $this->createEmployeeAccount('MOBILE-INACTIVE', 'mobile-inactive');
        $inactiveEmployee->update(['employment_status' => 'inactive']);

        $this->post(route('mobile.authenticate'), [
            'username' => $inactiveUser->username,
            'password' => 'employee-password',
        ])->assertSessionHas('error');

        $unit = CompanyUnit::query()->create([
            'code' => 'MOBILE-UNLINKED',
            'name' => 'Unlinked Store',
            'is_active' => true,
        ]);
        $unlinkedUser = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'mobile-unlinked',
            'name' => 'Unlinked Employee',
            'password' => Hash::make('employee-password'),
            'is_active' => true,
            'is_system_admin' => false,
        ]);

        $this->post(route('mobile.authenticate'), [
            'username' => $unlinkedUser->username,
            'password' => 'employee-password',
        ])->assertSessionHas('error');
    }

    public function test_employee_can_login_to_mobile_and_record_gps_photo_attendance(): void
    {
        [$unit, $user, $employee] = $this->createEmployeeAccount('MOBILE-A', 'mobile-ayu');

        $this->get(route('mobile.login'))
            ->assertOk()
            ->assertSee('Garden Mobile')
            ->assertSee('Login Garden System');

        $this->post(route('mobile.authenticate'), [
            'username' => $user->username,
            'password' => 'employee-password',
        ])->assertRedirect(route('mobile.dashboard'));

        $dashboardResponse = $this->get(route('mobile.dashboard'))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertSee('Presensi hari ini')
            ->assertDontSee('Selamat datang di Garden Mobile.')
            ->assertSee('href="/employee-mobile.webmanifest"', false)
            ->assertSee('data-pwa-install aria-label="Install aplikasi Garden Mobile"', false)
            ->assertSee('data-pwa-install', false)
            ->assertSee('data-pwa-install-help', false)
            ->assertSee('.register("/employee-mobile-sw.js", { scope: "/mobile/" })', false)
            ->assertSee('data-attendance-form', false)
            ->assertSee('data-camera-input', false);
        $this->assertMatchesRegularExpression(
            '/<header class="mobile-topbar">(?:(?!<\/header>).)*data-pwa-install/s',
            $dashboardResponse->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*data-pwa-install)(?![^>]*\shidden(?:\s|>))[^>]*>/',
            $dashboardResponse->getContent()
        );
        $this->assertFileExists(public_path('employee-mobile-icons/icon-192.png'));
        $this->assertFileExists(public_path('employee-mobile-icons/icon-512.png'));

        Storage::fake('public');
        $this->post(route('mobile.attendance.check-in'), [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'photo' => UploadedFile::fake()->image('check-in.jpg'),
        ])->assertSessionHas('success');

        $attendance = EmployeeAttendance::query()->firstOrFail();
        $this->assertSame($employee->id, $attendance->employee_id);
        $this->assertNotNull($attendance->check_in_at);
        $this->assertSame('mobile', $attendance->source);
        Storage::disk('public')->assertExists($attendance->check_in_photo_path);

        $this->post(route('mobile.attendance.check-out'), [
            'latitude' => -6.21,
            'longitude' => 106.81,
            'photo' => UploadedFile::fake()->image('check-out.jpg'),
        ])->assertSessionHas('success');

        $this->assertNotNull($attendance->fresh()->check_out_at);
        Storage::disk('public')->assertExists($attendance->fresh()->check_out_photo_path);

        $this->post(route('mobile.leave-requests.store'), [
            'employee_id' => 9999,
            'leave_type' => 'permission',
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'reason' => 'Keperluan keluarga',
        ])->assertRedirect(route('mobile.leave-requests'));

        $this->assertDatabaseHas('employee_leave_requests', [
            'employee_id' => $employee->id,
            'reason' => 'Keperluan keluarga',
        ]);
    }

    public function test_attendance_uses_the_local_calendar_day_after_utc_midnight(): void
    {
        [, $user] = $this->createEmployeeAccount('MOBILE-TIMEZONE', 'mobile-timezone');

        $this->post(route('mobile.authenticate'), [
            'username' => $user->username,
            'password' => 'employee-password',
        ])->assertRedirect(route('mobile.dashboard'));

        Carbon::setTestNow(Carbon::parse('2026-01-10 18:30:00', 'UTC'));
        try {
            $this->post(route('mobile.attendance.check-in'), [
                'latitude' => -6.2,
                'longitude' => 106.8,
                'photo' => UploadedFile::fake()->image('check-in.jpg'),
            ])->assertSessionHas('success');

            $this->assertSame(
                1,
                EmployeeAttendance::query()->whereDate('attendance_date', '2026-01-11')->count()
            );

            $this->get(route('mobile.attendance'))
                ->assertOk()
                ->assertSee('11 Jan 2026')
                ->assertSee('01:30');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_mobile_preorders_are_unit_scoped_and_payroll_is_employee_scoped(): void
    {
        [$unit, $user, $employee] = $this->createEmployeeAccount('MOBILE-A', 'mobile-ayu');
        [, , $otherEmployee] = $this->createEmployeeAccount('MOBILE-B', 'mobile-budi');

        PosPreOrder::withoutGlobalScopes()->create($this->preOrderData($unit, 'PRE-MOBILE-OWN'));
        PosPreOrder::withoutGlobalScopes()->create($this->preOrderData($otherEmployee->user->companyUnit, 'PRE-MOBILE-OTHER'));

        $ownPayroll = EmployeePayroll::query()->create([
            'employee_id' => $employee->id,
            'period' => '2026-10',
            'status' => 'paid',
            'net_total' => 12345,
        ]);
        EmployeePayroll::query()->create([
            'employee_id' => $employee->id,
            'period' => '2026-11',
            'status' => 'draft',
            'net_total' => 99999,
        ]);
        EmployeePayroll::query()->create([
            'employee_id' => $otherEmployee->id,
            'period' => '2026-12',
            'status' => 'paid',
            'net_total' => 88888,
        ]);

        $this->post(route('mobile.authenticate'), [
            'username' => $user->username,
            'password' => 'employee-password',
        ])->assertRedirect(route('mobile.dashboard'));

        $this->get(route('mobile.preorders'))
            ->assertOk()
            ->assertSee('PRE-MOBILE-OWN')
            ->assertDontSee('PRE-MOBILE-OTHER');

        $this->get(route('mobile.payroll'))
            ->assertOk()
            ->assertSee('12.345')
            ->assertDontSee('99.999')
            ->assertDontSee('88.888');

        $this->get(route('mobile.payroll.slip', $ownPayroll))
            ->assertOk()
            ->assertSee('Gaji bersih')
            ->assertSee('12.345');

        $this->get(route('mobile.payroll.slip', EmployeePayroll::query()->where('employee_id', $otherEmployee->id)->firstOrFail()))
            ->assertNotFound();
    }

    private function createEmployeeAccount(string $unitCode, string $username): array
    {
        $unit = CompanyUnit::query()->create([
            'code' => $unitCode,
            'name' => $unitCode . ' Store',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => $username,
            'name' => ucfirst($username),
            'password' => Hash::make('employee-password'),
            'is_active' => true,
            'is_system_admin' => false,
        ]);
        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'employee_number' => strtoupper($unitCode) . '-001',
            'name' => ucfirst($username),
            'employment_status' => 'active',
        ]);

        return [$unit, $user, $employee];
    }

    private function preOrderData(CompanyUnit $unit, string $orderNumber): array
    {
        return [
            'company_unit_id' => $unit->id,
            'order_number' => $orderNumber,
            'pickup_at' => now()->addDay(),
            'customer_name' => 'Customer Test',
            'status' => 'reserved',
            'subtotal' => 100,
            'discount' => 0,
            'total' => 100,
        ];
    }
}
