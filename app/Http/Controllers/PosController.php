<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\PosSale;
use App\Models\PosSaleAudit;
use App\Models\PosSaleDraft;
use App\Models\PosSaleItem;
use App\Models\PosPreOrder;
use App\Models\PosPreOrderPayment;
use App\Models\Product;
use App\Services\KirisanWhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $this->deleteExpiredDrafts();

        return view('modules.pos', [
            'pageTitle' => 'Kasir POS',
            'products' => Product::query()->with(['ingredients', 'category'])->where('is_active', true)->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'sales' => PosSale::query()->with(['customer', 'cashier'])->latest('sale_date')->limit(20)->get(),
            'draftCount' => PosSaleDraft::query()->where('cashier_id', (int) $request->session()->get('user_id'))
                ->whereDate('created_at', today()->toDateString())->count(),
            'pickupOrders' => PosPreOrder::query()->with(['items', 'customItems'])->where('status', 'ready')->orderBy('pickup_at')->limit(100)->get(),
            'unit' => CompanyUnit::query()->findOrFail(session('company_unit_id')),
        ]);
    }

    public function drafts(Request $request): JsonResponse
    {
        $this->deleteExpiredDrafts();

        $drafts = PosSaleDraft::query()
            ->where('cashier_id', (int) $request->session()->get('user_id'))
            ->whereDate('created_at', today()->toDateString())
            ->latest('updated_at')
            ->get();
        $items = $drafts->flatMap(fn (PosSaleDraft $draft) => $draft->draft_data['items'] ?? []);
        $productIds = $items->where('type', 'product')->pluck('product_id')->filter()->unique();
        $ingredientIds = $items->where('type', 'ingredient')->pluck('ingredient_id')->filter()->unique();
        $productPrices = Product::query()
            ->whereIn('id', $productIds)
            ->pluck('selling_price', 'id');
        $productNames = Product::query()
            ->whereIn('id', $productIds)
            ->pluck('name', 'id');
        $ingredientPrices = Ingredient::query()
            ->whereIn('id', $ingredientIds)
            ->pluck('selling_price', 'id');
        $ingredientNames = Ingredient::query()
            ->whereIn('id', $ingredientIds)
            ->pluck('name', 'id');
        $customerNames = Customer::query()
            ->whereIn('id', $drafts->pluck('draft_data.customer_id')->filter()->unique())
            ->pluck('name', 'id');
        $drafts = $drafts->map(function (PosSaleDraft $draft) use ($productPrices, $productNames, $ingredientPrices, $ingredientNames, $customerNames): array {
            $data = $draft->draft_data;
            $draftItems = collect($data['items'] ?? []);
            $subtotal = $draftItems->sum(function (array $item) use ($productPrices, $ingredientPrices): float {
                $unitPrice = match ($item['type']) {
                    'product' => (float) $productPrices->get((int) $item['product_id'], 0),
                    'ingredient' => (float) $ingredientPrices->get((int) $item['ingredient_id'], 0),
                    default => (float) ($item['unit_price'] ?? 0),
                };

                return $unitPrice * (float) $item['quantity'];
            });
            $discount = ($data['discount_type'] ?? 'amount') === 'percent'
                ? $subtotal * min((float) ($data['discount'] ?? 0), 100) / 100
                : min((float) ($data['discount'] ?? 0), $subtotal);
            $itemNames = $draftItems->map(function (array $item) use ($productNames, $ingredientNames): string {
                return match ($item['type']) {
                    'product' => $productNames->get((int) $item['product_id'], 'Produk nonaktif'),
                    'ingredient' => $ingredientNames->get((int) $item['ingredient_id'], 'Bahan baku nonaktif'),
                    default => $item['custom_title'] ?? 'Item custom',
                };
            })->values();
            $customer = match ($data['customer_mode'] ?? 'walkin') {
                'existing' => $customerNames->get((int) ($data['customer_id'] ?? 0), 'Customer tidak tersedia'),
                'new' => $data['customer_name'] ?: 'Customer baru',
                default => 'Customer umum',
            };

            return [
                'id' => $draft->id,
                'customer' => $customer,
                'item_count' => $draftItems->count(),
                'item_summary' => $itemNames->take(3)->implode(', ')
                    .($itemNames->count() > 3 ? ' + '.($itemNames->count() - 3).' lainnya' : ''),
                'estimated_total' => max($subtotal - $discount, 0),
                'updated_at' => $draft->updated_at->format('H:i'),
                'data' => $data,
            ];
        });

        return response()->json(['drafts' => $drafts]);
    }

    public function storeDraft(Request $request): JsonResponse
    {
        $this->deleteExpiredDrafts();
        $unitId = (int) $request->session()->get('company_unit_id');
        $validated = $request->validate([
            'draft_id' => ['nullable', 'integer'],
            'customer_mode' => ['required', Rule::in(['walkin', 'existing', 'new'])],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_unit_id', $unitId)->where('is_active', true),
            ],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.type' => ['required', Rule::in(['product', 'ingredient', 'custom'])],
            'items.*.product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where('company_unit_id', $unitId)->where('is_active', true),
            ],
            'items.*.ingredient_id' => [
                'nullable',
                'integer',
                Rule::exists('ingredients', 'id')->where('company_unit_id', $unitId)->where('is_active', true),
            ],
            'items.*.custom_title' => ['nullable', 'string', 'max:255'],
            'items.*.custom_description' => ['nullable', 'string', 'max:5000'],
            'items.*.custom_specifications' => ['nullable', 'string', 'max:5000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999999.99'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'card', 'qris', 'ewallet'])],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($validated['items'] as $index => $item) {
            if ($item['type'] === 'product' && empty($item['product_id'])) {
                throw ValidationException::withMessages(["items.{$index}.product_id" => 'Produk draft tidak valid.']);
            }
            if ($item['type'] === 'ingredient' && empty($item['ingredient_id'])) {
                throw ValidationException::withMessages(["items.{$index}.ingredient_id" => 'Bahan baku draft tidak valid.']);
            }
            if ($item['type'] === 'custom' && (blank($item['custom_title'] ?? null) || empty($item['unit_price']))) {
                throw ValidationException::withMessages(["items.{$index}.custom_title" => 'Nama dan harga item custom wajib diisi.']);
            }
        }

        $draft = null;
        if (! empty($validated['draft_id'])) {
            $draft = PosSaleDraft::query()
                ->where('cashier_id', (int) $request->session()->get('user_id'))
                ->whereDate('created_at', today()->toDateString())
                ->findOrFail($validated['draft_id']);
        }

        $draftData = collect($validated)->except('draft_id')->all();
        $draftData['notes'] = '';
        if ($draft) {
            $draft->update(['draft_data' => $draftData]);
        } else {
            $draft = PosSaleDraft::query()->create([
                'company_unit_id' => $unitId,
                'cashier_id' => (int) $request->session()->get('user_id'),
                'draft_data' => $draftData,
            ]);
        }

        return response()->json([
            'message' => 'Draft penjualan berhasil disimpan.',
            'draft' => ['id' => $draft->id],
        ]);
    }

    public function destroyDraft(Request $request, int $draft): JsonResponse
    {
        $this->deleteExpiredDrafts();
        $saleDraft = PosSaleDraft::query()
            ->where('cashier_id', (int) $request->session()->get('user_id'))
            ->whereDate('created_at', today()->toDateString())
            ->findOrFail($draft);
        $saleDraft->delete();

        return response()->json(['message' => 'Draft penjualan berhasil dihapus.']);
    }

    private function deleteExpiredDrafts(): void
    {
        PosSaleDraft::query()
            ->whereDate('created_at', '<', today()->toDateString())
            ->delete();
    }

    public function history(Request $request): View
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $salesQuery = PosSale::query()->with(['customer', 'cashier', 'preOrder'])->latest('sale_date');
        if (! empty($validated['date_from'])) {
            $salesQuery->whereDate('sale_date', '>=', $validated['date_from']);
        }
        if (! empty($validated['date_to'])) {
            $salesQuery->whereDate('sale_date', '<=', $validated['date_to']);
        }

        return view('modules.pos-history', [
            'pageTitle' => 'Riwayat Transaksi',
            'sales' => $salesQuery->paginate(20)->withQueryString(),
            'dateFrom' => $validated['date_from'] ?? '',
            'dateTo' => $validated['date_to'] ?? '',
        ]);
    }

    public function editSale(PosSale $sale): View
    {
        if (PosPreOrder::query()->where('pos_sale_id', $sale->id)->exists()) {
            throw ValidationException::withMessages(['sale' => 'Transaksi ini berasal dari pre-order. Kelola status dan pembayarannya melalui menu Pre-order.']);
        }

        return view('modules.pos-edit-sale', [
            'pageTitle' => 'Ubah Transaksi',
            'sale' => $sale->load(['items', 'customer', 'audits.user']),
            'customers' => Customer::query()->orderBy('name')->get(),
            'products' => Product::query()->with('ingredients')->where('is_active', true)->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateSale(Request $request, PosSale $sale): RedirectResponse
    {
        if (PosPreOrder::query()->where('pos_sale_id', $sale->id)->exists()) {
            throw ValidationException::withMessages(['sale' => 'Transaksi pre-order tidak dapat diubah dari riwayat kasir.']);
        }

        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::in(['product', 'ingredient', 'custom'])],
            'items.*.product_id' => ['nullable', 'integer', 'required_if:items.*.type,product'],
            'items.*.ingredient_id' => ['nullable', 'integer', 'required_if:items.*.type,ingredient'],
            'items.*.custom_title' => ['nullable', 'string', 'max:255', 'required_if:items.*.type,custom'],
            'items.*.custom_description' => ['nullable', 'string', 'max:5000'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'discount_type' => ['required', Rule::in(['amount', 'percent'])],
            'discount' => ['required', 'numeric', 'min:0'],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'card', 'qris', 'ewallet'])],
            'amount_received' => ['required_if:payment_method,cash', 'nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['customer_id'] ?? null) {
            $customerExists = Customer::query()->whereKey($validated['customer_id'])->exists();
            if (! $customerExists) {
                throw ValidationException::withMessages(['customer_id' => 'Customer tidak tersedia pada unit toko ini.']);
            }
        }

        $changes = [];
        $auditId = null;
        DB::transaction(function () use ($sale, $validated, $request, &$changes, &$auditId): void {
            $sale = PosSale::query()->with(['items', 'customer'])->lockForUpdate()->findOrFail($sale->id);
            if (PosPreOrder::query()->where('pos_sale_id', $sale->id)->exists()) {
                throw ValidationException::withMessages(['sale' => 'Transaksi pre-order tidak dapat diubah dari riwayat kasir.']);
            }

            $productQuantities = collect($validated['items'])
                ->where('type', 'product')
                ->groupBy(fn (array $item) => (int) $item['product_id'])
                ->map(fn (Collection $lines) => $lines->sum(fn (array $line) => (float) $line['quantity']));
            $directIngredientQuantities = collect($validated['items'])
                ->where('type', 'ingredient')
                ->groupBy(fn (array $item) => (int) $item['ingredient_id'])
                ->map(fn (Collection $lines) => $lines->sum(fn (array $line) => (float) $line['quantity']));

            $oldProductMovements = InventoryMovement::query()->where('pos_sale_id', $sale->id)->lockForUpdate()->get();
            $oldIngredientMovements = IngredientStockMovement::query()->where('pos_sale_id', $sale->id)->lockForUpdate()->get();
            $oldProductNet = $oldProductMovements->groupBy('product_id')->map(fn (Collection $moves) => $moves->sum(fn ($move) => (float) $move->quantity));
            $oldIngredientNet = $oldIngredientMovements->groupBy('ingredient_id')->map(fn (Collection $moves) => $moves->sum(fn ($move) => (float) $move->quantity));

            $productIds = $productQuantities->keys()->merge($oldProductNet->keys())->map(fn ($id) => (int) $id)->unique()->values();
            $products = $productIds->isEmpty()
                ? collect()
                : Product::query()->with('ingredients')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== $productQuantities->count() + $oldProductNet->keys()->diff($productQuantities->keys())->count()) {
                throw ValidationException::withMessages(['items' => 'Ada produk transaksi yang sudah tidak tersedia.']);
            }

            $recipeIngredientIds = $products->flatMap(fn (Product $product) => $product->ingredients->pluck('id'));
            $ingredientIds = $directIngredientQuantities->keys()
                ->merge($oldIngredientNet->keys())
                ->merge($recipeIngredientIds)
                ->map(fn ($id) => (int) $id)->unique()->values();
            $ingredients = $ingredientIds->isEmpty()
                ? collect()
                : Ingredient::query()->whereIn('id', $ingredientIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($ingredients->count() !== $ingredientIds->count()) {
                throw ValidationException::withMessages(['items' => 'Ada bahan baku transaksi yang sudah tidak tersedia.']);
            }

            $ingredientUsage = [];
            foreach ($directIngredientQuantities as $ingredientId => $quantity) {
                $ingredientUsage[(int) $ingredientId] = ($ingredientUsage[(int) $ingredientId] ?? 0) + (float) $quantity;
            }
            foreach ($productQuantities as $productId => $quantity) {
                $product = $products->get((int) $productId);
                foreach ($product->ingredients as $recipeIngredient) {
                    $ingredientUsage[$recipeIngredient->id] = ($ingredientUsage[$recipeIngredient->id] ?? 0)
                        + (float) $recipeIngredient->pivot->quantity * (float) $quantity;
                }
            }

            $desiredProductUsage = [];
            foreach ($productQuantities as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if ($product->track_stock && $product->ingredients->isEmpty()) {
                    $desiredProductUsage[(int) $productId] = (float) $quantity;
                }
            }
            foreach ($desiredProductUsage as $productId => $quantity) {
                $availableBeforeSale = (float) $products->get($productId)->stock - (float) ($oldProductNet[$productId] ?? 0);
                if ($quantity > $availableBeforeSale) {
                    throw ValidationException::withMessages(['items' => "Stok {$products->get($productId)->name} tidak mencukupi untuk perubahan ini."]);
                }
            }
            foreach ($ingredientUsage as $ingredientId => $quantity) {
                $ingredient = $ingredients->get((int) $ingredientId);
                $availableBeforeSale = (float) $ingredient->stock - (float) ($oldIngredientNet[$ingredientId] ?? 0);
                if ($quantity > $availableBeforeSale) {
                    throw ValidationException::withMessages(['items' => "Stok bahan baku {$ingredient->name} tidak mencukupi untuk perubahan ini."]);
                }
            }

            $newLines = [];
            foreach ($validated['items'] as $index => $input) {
                $type = $input['type'];
                $quantity = (float) $input['quantity'];
                $unitPrice = (float) $input['unit_price'];
                if ($type === 'product') {
                    $item = $products->get((int) $input['product_id']);
                    if (! $item) throw ValidationException::withMessages(["items.{$index}.product_id" => 'Produk tidak tersedia pada unit toko ini.']);
                    $unitCost = $item->ingredients->isEmpty()
                        ? (float) $item->cost_price
                        : $item->ingredients->sum(fn ($recipeIngredient) => (float) $ingredients->get($recipeIngredient->id)->unit_cost * (float) $recipeIngredient->pivot->quantity);
                    $newLines[] = ['type' => $type, 'item' => $item, 'name' => $item->name, 'sku' => $item->sku, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'unit_cost' => $unitCost, 'subtotal' => round($unitPrice * $quantity, 2), 'description' => null];
                } elseif ($type === 'ingredient') {
                    $item = $ingredients->get((int) $input['ingredient_id']);
                    if (! $item) throw ValidationException::withMessages(["items.{$index}.ingredient_id" => 'Bahan baku tidak tersedia pada unit toko ini.']);
                    $newLines[] = ['type' => $type, 'item' => $item, 'name' => $item->name, 'sku' => $item->code, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'unit_cost' => (float) $item->unit_cost, 'subtotal' => round($unitPrice * $quantity, 2), 'description' => null];
                } else {
                    $description = trim((string) ($input['custom_description'] ?? ''));
                    $newLines[] = ['type' => $type, 'item' => null, 'name' => trim($input['custom_title']), 'sku' => 'CUSTOM', 'quantity' => $quantity, 'unit_price' => $unitPrice, 'unit_cost' => 0, 'subtotal' => round($unitPrice * $quantity, 2), 'description' => $description !== '' ? $description : null];
                }
            }

            $subtotal = round(array_sum(array_column($newLines, 'subtotal')), 2);
            $discountType = $validated['discount_type'];
            $discountValue = (float) $validated['discount'];
            if ($discountType === 'percent' && $discountValue > 100) {
                throw ValidationException::withMessages(['discount' => 'Diskon persen tidak boleh lebih dari 100%.']);
            }
            $discount = $discountType === 'percent' ? round($subtotal * $discountValue / 100, 2) : $discountValue;
            if ($discount > $subtotal) throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal transaksi.']);
            $total = round($subtotal - $discount, 2);
            $materialTalangan = (float) ($validated['material_talangan'] ?? 0);
            if ($materialTalangan > $total) {
                throw ValidationException::withMessages(['material_talangan' => 'Material talangan tidak boleh melebihi total transaksi.']);
            }
            $amountReceived = $validated['payment_method'] === 'cash' ? (float) ($validated['amount_received'] ?? 0) : $total;
            if ($amountReceived < $total) throw ValidationException::withMessages(['amount_received' => 'Uang diterima harus minimal sebesar total transaksi.']);
            $newChange = max($amountReceived - $total, 0);

            $newCustomer = ! empty($validated['customer_id']) ? Customer::query()->find((int) $validated['customer_id']) : null;
            $paymentLabels = ['cash' => 'Tunai', 'transfer' => 'Transfer', 'card' => 'Kartu', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'];
            $formatMoney = fn (float $amount): string => 'Rp ' . number_format($amount, 0, ',', '.');
            $formatDiscount = function (string $type, float $value, float $amount) use ($formatMoney): string {
                return $type === 'percent' ? rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',') . '% (' . $formatMoney($amount) . ')' : $formatMoney($amount);
            };
            $formatItems = function (iterable $lines): string {
                $summary = [];
                foreach ($lines as $line) {
                    $summary[] = sprintf('%s × %s @ Rp %s', $line['name'], number_format((float) $line['quantity'], 3, ',', '.'), number_format((float) $line['unit_price'], 0, ',', '.'));
                }
                return $summary === [] ? '(kosong)' : implode("\n", $summary);
            };
            $oldLines = $sale->items->map(fn (PosSaleItem $item) => ['name' => $item->product_name, 'quantity' => $item->quantity, 'unit_price' => $item->unit_price])->all();
            $oldDiscountType = $sale->discount_type ?? 'amount';
            $oldDiscountValue = $sale->discount_value !== null ? (float) $sale->discount_value : (float) $sale->discount;
            $oldNotes = (string) ($sale->notes ?? '');
            $newNotes = (string) ($validated['notes'] ?? '');
            $recordChange = static function (string $key, string $label, string $before, string $after) use (&$changes): void {
                if ($before !== $after) $changes[$key] = ['label' => $label, 'from' => $before, 'to' => $after];
            };
            $recordChange('items', 'Rincian item', $formatItems($oldLines), $formatItems($newLines));
            $recordChange('customer', 'Customer', $sale->customer?->name ?? 'Umum', $newCustomer?->name ?? 'Umum');
            $recordChange('subtotal', 'Subtotal', $formatMoney((float) $sale->subtotal), $formatMoney($subtotal));
            $recordChange('discount', 'Diskon', $formatDiscount($oldDiscountType, $oldDiscountValue, (float) $sale->discount), $formatDiscount($discountType, $discountValue, $discount));
            $recordChange('total', 'Total', $formatMoney((float) $sale->total), $formatMoney($total));
            $recordChange('material_talangan', 'Material talangan', $formatMoney((float) $sale->material_talangan), $formatMoney($materialTalangan));
            $recordChange('payment_method', 'Metode pembayaran', $paymentLabels[$sale->payment_method] ?? $sale->payment_method, $paymentLabels[$validated['payment_method']]);
            $recordChange('amount_received', 'Uang diterima', $formatMoney((float) $sale->amount_received), $formatMoney($amountReceived));
            $recordChange('change_amount', 'Kembalian', $formatMoney((float) $sale->change_amount), $formatMoney($newChange));
            $recordChange('notes', 'Catatan', $oldNotes !== '' ? $oldNotes : '(kosong)', $newNotes !== '' ? $newNotes : '(kosong)');

            foreach ($desiredProductUsage as $productId => $quantity) {
                $oldNet = (float) ($oldProductNet[$productId] ?? 0);
                $movementDelta = -$quantity - $oldNet;
                if (abs($movementDelta) > 0.0001) {
                    $product = $products->get($productId);
                    $product->update(['stock' => (float) $product->stock + $movementDelta]);
                    InventoryMovement::query()->create(['company_unit_id' => $sale->company_unit_id, 'product_id' => $productId, 'pos_sale_id' => $sale->id, 'user_id' => (int) $request->session()->get('user_id'), 'type' => 'sale_edit', 'quantity' => $movementDelta, 'notes' => $sale->invoice_number . ' · koreksi edit transaksi']);
                }
                unset($oldProductNet[$productId]);
            }
            foreach ($oldProductNet as $productId => $oldNet) {
                $movementDelta = -(float) $oldNet;
                if (abs($movementDelta) > 0.0001 && $products->has((int) $productId)) {
                    $product = $products->get((int) $productId);
                    $product->update(['stock' => (float) $product->stock + $movementDelta]);
                    InventoryMovement::query()->create(['company_unit_id' => $sale->company_unit_id, 'product_id' => $productId, 'pos_sale_id' => $sale->id, 'user_id' => (int) $request->session()->get('user_id'), 'type' => 'sale_edit', 'quantity' => $movementDelta, 'notes' => $sale->invoice_number . ' · koreksi edit transaksi']);
                }
            }
            foreach ($ingredientUsage as $ingredientId => $quantity) {
                $oldNet = (float) ($oldIngredientNet[$ingredientId] ?? 0);
                $movementDelta = -(float) $quantity - $oldNet;
                if (abs($movementDelta) > 0.0001) {
                    $ingredient = $ingredients->get((int) $ingredientId);
                    $ingredient->update(['stock' => (float) $ingredient->stock + $movementDelta]);
                    IngredientStockMovement::query()->create(['company_unit_id' => $sale->company_unit_id, 'ingredient_id' => (int) $ingredientId, 'pos_sale_id' => $sale->id, 'user_id' => (int) $request->session()->get('user_id'), 'type' => 'sale_edit', 'quantity' => $movementDelta, 'notes' => $sale->invoice_number . ' · koreksi edit transaksi']);
                }
                unset($oldIngredientNet[$ingredientId]);
            }
            foreach ($oldIngredientNet as $ingredientId => $oldNet) {
                $movementDelta = -(float) $oldNet;
                if (abs($movementDelta) > 0.0001 && $ingredients->has((int) $ingredientId)) {
                    $ingredient = $ingredients->get((int) $ingredientId);
                    $ingredient->update(['stock' => (float) $ingredient->stock + $movementDelta]);
                    IngredientStockMovement::query()->create(['company_unit_id' => $sale->company_unit_id, 'ingredient_id' => (int) $ingredientId, 'pos_sale_id' => $sale->id, 'user_id' => (int) $request->session()->get('user_id'), 'type' => 'sale_edit', 'quantity' => $movementDelta, 'notes' => $sale->invoice_number . ' · koreksi edit transaksi']);
                }
            }

            $sale->items()->delete();
            foreach ($newLines as $line) {
                $item = $line['item'];
                if ($line['type'] === 'product' && $item->ingredients->isNotEmpty()) $item->update(['cost_price' => $line['unit_cost']]);
                $sale->items()->create([
                    'company_unit_id' => $sale->company_unit_id,
                    'item_type' => $line['type'],
                    'product_id' => $line['type'] === 'product' ? $item->id : null,
                    'ingredient_id' => $line['type'] === 'ingredient' ? $item->id : null,
                    'product_name' => $line['name'],
                    'item_description' => $line['description'],
                    'sku' => $line['sku'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'unit_cost' => $line['unit_cost'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            $sale->update([
                'customer_id' => $newCustomer?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'total' => $total,
                'material_talangan' => $materialTalangan,
                'amount_received' => $amountReceived,
                'change_amount' => $newChange,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
            ]);
            if ($changes !== []) {
                $audit = PosSaleAudit::query()->create(['company_unit_id' => $sale->company_unit_id, 'pos_sale_id' => $sale->id, 'user_id' => (int) $request->session()->get('user_id'), 'changes' => $changes]);
                $auditId = (int) $audit->id;
            }
        });

        if ($changes !== [] && $auditId !== null) {
            $updatedSale = PosSale::query()->with(['items', 'customer', 'companyUnit'])->findOrFail($sale->id);
            if (app(KirisanWhatsAppService::class)->sendSaleUpdated($updatedSale, $changes, $auditId) === false) {
                return redirect()->route('pos.history.edit', $sale)->with('error', 'Transaksi tersimpan, tetapi notifikasi WhatsApp gagal dikirim. Silakan periksa log aplikasi.');
            }
        }

        return redirect()->route('pos.history.edit', $sale)->with('success', 'Transaksi berhasil diperbarui. Log perubahan sudah tersimpan dan nota dapat dicetak ulang.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_mode' => ['required', Rule::in(['walkin', 'existing', 'new'])],
            'customer_id' => ['required_if:customer_mode,existing', 'nullable', 'integer'],
            'customer_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:255'],
            'customer_phone' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:50'],
            'customer_address' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:2000'],
            'draft_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', 'in:product,ingredient,custom'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.ingredient_id' => ['nullable', 'integer'],
            'items.*.custom_title' => ['nullable', 'string', 'max:255'],
            'items.*.custom_description' => ['nullable', 'string', 'max:5000'],
            'items.*.custom_specifications' => ['nullable', 'string', 'max:5000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'gt:0', 'max:999999999999.99'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'payment_method' => ['required', 'in:cash,transfer,card,qris,ewallet'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $productQuantities = collect($validated['items'])
            ->filter(fn (array $item) => $item['type'] === 'product')
            ->groupBy(fn (array $item) => (int) ($item['product_id'] ?? 0))
            ->map(fn (Collection $items) => $items->sum(fn (array $item) => (float) $item['quantity']));
        $ingredientQuantities = collect($validated['items'])
            ->filter(fn (array $item) => $item['type'] === 'ingredient')
            ->groupBy(fn (array $item) => (int) ($item['ingredient_id'] ?? 0))
            ->map(fn (Collection $items) => $items->sum(fn (array $item) => (float) $item['quantity']));
        $customLines = collect($validated['items'])->filter(fn (array $item) => $item['type'] === 'custom')->values();

        foreach ($validated['items'] as $index => $item) {
            if ($item['type'] === 'product' && empty($item['product_id'])) {
                throw ValidationException::withMessages(["items.{$index}.product_id" => 'Pilih produk untuk item ini.']);
            }
            if ($item['type'] === 'ingredient' && empty($item['ingredient_id'])) {
                throw ValidationException::withMessages(["items.{$index}.ingredient_id" => 'Pilih bahan baku untuk item ini.']);
            }
            if ($item['type'] === 'custom' && (blank($item['custom_title'] ?? null) || empty($item['unit_price']))) {
                throw ValidationException::withMessages(["items.{$index}.custom_title" => 'Nama dan harga item custom wajib diisi.']);
            }
        }

        $unitId = (int) session('company_unit_id');
        $draftId = $validated['draft_id'] ?? null;
        $saleId = DB::transaction(function () use ($validated, $request, $unitId, $productQuantities, $ingredientQuantities, $customLines, $draftId): int {
            $unit = CompanyUnit::query()->where('is_active', true)->lockForUpdate()->findOrFail($unitId);
            $products = $productQuantities->isEmpty()
                ? collect()
                : Product::query()->with('ingredients')->where('is_active', true)->whereIn('id', $productQuantities->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $directIngredients = $ingredientQuantities->isEmpty()
                ? collect()
                : Ingredient::query()->where('is_active', true)->whereIn('id', $ingredientQuantities->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($products->count() !== $productQuantities->count()) {
                throw ValidationException::withMessages(['items' => 'Ada produk yang tidak tersedia pada unit toko ini.']);
            }
            if ($directIngredients->count() !== $ingredientQuantities->count()) {
                throw ValidationException::withMessages(['items' => 'Ada bahan baku yang tidak tersedia pada unit toko ini.']);
            }

            $ingredientUsage = [];
            foreach ($ingredientQuantities as $ingredientId => $quantity) {
                $ingredientUsage[(int) $ingredientId] = ($ingredientUsage[(int) $ingredientId] ?? 0) + (float) $quantity;
            }
            $recipeIngredientIds = [];
            foreach ($productQuantities as $productId => $quantity) {
                $product = $products->get((int) $productId);
                foreach ($product->ingredients as $ingredient) {
                    $recipeIngredientIds[] = (int) $ingredient->id;
                    $ingredientUsage[$ingredient->id] = ($ingredientUsage[$ingredient->id] ?? 0)
                        + (float) $ingredient->pivot->quantity * (float) $quantity;
                }
            }
            $ingredientIds = array_values(array_unique(array_merge(array_map('intval', $recipeIngredientIds), $ingredientQuantities->keys()->map(fn ($id) => (int) $id)->all())));
            $ingredients = $ingredientIds === []
                ? collect()
                : Ingredient::query()->whereIn('id', $ingredientIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($ingredients->count() !== count($ingredientIds)) {
                throw ValidationException::withMessages(['items' => 'Ada bahan baku yang tidak tersedia pada unit toko ini.']);
            }

            foreach ($ingredientUsage as $ingredientId => $requiredQuantity) {
                $ingredient = $ingredients->get((int) $ingredientId);
                if ((float) $ingredient->stock < $requiredQuantity) {
                    throw ValidationException::withMessages(['items' => "Stok bahan baku {$ingredient->name} tidak mencukupi."]);
                }
            }

            $customer = null;
            if ($validated['customer_mode'] === 'existing') {
                $customer = Customer::query()->where('is_active', true)->find((int) $validated['customer_id']);
                if (! $customer) {
                    throw ValidationException::withMessages(['customer_id' => 'Customer tidak tersedia pada unit toko yang sedang aktif.']);
                }
            } elseif ($validated['customer_mode'] === 'new') {
                $customer = Customer::query()->create([
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'] ?? null,
                    'address' => $validated['customer_address'],
                    'is_active' => true,
                ]);
            }

            $lines = [];
            foreach ($productQuantities as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if ($product->track_stock && $product->ingredients->isEmpty() && (float) $product->stock < $quantity) {
                    throw ValidationException::withMessages(['items' => "Stok {$product->name} tidak mencukupi."]);
                }
                $unitCost = $product->ingredients->isEmpty()
                    ? (float) $product->cost_price
                    : $product->ingredients->sum(fn (Ingredient $ingredient) => (float) $ingredients->get($ingredient->id)->unit_cost * (float) $ingredient->pivot->quantity);
                $unitPrice = (float) $product->selling_price;
                $lines[] = ['type' => 'product', 'item' => $product, 'quantity' => (float) $quantity, 'unit_price' => $unitPrice, 'unit_cost' => $unitCost, 'subtotal' => round($unitPrice * (float) $quantity, 2)];
            }
            foreach ($ingredientQuantities as $ingredientId => $quantity) {
                $ingredient = $directIngredients->get((int) $ingredientId);
                if ((float) $ingredient->selling_price <= 0) {
                    throw ValidationException::withMessages(['items' => "Harga jual bahan baku {$ingredient->name} belum diatur."]);
                }
                $unitPrice = (float) $ingredient->selling_price;
                $lines[] = ['type' => 'ingredient', 'item' => $ingredient, 'quantity' => (float) $quantity, 'unit_price' => $unitPrice, 'unit_cost' => (float) $ingredient->unit_cost, 'subtotal' => round($unitPrice * (float) $quantity, 2)];
            }
            foreach ($customLines as $line) {
                $unitPrice = (float) $line['unit_price'];
                $lines[] = [
                    'type' => 'custom',
                    'name' => trim($line['custom_title']),
                    'description' => $line['custom_description'] ?? null,
                    'specifications' => $line['custom_specifications'] ?? null,
                    'sku' => 'CUSTOM',
                    'quantity' => (float) $line['quantity'],
                    'unit_price' => $unitPrice,
                    'unit_cost' => 0,
                    'subtotal' => round($unitPrice * (float) $line['quantity'], 2),
                ];
            }

            $subtotal = array_sum(array_column($lines, 'subtotal'));
            $discountType = $validated['discount_type'] ?? 'amount';
            $discountValue = (float) ($validated['discount'] ?? 0);
            if ($discountType === 'percent' && $discountValue > 100) {
                throw ValidationException::withMessages(['discount' => 'Diskon persen tidak boleh lebih dari 100%.']);
            }
            $discount = $discountType === 'percent'
                ? round($subtotal * $discountValue / 100, 2)
                : $discountValue;
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
            }
            $total = round($subtotal - $discount, 2);
            $materialTalangan = (float) ($validated['material_talangan'] ?? 0);
            if ($materialTalangan > $total) {
                throw ValidationException::withMessages(['material_talangan' => 'Material talangan tidak boleh melebihi total transaksi.']);
            }
            $amountReceived = $validated['payment_method'] === 'cash' ? (float) ($validated['amount_received'] ?? 0) : $total;
            if ($amountReceived < $total) {
                throw ValidationException::withMessages(['amount_received' => 'Jumlah pembayaran kurang dari total transaksi.']);
            }

            $sequence = PosSale::query()->whereDate('sale_date', now()->toDateString())->count() + 1;
            $invoiceNumber = sprintf('POS-%s-%s-%04d', $unit->code, now()->format('Ymd'), $sequence);
            $sale = PosSale::query()->create([
                'company_unit_id' => $unit->id,
                'customer_id' => $customer?->id,
                'cashier_id' => (int) $request->session()->get('user_id'),
                'invoice_number' => $invoiceNumber,
                'sale_date' => now(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'total' => $total,
                'material_talangan' => $materialTalangan,
                'amount_received' => $amountReceived,
                'change_amount' => max($amountReceived - $total, 0),
                'payment_method' => $validated['payment_method'],
                'status' => 'paid',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $type = $line['type'];
                $item = $line['item'] ?? null;
                if ($type === 'product' && $item->ingredients->isNotEmpty()) {
                    $item->update(['cost_price' => $line['unit_cost']]);
                }
                $sale->items()->create([
                    'company_unit_id' => $unit->id,
                    'item_type' => $type,
                    'product_id' => $type === 'product' ? $item->id : null,
                    'ingredient_id' => $type === 'ingredient' ? $item->id : null,
                    'product_name' => $item?->name ?? $line['name'],
                    'item_description' => $type === 'custom'
                        ? trim(($line['description'] ?? '') . (($line['specifications'] ?? '') !== '' ? "\n" . $line['specifications'] : ''))
                        : null,
                    'sku' => $type === 'product' ? $item->sku : ($type === 'ingredient' ? $item->code : $line['sku']),
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'unit_cost' => $line['unit_cost'],
                    'subtotal' => $line['subtotal'],
                ]);
                if ($type === 'product' && $item->track_stock && $item->ingredients->isEmpty()) {
                    $item->update(['stock' => (float) $item->stock - $line['quantity']]);
                    InventoryMovement::query()->create([
                        'company_unit_id' => $unit->id,
                        'product_id' => $item->id,
                        'pos_sale_id' => $sale->id,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'type' => 'sale',
                        'quantity' => -$line['quantity'],
                        'notes' => $sale->invoice_number,
                    ]);
                }
            }

            foreach ($ingredientUsage as $ingredientId => $usedQuantity) {
                $ingredient = $ingredients->get((int) $ingredientId);
                $ingredient->update(['stock' => (float) $ingredient->stock - $usedQuantity]);
                IngredientStockMovement::query()->create([
                    'ingredient_id' => $ingredient->id,
                    'pos_sale_id' => $sale->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'type' => 'sale',
                    'quantity' => -$usedQuantity,
                    'notes' => $sale->invoice_number,
                ]);
            }

            if ($draftId !== null) {
                PosSaleDraft::query()
                    ->where('cashier_id', (int) $request->session()->get('user_id'))
                    ->whereDate('created_at', today()->toDateString())
                    ->whereKey($draftId)
                    ->delete();
            }

            return $sale->id;
        });

        return redirect()->route('pos.receipt', $saleId)->with('success', 'Transaksi berhasil disimpan.');
    }

    private function storeCustomPreOrder(Request $request): RedirectResponse
    {
        $unitId = (int) $request->session()->get('company_unit_id');
        $validated = $request->validate([
            'sale_type' => ['required', 'in:custom'],
            'pickup_at' => ['required', 'date', 'after_or_equal:now'],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_unit_id', $unitId),
            ],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'custom_title' => ['required', 'string', 'max:255'],
            'estimated_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'custom_description' => ['required', 'string', 'max:5000'],
            'custom_specifications' => ['required', 'string', 'max:5000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment_method' => ['nullable', 'in:cash,transfer,card,qris,ewallet'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $subtotal = (float) $validated['estimated_price'];
        $discountType = $validated['discount_type'] ?? 'amount';
        $discountValue = (float) ($validated['discount'] ?? 0);
        if ($discountType === 'percent' && $discountValue > 100) {
            throw ValidationException::withMessages(['discount' => 'Diskon persen tidak boleh lebih dari 100%.']);
        }
        $discount = $discountType === 'percent'
            ? round($subtotal * $discountValue / 100, 2)
            : $discountValue;
        if ($discount >= $subtotal) {
            throw ValidationException::withMessages(['discount' => 'Diskon harus lebih kecil dari estimasi harga.']);
        }
        $total = round($subtotal - $discount, 2);
        $materialTalangan = (float) ($validated['material_talangan'] ?? 0);
        if ($materialTalangan > $total) {
            throw ValidationException::withMessages(['material_talangan' => 'Material talangan tidak boleh melebihi total pre-order.']);
        }
        $downPayment = (float) ($validated['down_payment'] ?? 0);
        if ($downPayment > 0 && empty($validated['down_payment_method'])) {
            throw ValidationException::withMessages([
                'down_payment_method' => 'Pilih metode pembayaran untuk uang muka.',
            ]);
        }
        if ($downPayment > $total) {
            throw ValidationException::withMessages([
                'down_payment' => 'DP tidak boleh melebihi estimasi harga.',
            ]);
        }

        $pickupAt = Carbon::parse($validated['pickup_at']);
        $orderId = DB::transaction(function () use ($validated, $request, $unitId, $pickupAt, $discountType, $discountValue, $discount, $total, $materialTalangan, $downPayment): int {
            $unit = CompanyUnit::query()->where('is_active', true)->lockForUpdate()->findOrFail($unitId);
            $customer = null;
            if (! empty($validated['customer_id'])) {
                $customer = Customer::query()->find((int) $validated['customer_id']);
                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Customer tidak tersedia pada unit toko yang sedang aktif.',
                    ]);
                }
            } else {
                $customer = Customer::query()->create([
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'] ?? null,
                    'is_active' => true,
                ]);
            }

            $sequence = PosPreOrder::query()
                ->whereDate('pickup_at', $pickupAt->toDateString())
                ->count() + 1;
            $orderNumber = sprintf('PRE-%s-%s-%04d', $unit->code, $pickupAt->format('Ymd'), $sequence);
            $order = PosPreOrder::query()->create([
                'company_unit_id' => $unit->id,
                'customer_id' => $customer->id,
                'order_number' => $orderNumber,
                'order_type' => 'custom',
                'title' => $validated['custom_title'],
                'description' => $validated['custom_description'],
                'specifications' => $validated['custom_specifications'],
                'pickup_at' => $pickupAt,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone ?? ($validated['customer_phone'] ?? null),
                'status' => 'reserved',
                'subtotal' => $validated['estimated_price'],
                'discount' => $discount,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'total' => $total,
                'material_talangan' => $materialTalangan,
                'amount_paid' => $downPayment,
                'payment_status' => $downPayment >= $total && $total > 0 ? 'paid' : ($downPayment > 0 ? 'dp' : 'unpaid'),
                'notes' => $validated['notes'] ?? null,
                'created_by' => (int) $request->session()->get('user_id'),
            ]);

            if ($downPayment > 0) {
                PosPreOrderPayment::query()->create([
                    'company_unit_id' => $unit->id,
                    'pos_preorder_id' => $order->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'payment_type' => 'dp',
                    'payment_method' => $validated['down_payment_method'],
                    'amount' => $downPayment,
                    'paid_at' => now(),
                    'notes' => 'Uang muka order custom',
                ]);
            }

            return $order->id;
        });

        $order = PosPreOrder::query()->with(['items', 'customItems', 'companyUnit'])->findOrFail($orderId);
        if (app(KirisanWhatsAppService::class)->sendPreOrderCreated($order) === false) {
            return redirect()
                ->route('preorders.receipt', $order)
                ->with('error', 'Pre-order tersimpan, tetapi notifikasi WhatsApp gagal dikirim. Silakan periksa log aplikasi.');
        }

        return redirect()
            ->route('preorders.receipt', $order)
            ->with('success', 'Order custom berhasil dibuat sebagai pre-order.');
    }

    public function receipt(PosSale $sale): View
    {
        $preOrder = PosPreOrder::query()->with(['payments', 'customItems'])->where('pos_sale_id', $sale->id)->first();

        return view('modules.pos-receipt', [
            'sale' => $sale->load(['items', 'customer', 'cashier', 'companyUnit']),
            'preOrder' => $preOrder,
        ]);
    }

    public function receiptPdf(PosSale $sale)
    {
        $preOrder = PosPreOrder::query()->with(['payments', 'customItems'])->where('pos_sale_id', $sale->id)->first();
        $sale->load(['items', 'customer', 'cashier', 'companyUnit']);
        $logoPath = $sale->companyUnit->logo_path;
        $logoFile = $logoPath
            ? (str_starts_with($logoPath, 'company-units/')
                ? \Illuminate\Support\Facades\Storage::disk('public')->path($logoPath)
                : public_path($logoPath))
            : null;
        $logoDataUri = $logoFile && is_file($logoFile)
            ? 'data:' . (mime_content_type($logoFile) ?: 'image/png') . ';base64,' . base64_encode(file_get_contents($logoFile))
            : null;
        $descriptionLength = strlen((string) $sale->companyUnit->address)
            + strlen((string) $sale->companyUnit->name)
            + strlen((string) ($preOrder?->description ?? ''))
            + strlen((string) ($preOrder?->specifications ?? ''))
            + (int) $sale->items->sum(fn ($item) => strlen((string) $item->product_name) + strlen((string) $item->item_description));
        $estimatedTextLines = (int) ceil($descriptionLength / 34);
        $pageHeight = 450 + ($sale->items->count() * 55) + ($preOrder?->payments->count() ?? 0) * 20 + ($estimatedTextLines * 10);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('modules.pos-receipt-pdf', [
            'sale' => $sale,
            'preOrder' => $preOrder,
            'logoDataUri' => $logoDataUri,
        ])->setPaper([0, 0, 164.4, $pageHeight])->download('nota-' . $sale->invoice_number . '.pdf');
    }

    public function reports(): View
    {
        return view('modules.pos-reports', [
            'pageTitle' => 'Laporan Penjualan',
            'salesCount' => PosSale::query()->where('status', 'paid')->count(),
            'salesTotal' => PosSale::query()->where('status', 'paid')->sum('total'),
            'productCount' => Product::query()->where('is_active', true)->count(),
            'recentSales' => PosSale::query()->with(['customer', 'cashier'])->latest('sale_date')->limit(50)->get(),
        ]);
    }
}
