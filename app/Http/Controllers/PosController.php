<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\PosSale;
use App\Models\PosPreOrder;
use App\Models\PosPreOrderPayment;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        return view('modules.pos', [
            'pageTitle' => 'Kasir POS',
            'products' => Product::query()->with('ingredients')->where('is_active', true)->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'sales' => PosSale::query()->with(['customer', 'cashier'])->latest('sale_date')->limit(20)->get(),
            'unit' => CompanyUnit::query()->findOrFail(session('company_unit_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $saleType = $request->input('sale_type', 'product');
        if ($saleType === 'custom') {
            return $this->storeCustomPreOrder($request);
        }

        if (! $request->has('sale_type')) {
            $request->merge(['sale_type' => 'product']);
        }

        $itemIdField = $saleType === 'ingredient' ? 'ingredient_id' : 'product_id';
        $validated = $request->validate([
            'sale_type' => ['required', 'in:product,ingredient'],
            'customer_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            "items.*.{$itemIdField}" => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,transfer,card,qris,ewallet'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $unitId = (int) session('company_unit_id');
        $saleId = DB::transaction(function () use ($validated, $request, $unitId, $saleType, $itemIdField): int {
            $unit = CompanyUnit::query()->where('is_active', true)->lockForUpdate()->findOrFail($unitId);
            $groupedItems = collect($validated['items'])
                ->groupBy(fn (array $item) => (int) $item[$itemIdField])
                ->map(fn (Collection $items) => $items->sum(fn (array $item) => (float) $item['quantity']));
            $items = $saleType === 'product'
                ? Product::query()->with('ingredients')->where('is_active', true)->whereIn('id', $groupedItems->keys())->lockForUpdate()->get()->keyBy('id')
                : Ingredient::query()->where('is_active', true)->whereIn('id', $groupedItems->keys())->lockForUpdate()->get()->keyBy('id');
            if ($items->count() !== $groupedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => $saleType === 'product'
                        ? 'Produk tidak tersedia pada unit toko yang sedang aktif.'
                        : 'Bahan baku tidak tersedia pada unit toko yang sedang aktif.',
                ]);
            }

            $ingredientUsage = [];
            $recipeIngredientIds = [];
            if ($saleType === 'product') {
                foreach ($groupedItems as $productId => $quantity) {
                    $product = $items->get((int) $productId);
                    foreach ($product->ingredients as $ingredient) {
                        $recipeIngredientIds[] = (int) $ingredient->id;
                        $ingredientUsage[$ingredient->id] = ($ingredientUsage[$ingredient->id] ?? 0)
                            + (float) $ingredient->pivot->quantity * (float) $quantity;
                    }
                }
            } else {
                foreach ($groupedItems as $ingredientId => $quantity) {
                    $recipeIngredientIds[] = (int) $ingredientId;
                    $ingredientUsage[(int) $ingredientId] = (float) $quantity;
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
            foreach ($groupedItems as $itemId => $quantity) {
                $item = $items->get((int) $itemId);
                if ($saleType === 'product') {
                    if ($item->track_stock && $item->ingredients->isEmpty() && (float) $item->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => "Stok {$item->name} tidak mencukupi.",
                        ]);
                    }
                    $unitCost = $item->ingredients->isEmpty()
                        ? (float) $item->cost_price
                        : $item->ingredients->sum(
                            fn (Ingredient $ingredient) => (float) $ingredients->get($ingredient->id)->unit_cost
                                * (float) $ingredient->pivot->quantity
                        );
                } else {
                    if ((float) $item->selling_price <= 0) {
                        throw ValidationException::withMessages([
                            'items' => "Harga jual bahan baku {$item->name} belum diatur.",
                        ]);
                    }
                    $unitCost = (float) $item->unit_cost;
                }

                $unitPrice = (float) $item->selling_price;
                $lineSubtotal = round($unitPrice * (float) $quantity, 2);
                $subtotal += $lineSubtotal;
                $lines[] = [
                    'item' => $item,
                    'quantity' => (float) $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $unitCost,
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
                $item = $line['item'];
                if ($saleType === 'product' && $item->ingredients->isNotEmpty()) {
                    $item->update(['cost_price' => $line['unit_cost']]);
                }
                $sale->items()->create([
                    'company_unit_id' => $unit->id,
                    'item_type' => $saleType,
                    'product_id' => $saleType === 'product' ? $item->id : null,
                    'ingredient_id' => $saleType === 'ingredient' ? $item->id : null,
                    'product_name' => $item->name,
                    'sku' => $saleType === 'product' ? $item->sku : $item->code,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'unit_cost' => $line['unit_cost'],
                    'subtotal' => $line['subtotal'],
                ]);

                if ($saleType === 'product' && $item->track_stock && $item->ingredients->isEmpty()) {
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
            'down_payment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment_method' => ['nullable', 'in:cash,transfer,card,qris,ewallet'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $downPayment = (float) ($validated['down_payment'] ?? 0);
        if ($downPayment > 0 && empty($validated['down_payment_method'])) {
            throw ValidationException::withMessages([
                'down_payment_method' => 'Pilih metode pembayaran untuk uang muka.',
            ]);
        }
        if ($downPayment >= (float) $validated['estimated_price']) {
            throw ValidationException::withMessages([
                'down_payment' => 'Uang muka harus lebih kecil dari estimasi harga agar pelunasan tetap dilakukan saat pengambilan.',
            ]);
        }

        $pickupAt = Carbon::parse($validated['pickup_at']);
        $orderId = DB::transaction(function () use ($validated, $request, $unitId, $pickupAt, $downPayment): int {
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
                'discount' => 0,
                'total' => $validated['estimated_price'],
                'amount_paid' => $downPayment,
                'payment_status' => $downPayment > 0 ? 'dp' : 'unpaid',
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

        return redirect()
            ->route('preorders.index', ['month' => $pickupAt->month, 'year' => $pickupAt->year])
            ->with('success', 'Order custom berhasil dibuat sebagai pre-order.');
    }

    public function receipt(PosSale $sale): View
    {
        $preOrder = PosPreOrder::query()->with('payments')->where('pos_sale_id', $sale->id)->first();

        return view('modules.pos-receipt', [
            'sale' => $sale->load(['items', 'customer', 'cashier', 'companyUnit']),
            'preOrder' => $preOrder,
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
