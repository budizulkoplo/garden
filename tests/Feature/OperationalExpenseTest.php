<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\OperationalExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OperationalExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_menu_records_unit_scoped_operational_expenses_and_reports_them(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'EXP-UNIT-A',
            'name' => 'Expense Unit A',
            'is_active' => true,
        ]);
        $otherUnit = CompanyUnit::query()->create([
            'code' => 'EXP-UNIT-B',
            'name' => 'Expense Unit B',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'expense-admin',
            'name' => 'Expense Admin',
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

        $response = $this->withSession($session)->post(route('expenses.store'), [
            'expense_date' => today()->toDateString(),
            'category' => 'Utilitas',
            'description' => 'Tagihan listrik',
            'amount' => 125000,
            'payment_method' => 'transfer',
            'notes' => 'Pembayaran bulanan',
        ]);
        $response->assertRedirect(route('expenses.index'));
        $this->assertDatabaseHas('operational_expenses', [
            'company_unit_id' => $unit->id,
            'category' => 'Utilitas',
            'description' => 'Tagihan listrik',
            'amount' => 125000,
            'payment_method' => 'transfer',
        ]);

        OperationalExpense::query()->withoutGlobalScopes()->create([
            'company_unit_id' => $otherUnit->id,
            'expense_date' => today()->toDateString(),
            'category' => 'Lainnya',
            'description' => 'Pengeluaran unit lain',
            'amount' => 50000,
            'payment_method' => 'cash',
            'created_by' => $user->id,
        ]);

        $this->withSession($session)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Pengeluaran Operasional')
            ->assertSee('Tagihan listrik')
            ->assertSee('Pengeluaran bulan ini: Rp 125.000')
            ->assertSee('Kasir')
            ->assertSee('Belanja Stok')
            ->assertSee('Hutang Supplier')
            ->assertDontSee('Pengeluaran unit lain');

        $financialReport = $this->withSession($session)
            ->get(route('reports.financial', ['period' => 'daily', 'date' => today()->toDateString()]))
            ->assertOk();
        $this->assertSame(today()->toDateString(), $financialReport->viewData('rangeStart'));
        $this->assertSame(today()->toDateString(), $financialReport->viewData('rangeEnd'));
        $this->assertSame(125000.0, (float) OperationalExpense::query()->sum('amount'));
        $this->assertSame(125000.0, (float) OperationalExpense::query()
            ->whereDate('expense_date', today()->toDateString())
            ->sum('amount'));
        $this->assertSame(125000.0, $financialReport->viewData('operationalExpenses'));
        $this->assertSame(-125000.0, $financialReport->viewData('netProfit'));

        $cashierRole = Role::findByName('cashier', 'web');
        $this->assertTrue($cashierRole->hasPermissionTo('garden.purchases'));
        $this->assertTrue($cashierRole->hasPermissionTo('garden.expenses'));
    }
}
