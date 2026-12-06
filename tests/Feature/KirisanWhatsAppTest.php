<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\PosPreOrder;
use App\Models\PosSale;
use App\Models\Product;
use App\Services\KirisanWhatsAppService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class KirisanWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.kirisan.base_url', 'https://kirisan.test');
        Config::set('services.kirisan.api_token', 'test-account-token');
        Config::set('services.kirisan.whatsapp_token', 'test-channel-token');
        Http::fake([
            'kirisan.test/v1/send' => Http::response([
                'status' => true,
                'channels' => ['whatsapp' => ['status' => true]],
            ]),
        ]);
    }

    public function test_due_reminders_are_grouped_by_unit_and_sent_once_for_h3_and_h1(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 01:00:00', 'UTC'));

        try {
            $unit = CompanyUnit::query()->create([
                'code' => 'TEST-WA',
                'name' => 'Toko Uji',
                'whatsapp_notification_phone' => '+62 812-3456-7890',
                'is_active' => true,
            ]);
            $this->createPreOrder($unit, 'PRE-H3-OPEN', '2026-06-04 10:00:00');
            $this->createPreOrder($unit, 'PRE-H1-OPEN', '2026-06-02 11:00:00');
            $this->createPreOrder($unit, 'PRE-H3-PAID', '2026-06-04 12:00:00', 100, 'reserved');
            $this->createPreOrder($unit, 'PRE-H3-CLOSED', '2026-06-04 13:00:00', 0, 'completed');

            Artisan::call('preorders:send-due-reminders');
            Artisan::call('preorders:send-due-reminders');

            Http::assertSentCount(2);
            Http::assertSent(fn (Request $request): bool => $request->url() === 'https://kirisan.test/v1/send'
                && $request->hasHeader('Authorization', 'Bearer test-account-token')
                && $request->hasHeader('Idempotency-Key', 'due-'.$unit->id.'-2026-06-04-3')
                && $request['target']['whatsapp'] === '6281234567890'
                && str_contains($request['content']['whatsapp']['message']['message'], 'PRE-H3-OPEN')
                && ! str_contains($request['content']['whatsapp']['message']['message'], 'PRE-H3-PAID')
            );
            Http::assertSent(fn (Request $request): bool => str_contains($request['content']['whatsapp']['message']['message'], 'PRE-H1-OPEN')
            );
            $this->assertDatabaseCount('preorder_due_reminder_logs', 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pos_sale_whatsapp_is_deferred_to_cashier_logout_and_preorder_notifications_stay_immediate(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'TEST-WA',
            'name' => 'Toko Uji',
            'whatsapp_notification_phone' => '+62 812-3456-7890',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'username' => 'user-wa-test',
            'name' => 'User WhatsApp',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'cashier',
            'is_active' => true,
            'is_system_admin' => true,
        ]);
        $product = Product::query()->create([
            'company_unit_id' => $unit->id,
            'sku' => 'WA-TEST-1',
            'name' => 'Produk Uji',
            'unit' => 'pcs',
            'cost_price' => 50,
            'selling_price' => 100,
            'stock' => 10,
            'minimum_stock' => 1,
            'track_stock' => true,
            'is_active' => true,
        ]);
        $session = [
            'login' => true,
            'user_id' => $user->id,
            'company_unit_id' => $unit->id,
            'cashier_shift_started_at' => now()->subHour()->toIso8601String(),
            'cashier_shift_id' => 'wa-test-shift',
        ];

        $response = $this->withSession($session)
            ->post(route('preorders.store'), [
                'order_type' => 'product',
                'customer_mode' => 'new',
                'pickup_at' => now()->addDays(4)->format('Y-m-d\TH:i'),
                'customer_name' => 'Customer Uji',
                'customer_phone' => '628111222333',
                'customer_address' => 'Alamat Uji',
                'discount' => 0,
                'items' => [['product_id' => $product->id, 'quantity' => 2]],
            ]);
        $preOrder = PosPreOrder::query()->firstOrFail();
        $response->assertRedirect(route('preorders.receipt', $preOrder));

        $this->withSession($session)
            ->get(route('preorders.receipt', $preOrder))
            ->assertOk()
            ->assertSee('BUKTI PRE-ORDER')
            ->assertSee($preOrder->order_number)
            ->assertSee('Produk Uji')
            ->assertSee('Sisa pembayaran');

        $this->withSession($session)
            ->post(route('pos.store'), [
                'customer_mode' => 'walkin',
                'items' => [[
                    'type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]],
                'discount' => 0,
                'payment_method' => 'cash',
                'amount_received' => 100,
            ])
            ->assertRedirect();

        Http::assertSentCount(1);

        $sale = PosSale::query()->firstOrFail();
        PosSale::withoutGlobalScopes()->create([
            'company_unit_id' => $unit->id,
            'cashier_id' => $user->id,
            'invoice_number' => 'POS-OUTSIDE-SHIFT',
            'sale_date' => now()->subHours(2),
            'total' => 500,
            'amount_received' => 500,
            'payment_method' => 'cash',
            'status' => 'paid',
        ]);
        $otherCashier = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'other-cashier-wa-test',
            'name' => 'Kasir Lain',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'cashier',
            'is_active' => true,
        ]);
        PosSale::withoutGlobalScopes()->create([
            'company_unit_id' => $unit->id,
            'cashier_id' => $otherCashier->id,
            'invoice_number' => 'POS-OTHER-CASHIER',
            'sale_date' => now(),
            'total' => 700,
            'amount_received' => 700,
            'payment_method' => 'cash',
            'status' => 'paid',
        ]);

        $this->withSession($session)
            ->get(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Logout berhasil. Rekap transaksi shift telah dikirim melalui WhatsApp.');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'preorder-1-created')
            && str_contains($request['content']['whatsapp']['message']['message'], 'PESANAN BARU')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Produk Uji × 2 @ Rp 100 = Rp 200')
            && ! str_contains($request['content']['whatsapp']['message']['message'], '2,000')
            && $request['target']['whatsapp'] === '6281234567890'
        );
        Http::assertSent(fn (Request $request): bool => $request->hasHeader(
                'Idempotency-Key',
                "pos-shift-{$user->id}-{$unit->id}-wa-test-shift"
            )
            && str_contains($request['content']['whatsapp']['message']['message'], 'REKAP TRANSAKSI SHIFT')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Kasir: User WhatsApp')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Jumlah transaksi: 1')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Total penjualan: Rp 100')
            && str_contains($request['content']['whatsapp']['message']['message'], $sale->invoice_number)
            && ! str_contains($request['content']['whatsapp']['message']['message'], 'POS-OUTSIDE-SHIFT')
            && ! str_contains($request['content']['whatsapp']['message']['message'], 'POS-OTHER-CASHIER')
        );
    }

    public function test_notification_without_a_unit_recipient_is_skipped(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'TEST-WA-NO-PHONE',
            'name' => 'Toko tanpa nomor',
            'is_active' => true,
        ]);
        $result = app(KirisanWhatsAppService::class)->sendDueReminder(
            $unit,
            collect(),
            '2026-06-04',
            3
        );

        $this->assertNull($result);
        Http::assertNothingSent();
    }

    public function test_connection_failure_logs_tls_diagnostic_without_api_url(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'TEST-WA-TLS',
            'name' => 'Toko TLS',
            'whatsapp_notification_phone' => '6281234567890',
            'is_active' => true,
        ]);
        Http::fake([
            'kirisan.test/v1/send' => fn (Request $request) => throw new ConnectionException(
                'cURL error 60: SSL certificate problem: unable to get local issuer certificate (see https://curl.haxx.se/libcurl/c/libcurl-errors.html) for https://kirisan.test/v1/send'
            ),
        ]);
        Log::shouldReceive('error')
            ->once()
            ->with('Kirisan WhatsApp notification failed.', \Mockery::on(
                fn (array $context): bool => str_contains(
                    $context['reason'],
                    'cURL error 60: SSL certificate problem: unable to get local issuer certificate'
                ) && ! str_contains($context['reason'], 'kirisan.test')
            ));

        $result = app(KirisanWhatsAppService::class)->sendDueReminder(
            $unit,
            collect(),
            '2026-06-04',
            3
        );

        $this->assertFalse($result);
    }

    public function test_editing_and_changing_preorder_status_sends_whatsapp_updates(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'TEST-WA',
            'name' => 'Toko Uji',
            'whatsapp_notification_phone' => '6281234567890',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'username' => 'user-wa-admin',
            'name' => 'Admin WhatsApp',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'superadmin',
            'is_active' => true,
            'is_system_admin' => true,
        ]);
        $pickupAt = now()->addDays(4)->setTime(10, 0);
        $order = $this->createPreOrder($unit, 'PRE-EDIT', $pickupAt->toDateTimeString());
        $session = [
            'login' => true,
            'user_id' => $user->id,
            'company_unit_id' => $unit->id,
        ];

        $response = $this->withSession($session)
            ->put(route('preorders.update', $order), [
                'customer_name' => 'Pelanggan Uji',
                'customer_phone' => '628111222333',
                'pickup_at' => $pickupAt->format('Y-m-d\TH:i'),
                'discount_type' => 'amount',
                'discount' => 0,
                'notes' => 'Pesanan diperbarui',
                'custom_items' => [[
                    'name' => 'Buket baru',
                    'description' => 'Buket untuk acara',
                    'specifications' => 'Warna putih',
                    'quantity' => 1,
                    'unit_price' => 150,
                ]],
            ]);
        $response->assertRedirect(route('preorders.receipt', $order));
        $this->withSession($session)
            ->get(route('preorders.receipt', $order))
            ->assertOk()
            ->assertSee('Buket baru')
            ->assertSee('Warna putih');

        $this->withSession($session)
            ->post(route('preorders.status', $order->fresh()), ['status' => 'confirmed'])
            ->assertSessionHas('success');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_contains($request['content']['whatsapp']['message']['message'], 'PESANAN DIPERBARUI')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Buket baru')
        );
        Http::assertSent(fn (Request $request): bool => str_contains($request['content']['whatsapp']['message']['message'], 'STATUS PESANAN BERUBAH')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Dikonfirmasi')
            && str_contains($request['content']['whatsapp']['message']['message'], 'Buket baru × 1 @ Rp 150 = Rp 150')
        );
    }

    private function createPreOrder(
        CompanyUnit $unit,
        string $orderNumber,
        string $pickupAt,
        float $amountPaid = 0,
        string $status = 'reserved'
    ): PosPreOrder {
        $order = PosPreOrder::query()->create([
            'company_unit_id' => $unit->id,
            'order_number' => $orderNumber,
            'order_type' => 'custom',
            'title' => 'Rangkaian bunga',
            'pickup_at' => $pickupAt,
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '628111222333',
            'status' => $status,
            'subtotal' => 100,
            'discount' => 0,
            'total' => 100,
            'amount_paid' => $amountPaid,
            'payment_status' => $amountPaid > 0 ? 'dp' : 'unpaid',
        ]);
        $order->customItems()->create([
            'company_unit_id' => $unit->id,
            'name' => 'Buket mawar',
            'description' => 'Buket merah',
            'specifications' => 'Ukuran sedang',
            'quantity' => 1,
            'unit_price' => 100,
            'subtotal' => 100,
        ]);

        return $order;
    }
}
