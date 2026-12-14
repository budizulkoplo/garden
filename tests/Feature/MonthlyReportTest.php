<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\IngredientPurchase;
use App\Models\OperationalExpense;
use App\Models\PosPreOrder;
use App\Models\PosSale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_report_has_a_row_for_every_day_and_splits_pre_order_revenue_by_payment_type(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'MONTH-UNIT',
            'name' => 'Monthly Report Unit',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'monthly-report-admin',
            'name' => 'Monthly Report Admin',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'admin',
            'is_active' => true,
            'is_system_admin' => true,
        ]);
        $session = [
            'login' => true,
            'name' => $user->name,
            'level' => 'admin',
            'user_id' => $user->id,
            'company_unit_id' => $unit->id,
        ];
        $firstDate = '2026-12-14';
        $secondDate = '2026-12-15';

        PosSale::query()->create([
            'company_unit_id' => $unit->id,
            'invoice_number' => 'POS-MONTH-001',
            'sale_date' => Carbon::parse($firstDate.' 09:00:00'),
            'subtotal' => 220,
            'discount' => 20,
            'discount_type' => 'amount',
            'discount_value' => 20,
            'total' => 200,
            'material_talangan' => 50,
            'amount_received' => 200,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => 'paid',
        ]);

        $preOrder = PosPreOrder::query()->create([
            'company_unit_id' => $unit->id,
            'order_number' => 'PRE-MONTH-001',
            'pickup_at' => Carbon::parse($secondDate)->addDay(),
            'customer_name' => 'Monthly Report Customer',
            'status' => 'reserved',
            'subtotal' => 520,
            'discount' => 20,
            'total' => 500,
            'material_talangan' => 300,
            'amount_paid' => 500,
            'payment_status' => 'paid',
        ]);
        $preOrder->payments()->create([
            'company_unit_id' => $unit->id,
            'user_id' => $user->id,
            'payment_type' => 'dp',
            'payment_method' => 'transfer',
            'amount' => 400,
            'paid_at' => Carbon::parse($firstDate.' 10:00:00'),
        ]);
        $preOrder->payments()->create([
            'company_unit_id' => $unit->id,
            'user_id' => $user->id,
            'payment_type' => 'settlement',
            'payment_method' => 'cash',
            'amount' => 100,
            'paid_at' => Carbon::parse($secondDate.' 10:00:00'),
        ]);

        IngredientPurchase::query()->create([
            'company_unit_id' => $unit->id,
            'invoice_number' => 'BLI-MONTH-001',
            'purchase_date' => $firstDate,
            'supplier_name' => 'Supplier',
            'total' => 80,
            'payment_method' => 'cash',
            'paid_amount' => 80,
            'created_by' => $user->id,
        ]);
        OperationalExpense::query()->create([
            'company_unit_id' => $unit->id,
            'expense_date' => $firstDate,
            'category' => 'Utilitas',
            'description' => 'Listrik toko',
            'amount' => 25,
            'payment_method' => 'cash',
            'created_by' => $user->id,
        ]);

        $this->withSession($session)
            ->get(route('reports.monthly', ['month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Laporan Bulanan')
            ->assertSee('Desember 2026')
            ->assertSee('31 hari')
            ->assertViewHas('dailyRows', function ($rows) use ($firstDate, $secondDate): bool {
                $first = $rows->firstWhere('date', $firstDate);
                $second = $rows->firstWhere('date', $secondDate);
                $emptyDay = $rows->firstWhere('date', '2026-12-16');

                return $rows->count() === 31
                    && $first['sales'] === 150.0
                    && $first['dp'] === 100.0
                    && $first['discount'] === 30.0
                    && $first['purchases'] === 80.0
                    && $first['expenses'] === 25.0
                    && $first['net_total'] === 145.0
                    && $second['sales'] === 100.0
                    && $second['dp'] === 0.0
                    && $second['discount'] === 10.0
                    && $second['net_total'] === 100.0
                    && $emptyDay['net_total'] === 0.0;
            });
    }

    public function test_monthly_report_rejects_invalid_month_or_year(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'MONTH-VALIDATION',
            'name' => 'Monthly Validation Unit',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'monthly-validation-admin',
            'name' => 'Monthly Validation Admin',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'admin',
            'is_active' => true,
            'is_system_admin' => true,
        ]);

        $this->withSession([
            'login' => true,
            'name' => $user->name,
            'level' => 'admin',
            'user_id' => $user->id,
            'company_unit_id' => $unit->id,
        ])->get(route('reports.monthly', ['month' => 13, 'year' => 1999]))
            ->assertSessionHasErrors(['month', 'year']);
    }
}
