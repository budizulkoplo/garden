<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\IngredientPurchase;
use App\Models\OperationalExpense;
use App\Models\PosPreOrder;
use App\Models\PosPreOrderPayment;
use App\Models\PosSale;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_report_summarizes_transactions_by_their_selected_transaction_dates(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'DAILY-UNIT',
            'name' => 'Daily Report Unit',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'daily-report-admin',
            'name' => 'Daily Report Admin',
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
        $date = '2026-12-14';

        PosSale::query()->create([
            'company_unit_id' => $unit->id,
            'invoice_number' => 'POS-DAILY-001',
            'sale_date' => Carbon::parse($date.' 09:00:00'),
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
            'order_number' => 'PRE-DAILY-001',
            'pickup_at' => Carbon::parse($date)->addDay(),
            'customer_name' => 'Customer PO',
            'status' => 'reserved',
            'subtotal' => 500,
            'discount' => 0,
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
            'paid_at' => Carbon::parse($date.' 10:00:00'),
        ]);
        $preOrder->payments()->create([
            'company_unit_id' => $unit->id,
            'user_id' => $user->id,
            'payment_type' => 'settlement',
            'payment_method' => 'cash',
            'amount' => 100,
            'paid_at' => Carbon::parse($date)->addDay()->setTime(10, 0),
        ]);

        $cashPurchase = IngredientPurchase::query()->create([
            'company_unit_id' => $unit->id,
            'invoice_number' => 'BLI-DAILY-CASH',
            'purchase_date' => $date,
            'supplier_name' => 'Supplier Tunai',
            'total' => 80,
            'payment_method' => 'cash',
            'paid_amount' => 80,
            'created_by' => $user->id,
        ]);
        $cashPurchase->payments()->create([
            'company_unit_id' => $unit->id,
            'user_id' => $user->id,
            'amount' => 80,
            'paid_at' => Carbon::parse($date.' 12:00:00'),
        ]);
        $tempoPurchase = IngredientPurchase::query()->create([
            'company_unit_id' => $unit->id,
            'invoice_number' => 'BLI-DAILY-TEMPO',
            'purchase_date' => $date,
            'supplier_name' => 'Supplier Tempo',
            'total' => 100,
            'payment_method' => 'tempo',
            'paid_amount' => 30,
            'created_by' => $user->id,
        ]);
        $tempoPurchase->payments()->create([
            'company_unit_id' => $unit->id,
            'user_id' => $user->id,
            'amount' => 30,
            'paid_at' => Carbon::parse($date.' 11:00:00'),
        ]);
        OperationalExpense::query()->create([
            'company_unit_id' => $unit->id,
            'expense_date' => $date,
            'category' => 'Utilitas',
            'description' => 'Listrik toko',
            'amount' => 25,
            'payment_method' => 'cash',
            'created_by' => $user->id,
        ]);

        $this->withSession($session)
            ->get(route('reports.daily', ['date' => $date]))
            ->assertOk()
            ->assertSee('Laporan Harian')
            ->assertSee('report-print-header', false)
            ->assertSee('class="report-print-summary"', false)
            ->assertSee('Tanggal cetak')
            ->assertSee('Rincian Pembayaran Penjualan berdasarkan Metode')
            ->assertSee('Cetak rekapan')
            ->assertSee('QRIS')
            ->assertSee('Belanja stok (faktur)')
            ->assertSee('Pembayaran supplier')
            ->assertSee('Pengeluaran operasional')
            ->assertSee('Sisa pendapatan setelah belanja & operasional')
            ->assertSee('Laporan Harian')
            ->assertViewHas('posSalesTotal', 150.0)
            ->assertViewHas('preOrderDpTotal', 400.0)
            ->assertViewHas('preOrderSettlementTotal', 0.0)
            ->assertViewHas('preOrderSalesTotal', 100.0)
            ->assertViewHas('recognizedSalesTotal', 250.0)
            ->assertViewHas('materialTalanganTotal', 350.0)
            ->assertViewHas('discountTotal', 20.0)
            ->assertViewHas('paymentMethodRows', function ($rows): bool {
                $cash = $rows->firstWhere('method', 'cash');
                $transfer = $rows->firstWhere('method', 'transfer');
                $qris = $rows->firstWhere('method', 'qris');

                return $cash['pos_count'] === 1
                    && $cash['pos_total'] === 200.0
                    && $transfer['preorder_count'] === 1
                    && $transfer['preorder_total'] === 400.0
                    && $qris['total'] === 0.0;
            })
            ->assertViewHas('purchasesTotal', 180.0)
            ->assertViewHas('supplierPaymentsTotal', 110.0)
            ->assertViewHas('operationalExpensesTotal', 25.0)
            ->assertViewHas('dailyNetTotal', 45.0)
            ->assertViewHas('transactions', fn ($transactions) => $transactions->count() === 7);

        $this->withSession($session)
            ->get(route('reports.daily', ['date' => $date, 'print' => 'recap']))
            ->assertOk()
            ->assertSee('Rekapan Pembayaran')
            ->assertSee('<title>Cetak rekapan</title>', false)
            ->assertSee('onclick="window.print()"', false)
            ->assertSee('POS · 1 transaksi')
            ->assertSee('PO · 1 pembayaran')
            ->assertSee('Total seluruh metode')
            ->assertSee('Rincian pendapatan')
            ->assertSee('Rincian pengeluaran dan belanja')
            ->assertSee('POS-DAILY-001')
            ->assertSee('BLI-DAILY-CASH')
            ->assertSee('Listrik toko')
            ->assertSee('Total pendapatan')
            ->assertSee('Total belanja stok')
            ->assertSee('Total operasional')
            ->assertSee('Sisa pendapatan bersih')
            ->assertSee('Rp 45');

        $this->withSession($session)
            ->get(route('reports.daily', ['date' => Carbon::parse($date)->addDay()->toDateString()]))
            ->assertOk()
            ->assertViewHas('preOrderSettlementTotal', 100.0)
            ->assertViewHas('preOrderSalesTotal', 100.0)
            ->assertViewHas('materialTalanganTotal', 0.0)
            ->assertViewHas('transactions', fn ($transactions) => $transactions->count() === 1);
    }
}
