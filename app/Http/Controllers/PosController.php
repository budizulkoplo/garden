<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\PosSale;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        return view('modules.pos', [
            'pageTitle' => 'Kasir POS',
            'products' => Product::query()->with('ingredients')->where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'sales' => PosSale::query()->with(['customer', 'cashier'])->latest('sale_date')->limit(20)->get(),
            'unit' => CompanyUnit::query()->findOrFail(session('company_unit_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,transfer,card,qris,ewallet'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $unitId = (int) session('company_unit_id');
        $saleId = DB::transaction(function () use ($validated, $request, $unitId): int {
            $unit = CompanyUnit::query()->where('is_active', true)->lockForUpdate()->findOrFail($unitId);
            $groupedItems = collect($validated['items'])
                ->groupBy(fn (array $item) => (int) $item['product_id'])
                ->map(fn (Collection $items) => $items->sum(fn (array $item) => (float) $item['quantity']));
            $products = Product::query()
                ->where('is_active', true)
                ->whereIn('id', $groupedItems->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $groupedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Produk tidak tersedia pada unit toko yang sedang aktif.',
                ]);
            }

            $ingredientUsage = [];
            $recipeIngredientIds = [];
            foreach ($groupedItems as $productId => $quantity) {
                $product = $products->get((int) $productId);
                if ($product->ingredients->isEmpty()) {
                    continue;
                }

                foreach ($product->ingredients as $ingredient) {
                    $recipeIngredientIds[] = (int) $ingredient->id;
                    if ($product->track_stock) {
                        $ingredientUsage[$ingredient->id] = ($ingredientUsage[$ingredient->id] ?? 0)
                            + (float) $ingredient->pivot->quantity * (float) $quantity;
                    }
                }
            }

            $recipeIngredientIds = array_values(array_unique($recipeIngredientIds));
            $ingredients = $recipeIngredientIds === []
                ? collect()
                : Ingredient::query()
                    ->whereIn('id', $recipeIngredientIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
            if ($ingredients->count() !== count($recipeIngredientIds)) {
                throw ValidationException::withMessages([
                    'items' => 'Bahan baku resep tidak tersedia pada unit toko yang sedang aktif.',
                ]);
            }

            foreach ($ingredientUsage as $ingredientId => $requiredQuantity) {
                $ingredient = $ingredients->get((int) $ingredientId);
                if ((float) $ingredient->stock < $requiredQuantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok bahan baku {$ingredient->name} tidak mencukupi.",
                    ]);
                }
            }

            $customer = null;
            if (! empty($validated['customer_id'])) {
                $customer = Customer::query()->find((int) $validated['customer_id']);
                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Customer tidak tersedia pada unit toko yang sedang aktif.',
                    ]);
                }
            }

            $subtotal = 0.0;
            $lines = [];
            foreach ($groupedItems as $productId => $quantity) {
                $product = $products->get((int) $productId);

                if (
                    $product->track_stock
                    && $product->ingredients->isEmpty()
                    && (float) $product->stock < $quantity
                ) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $lineSubtotal = round((float) $product->selling_price * $quantity, 2);
                $subtotal += $lineSubtotal;
                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $discount = (float) ($validated['discount'] ?? 0);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Diskon tidak boleh melebihi subtotal.',
                ]);
            }

            $total = round($subtotal - $discount, 2);
            $amountReceived = $validated['payment_method'] === 'cash'
                ? (float) ($validated['amount_received'] ?? 0)
                : $total;

            if ($amountReceived < $total) {
                throw ValidationException::withMessages([
                    'amount_received' => 'Jumlah pembayaran kurang dari total transaksi.',
                ]);
            }

            $sequence = PosSale::query()
                ->whereDate('sale_date', now()->toDateString())
                ->count() + 1;
            $invoiceNumber = sprintf('POS-%s-%s-%04d', $unit->code, now()->format('Ymd'), $sequence);

            $sale = PosSale::query()->create([
                'company_unit_id' => $unit->id,
                'customer_id' => $customer?->id,
                'cashier_id' => (int) $request->session()->get('user_id'),
                'invoice_number' => $invoiceNumber,
                'sale_date' => now(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'amount_received' => $amountReceived,
                'change_amount' => max($amountReceived - $total, 0),
                'payment_method' => $validated['payment_method'],
                'status' => 'paid',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $quantity = (float) $line['quantity'];
                $unitCost = (float) $product->cost_price;
                if ($product->ingredients->isNotEmpty()) {
                    $unitCost = $product->ingredients->sum(
                        fn (Ingredient $ingredient) => (float) $ingredients->get($ingredient->id)->unit_cost
                            * (float) $ingredient->pivot->quantity
                    );
                    $product->update(['cost_price' => $unitCost]);
                }

                $sale->items()->create([
                    'company_unit_id' => $unit->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $product->selling_price,
                    'unit_cost' => $unitCost,
                    'subtotal' => $line['subtotal'],
                ]);

                if ($product->track_stock && $product->ingredients->isEmpty()) {
                    $product->update(['stock' => (float) $product->stock - $quantity]);
                    InventoryMovement::query()->create([
                        'company_unit_id' => $unit->id,
                        'product_id' => $product->id,
                        'pos_sale_id' => $sale->id,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'type' => 'sale',
                        'quantity' => -$quantity,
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

            return $sale->id;
        });

        return redirect()->route('pos.receipt', $saleId)->with('success', 'Transaksi berhasil disimpan.');
    }

    public function receipt(PosSale $sale): View
    {
        return view('modules.pos-receipt', [
            'sale' => $sale->load(['items', 'customer', 'cashier', 'companyUnit']),
        ]);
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
