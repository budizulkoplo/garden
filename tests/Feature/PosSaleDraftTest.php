<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\PosSaleDraft;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosSaleDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_drafts_can_be_saved_updated_and_only_seen_by_the_same_cashier_and_unit(): void
    {
        [$unit, $otherUnit, $user, $otherCashier, $otherUnitUser] = $this->createUsersAndUnits();
        $product = $this->createProduct($unit);
        $this->travelTo(Carbon::parse('2026-12-24 09:00:00'));

        $payload = $this->draftPayload($product);
        $this->withSession($this->userSession($user, $unit))
            ->postJson(route('pos.drafts.store'), $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Draft penjualan berhasil disimpan.');

        $draftId = PosSaleDraft::query()->value('id');
        $this->assertNotNull($draftId);

        $this->withSession($this->userSession($user, $unit))
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Buka Draft')
            ->assertSee('data-open-modal="posDraftModal"', false)
            ->assertSee('simple-modal-overlay')
            ->assertSee('pos-draft-modal')
            ->assertSee('Simpan Draft');

        $this->withSession($this->userSession($user, $unit))
            ->getJson(route('pos.drafts.index'))
            ->assertOk()
            ->assertJsonCount(1, 'drafts')
            ->assertJsonPath('drafts.0.id', $draftId)
            ->assertJsonPath('drafts.0.item_count', 1)
            ->assertJsonPath('drafts.0.item_summary', 'Produk Draft')
            ->assertJsonPath('drafts.0.estimated_total', 100)
            ->assertJsonPath('drafts.0.data.customer_name', 'Customer Draft');

        $updatedPayload = [...$payload, 'draft_id' => $draftId, 'discount' => 5];
        $this->withSession($this->userSession($user, $unit))
            ->postJson(route('pos.drafts.store'), $updatedPayload)
            ->assertOk();
        $this->assertSame(1, PosSaleDraft::query()->count());
        $this->assertSame(5.0, (float) PosSaleDraft::query()->findOrFail($draftId)->draft_data['discount']);

        $this->withSession($this->userSession($otherCashier, $unit))
            ->getJson(route('pos.drafts.index'))
            ->assertOk()
            ->assertJsonCount(0, 'drafts');
        $this->withSession($this->userSession($otherUnitUser, $otherUnit))
            ->getJson(route('pos.drafts.index'))
            ->assertOk()
            ->assertJsonCount(0, 'drafts');
        $this->withSession($this->userSession($otherCashier, $unit))
            ->deleteJson(route('pos.drafts.destroy', $draftId))
            ->assertNotFound();

        $this->withSession($this->userSession($user, $unit))
            ->deleteJson(route('pos.drafts.destroy', $draftId))
            ->assertOk();
        $this->assertDatabaseMissing('pos_sale_drafts', ['id' => $draftId]);
    }

    public function test_drafts_are_deleted_after_their_creation_day(): void
    {
        [$unit, , $user] = $this->createUsersAndUnits();
        $product = $this->createProduct($unit);
        $this->travelTo(Carbon::parse('2026-12-24 23:50:00'));

        $this->withSession($this->userSession($user, $unit))
            ->postJson(route('pos.drafts.store'), $this->draftPayload($product))
            ->assertOk();
        $this->assertSame(1, PosSaleDraft::query()->count());

        $this->travelTo(Carbon::parse('2026-12-25 00:05:00'));
        $this->withSession($this->userSession($user, $unit))
            ->getJson(route('pos.drafts.index'))
            ->assertOk()
            ->assertJsonCount(0, 'drafts');
        $this->assertSame(0, PosSaleDraft::query()->count());
    }

    public function test_successful_sale_removes_its_resumed_draft(): void
    {
        [$unit, , $user] = $this->createUsersAndUnits();
        $product = $this->createProduct($unit);
        $session = $this->userSession($user, $unit);

        $this->withSession($session)
            ->postJson(route('pos.drafts.store'), $this->draftPayload($product))
            ->assertOk();
        $draftId = PosSaleDraft::query()->value('id');

        $this->withSession($session)
            ->post(route('pos.store'), [
                'draft_id' => $draftId,
                'customer_mode' => 'walkin',
                'items' => [[
                    'type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]],
                'discount_type' => 'amount',
                'discount' => 0,
                'payment_method' => 'cash',
                'amount_received' => 100,
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('pos_sale_drafts', ['id' => $draftId]);
    }

    private function createUsersAndUnits(): array
    {
        $unit = CompanyUnit::query()->create(['code' => 'DRAFT-A', 'name' => 'Draft Unit A', 'is_active' => true]);
        $otherUnit = CompanyUnit::query()->create(['code' => 'DRAFT-B', 'name' => 'Draft Unit B', 'is_active' => true]);
        $user = $this->createUser($unit, 'draft-cashier');
        $otherCashier = $this->createUser($unit, 'draft-cashier-2');
        $otherUnitUser = $this->createUser($otherUnit, 'draft-cashier-3');

        return [$unit, $otherUnit, $user, $otherCashier, $otherUnitUser];
    }

    private function createUser(CompanyUnit $unit, string $username): User
    {
        return User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => $username,
            'name' => $username,
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'cashier',
            'is_active' => true,
            'is_system_admin' => true,
        ]);
    }

    private function createProduct(CompanyUnit $unit): Product
    {
        return Product::query()->create([
            'company_unit_id' => $unit->id,
            'sku' => 'DRAFT-PRODUCT',
            'name' => 'Produk Draft',
            'unit' => 'pcs',
            'cost_price' => 50,
            'selling_price' => 100,
            'stock' => 10,
            'minimum_stock' => 1,
            'track_stock' => true,
            'is_active' => true,
        ]);
    }

    private function draftPayload(Product $product): array
    {
        return [
            'customer_mode' => 'new',
            'customer_name' => 'Customer Draft',
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
            'discount_type' => 'amount',
            'discount' => 0,
            'material_talangan' => 0,
            'payment_method' => 'cash',
            'amount_received' => 0,
        ];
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
