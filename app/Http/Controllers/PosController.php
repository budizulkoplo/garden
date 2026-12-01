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
            'products' => Product::query()->with(['ingredients', 'category'])->where('is_active', true)->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'sales' => PosSale::query()->with(['customer', 'cashier'])->latest('sale_date')->limit(20)->get(),
            'unit' => CompanyUnit::query()->findOrFail(session('company_unit_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_mode' => ['required', Rule::in(['walkin', 'existing', 'new'])],
            'customer_id' => ['required_if:customer_mode,existing', 'nullable', 'integer'],
            'customer_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:255'],
            'customer_phone' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:50'],
            'customer_address' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:2000'],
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
        $saleId = DB::transaction(function () use ($validated, $request, $unitId, $productQuantities, $ingredientQuantities, $customLines): int {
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
            $discount = (float) ($validated['discount'] ?? 0);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
            }
            $total = round($subtotal - $discount, 2);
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
                'total' => $total,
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
