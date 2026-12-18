<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Ingredient;
use App\Models\IngredientPurchase;
use App\Models\IngredientPurchaseAudit;
use App\Models\IngredientPurchaseItem;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\OperationalExpense;
use App\Models\Product;
use App\Models\RestaurantProfile;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\TransactionCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ModuleController extends Controller
{
    public function customers(): View
    {
        return view('modules.customers', [
            'pageTitle' => 'Master Customer',
            'customers' => Customer::query()->latest()->get(),
        ]);
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Customer::query()->create([
            'code' => 'CUS-'.session('company_unit_id').'-'.str_pad((string) (Customer::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Customer berhasil disimpan.');
    }

    public function ingredients(): View
    {
        return view('modules.ingredients', [
            'pageTitle' => 'Bahan Baku',
            'ingredients' => Ingredient::query()->latest()->get(),
        ]);
    }

    public function storeIngredient(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'opening_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:99999999999.999'],
            'minimum_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
            'latest_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'price_unit_quantity' => ['nullable', 'numeric', 'decimal:0,3', 'gt:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $openingStock = (float) ($validated['opening_stock'] ?? 0);
            $ingredient = Ingredient::query()->create([
                'code' => 'ING-'.session('company_unit_id').'-'.str_pad((string) (Ingredient::query()->count() + 1), 4, '0', STR_PAD_LEFT),
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'stock' => $openingStock,
                'minimum_stock' => $validated['minimum_stock'] ?? 0,
                'latest_purchase_price' => $validated['latest_purchase_price'] ?? 0,
                'selling_price' => $validated['selling_price'],
                'price_unit_quantity' => $validated['price_unit_quantity'] ?? 1,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            if ($openingStock > 0) {
                IngredientStockMovement::query()->create([
                    'ingredient_id' => $ingredient->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'type' => 'opening',
                    'quantity' => $openingStock,
                    'notes' => 'Stok awal bahan baku',
                ]);
            }
        });

        return back()->with('success', 'Bahan baku berhasil disimpan.');
    }

    public function updateIngredient(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'minimum_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
            'latest_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'price_unit_quantity' => ['nullable', 'numeric', 'decimal:0,3', 'gt:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($ingredient->unit !== $validated['unit'] && ($ingredient->products()->exists() || $ingredient->menuCompositions()->exists())) {
            throw ValidationException::withMessages([
                'unit' => 'Satuan tidak dapat diubah karena bahan baku ini sudah digunakan dalam resep.',
            ]);
        }

        $ingredient->update([
            'name' => $validated['name'],
            'unit' => $validated['unit'],
            'minimum_stock' => $validated['minimum_stock'] ?? 0,
            'latest_purchase_price' => $validated['latest_purchase_price'] ?? 0,
            'selling_price' => $validated['selling_price'],
            'price_unit_quantity' => $validated['price_unit_quantity'] ?? 1,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);
        $this->refreshProductCosts($ingredient);

        return redirect()->route('ingredients.index')->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function destroyIngredient(Ingredient $ingredient): RedirectResponse
    {
        if (
            (float) $ingredient->stock > 0
            || $ingredient->products()->exists()
            || $ingredient->menuCompositions()->exists()
            || IngredientPurchaseItem::query()->where('ingredient_id', $ingredient->id)->exists()
            || StockOpnameItem::query()->where('ingredient_id', $ingredient->id)->exists()
            || $ingredient->stockMovements()->exists()
        ) {
            return back()->with('error', 'Bahan baku yang memiliki stok atau riwayat tidak dapat dihapus. Nonaktifkan bahan baku sebagai gantinya.');
        }

        $ingredient->delete();

        return back()->with('success', 'Bahan baku berhasil dihapus.');
    }

    public function menuItems(): View
    {
        $editMenu = request()->integer('edit');

        return view('modules.menu-items', [
            'pageTitle' => 'Master Menu',
            'menuItems' => MenuItem::query()->with(['ingredients.ingredient'])->latest()->get(),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
            'ingredientsJson' => Ingredient::query()->where('is_active', true)->orderBy('name')->get()->map(function (Ingredient $ingredient) {
                return [
                    'id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'unit' => $ingredient->unit,
                    'price' => (float) $ingredient->unit_cost,
                    'display_price' => (float) $ingredient->latest_purchase_price,
                    'price_unit_quantity' => (float) $ingredient->price_unit_quantity,
                ];
            })->values(),
            'editing' => $editMenu ? MenuItem::query()->with('ingredients')->find($editMenu) : null,
            'editingIngredientsJson' => $editMenu
                ? MenuItem::query()->with('ingredients')->find($editMenu)?->ingredients->map(fn ($row) => [
                    'ingredient_id' => $row->ingredient_id,
                    'quantity' => (float) $row->quantity,
                ])->values()
                : collect(),
        ]);
    }

    public function storeMenuItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'is_resto' => ['nullable', 'boolean'],
            'is_catering' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0.001'],
        ]);

        $imagePath = $request->file('image')?->store('menu-items', 'public');
        DB::transaction(function () use ($validated, $imagePath) {
            $menuItem = MenuItem::query()->create([
                'code' => 'MNU-'.str_pad((string) (MenuItem::query()->count() + 1), 4, '0', STR_PAD_LEFT),
                'name' => $validated['name'],
                'category' => $validated['category'] ?? null,
                'description' => $validated['description'] ?? null,
                'image_path' => $imagePath,
                'selling_price' => $validated['selling_price'] ?? 0,
                'is_resto' => (bool) ($validated['is_resto'] ?? false),
                'is_catering' => (bool) ($validated['is_catering'] ?? false),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            foreach ($validated['ingredients'] ?? [] as $ingredientRow) {
                if (empty($ingredientRow['ingredient_id']) || empty($ingredientRow['quantity'])) {
                    continue;
                }

                $ingredient = Ingredient::query()->find($ingredientRow['ingredient_id']);

                $menuItem->ingredients()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity' => $ingredientRow['quantity'],
                    'unit' => $ingredient->unit,
                    'ingredient_cost' => $ingredient->unit_cost,
                ]);
            }
        });

        return back()->with('success', 'Menu berhasil disimpan.');
    }

    public function updateMenuItem(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'is_resto' => ['nullable', 'boolean'],
            'is_catering' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0.001'],
        ]);

        $oldImagePath = $menuItem->image_path;
        $newImagePath = $request->file('image')?->store('menu-items', 'public');
        DB::transaction(function () use ($validated, $menuItem, $newImagePath) {
            $menuItem->update([
                'name' => $validated['name'],
                'category' => $validated['category'] ?? null,
                'description' => $validated['description'] ?? null,
                'image_path' => $newImagePath ?: $menuItem->image_path,
                'selling_price' => $validated['selling_price'] ?? 0,
                'is_resto' => (bool) ($validated['is_resto'] ?? false),
                'is_catering' => (bool) ($validated['is_catering'] ?? false),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $menuItem->ingredients()->delete();

            foreach ($validated['ingredients'] ?? [] as $ingredientRow) {
                if (empty($ingredientRow['ingredient_id']) || empty($ingredientRow['quantity'])) {
                    continue;
                }

                $ingredient = Ingredient::query()->find($ingredientRow['ingredient_id']);

                $menuItem->ingredients()->create([
                    'ingredient_id' => $ingredient->id,
                    'quantity' => $ingredientRow['quantity'],
                    'unit' => $ingredient->unit,
                    'ingredient_cost' => $ingredient->unit_cost,
                ]);
            }
        });

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('menu-items.index')->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroyMenuItem(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->delete();

        return back()->with('success', 'Menu berhasil dihapus.');
    }

    public function tables(): View
    {
        return view('modules.tables', [
            'pageTitle' => 'Meja & QR',
            'tables' => DiningTable::query()->latest()->get(),
            'baseOrderUrl' => url('/resto/order'),
        ]);
    }

    public function storeTable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $count = DiningTable::query()->count() + 1;

        DiningTable::query()->create([
            'name' => $validated['name'],
            'code' => 'TB-'.str_pad((string) $count, 3, '0', STR_PAD_LEFT),
            'capacity' => $validated['capacity'],
            'location' => $validated['location'] ?? null,
            'qr_token' => (string) Str::uuid(),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', 'Meja berhasil disimpan.');
    }

    public function purchases(): View
    {
        return view('modules.purchases', [
            'pageTitle' => 'Belanja Bahan Baku',
            'purchases' => IngredientPurchase::query()
                ->with(['items', 'payments.user', 'audits.user'])
                ->latest()
                ->limit(100)
                ->get(),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
            'ingredientsJson' => Ingredient::query()->where('is_active', true)->orderBy('name')->get()->map(function (Ingredient $ingredient) {
                return [
                    'id' => $ingredient->id,
                    'name' => $ingredient->name,
                    'unit' => $ingredient->unit,
                    'unit_cost' => (float) $ingredient->unit_cost,
                ];
            })->values(),
        ]);
    }

    public function purchaseDebts(): View
    {
        $debts = IngredientPurchase::query()
            ->where('payment_method', 'tempo')
            ->whereColumn('paid_amount', '<', 'total')
            ->with(['items', 'payments.user'])
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->latest('purchase_date')
            ->get();

        return view('modules.purchase-debts', [
            'pageTitle' => 'Hutang Supplier',
            'debts' => $debts,
            'debtTotal' => $debts->sum(fn (IngredientPurchase $purchase) => (float) $purchase->total - (float) $purchase->paid_amount),
        ]);
    }

    public function expenses(): View
    {
        return view('modules.operational-expenses', [
            'pageTitle' => 'Pengeluaran Operasional',
            'transactionCategories' => TransactionCategory::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'expenses' => OperationalExpense::query()
                ->with('creator')
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->limit(100)
                ->get(),
            'monthExpenseTotal' => OperationalExpense::query()
                ->whereDate('expense_date', '>=', now()->startOfMonth()->toDateString())
                ->whereDate('expense_date', '<=', now()->endOfMonth()->toDateString())
                ->sum('amount'),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'card', 'qris', 'ewallet'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        OperationalExpense::query()->create([
            'company_unit_id' => (int) $request->session()->get('company_unit_id'),
            'expense_date' => $validated['expense_date'],
            'category' => trim($validated['category']),
            'description' => trim($validated['description']),
            'amount' => round((float) $validated['amount'], 2),
            'payment_method' => $validated['payment_method'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => (int) $request->session()->get('user_id'),
        ]);

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $unitId = (int) $request->session()->get('company_unit_id');
        $validated = $request->validate([
            'purchase_date' => ['required', 'date'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'payment_method' => ['required', Rule::in(['cash', 'tempo'])],
            'due_date' => ['required_if:payment_method,tempo', 'nullable', 'date', 'after_or_equal:purchase_date'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:8192'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => [
                'required',
                'integer',
                Rule::exists('ingredients', 'id')->where('company_unit_id', $unitId),
            ],
            'items.*.qty' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:99999999999.999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ]);

        $receiptPath = $request->file('receipt')->store('purchase-receipts', 'public');
        if (! $receiptPath) {
            throw new \RuntimeException('Bukti nota gagal disimpan. Silakan coba kembali.');
        }

        try {
            DB::transaction(function () use ($validated, $request, $unitId, $receiptPath) {
                $total = 0;
                $lockedIngredients = Ingredient::query()
                    ->where('company_unit_id', $unitId)
                    ->whereIn('id', collect($validated['items'])->pluck('ingredient_id')->unique())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                if ($lockedIngredients->count() !== collect($validated['items'])->pluck('ingredient_id')->unique()->count()) {
                    throw ValidationException::withMessages([
                        'items' => 'Bahan baku tidak tersedia pada unit toko ini.',
                    ]);
                }

                $purchase = IngredientPurchase::query()->create([
                    'invoice_number' => 'BLI-'.now()->format('Ymd').'-'.str_pad((string) (IngredientPurchase::query()->count() + 1), 4, '0', STR_PAD_LEFT),
                    'purchase_date' => $validated['purchase_date'],
                    'supplier_name' => $validated['supplier_name'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'payment_method' => $validated['payment_method'],
                    'due_date' => $validated['payment_method'] === 'tempo' ? $validated['due_date'] : null,
                    'receipt_path' => $receiptPath,
                    'total' => 0,
                    'paid_amount' => 0,
                    'created_by' => (int) ($request->session()->get('user_id') ?? 0),
                ]);

                foreach ($validated['items'] as $item) {
                    $ingredient = $lockedIngredients->get((int) $item['ingredient_id']);
                    $quantity = (float) $item['qty'];
                    $purchaseUnitCost = (float) $item['unit_price'];
                    $subtotal = $quantity * $purchaseUnitCost;
                    $total += $subtotal;

                    $purchase->items()->create([
                        'ingredient_id' => $ingredient->id,
                        'ingredient_name' => $ingredient->name,
                        'qty' => $item['qty'],
                        'unit' => $ingredient->unit,
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $subtotal,
                    ]);

                    $oldStock = (float) $ingredient->stock;
                    $newStock = $oldStock + $quantity;
                    $averageUnitCost = $newStock > 0
                        ? (($oldStock * (float) $ingredient->unit_cost) + ($quantity * $purchaseUnitCost)) / $newStock
                        : $purchaseUnitCost;
                    $ingredient->update([
                        'stock' => $newStock,
                        'latest_purchase_price' => $averageUnitCost * (float) $ingredient->price_unit_quantity,
                    ]);
                    IngredientStockMovement::query()->create([
                        'ingredient_id' => $ingredient->id,
                        'ingredient_purchase_id' => $purchase->id,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'type' => 'purchase',
                        'quantity' => $quantity,
                        'notes' => $purchase->invoice_number,
                    ]);
                    $this->refreshProductCosts($ingredient);
                }

                $paidAmount = $validated['payment_method'] === 'cash' ? $total : 0;
                $purchase->update([
                    'total' => $total,
                    'paid_amount' => $paidAmount,
                ]);

                if ($paidAmount > 0) {
                    $purchase->payments()->create([
                        'company_unit_id' => $unitId,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'amount' => $paidAmount,
                        'paid_at' => now(),
                        'notes' => 'Pembayaran tunai saat transaksi.',
                    ]);
                }

                IngredientPurchaseAudit::query()->create([
                    'company_unit_id' => $unitId,
                    'ingredient_purchase_id' => $purchase->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'changes' => [
                        'message' => 'Transaksi belanja dibuat dengan metode '.($validated['payment_method'] === 'tempo' ? 'tempo' : 'cash').'.',
                    ],
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($receiptPath);
            throw $exception;
        }

        return back()->with('success', 'Belanja stok berhasil disimpan.');
    }

    public function payPurchaseDebt(Request $request, IngredientPurchase $purchase): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $unitId = (int) $request->session()->get('company_unit_id');

        DB::transaction(function () use ($purchase, $validated, $request, $unitId): void {
            $purchase = IngredientPurchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->payment_method !== 'tempo') {
                throw ValidationException::withMessages(['amount' => 'Transaksi ini bukan pembelian tempo.']);
            }

            $outstanding = (float) $purchase->total - (float) $purchase->paid_amount;
            $amount = round((float) $validated['amount'], 2);
            if ($amount > $outstanding) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pelunasan melebihi sisa hutang.']);
            }

            $purchase->payments()->create([
                'company_unit_id' => $unitId,
                'user_id' => (int) $request->session()->get('user_id'),
                'amount' => $amount,
                'paid_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);
            $purchase->update(['paid_amount' => (float) $purchase->paid_amount + $amount]);

            IngredientPurchaseAudit::query()->create([
                'company_unit_id' => $unitId,
                'ingredient_purchase_id' => $purchase->id,
                'user_id' => (int) $request->session()->get('user_id'),
                'changes' => [
                    'message' => 'Pelunasan hutang dicatat sebesar Rp '.number_format($amount, 0, ',', '.').'.',
                ],
            ]);
        });

        return back()->with('success', 'Pelunasan hutang berhasil dicatat.');
    }

    public function stockOpnames(): View
    {
        return view('modules.stock-opnames', [
            'pageTitle' => 'Stok Opname',
            'stockOpnames' => StockOpname::query()->with('items')->latest()->get(),
            'ingredients' => Ingredient::query()->orderBy('name')->get(),
            'products' => Product::query()->with('ingredients')->where('track_stock', true)->orderBy('name')->get()
                ->filter(fn (Product $product) => $product->ingredients->isEmpty())
                ->values(),
        ]);
    }

    public function storeStockOpname(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', Rule::in(['ingredient', 'product'])],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.actual_stock' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $itemKeys = collect($validated['items'])->map(fn (array $item) => $item['item_type'].':'.$item['item_id']);
            if ($itemKeys->unique()->count() !== $itemKeys->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Item yang sama tidak boleh dicatat dua kali dalam satu stok opname.',
                ]);
            }

            $opname = StockOpname::query()->create([
                'opname_number' => 'OPN-'.now()->format('Ymd').'-'.str_pad((string) (StockOpname::query()->count() + 1), 4, '0', STR_PAD_LEFT),
                'opname_date' => $validated['opname_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => (int) ($request->session()->get('user_id') ?? 0),
            ]);

            foreach ($validated['items'] as $item) {
                $isIngredient = $item['item_type'] === 'ingredient';
                $inventoryItem = $isIngredient
                    ? Ingredient::query()->lockForUpdate()->findOrFail((int) $item['item_id'])
                    : Product::query()->with('ingredients')->lockForUpdate()->findOrFail((int) $item['item_id']);
                if (! $isIngredient && (! $inventoryItem->track_stock || $inventoryItem->ingredients->isNotEmpty())) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok opname produk hanya berlaku untuk produk yang menyimpan stok langsung.',
                    ]);
                }

                $difference = (float) $item['actual_stock'] - (float) $inventoryItem->stock;

                $opname->items()->create([
                    'item_type' => $item['item_type'],
                    'ingredient_id' => $isIngredient ? $inventoryItem->id : null,
                    'product_id' => $isIngredient ? null : $inventoryItem->id,
                    'ingredient_name' => $inventoryItem->name,
                    'system_stock' => $inventoryItem->stock,
                    'actual_stock' => $item['actual_stock'],
                    'difference' => $difference,
                    'unit' => $inventoryItem->unit,
                    'notes' => $item['notes'] ?? null,
                ]);

                $inventoryItem->update([
                    'stock' => $item['actual_stock'],
                ]);

                if ($difference !== 0.0) {
                    if ($isIngredient) {
                        IngredientStockMovement::query()->create([
                            'ingredient_id' => $inventoryItem->id,
                            'stock_opname_id' => $opname->id,
                            'user_id' => (int) $request->session()->get('user_id'),
                            'type' => 'stock_opname',
                            'quantity' => $difference,
                            'notes' => $opname->opname_number,
                        ]);
                    } else {
                        InventoryMovement::query()->create([
                            'product_id' => $inventoryItem->id,
                            'user_id' => (int) $request->session()->get('user_id'),
                            'type' => 'stock_opname',
                            'quantity' => $difference,
                            'notes' => $opname->opname_number,
                        ]);
                    }
                }
            }
        });

        return back()->with('success', 'Stok opname berhasil disimpan.');
    }

    public function stockMovements(): View
    {
        $ingredientMovements = IngredientStockMovement::query()
            ->with('ingredient')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (IngredientStockMovement $movement) => [
                'created_at' => $movement->created_at,
                'item_name' => $movement->ingredient?->name ?? 'Bahan baku dihapus',
                'item_type' => 'Bahan baku',
                'type' => $movement->type,
                'quantity' => (float) $movement->quantity,
                'unit' => $movement->ingredient?->unit ?? '-',
                'notes' => $movement->notes,
            ]);
        $productMovements = InventoryMovement::query()
            ->with('product')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (InventoryMovement $movement) => [
                'created_at' => $movement->created_at,
                'item_name' => $movement->product?->name ?? 'Produk dihapus',
                'item_type' => 'Produk',
                'type' => $movement->type,
                'quantity' => (float) $movement->quantity,
                'unit' => $movement->product?->unit ?? '-',
                'notes' => $movement->notes,
            ]);

        return view('modules.stock-movements', [
            'pageTitle' => 'Mutasi Stok',
            'movements' => $ingredientMovements->concat($productMovements)->sortByDesc('created_at')->take(100),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->with('ingredients')->where('is_active', true)->where('track_stock', true)->orderBy('name')->get()
                ->filter(fn (Product $product) => $product->ingredients->isEmpty())
                ->values(),
        ]);
    }

    public function storeStockMovement(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', Rule::in(['ingredient', 'product'])],
            'item_id' => ['required', 'integer'],
            'direction' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:99999999999.999'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isIngredient = $validated['item_type'] === 'ingredient';
            $item = $isIngredient
                ? Ingredient::query()->lockForUpdate()->findOrFail((int) $validated['item_id'])
                : Product::query()->with('ingredients')->lockForUpdate()->findOrFail((int) $validated['item_id']);

            if (! $isIngredient && (! $item->track_stock || $item->ingredients->isNotEmpty())) {
                throw ValidationException::withMessages([
                    'item_id' => 'Stok produk resep dihitung dari bahan baku dan tidak dapat dimutasi langsung.',
                ]);
            }

            $quantity = (float) $validated['quantity'] * ($validated['direction'] === 'in' ? 1 : -1);
            $newStock = (float) $item->stock + $quantity;
            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok {$item->name} tidak mencukupi untuk pengeluaran ini.",
                ]);
            }

            $item->update(['stock' => $newStock]);
            $movementType = $validated['direction'] === 'in' ? 'stock_in' : 'stock_out';
            $movementData = [
                'user_id' => (int) $request->session()->get('user_id'),
                'type' => $movementType,
                'quantity' => $quantity,
                'notes' => $validated['notes'],
            ];

            if ($isIngredient) {
                IngredientStockMovement::query()->create($movementData + ['ingredient_id' => $item->id]);
            } else {
                InventoryMovement::query()->create($movementData + ['product_id' => $item->id]);
            }
        });

        return back()->with('success', 'Mutasi stok berhasil dicatat.');
    }

    public function reports(): View
    {
        return view('modules.reports-index', [
            'pageTitle' => 'Laporan',
        ]);
    }

    public function inventoryReport(): View
    {
        $ingredients = Ingredient::query()->orderBy('name')->get();
        $products = Product::query()
            ->with('ingredients')
            ->where('track_stock', true)
            ->orderBy('name')
            ->get();

        return view('modules.inventory-report', [
            'pageTitle' => 'Laporan Persediaan',
            'ingredients' => $ingredients,
            'products' => $products,
            'lowStockIngredients' => $ingredients
                ->filter(fn (Ingredient $ingredient) => (float) $ingredient->stock <= (float) $ingredient->minimum_stock)
                ->values(),
            'lowStockProducts' => $products
                ->filter(fn (Product $product) => $product->available_quantity <= (float) $product->minimum_stock)
                ->values(),
            'ingredientStockValue' => $ingredients->sum(
                fn (Ingredient $ingredient) => (float) $ingredient->stock * (float) $ingredient->unit_cost
            ),
        ]);
    }

    public function purchaseReport(): View
    {
        $purchases = IngredientPurchase::query()
            ->with('items')
            ->latest('purchase_date')
            ->latest()
            ->limit(100)
            ->get();

        return view('modules.purchase-report', [
            'pageTitle' => 'Laporan Pembelian',
            'purchaseCount' => IngredientPurchase::query()->count(),
            'purchaseTotal' => IngredientPurchase::query()->sum('total'),
            'purchases' => $purchases,
        ]);
    }

    public function settings(): View
    {
        return view('modules.settings', [
            'pageTitle' => 'Setting Sistem',
            'profile' => RestaurantProfile::query()->first(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        $profile = RestaurantProfile::query()->first();

        if ($profile) {
            $profile->update($validated);
        } else {
            RestaurantProfile::query()->create($validated);
        }

        return back()->with('success', 'Setting resto berhasil diperbarui.');
    }

    private function refreshProductCosts(Ingredient $ingredient): void
    {
        foreach ($ingredient->products()->with('ingredients')->get() as $product) {
            $product->update([
                'cost_price' => $product->ingredients->sum(
                    fn (Ingredient $component) => (float) $component->unit_cost * (float) $component->pivot->quantity
                ),
            ]);
        }
    }
}
