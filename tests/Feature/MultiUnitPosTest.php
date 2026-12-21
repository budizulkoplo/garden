<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\Ingredient;
use App\Models\IngredientPurchase;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\PosPreOrder;
use App\Models\PosPreOrderPayment;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\StockOpnameItem;
use App\Models\User;
use Database\Seeders\CompanyUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiUnitPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_a_standard_sign_in_form_without_the_catering_calendar(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Garden System')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('Kalender Reservasi Catering');
    }

    public function test_company_unit_seeder_creates_units_and_assigns_existing_users(): void
    {
        foreach (['eekhlas', 'budizul', 'amal', 'ayu'] as $username) {
            User::query()->create([
                'username' => $username,
                'name' => ucfirst($username),
                'password' => Hash::make('A-strong-test-password'),
                'is_active' => true,
                'is_system_admin' => false,
            ]);
        }

        (new CompanyUnitSeeder)->run();

        $daisy = CompanyUnit::query()->where('code', 'DAISY-CREATIVE')->firstOrFail();
        $jungle = CompanyUnit::query()->where('code', 'JUNGLE-AQUATIC')->firstOrFail();
        $this->assertSame('da.jpeg', $daisy->logo_path);
        $this->assertSame('ja.jpeg', $jungle->logo_path);

        $this->assertDatabaseHas('users', [
            'username' => 'eekhlas',
            'company_unit_id' => null,
            'is_system_admin' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'budizul',
            'company_unit_id' => null,
            'is_system_admin' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'amal',
            'company_unit_id' => $jungle->id,
            'is_system_admin' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'username' => 'ayu',
            'company_unit_id' => $daisy->id,
            'is_system_admin' => false,
        ]);

        (new CompanyUnitSeeder)->run();
        $this->assertSame(2, CompanyUnit::query()->count());
    }

    public function test_company_unit_seeder_creates_test_accounts_when_a_local_password_is_configured(): void
    {
        $key = 'APP_TEST_USER_PASSWORD';
        $previousGetenv = getenv($key);
        $hadEnv = array_key_exists($key, $_ENV);
        $previousEnv = $_ENV[$key] ?? null;
        $hadServer = array_key_exists($key, $_SERVER);
        $previousServer = $_SERVER[$key] ?? null;
        $password = 'temporary-test-password';

        putenv($key.'='.$password);
        $_ENV[$key] = $password;
        $_SERVER[$key] = $password;

        try {
            (new CompanyUnitSeeder)->run();

            $this->assertSame(4, User::query()->count());
            $this->assertTrue(Hash::check($password, User::query()->where('username', 'eekhlas')->value('password')));
            $this->assertSame(
                CompanyUnit::query()->where('code', 'JUNGLE-AQUATIC')->value('id'),
                User::query()->where('username', 'amal')->value('company_unit_id')
            );
        } finally {
            if ($previousGetenv === false) {
                putenv($key);
            } else {
                putenv($key.'='.$previousGetenv);
            }
            if ($hadEnv) {
                $_ENV[$key] = $previousEnv;
            } else {
                unset($_ENV[$key]);
            }
            if ($hadServer) {
                $_SERVER[$key] = $previousServer;
            } else {
                unset($_SERVER[$key]);
            }
        }
    }

    public function test_unit_user_only_sees_its_own_products(): void
    {
        [$firstUnit, $secondUnit, $user] = $this->createUnitsAndUser();
        Product::query()->create($this->productData($firstUnit, 'DAISY-1', 'Produk Daisy'));
        Product::query()->create($this->productData($secondUnit, 'JUNGLE-1', 'Produk Jungle'));

        $this->withSession($this->userSession($user, $firstUnit))
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Produk Daisy')
            ->assertDontSee('Produk Jungle');
    }

    public function test_pos_page_renders_product_data_for_its_client_cart(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        Product::query()->create($this->productData($firstUnit, 'DAISY-1', 'Produk Daisy'));

        $this->withSession($this->userSession($user, $firstUnit))
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Produk Daisy')
            ->assertSee('const products =', false);
    }

    public function test_inventory_pages_render_for_the_active_unit(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $session = $this->userSession($user, $firstUnit);

        foreach ([
            'ingredients.index',
            'purchases.index',
            'inventory.movements',
            'stock-opnames.index',
            'reports.index',
            'reports.sales',
            'reports.inventory',
            'reports.purchases',
        ] as $routeName) {
            $this->withSession($session)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_new_stocktake_period_shows_system_stock_for_all_tracked_inventory(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $ingredient = $this->createIngredient($firstUnit, 'ING-COUNT-1', 'Kardus', 12, 4);
        $product = Product::query()->create($this->productData($firstUnit, 'COUNT-1', 'Produk Langsung'));

        $this->withSession($this->userSession($user, $firstUnit))
            ->get(route('stock-opnames.index'))
            ->assertOk()
            ->assertSee('Mulai periode baru')
            ->assertSee($ingredient->name)
            ->assertSee($product->name)
            ->assertSee('items[0][actual_stock]', false)
            ->assertSee('12')
            ->assertSee('10');
    }

    public function test_preorder_calendar_renders_for_the_active_unit(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $firstUnit->update(['logo_path' => 'da.jpeg']);

        $this->withSession($this->userSession($user, $firstUnit))
            ->get(route('preorders.index'))
            ->assertOk()
            ->assertSee('Buat Pre-order')
            ->assertDontSee('Kalender Pre-order')
            ->assertSee('Pengambilan mendekat')
            ->assertSee('Daisy Creative logo')
            ->assertSee(asset('da.jpeg'), false);
    }

    public function test_system_admin_can_upload_a_company_unit_logo(): void
    {
        Storage::fake('public');
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $admin = User::query()->create([
            'username' => 'garden-admin',
            'name' => 'Garden Admin',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'superadmin',
            'is_active' => true,
            'is_system_admin' => true,
        ]);
        $session = $this->userSession($admin, $firstUnit);
        $session['name'] = $admin->name;
        $session['level'] = $admin->level;
        $logo = UploadedFile::fake()->image('daisy-logo.png');

        $pageResponse = $this->withSession($session)
            ->get(route('company-units.index'))
            ->assertOk()
            ->assertSee('unit-card')
            ->assertSee('Tambah unit');
        $pageHtml = $pageResponse->getContent();
        $bodyStart = strpos($pageHtml, '<body>');
        $logoStyle = strpos($pageHtml, '.unit-logo-frame');

        $this->assertNotFalse($bodyStart);
        $this->assertNotFalse($logoStyle);
        $this->assertLessThan($bodyStart, $logoStyle);
        $this->assertStringContainsString('width:64px; height:64px;', substr($pageHtml, 0, $bodyStart));

        $this->withSession($session)
            ->post(route('company-units.update', $firstUnit), [
                'name' => $firstUnit->name,
                'phone' => '',
                'email' => '',
                'address' => '',
                'is_active' => 1,
                'logo' => $logo,
            ])
            ->assertRedirect();

        $logoPath = $firstUnit->fresh()->logo_path;
        $this->assertStringStartsWith('company-units/', $logoPath);
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_dashboard_shows_upcoming_preorder_pickup_notifications(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        PosPreOrder::query()->create([
            'company_unit_id' => $firstUnit->id,
            'order_number' => 'PRE-TEST-0001',
            'pickup_at' => now()->addHours(2),
            'customer_name' => 'Customer Hari Ini',
            'status' => 'ready',
            'subtotal' => 100,
            'discount' => 0,
            'total' => 100,
        ]);

        $dashboardResponse = $this->withSession($this->userSession($user, $firstUnit))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('admin.webmanifest', false)
            ->assertSee('data-admin-pwa-install', false)
            ->assertSee('garden-admin-sw.js', false)
            ->assertSee('Pengingat pengambilan pre-order')
            ->assertSee('Customer Hari Ini');

        $this->assertMatchesRegularExpression(
            '/<button\b(?=[^>]*data-admin-pwa-install)(?![^>]*\shidden(?:\s|>))[^>]*>/',
            $dashboardResponse->getContent()
        );
        $this->assertFileExists(public_path('admin.webmanifest'));
        $this->assertFileExists(public_path('garden-admin-sw.js'));
    }

    public function test_preorder_reserves_stock_and_cancellation_releases_it(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-1', 'Produk Daisy'));
        $session = array_merge($this->userSession($user, $firstUnit), [
            'name' => $user->name,
            'level' => $user->level,
        ]);

        $response = $this->withSession($session)->post(route('preorders.store'), [
            'order_type' => 'product',
            'customer_mode' => 'new',
            'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer Test',
            'customer_phone' => '08123456789',
            'customer_address' => 'Alamat customer',
            'discount' => 0,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $preOrder = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $response->assertRedirect(route('preorders.receipt', $preOrder));
        $this->assertSame(8.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
        $reservationMovement = InventoryMovement::withoutGlobalScopes()
            ->where('pos_preorder_id', $preOrder->id)
            ->where('type', 'preorder_reserve')
            ->firstOrFail();
        $this->assertSame(-2.0, (float) $reservationMovement->quantity);

        $this->withSession($session)->post(route('preorders.status', $preOrder), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Customer membatalkan pesanan',
        ])->assertSessionHas('success');

        $this->assertSame(10.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
        $this->assertSame('cancelled', $preOrder->fresh()->status);
    }

    public function test_preorder_rejects_products_from_another_unit_without_reserving_stock(): void
    {
        [$firstUnit, $secondUnit, $user] = $this->createUnitsAndUser();
        $otherProduct = Product::query()->create($this->productData($secondUnit, 'JUNGLE-1', 'Produk Jungle'));

        $this->withSession($this->userSession($user, $firstUnit))
            ->from(route('preorders.index'))
            ->post(route('preorders.store'), [
                'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
                'customer_name' => 'Customer Test',
                'items' => [['product_id' => $otherProduct->id, 'quantity' => 1]],
            ])
            ->assertRedirect(route('preorders.index'))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, PosPreOrder::withoutGlobalScopes()->count());
        $this->assertSame(10.0, (float) Product::withoutGlobalScopes()->findOrFail($otherProduct->id)->stock);
    }

    public function test_picking_up_a_preorder_creates_a_sale_without_deducting_reserved_stock_twice(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-1', 'Produk Daisy'));
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('preorders.store'), [
            'order_type' => 'product',
            'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer Test',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
        $preOrder = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->withSession($session)->post(route('preorders.status', $preOrder), [
            'status' => 'ready',
        ])->assertSessionHas('success');

        $this->withSession($session)->post(route('preorders.status', $preOrder), [
            'status' => 'completed',
            'payment_method' => 'cash',
            'amount_received' => 200,
        ])->assertSessionHas('success');

        $preOrder->refresh();
        $this->assertSame('completed', $preOrder->status);
        $this->assertNotNull($preOrder->pos_sale_id);
        $this->assertSame(1, PosSale::withoutGlobalScopes()->count());
        $this->assertSame(8.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
    }

    public function test_preorder_pickup_requires_full_payment_and_preserves_reservation_on_failure(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-1', 'Produk Daisy'));
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('preorders.store'), [
            'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer Test',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
        $preOrder = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->withSession($session)->post(route('preorders.status', $preOrder), [
            'status' => 'ready',
        ]);

        $this->withSession($session)->from(route('preorders.index'))->post(route('preorders.status', $preOrder), [
            'status' => 'completed',
            'payment_method' => 'cash',
            'amount_received' => 100,
        ])->assertRedirect(route('preorders.index'))->assertSessionHasErrors('amount_received');

        $this->assertSame('ready', $preOrder->fresh()->status);
        $this->assertSame(0, PosSale::withoutGlobalScopes()->count());
        $this->assertSame(8.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
    }

    public function test_cash_sale_is_scoped_and_decreases_only_its_unit_stock(): void
    {
        [$firstUnit, $secondUnit, $user] = $this->createUnitsAndUser();
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-1', 'Produk Daisy'));
        $otherProduct = Product::query()->create($this->productData($secondUnit, 'JUNGLE-1', 'Produk Jungle'));

        $response = $this->withSession($this->userSession($user, $firstUnit))
            ->post(route('pos.store'), [
                'items' => [['product_id' => $product->id, 'quantity' => 2]],
                'discount' => 0,
                'payment_method' => 'cash',
                'amount_received' => 250,
            ]);

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $response->assertRedirect(route('pos.receipt', $sale));
        $this->assertSame('200.00', $sale->total);
        $this->assertSame(8.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
        $this->assertSame(10.0, (float) Product::withoutGlobalScopes()->findOrFail($otherProduct->id)->stock);
        $this->assertSame(1, $sale->items()->count());
    }

    public function test_sale_consumes_recipe_ingredients_and_records_recipe_cost(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $ingredient = $this->createIngredient($firstUnit, 'ING-DAISY-1', 'Biji kopi', 10, 20);
        $product = $this->createRecipeProduct($firstUnit, $ingredient, 'DAISY-RECIPE-1');

        $this->withSession($this->userSession($user, $firstUnit))
            ->post(route('pos.store'), [
                'items' => [['product_id' => $product->id, 'quantity' => 2]],
                'payment_method' => 'cash',
                'amount_received' => 200,
            ])
            ->assertRedirect();

        $this->assertSame(6.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('40.00', $sale->items()->firstOrFail()->unit_cost);
        $this->assertSame(-4.0, (float) IngredientStockMovement::withoutGlobalScopes()
            ->where('pos_sale_id', $sale->id)
            ->value('quantity'));
    }

    public function test_pos_can_sell_an_ingredient_at_its_master_selling_price(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $ingredient = $this->createIngredient($firstUnit, 'ING-DAISY-SALE', 'Kertas khusus', 10, 20);
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)
            ->post(route('pos.store'), [
                'sale_type' => 'ingredient',
                'items' => [['ingredient_id' => $ingredient->id, 'quantity' => 2]],
                'payment_method' => 'cash',
                'amount_received' => 80,
            ])
            ->assertRedirect();

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $saleItem = $sale->items()->firstOrFail();
        $this->assertSame('ingredient', $saleItem->item_type);
        $this->assertSame($ingredient->id, $saleItem->ingredient_id);
        $this->assertSame('40.00', $saleItem->unit_price);
        $this->assertSame(8.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->assertSame(-2.0, (float) IngredientStockMovement::withoutGlobalScopes()
            ->where('pos_sale_id', $sale->id)
            ->value('quantity'));
    }

    public function test_custom_pos_order_is_a_preorder_with_dp_and_no_stock_reservation(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $ingredient = $this->createIngredient($firstUnit, 'ING-DAISY-CUSTOM', 'Bahan custom', 10, 20);
        $user->update(['is_system_admin' => true]);
        $pickupAt = now()->addDay();

        $this->withSession($this->userSession($user, $firstUnit))
            ->post(route('pos.store'), [
                'sale_type' => 'custom',
                'pickup_at' => $pickupAt->format('Y-m-d\TH:i'),
                'customer_name' => 'Customer Custom',
                'custom_title' => 'Paket hadiah khusus',
                'estimated_price' => 500,
                'custom_description' => 'Pesanan sesuai permintaan.',
                'custom_specifications' => 'Warna hijau, pita emas.',
                'down_payment' => 100,
                'down_payment_method' => 'cash',
            ])
            ->assertRedirect(route('preorders.receipt', 1))
            ->assertSessionHas('success');

        $order = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('custom', $order->order_type);
        $this->assertSame('Paket hadiah khusus', $order->title);
        $this->assertSame(500.0, (float) $order->total);
        $this->assertSame(100.0, (float) $order->amount_paid);
        $this->assertSame(400.0, $order->balance_due);
        $this->assertSame('dp', $order->payment_status);
        $this->assertSame(0, $order->items()->count());
        $this->assertSame(10.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->assertDatabaseHas('pos_preorder_payments', [
            'pos_preorder_id' => $order->id,
            'payment_type' => 'dp',
            'amount' => 100,
        ]);
    }

    public function test_preorder_can_be_paid_in_full_as_dp_before_pickup(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-FULL-DP', 'Produk DP Lunas'));
        $user->update(['is_system_admin' => true]);
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('preorders.store'), [
            'order_type' => 'product',
            'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'customer_mode' => 'new',
            'customer_name' => 'Customer DP Lunas',
            'customer_phone' => '08123456789',
            'customer_address' => 'Alamat customer',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'material_talangan' => 50,
            'down_payment' => 200,
            'down_payment_method' => 'transfer',
        ])->assertSessionDoesntHaveErrors();

        $order = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(200.0, (float) $order->total);
        $this->assertSame(200.0, (float) $order->amount_paid);
        $this->assertSame(0.0, $order->balance_due);
        $this->assertSame('paid', $order->payment_status);
        $this->assertDatabaseHas('pos_preorder_payments', [
            'pos_preorder_id' => $order->id,
            'payment_type' => 'dp',
            'amount' => 200,
        ]);

        $order->update(['status' => 'ready']);
        $this->withSession($session)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'completed',
            'payment_method' => 'cash',
            'amount_received' => 0,
        ])->assertSessionHas('success');

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(0.0, (float) $sale->change_amount);
        $this->assertSame(200.0, (float) $sale->amount_received);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_custom_preorder_supports_multiple_items_through_edit_and_pickup(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $session = array_merge($this->userSession($user, $firstUnit), [
            'name' => $user->name,
            'level' => $user->level,
        ]);
        $pickupAt = now()->addDay();
        Storage::fake('public');

        $this->withSession($session)
            ->get(route('preorders.create', ['pickup_date' => $pickupAt->toDateString()]))
            ->assertOk()
            ->assertSee('class="garden-counter-workspace"', false)
            ->assertSee('money-input-format.js', false)
            ->assertSee('preorderAddCustomItem')
            ->assertSee('preorder-discount-controls')
            ->assertSee('name="reference_photo"', false);

        $this->withSession($session)->post(route('preorders.store'), [
            'order_type' => 'custom',
            'customer_mode' => 'new',
            'pickup_at' => $pickupAt->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer Multi',
            'customer_phone' => '08123456789',
            'customer_address' => 'Alamat customer',
            'custom_items' => [
                [
                    'name' => 'Rangkaian bunga',
                    'description' => 'Bunga segar',
                    'specifications' => 'Warna putih',
                    'quantity' => 2,
                    'unit_price' => 100,
                ],
                [
                    'name' => 'Kartu ucapan',
                    'description' => 'Kartu custom',
                    'specifications' => 'Ukuran kecil',
                    'quantity' => 1,
                    'unit_price' => 50,
                ],
            ],
            'discount_type' => 'amount',
            'discount' => 0,
            'down_payment' => 50,
            'down_payment_method' => 'transfer',
            'reference_photo' => UploadedFile::fake()->image('contoh-produk.jpg'),
        ])->assertRedirect(route('preorders.receipt', 1));

        $order = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertNotNull($order->reference_photo_path);
        Storage::disk('public')->assertExists($order->reference_photo_path);
        $this->assertSame(2, $order->customItems()->count());
        $this->assertSame(250.0, (float) $order->subtotal);
        $this->assertSame(50.0, (float) $order->amount_paid);
        $this->withSession($session)
            ->get(route('preorders.receipt', $order))
            ->assertOk()
            ->assertSee('BUKTI PRE-ORDER')
            ->assertSee('Rangkaian bunga')
            ->assertSee('Foto contoh produk')
            ->assertSee('Total dibayar')
            ->assertSee('Sisa pembayaran');
        $this->withSession($session)
            ->get(route('preorders.index', ['month' => $pickupAt->month, 'year' => $pickupAt->year]))
            ->assertOk()
            ->assertSee(route('preorders.receipt', $order))
            ->assertSee('Nota Order')
            ->assertSee('mini-sidebar-menu-item', false)
            ->assertSee('title="Pre-order"', false);
        $this->withSession($session)
            ->get(route('preorders.edit', $order))
            ->assertOk()
            ->assertSee('preorderAddCustomItem')
            ->assertSee('Rangkaian bunga')
            ->assertSee('data-cart-custom-property="name"', false)
            ->assertSee('data-cart-custom-property="unit_price"', false)
            ->assertSee('Menyimpan perubahan...', false)
            ->assertSee('data-remove-custom-item=', false);

        $this->withSession($session)->put(route('preorders.update', $order), [
            'customer_name' => 'Customer Multi',
            'customer_phone' => '08123456789',
            'pickup_at' => $pickupAt->format('Y-m-d\TH:i'),
            'discount_type' => 'amount',
            'discount' => 25,
            'custom_items' => [
                [
                    'name' => 'Rangkaian bunga',
                    'description' => 'Bunga segar pilihan',
                    'specifications' => 'Warna putih',
                    'quantity' => 2,
                    'unit_price' => 100,
                ],
                [
                    'name' => 'Kartu ucapan',
                    'description' => 'Kartu custom',
                    'specifications' => 'Ukuran kecil',
                    'quantity' => 1,
                    'unit_price' => 50,
                ],
            ],
        ])->assertRedirect(route('preorders.receipt', $order));

        $order->refresh();
        $this->assertSame(175.0, $order->balance_due);
        $this->assertSame(50.0, (float) $order->amount_paid);
        $this->withSession($session)
            ->get(route('preorders.receipt', $order))
            ->assertOk()
            ->assertSee('Bunga segar pilihan')
            ->assertSee('Rp 175');

        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'ready',
        ])->assertSessionHas('success');
        $this->withSession($session)
            ->get(route('preorders.index', ['month' => $pickupAt->month, 'year' => $pickupAt->year]))
            ->assertOk()
            ->assertSee('name="return_to" value="pos"', false);

        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'completed',
            'return_to' => 'pos',
            'payment_method' => 'cash',
            'amount_received' => 175,
        ])->assertRedirect(route('pos.receipt', 1))->assertSessionHas('success');

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->withSession($session)
            ->get(route('preorders.receipt', $order))
            ->assertOk()
            ->assertSee(route('pos.receipt', $sale))
            ->assertSee('Nota pelunasan');
        $this->assertSame(2, $sale->items()->count());
        $this->assertSame('225.00', $sale->total);
        $this->assertDatabaseHas('pos_sale_items', [
            'pos_sale_id' => $sale->id,
            'item_type' => 'custom',
            'product_name' => 'Rangkaian bunga',
            'quantity' => 2,
            'subtotal' => 200,
        ]);
        $this->assertDatabaseHas('pos_sale_items', [
            'pos_sale_id' => $sale->id,
            'item_type' => 'custom',
            'product_name' => 'Kartu ucapan',
            'quantity' => 1,
            'subtotal' => 50,
        ]);
    }

    public function test_preorder_can_combine_products_and_custom_items_through_edit_and_pickup(): void
    {
        [$unit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $product = Product::query()->create($this->productData($unit, 'DAISY-MIXED-1', 'Produk Daisy'));
        $session = array_merge($this->userSession($user, $unit), [
            'name' => $user->name,
            'level' => $user->level,
        ]);
        $pickupAt = now()->addDay();

        $this->withSession($session)->post(route('preorders.store'), [
            'order_type' => 'product',
            'customer_mode' => 'new',
            'pickup_at' => $pickupAt->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer Campuran',
            'customer_phone' => '08123456789',
            'customer_address' => 'Alamat customer',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'custom_items' => [[
                'name' => 'Rangkaian custom',
                'description' => 'Bunga pilihan',
                'specifications' => 'Warna merah',
                'quantity' => 1,
                'unit_price' => 50,
            ]],
            'discount_type' => 'amount',
            'discount' => 0,
        ])->assertRedirect(route('preorders.receipt', 1));

        $order = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(1, $order->customItems()->count());
        $this->assertSame(250.0, (float) $order->subtotal);
        $this->assertSame(8.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
        $this->withSession($session)
            ->get(route('preorders.receipt', $order))
            ->assertOk()
            ->assertSee('Produk Daisy')
            ->assertSee('Rangkaian custom');
        $this->withSession($session)
            ->get(route('preorders.index', ['month' => $pickupAt->month, 'year' => $pickupAt->year]))
            ->assertOk()
            ->assertSee('Produk Daisy')
            ->assertSee('Rangkaian custom');
        $this->withSession($session)
            ->get(route('preorders.edit', $order))
            ->assertOk()
            ->assertSee('Produk Daisy')
            ->assertSee('Rangkaian custom');

        $this->withSession($session)->put(route('preorders.update', $order), [
            'customer_name' => 'Customer Campuran',
            'customer_phone' => '08123456789',
            'pickup_at' => $pickupAt->format('Y-m-d\TH:i'),
            'discount_type' => 'amount',
            'discount' => 0,
            'replace_items' => 1,
            'replace_custom_items' => 1,
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'custom_items' => [[
                'name' => 'Rangkaian custom',
                'description' => 'Bunga pilihan',
                'specifications' => 'Warna merah',
                'quantity' => 2,
                'unit_price' => 50,
            ]],
        ])->assertRedirect(route('preorders.receipt', $order));

        $order->refresh();
        $this->assertSame(400.0, (float) $order->total);
        $this->assertSame(3.0, (float) $order->items()->firstOrFail()->quantity);
        $this->assertSame(2.0, (float) $order->customItems()->firstOrFail()->quantity);
        $this->assertSame(7.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->stock);
        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'ready',
        ])->assertSessionHas('success');
        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'completed',
            'return_to' => 'pos',
            'payment_method' => 'cash',
            'amount_received' => 400,
        ])->assertRedirect(route('pos.receipt', 1))->assertSessionHas('success');

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(2, $sale->items()->count());
        $this->assertDatabaseHas('pos_sale_items', [
            'pos_sale_id' => $sale->id,
            'item_type' => 'product',
            'product_id' => $product->id,
            'quantity' => 3,
            'subtotal' => 300,
        ]);
        $this->assertDatabaseHas('pos_sale_items', [
            'pos_sale_id' => $sale->id,
            'item_type' => 'custom',
            'product_name' => 'Rangkaian custom',
            'quantity' => 2,
            'subtotal' => 100,
        ]);
    }

    public function test_preorder_with_dp_can_be_settled_for_its_remaining_balance(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-DP-1', 'Produk DP'));
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('preorders.store'), [
            'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer DP',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'down_payment' => 50,
            'down_payment_method' => 'transfer',
        ])->assertSessionHas('success');

        $order = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('dp', $order->payment_status);
        $this->assertSame(50.0, (float) $order->amount_paid);

        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'ready',
        ]);
        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'completed',
            'payment_method' => 'cash',
            'amount_received' => 150,
        ])->assertSessionHas('success');

        $order->refresh();
        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(200.0, (float) $order->amount_paid);
        $this->assertSame(150.0, (float) $sale->amount_received);
        $this->assertSame(2, PosPreOrderPayment::withoutGlobalScopes()->count());
        $this->assertSame(['dp', 'settlement'], PosPreOrderPayment::withoutGlobalScopes()->orderBy('id')->pluck('payment_type')->all());
    }

    public function test_pos_material_talangan_keeps_the_invoice_total_and_is_excluded_from_sales(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-MATERIAL-1', 'Produk Material'));
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('class="garden-counter-workspace"', false)
            ->assertSee('money-input-format.js', false)
            ->assertDontSee('form.insertBefore(leftColumn, catalogColumn)', false)
            ->assertSee('name="material_talangan"', false)
            ->assertDontSee('posMaterialTalanganValue')
            ->assertDontSee('posAmountDue');
        $this->withSession($session)->post(route('pos.store'), [
            'customer_mode' => 'walkin',
            'items' => [['type' => 'product', 'product_id' => $product->id, 'quantity' => 2]],
            'discount' => 0,
            'material_talangan' => 100,
            'payment_method' => 'cash',
            'amount_received' => 200,
        ])->assertRedirect();

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('200.00', $sale->total);
        $this->assertSame('100.00', $sale->material_talangan);
        $this->assertSame(0.0, (float) $sale->change_amount);

        $this->withSession($session)
            ->get(route('pos.receipt', $sale))
            ->assertOk()
            ->assertSee('TOTAL NOTA')
            ->assertSee('Rp 200')
            ->assertDontSee('Material talangan')
            ->assertDontSee('Tidak dihitung sebagai omzet dan mengurangi jumlah yang ditagihkan.')
            ->assertSee('Dibayar')
            ->assertSee('Kembalian')
            ->assertSee('Rp 0');

        $this->withSession($session)
            ->get(route('reports.sales', ['period' => 'daily', 'date' => today()->toDateString()]))
            ->assertOk()
            ->assertViewHas('salesTotal', 100.0);
        foreach (['reports.transactions', 'reports.financial', 'reports.cashiers'] as $routeName) {
            $this->withSession($session)->get(route($routeName))->assertOk();
        }
    }

    public function test_preorder_dp_and_settlement_are_reported_on_their_payment_dates(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $product = Product::query()->create($this->productData($firstUnit, 'DAISY-MATERIAL-DP', 'Produk DP Material'));
        $session = $this->userSession($user, $firstUnit);
        $dpDate = now()->copy()->startOfDay()->subDay()->setTime(10, 0);
        $settlementDate = $dpDate->copy()->addDay()->setTime(11, 0);

        $this->travelTo($dpDate);
        $this->withSession($session)
            ->get(route('preorders.create', ['pickup_date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('name="material_talangan"', false);
        $this->withSession($session)->post(route('preorders.store'), [
            'order_type' => 'product',
            'customer_mode' => 'new',
            'pickup_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer DP Material',
            'customer_phone' => '08123456789',
            'customer_address' => 'Alamat customer',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
            'material_talangan' => 300,
            'down_payment' => 400,
            'down_payment_method' => 'transfer',
        ])->assertRedirect();

        $order = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(100.0, $order->balance_due);

        $this->travelTo($settlementDate);
        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'ready',
        ]);
        $this->withSession($session)->post(route('preorders.status', $order), [
            'status' => 'completed',
            'payment_method' => 'cash',
            'amount_received' => 100,
        ])->assertRedirect();

        $sale = PosSale::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('500.00', $sale->total);
        $this->assertSame('300.00', $sale->material_talangan);
        $this->assertSame(500.0, (float) $order->fresh()->amount_paid);
        $this->assertSame(0.0, $order->fresh()->balance_due);

        $this->withSession($session)
            ->get(route('reports.sales', ['period' => 'daily', 'date' => $dpDate->toDateString()]))
            ->assertOk()
            ->assertViewHas('salesTotal', 100.0);
        $this->withSession($session)
            ->get(route('reports.sales', ['period' => 'daily', 'date' => $settlementDate->toDateString()]))
            ->assertOk()
            ->assertViewHas('salesTotal', 100.0);
        $this->withSession($session)
            ->get(route('pos.receipt', $sale))
            ->assertOk()
            ->assertSee('TOTAL NOTA')
            ->assertSee('Rp 500')
            ->assertDontSee('Material talangan')
            ->assertSee('DP')
            ->assertSee('Pelunasan')
            ->assertSee('Rp 500');
        foreach (['reports.transactions', 'reports.financial', 'reports.cashiers', 'reports.customers'] as $routeName) {
            $this->withSession($session)
                ->get(route($routeName, ['period' => 'daily', 'date' => $settlementDate->toDateString()]))
                ->assertOk();
        }

        $this->travelBack();
    }

    public function test_product_recipe_creation_calculates_hpp_and_stock_purchase_refreshes_it(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $ingredient = $this->createIngredient($firstUnit, 'ING-DAISY-3', 'Kemasan kaca', 10, 20);
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('products.store'), [
            'name' => 'Produk Racikan',
            'unit' => 'pcs',
            'cost_price' => 0,
            'selling_price' => 100,
            'opening_stock' => 0,
            'minimum_stock' => 0,
            'track_stock' => 1,
            'ingredients' => [
                ['ingredient_id' => $ingredient->id, 'quantity' => 2],
            ],
        ])->assertSessionHas('success');

        $product = Product::query()->where('name', 'Produk Racikan')->firstOrFail();
        $this->assertSame(40.0, $product->recipe_cost);
        $this->withSession($session)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Produk Racikan')
            ->assertSee('Resep bahan baku');

        $this->withSession($session)->post(route('purchases.store'), [
            'purchase_date' => today()->toDateString(),
            'supplier_name' => 'Supplier Test',
            'payment_method' => 'cash',
            'receipt' => UploadedFile::fake()->image('nota.png'),
            'items' => [
                ['ingredient_id' => $ingredient->id, 'qty' => 10, 'unit_price' => 40],
            ],
        ])->assertSessionHas('success');

        $purchase = IngredientPurchase::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('cash', $purchase->payment_method);
        $this->assertSame(400.0, (float) $purchase->paid_amount);
        $this->assertSame(1, $purchase->payments()->count());
        $this->assertSame(20.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->assertSame(30.0, Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->unit_cost);
        $this->assertSame(60.0, (float) Product::withoutGlobalScopes()->findOrFail($product->id)->cost_price);
    }

    public function test_tempo_purchase_tracks_receipt_debt_partial_payments_and_full_settlement(): void
    {
        Storage::fake('public');
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $ingredient = $this->createIngredient($firstUnit, 'ING-TEMPO-1', 'Kopi', 5, 20);
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('Bukti Nota *')
            ->assertSee('Riwayat Update')
            ->assertSee('data-static="true"', false)
            ->assertSee('purchaseReceiptDropzone')
            ->assertSee('Seret dan lepas bukti nota di sini')
            ->assertSee('Nama Barang *');

        $this->withSession($session)->post(route('purchases.store'), [
            'purchase_date' => today()->toDateString(),
            'supplier_name' => 'Supplier Tempo',
            'payment_method' => 'tempo',
            'due_date' => today()->addDays(7)->toDateString(),
            'receipt' => UploadedFile::fake()->image('nota-tempo.png'),
            'items' => [
                ['ingredient_id' => $ingredient->id, 'qty' => 2, 'unit_price' => 50],
            ],
        ])->assertSessionHas('success');

        $purchase = IngredientPurchase::withoutGlobalScopes()->firstOrFail();
        Storage::disk('public')->assertExists($purchase->receipt_path);
        $this->assertSame('tempo', $purchase->payment_method);
        $this->assertSame(0.0, (float) $purchase->paid_amount);
        $this->assertSame(7.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->assertSame(0, $purchase->payments()->count());
        $this->assertSame(1, $purchase->audits()->count());

        $this->withSession($session)
            ->get(route('purchases.debts'))
            ->assertOk()
            ->assertSee('Supplier Tempo')
            ->assertSee('Rp 100');

        $this->withSession($session)->post(route('purchases.debts.pay', $purchase), [
            'amount' => 30,
            'notes' => 'Pembayaran sebagian',
        ])->assertSessionHas('success');

        $purchase->refresh();
        $this->assertSame(30.0, (float) $purchase->paid_amount);
        $this->assertSame(1, $purchase->payments()->count());
        $this->assertSame(2, $purchase->audits()->count());

        $this->withSession($session)->post(route('purchases.debts.pay', $purchase), [
            'amount' => 70,
        ])->assertSessionHas('success');

        $purchase->refresh();
        $this->assertSame(100.0, (float) $purchase->paid_amount);
        $this->assertSame(7.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->withSession($session)->get(route('purchases.debts'))->assertDontSee('Supplier Tempo');
    }

    public function test_tempo_purchase_rejects_missing_due_date_and_cannot_be_overpaid(): void
    {
        Storage::fake('public');
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $user->update(['is_system_admin' => true]);
        $ingredient = $this->createIngredient($firstUnit, 'ING-TEMPO-2', 'Gula', 4, 10);
        $session = $this->userSession($user, $firstUnit);
        $purchaseData = [
            'purchase_date' => today()->toDateString(),
            'supplier_name' => 'Supplier Tempo',
            'payment_method' => 'tempo',
            'receipt' => UploadedFile::fake()->image('nota.png'),
            'items' => [
                ['ingredient_id' => $ingredient->id, 'qty' => 1, 'unit_price' => 25],
            ],
        ];

        $this->withSession($session)
            ->from(route('purchases.index'))
            ->post(route('purchases.store'), $purchaseData)
            ->assertSessionHasErrors('due_date');
        $this->assertSame(0, IngredientPurchase::withoutGlobalScopes()->count());

        $purchaseData['due_date'] = today()->addDays(7)->toDateString();
        $this->withSession($session)->post(route('purchases.store'), $purchaseData);
        $purchase = IngredientPurchase::withoutGlobalScopes()->firstOrFail();

        $this->withSession($session)
            ->from(route('purchases.debts'))
            ->post(route('purchases.debts.pay', $purchase), ['amount' => 25.01])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0.0, (float) $purchase->fresh()->paid_amount);
        $this->assertSame(5.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
    }

    public function test_manual_stock_movement_and_stock_opname_update_ingredient_balance(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $ingredient = $this->createIngredient($firstUnit, 'ING-DAISY-4', 'Botol kecil', 10, 5);
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('inventory.movements.store'), [
            'item_type' => 'ingredient',
            'item_id' => $ingredient->id,
            'direction' => 'out',
            'quantity' => 3,
            'notes' => 'Barang rusak',
        ])->assertSessionHas('success');

        $this->assertSame(7.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);

        $this->withSession($session)->post(route('stock-opnames.store'), [
            'opname_date' => today()->toDateString(),
            'notes' => 'Hitung fisik',
            'items' => [[
                'item_type' => 'ingredient',
                'item_id' => $ingredient->id,
                'actual_stock' => 5,
                'notes' => 'Selisih hitung',
            ]],
        ])->assertSessionHas('success');

        $this->assertSame(5.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->assertSame(-2.0, (float) StockOpnameItem::withoutGlobalScopes()->firstOrFail()->difference);
    }

    public function test_recipe_preorder_reserves_ingredients_and_cancellation_releases_them(): void
    {
        [$firstUnit, , $user] = $this->createUnitsAndUser();
        $ingredient = $this->createIngredient($firstUnit, 'ING-DAISY-2', 'Kertas kemasan', 10, 5);
        $product = $this->createRecipeProduct($firstUnit, $ingredient, 'DAISY-RECIPE-2');
        $session = $this->userSession($user, $firstUnit);

        $this->withSession($session)->post(route('preorders.store'), [
            'pickup_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'customer_name' => 'Customer Resep',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect();

        $preOrder = PosPreOrder::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(6.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
        $this->assertSame(-4.0, (float) IngredientStockMovement::withoutGlobalScopes()
            ->where('pos_preorder_id', $preOrder->id)
            ->where('type', 'preorder_reserve')
            ->value('quantity'));

        $this->withSession($session)->post(route('preorders.status', $preOrder), [
            'status' => 'cancelled',
        ])->assertSessionHas('success');

        $this->assertSame(10.0, (float) Ingredient::withoutGlobalScopes()->findOrFail($ingredient->id)->stock);
    }

    public function test_user_cannot_open_another_units_receipt(): void
    {
        [$firstUnit, $secondUnit, $user] = $this->createUnitsAndUser();
        $sale = PosSale::query()->create([
            'company_unit_id' => $secondUnit->id,
            'invoice_number' => 'POS-JUNGLE-20261201-0001',
            'sale_date' => now(),
            'subtotal' => 10,
            'discount' => 0,
            'total' => 10,
            'amount_received' => 10,
            'change_amount' => 0,
            'payment_method' => 'cash',
            'status' => 'paid',
        ]);

        $this->withSession($this->userSession($user, $firstUnit))
            ->get(route('pos.receipt', $sale))
            ->assertNotFound();
    }

    public function test_pos_rejects_a_product_from_another_unit(): void
    {
        [$firstUnit, $secondUnit, $user] = $this->createUnitsAndUser();
        $otherProduct = Product::query()->create($this->productData($secondUnit, 'JUNGLE-1', 'Produk Jungle'));

        $this->withSession($this->userSession($user, $firstUnit))
            ->from(route('pos.index'))
            ->post(route('pos.store'), [
                'items' => [['product_id' => $otherProduct->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'amount_received' => 100,
            ])
            ->assertRedirect(route('pos.index'))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, PosSale::withoutGlobalScopes()->count());
        $this->assertSame(10.0, (float) Product::withoutGlobalScopes()->findOrFail($otherProduct->id)->stock);
    }

    private function createUnitsAndUser(): array
    {
        $firstUnit = CompanyUnit::query()->create([
            'code' => 'TEST-UNIT-A',
            'name' => 'Daisy Creative',
            'is_active' => true,
        ]);
        $secondUnit = CompanyUnit::query()->create([
            'code' => 'TEST-UNIT-B',
            'name' => 'Jungle Aquatic',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $firstUnit->id,
            'username' => 'ayu',
            'name' => 'Ayu',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'cashier',
            'is_active' => true,
            'is_system_admin' => false,
        ]);

        return [$firstUnit, $secondUnit, $user];
    }

    private function productData(CompanyUnit $unit, string $sku, string $name): array
    {
        return [
            'company_unit_id' => $unit->id,
            'sku' => $sku,
            'name' => $name,
            'unit' => 'pcs',
            'cost_price' => 50,
            'selling_price' => 100,
            'stock' => 10,
            'minimum_stock' => 1,
            'track_stock' => true,
            'is_active' => true,
        ];
    }

    private function createIngredient(CompanyUnit $unit, string $code, string $name, float $stock, float $unitCost): Ingredient
    {
        return Ingredient::query()->create([
            'company_unit_id' => $unit->id,
            'code' => $code,
            'name' => $name,
            'unit' => 'pcs',
            'stock' => $stock,
            'minimum_stock' => 1,
            'latest_purchase_price' => $unitCost,
            'selling_price' => $unitCost * 2,
            'price_unit_quantity' => 1,
            'is_active' => true,
        ]);
    }

    private function createRecipeProduct(CompanyUnit $unit, Ingredient $ingredient, string $sku): Product
    {
        $product = Product::query()->create($this->productData($unit, $sku, 'Produk Resep'));
        $product->update(['stock' => 0]);
        $product->ingredients()->attach($ingredient->id, [
            'company_unit_id' => $unit->id,
            'quantity' => 2,
            'unit' => $ingredient->unit,
        ]);

        return $product;
    }

    private function userSession(User $user, CompanyUnit $unit): array
    {
        return [
            'login' => true,
            'user_id' => $user->id,
            'company_unit_id' => $unit->id,
        ];
    }
}
