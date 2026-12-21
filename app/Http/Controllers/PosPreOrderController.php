<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\PosPreOrder;
use App\Models\PosPreOrderAudit;
use App\Models\PosPreOrderPayment;
use App\Models\PosSale;
use App\Models\Product;
use App\Services\KirisanWhatsAppService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosPreOrderController extends Controller
{
    public function markNotificationsRead(Request $request)
    {
        $request->session()->put('preorder_notifications_seen_at', now()->toDateTimeString());

        return response()->noContent();
    }

    public function index(Request $request): View
    {
        $month = max(1, min(12, $request->integer('month', now()->month)));
        $year = max(2024, min(2100, $request->integer('year', now()->year)));
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();

        $orders = PosPreOrder::query()
            ->with(['items', 'customItems'])
            ->whereBetween('pickup_at', [$monthStart, $monthEnd])
            ->orderBy('pickup_at')
            ->get();

        $calendarMap = $orders
            ->groupBy(fn (PosPreOrder $order) => $order->pickup_at->toDateString())
            ->map(fn (Collection $dailyOrders) => $dailyOrders->map(fn (PosPreOrder $order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'pickup_time' => $order->pickup_at->format('H:i'),
                'status' => $order->status,
                'order_type' => $order->order_type,
                'title' => $order->title,
                'total' => (float) $order->total,
                'payment_status' => $order->payment_status,
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->product_name,
                    'quantity' => (float) $item->quantity,
                ])->concat($order->customItems->map(fn ($item) => [
                        'name' => $item->name,
                        'quantity' => (float) $item->quantity,
                    ]))->values(),
            ])->values())
            ->toArray();

        $pickupOrders = PosPreOrder::query()
            ->with(['items', 'customItems'])
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where('pickup_at', '<=', now()->addDays(3)->endOfDay())
            ->orderBy('pickup_at')
            ->limit(30)
            ->get();

        return view('preorders.calendar', [
            'pageTitle' => 'Kalender Pre-order',
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'monthName' => $monthStart->locale('id')->translatedFormat('F Y'),
            'calendarMap' => $calendarMap,
            'monthOrders' => $orders,
            'pickupOrders' => $pickupOrders,
            'overdueCount' => PosPreOrder::query()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where('pickup_at', '<', now())
                ->count(),
            'todayPickupCount' => PosPreOrder::query()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->whereDate('pickup_at', today())
                ->count(),
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->with(['ingredients', 'category'])->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $validated = $request->validate([
            'pickup_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        $pickupAt = Carbon::parse($validated['pickup_date'] ?? today()->toDateString())->setTime(12, 0);
        if ($pickupAt->lessThanOrEqualTo(now())) {
            $pickupAt = now()->addHour()->startOfMinute();
        }

        return view('preorders.create', [
            'pageTitle' => 'Buat Pre-order',
            'pickupAt' => $pickupAt->format('Y-m-d\TH:i'),
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->with(['ingredients', 'category'])->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->input('order_type') === 'custom') {
            return $this->storeCustomPreOrder($request);
        }

        $unitId = (int) $request->session()->get('company_unit_id');
        $validated = $request->validate([
            'order_type' => ['sometimes', Rule::in(['product'])],
            'customer_mode' => ['required', Rule::in(['existing', 'new'])],
            'pickup_at' => ['required', 'date', 'after_or_equal:now'],
            'customer_id' => [
                'required_if:customer_mode,existing',
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_unit_id', $unitId)->where('is_active', true),
            ],
            'customer_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:255'],
            'customer_phone' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:50'],
            'customer_address' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:2000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment_method' => ['nullable', 'in:cash,transfer,card,qris,ewallet'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            'custom_items' => ['sometimes', 'required', 'array', 'min:1'],
            'custom_items.*.name' => ['required_with:custom_items', 'string', 'max:255'],
            'custom_items.*.description' => ['required_with:custom_items', 'string', 'max:5000'],
            'custom_items.*.specifications' => ['required_with:custom_items', 'string', 'max:5000'],
            'custom_items.*.quantity' => ['required_with:custom_items', 'numeric', 'decimal:0,3', 'gt:0'],
            'custom_items.*.unit_price' => ['required_with:custom_items', 'numeric', 'gt:0', 'max:999999999999.99'],
        ]);
        $customItems = isset($validated['custom_items']) ? $this->validatedCustomItems($validated) : [];

        $downPayment = (float) ($validated['down_payment'] ?? 0);
        if ($downPayment > 0 && empty($validated['down_payment_method'])) {
            throw ValidationException::withMessages([
                'down_payment_method' => 'Pilih metode pembayaran untuk uang muka.',
            ]);
        }

        $pickupAt = Carbon::parse($validated['pickup_at']);
        $orderId = DB::transaction(function () use ($validated, $customItems, $request, $unitId, $pickupAt, $downPayment): int {
            $unit = CompanyUnit::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($unitId);
            $groupedItems = collect($validated['items'])
                ->groupBy(fn (array $item) => (int) $item['product_id'])
                ->map(fn (SupportCollection $items) => $items->sum(fn (array $item) => (float) $item['quantity']));
            $products = Product::query()
                ->with('ingredients')
                ->where('is_active', true)
                ->whereIn('id', $groupedItems->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $groupedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Ada produk yang tidak tersedia pada unit toko ini.',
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
                    'items' => 'Bahan baku resep tidak tersedia pada unit toko ini.',
                ]);
            }
            foreach ($ingredientUsage as $ingredientId => $requiredQuantity) {
                $ingredient = $ingredients->get((int) $ingredientId);
                if ((float) $ingredient->stock < $requiredQuantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok bahan baku {$ingredient->name} tidak cukup untuk dicadangkan.",
                    ]);
                }
            }

            $customer = null;
            if ($validated['customer_mode'] === 'existing') {
                $customer = Customer::query()->where('is_active', true)->find((int) $validated['customer_id']);
                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Customer tidak tersedia pada unit toko ini.',
                    ]);
                }
            } else {
                $customer = Customer::query()->create([
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'] ?? null,
                    'address' => $validated['customer_address'],
                    'is_active' => true,
                ]);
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
                        'items' => "Stok {$product->name} tidak cukup untuk dicadangkan.",
                    ]);
                }

                $lineSubtotal = round((float) $product->selling_price * $quantity, 2);
                $unitCost = $product->ingredients->isEmpty()
                    ? (float) $product->cost_price
                    : $product->ingredients->sum(
                        fn (Ingredient $ingredient) => (float) $ingredients->get($ingredient->id)->unit_cost
                            * (float) $ingredient->pivot->quantity
                    );
                $subtotal += $lineSubtotal;
                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                    'unit_cost' => $unitCost,
                ];
            }
            $subtotal += array_sum(array_column($customItems, 'subtotal'));

            $discountType = $validated['discount_type'] ?? 'amount';
            $discountValue = (float) ($validated['discount'] ?? 0);
            if ($discountType === 'percent' && $discountValue > 100) {
                throw ValidationException::withMessages(['discount' => 'Diskon persen tidak boleh lebih dari 100%.']);
            }
            $discount = $discountType === 'percent'
                ? round($subtotal * $discountValue / 100, 2)
                : $discountValue;
            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Diskon tidak boleh melebihi subtotal.',
                ]);
            }

            $total = round($subtotal - $discount, 2);
            $materialTalangan = (float) ($validated['material_talangan'] ?? 0);
            if ($materialTalangan > $total) {
                throw ValidationException::withMessages([
                    'material_talangan' => 'Material talangan tidak boleh melebihi total pre-order.',
                ]);
            }
            if ($downPayment > $total) {
                throw ValidationException::withMessages([
                    'down_payment' => 'DP tidak boleh melebihi total pre-order.',
                ]);
            }

            $sequence = PosPreOrder::query()
                ->whereDate('pickup_at', $pickupAt->toDateString())
                ->count() + 1;
            $orderNumber = sprintf('PRE-%s-%s-%04d', $unit->code, $pickupAt->format('Ymd'), $sequence);
            $order = PosPreOrder::query()->create([
                'company_unit_id' => $unit->id,
                'customer_id' => $customer?->id,
                'order_number' => $orderNumber,
                'order_type' => 'product',
                'title' => $customItems !== [] ? $this->customOrderTitle($customItems) : null,
                'description' => $customItems[0]['description'] ?? null,
                'specifications' => $customItems[0]['specifications'] ?? null,
                'pickup_at' => $pickupAt,
                'customer_name' => $customer?->name ?? $validated['customer_name'],
                'customer_phone' => $customer?->phone ?? ($validated['customer_phone'] ?? null),
                'status' => 'reserved',
                'subtotal' => $subtotal,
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
                    'notes' => 'Uang muka pre-order produk',
                ]);
            }

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $quantity = (float) $line['quantity'];
                $stockReserved = $product->track_stock;
                if ($product->ingredients->isNotEmpty()) {
                    $product->update(['cost_price' => $line['unit_cost']]);
                }
                $order->items()->create([
                    'company_unit_id' => $unit->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price' => $product->selling_price,
                    'unit_cost' => $line['unit_cost'],
                    'subtotal' => $line['subtotal'],
                    'stock_reserved' => $stockReserved,
                ]);

                if ($stockReserved && $product->ingredients->isEmpty()) {
                    $product->update(['stock' => (float) $product->stock - $quantity]);
                    InventoryMovement::query()->create([
                        'company_unit_id' => $unit->id,
                        'product_id' => $product->id,
                        'pos_preorder_id' => $order->id,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'type' => 'preorder_reserve',
                        'quantity' => -$quantity,
                        'notes' => $order->order_number,
                    ]);
                }
            }
            foreach ($customItems as $item) {
                $order->customItems()->create(array_merge(['company_unit_id' => $unit->id], $item));
            }

            foreach ($ingredientUsage as $ingredientId => $reservedQuantity) {
                $ingredient = $ingredients->get((int) $ingredientId);
                $ingredient->update(['stock' => (float) $ingredient->stock - $reservedQuantity]);
                IngredientStockMovement::query()->create([
                    'ingredient_id' => $ingredient->id,
                    'pos_preorder_id' => $order->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'type' => 'preorder_reserve',
                    'quantity' => -$reservedQuantity,
                    'notes' => $order->order_number,
                ]);
            }

            return $order->id;
        });

        $order = PosPreOrder::query()->with(['items', 'customItems', 'companyUnit'])->findOrFail($orderId);
        $this->storeReferencePhoto($request, $order);
        if (app(KirisanWhatsAppService::class)->sendPreOrderCreated($order) === false) {
            return redirect()
                ->route('preorders.receipt', $order)
                ->with('error', 'Pre-order tersimpan, tetapi notifikasi WhatsApp gagal dikirim. Silakan periksa log aplikasi.');
        }

        return redirect()
            ->route('preorders.receipt', $order)
            ->with('success', 'Pre-order berhasil dibuat dan stok telah dicadangkan.');
    }

    private function storeCustomPreOrder(Request $request): RedirectResponse
    {
        $unitId = (int) $request->session()->get('company_unit_id');
        $rules = [
            'order_type' => ['required', Rule::in(['custom'])],
            'customer_mode' => ['required', Rule::in(['existing', 'new'])],
            'pickup_at' => ['required', 'date', 'after_or_equal:now'],
            'customer_id' => ['required_if:customer_mode,existing', 'nullable', 'integer', Rule::exists('customers', 'id')->where('company_unit_id', $unitId)->where('is_active', true)],
            'customer_name' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:255'],
            'customer_phone' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:50'],
            'customer_address' => ['required_if:customer_mode,new', 'nullable', 'string', 'max:2000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', Rule::in(['amount', 'percent'])],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'down_payment_method' => ['nullable', Rule::in(['cash', 'transfer', 'card', 'qris', 'ewallet'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        if ($request->exists('custom_items')) {
            $rules += [
                'custom_items' => ['required', 'array', 'min:1'],
                'custom_items.*.name' => ['required', 'string', 'max:255'],
                'custom_items.*.description' => ['required', 'string', 'max:5000'],
                'custom_items.*.specifications' => ['required', 'string', 'max:5000'],
                'custom_items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
                'custom_items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            ];
        } else {
            $rules += [
                'custom_title' => ['required', 'string', 'max:255'],
                'custom_description' => ['required', 'string', 'max:5000'],
                'custom_specifications' => ['required', 'string', 'max:5000'],
                'estimated_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            ];
        }
        $validated = $request->validate($rules);

        $customItems = $this->validatedCustomItems($validated);
        $subtotal = array_sum(array_column($customItems, 'subtotal'));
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
        if ($downPayment > $total) {
            throw ValidationException::withMessages(['down_payment' => 'DP tidak boleh melebihi total pre-order.']);
        }
        if ($downPayment > 0 && empty($validated['down_payment_method'])) {
            throw ValidationException::withMessages(['down_payment_method' => 'Pilih metode pembayaran DP.']);
        }

        $pickupAt = Carbon::parse($validated['pickup_at']);
        $orderId = null;
        DB::transaction(function () use ($validated, $customItems, $request, $unitId, $pickupAt, $subtotal, $discount, $discountType, $discountValue, $total, $materialTalangan, $downPayment, &$orderId): void {
            $unit = CompanyUnit::query()->where('is_active', true)->lockForUpdate()->findOrFail($unitId);
            $customer = $validated['customer_mode'] === 'existing'
                ? Customer::query()->where('is_active', true)->findOrFail((int) $validated['customer_id'])
                : Customer::query()->create([
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'] ?? null,
                    'address' => $validated['customer_address'],
                    'is_active' => true,
                ]);
            $sequence = PosPreOrder::query()->whereDate('pickup_at', $pickupAt->toDateString())->count() + 1;
                $firstItem = $customItems[0];
            $order = PosPreOrder::query()->create([
                'company_unit_id' => $unit->id,
                'customer_id' => $customer->id,
                'order_number' => sprintf('PRE-%s-%s-%04d', $unit->code, $pickupAt->format('Ymd'), $sequence),
                'order_type' => 'custom',
                'title' => $this->customOrderTitle($customItems),
                'description' => $firstItem['description'],
                'specifications' => $firstItem['specifications'],
                'pickup_at' => $pickupAt,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone ?? ($validated['customer_phone'] ?? null),
                'status' => 'reserved',
                'subtotal' => $subtotal,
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
            $orderId = (int) $order->id;

            foreach ($customItems as $item) {
                $order->customItems()->create(array_merge(['company_unit_id' => $unit->id], $item));
            }

            if ($downPayment > 0) {
                PosPreOrderPayment::query()->create([
                    'company_unit_id' => $unit->id,
                    'pos_preorder_id' => $order->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'payment_type' => 'dp',
                    'payment_method' => $validated['down_payment_method'],
                    'amount' => $downPayment,
                    'paid_at' => now(),
                    'notes' => 'Uang muka pre-order custom',
                ]);
            }
        });

        $order = PosPreOrder::query()->with(['items', 'customItems', 'companyUnit'])->findOrFail($orderId);
        $this->storeReferencePhoto($request, $order);
        if (app(KirisanWhatsAppService::class)->sendPreOrderCreated($order) === false) {
            return redirect()
                ->route('preorders.receipt', $order)
                ->with('error', 'Pre-order custom tersimpan, tetapi notifikasi WhatsApp gagal dikirim. Silakan periksa log aplikasi.');
        }

        return redirect()
            ->route('preorders.receipt', $order)
            ->with('success', 'Pre-order custom berhasil dibuat.');
    }

    private function validatedCustomItems(array $validated): array
    {
        if (isset($validated['custom_items'])) {
            return array_map(static function (array $item): array {
                $quantity = (float) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];

                return [
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'specifications' => $item['specifications'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => round($quantity * $unitPrice, 2),
                ];
            }, $validated['custom_items']);
        }

        $unitPrice = (float) $validated['estimated_price'];

        return [[
            'name' => $validated['custom_title'] ?? $validated['title'],
            'description' => $validated['custom_description'] ?? $validated['description'],
            'specifications' => $validated['custom_specifications'] ?? $validated['specifications'],
            'quantity' => 1,
            'unit_price' => $unitPrice,
            'subtotal' => round($unitPrice, 2),
        ]];
    }

    private function customOrderTitle(array $items): string
    {
        if (count($items) === 1) {
            return $items[0]['name'];
        }

        return Str::limit($items[0]['name'] . ' +' . (count($items) - 1) . ' item lainnya', 255, '...');
    }

    public function edit(PosPreOrder $preOrder): View
    {
        if (! in_array($preOrder->status, ['reserved', 'confirmed', 'ready'], true)) {
            throw ValidationException::withMessages(['preOrder' => 'Pre-order yang selesai atau dibatalkan tidak dapat diedit.']);
        }

        $existingProductIds = $preOrder->items()->pluck('product_id');

        return view('preorders.edit', [
            'pageTitle' => 'Edit Pre-order',
            'order' => $preOrder->load(['items', 'customItems', 'customer', 'audits.user']),
            'products' => Product::query()
                ->with(['ingredients', 'category'])
                ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $existingProductIds))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function receipt(PosPreOrder $preOrder): View
    {
        $preOrder->load([
            'companyUnit',
            'items',
            'customItems',
            'payments' => fn ($query) => $query->orderBy('paid_at')->orderBy('id'),
            'sale',
        ]);

        return view('preorders.receipt', [
            'order' => $preOrder,
        ]);
    }

    public function update(Request $request, PosPreOrder $preOrder): RedirectResponse
    {
        if (! in_array($preOrder->status, ['reserved', 'confirmed', 'ready'], true)) {
            throw ValidationException::withMessages(['preOrder' => 'Pre-order yang selesai atau dibatalkan tidak dapat diedit.']);
        }

        $rules = [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'pickup_at' => ['required', 'date'],
            'discount_type' => ['required', Rule::in(['amount', 'percent'])],
            'discount' => ['required', 'numeric', 'min:0'],
            'material_talangan' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        if ($request->exists('items')) {
            $rules += [
                'items' => ['required', 'array', 'min:1'],
                'items.*.product_id' => ['required', 'integer'],
                'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
            ];
        }
        if ($request->exists('custom_items')) {
            $rules += [
                'custom_items' => ['required', 'array', 'min:1'],
                'custom_items.*.name' => ['required', 'string', 'max:255'],
                'custom_items.*.description' => ['required', 'string', 'max:5000'],
                'custom_items.*.specifications' => ['required', 'string', 'max:5000'],
                'custom_items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0'],
                'custom_items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            ];
        } elseif (
            ! $request->exists('items')
            && ! $request->boolean('replace_custom_items')
            && $preOrder->order_type === 'custom'
        ) {
            $rules += [
                'title' => ['required', 'string', 'max:255'],
                'description' => ['required', 'string', 'max:5000'],
                'specifications' => ['required', 'string', 'max:5000'],
                'estimated_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            ];
        }
        $validated = $request->validate($rules);
        $replaceItems = $request->boolean('replace_items')
            || $request->exists('items')
            || ($preOrder->order_type === 'product' && ! $request->exists('custom_items'));
        $replaceCustomItems = $request->boolean('replace_custom_items')
            || $request->exists('custom_items')
            || ($preOrder->order_type === 'custom' && ! $request->exists('items'));
        $customItems = $replaceCustomItems
            ? (isset($validated['custom_items']) || isset($validated['estimated_price']) ? $this->validatedCustomItems($validated) : [])
            : [];

        $changes = [];
        $auditId = null;
        DB::transaction(function () use ($validated, $customItems, $replaceItems, $replaceCustomItems, $request, $preOrder, &$changes, &$auditId): void {
            $order = PosPreOrder::query()->with(['items', 'customItems', 'customer'])->lockForUpdate()->findOrFail($preOrder->id);
            if (! in_array($order->status, ['reserved', 'confirmed', 'ready'], true)) {
                throw ValidationException::withMessages(['preOrder' => 'Status pre-order sudah berubah dan tidak bisa diedit.']);
            }
            $beforeItems = $order->items->map(fn ($item) => sprintf('%s × %s @ Rp %s', $item->product_name, number_format((float) $item->quantity, 3, ',', '.'), number_format((float) $item->unit_price, 0, ',', '.')))
                ->concat($order->customItems->map(fn ($item) => sprintf('%s × %s @ Rp %s', $item->name, number_format((float) $item->quantity, 3, ',', '.'), number_format((float) $item->unit_price, 0, ',', '.'))))
                ->values()
                ->all();
            if ($beforeItems === [] && $order->order_type === 'custom') {
                $beforeItems[] = sprintf('%s — Rp %s', $order->title, number_format((float) $order->subtotal, 0, ',', '.'));
            }
            $before = [
                'customer_name' => (string) $order->customer_name,
                'customer_phone' => (string) ($order->customer_phone ?? ''),
                'pickup_at' => $order->pickup_at->format('d/m/Y H:i'),
                'subtotal' => (float) $order->subtotal,
                'total' => (float) $order->total,
                'discount' => (float) $order->discount,
                'discount_type' => $order->discount_type ?? 'amount',
                'discount_value' => $order->discount_value !== null ? (float) $order->discount_value : (float) $order->discount,
                'material_talangan' => (float) $order->material_talangan,
                'notes' => (string) ($order->notes ?: '(kosong)'),
                'title' => (string) ($order->title ?? ''),
                'description' => (string) ($order->description ?? ''),
                'specifications' => (string) ($order->specifications ?? ''),
            ];

            $productItems = $replaceItems
                ? ($validated['items'] ?? [])
                : $order->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                ])->all();
            $effectiveCustomItems = $replaceCustomItems
                ? $customItems
                : $order->customItems->map(fn ($item) => [
                    'name' => $item->name,
                    'description' => $item->description,
                    'specifications' => $item->specifications,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                ])->all();
            if ($productItems === [] && $effectiveCustomItems === []) {
                throw ValidationException::withMessages([
                    'items' => 'Tambahkan minimal satu produk atau pesanan khusus.',
                ]);
            }

            $lines = [];
            $desiredProductUsage = [];
            $desiredIngredientUsage = [];
            $products = collect();
            $ingredients = collect();
            $oldProductMoves = InventoryMovement::query()->where('pos_preorder_id', $order->id)->lockForUpdate()->get();
            $oldIngredientMoves = IngredientStockMovement::query()->where('pos_preorder_id', $order->id)->lockForUpdate()->get();
            $oldProductNet = $oldProductMoves->groupBy('product_id')->map(fn (Collection $moves) => $moves->sum(fn ($move) => (float) $move->quantity));
            $oldIngredientNet = $oldIngredientMoves->groupBy('ingredient_id')->map(fn (Collection $moves) => $moves->sum(fn ($move) => (float) $move->quantity));

            $grouped = collect($productItems)->groupBy(fn (array $item) => (int) $item['product_id'])
                ->map(fn (SupportCollection $items) => $items->sum(fn (array $item) => (float) $item['quantity']));
            $productIds = $grouped->keys()->merge($oldProductNet->keys())->map(fn ($id) => (int) $id)->unique()->values();
            $products = $productIds->isEmpty() ? collect() : Product::query()->with('ingredients')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== $productIds->count()) {
                throw ValidationException::withMessages(['items' => 'Produk pada pre-order tidak tersedia lagi.']);
            }
            $ingredientIds = $products->flatMap(fn (Product $product) => $product->ingredients->pluck('id'))->merge($oldIngredientNet->keys())->map(fn ($id) => (int) $id)->unique()->values();
            $ingredients = $ingredientIds->isEmpty() ? collect() : Ingredient::query()->whereIn('id', $ingredientIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($ingredients->count() !== $ingredientIds->count()) {
                throw ValidationException::withMessages(['items' => 'Bahan resep pada pre-order tidak tersedia lagi.']);
            }
            $subtotal = 0.0;
            foreach ($grouped as $productId => $quantity) {
                $product = $products->get((int) $productId);
                $unitCost = $product->ingredients->isEmpty() ? (float) $product->cost_price : $product->ingredients->sum(fn (Ingredient $ingredient) => (float) $ingredients->get($ingredient->id)->unit_cost * (float) $ingredient->pivot->quantity);
                $lineSubtotal = round((float) $product->selling_price * (float) $quantity, 2);
                $subtotal += $lineSubtotal;
                $lines[] = ['product' => $product, 'quantity' => (float) $quantity, 'unit_cost' => $unitCost, 'subtotal' => $lineSubtotal];
                if ($product->track_stock) {
                    if ($product->ingredients->isEmpty()) $desiredProductUsage[(int) $productId] = (float) $quantity;
                    foreach ($product->ingredients as $ingredient) $desiredIngredientUsage[$ingredient->id] = ($desiredIngredientUsage[$ingredient->id] ?? 0) + (float) $ingredient->pivot->quantity * (float) $quantity;
                }
            }
            $subtotal += array_sum(array_column($effectiveCustomItems, 'subtotal'));
            foreach ($desiredProductUsage as $id => $quantity) {
                if ($quantity > (float) $products->get($id)->stock - (float) ($oldProductNet[$id] ?? 0)) throw ValidationException::withMessages(['items' => "Stok {$products->get($id)->name} tidak cukup untuk perubahan ini."]);
            }
            foreach ($desiredIngredientUsage as $id => $quantity) {
                if ($quantity > (float) $ingredients->get($id)->stock - (float) ($oldIngredientNet[$id] ?? 0)) throw ValidationException::withMessages(['items' => "Stok bahan baku {$ingredients->get($id)->name} tidak cukup untuk perubahan ini."]);
            }

            $discountType = $validated['discount_type'];
            $discountValue = (float) $validated['discount'];
            if ($discountType === 'percent' && $discountValue > 100) throw ValidationException::withMessages(['discount' => 'Diskon persen tidak boleh lebih dari 100%.']);
            $discount = $discountType === 'percent' ? round($subtotal * $discountValue / 100, 2) : $discountValue;
            if ($discount >= $subtotal) throw ValidationException::withMessages(['discount' => 'Diskon harus lebih kecil dari subtotal.']);
            $total = round($subtotal - $discount, 2);
            $materialTalangan = (float) ($validated['material_talangan'] ?? 0);
            if ($materialTalangan > $total) throw ValidationException::withMessages(['material_talangan' => 'Material talangan tidak boleh melebihi total pre-order.']);
            if ($total < (float) $order->amount_paid) throw ValidationException::withMessages(['discount' => 'Total baru tidak boleh kurang dari jumlah yang sudah dibayarkan.']);

            foreach (array_unique(array_merge(array_keys($oldProductNet->all()), array_keys($desiredProductUsage))) as $id) {
                $oldNet = (float) ($oldProductNet[$id] ?? 0);
                $delta = -(float) ($desiredProductUsage[$id] ?? 0) - $oldNet;
                if (abs($delta) > 0.0001) {
                    $product = $products->get((int) $id);
                    $product->update(['stock' => (float) $product->stock + $delta]);
                    InventoryMovement::query()->create(['company_unit_id' => $order->company_unit_id, 'product_id' => (int) $id, 'pos_preorder_id' => $order->id, 'user_id' => (int) $request->session()->get('user_id'), 'type' => 'preorder_edit', 'quantity' => $delta, 'notes' => $order->order_number . ' · koreksi edit pre-order']);
                }
            }
            foreach (array_unique(array_merge(array_keys($oldIngredientNet->all()), array_keys($desiredIngredientUsage))) as $id) {
                $delta = -(float) ($desiredIngredientUsage[$id] ?? 0) - (float) ($oldIngredientNet[$id] ?? 0);
                if (abs($delta) > 0.0001) {
                    $ingredient = $ingredients->get((int) $id);
                    $ingredient->update(['stock' => (float) $ingredient->stock + $delta]);
                    IngredientStockMovement::query()->create(['company_unit_id' => $order->company_unit_id, 'ingredient_id' => (int) $id, 'pos_preorder_id' => $order->id, 'user_id' => (int) $request->session()->get('user_id'), 'type' => 'preorder_edit', 'quantity' => $delta, 'notes' => $order->order_number . ' · koreksi edit pre-order']);
                }
            }

            if ($replaceItems) {
                $order->items()->delete();
                foreach ($lines as $line) {
                    $product = $line['product'];
                    $quantity = $line['quantity'];
                    if ($product->ingredients->isNotEmpty()) $product->update(['cost_price' => $line['unit_cost']]);
                    $order->items()->create(['company_unit_id' => $order->company_unit_id, 'product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku, 'quantity' => $quantity, 'unit_price' => $product->selling_price, 'unit_cost' => $line['unit_cost'], 'subtotal' => $line['subtotal'], 'stock_reserved' => $product->track_stock]);
                }
            }
            if ($replaceCustomItems) {
                $order->customItems()->delete();
                foreach ($effectiveCustomItems as $item) {
                    $order->customItems()->create(array_merge(['company_unit_id' => $order->company_unit_id], $item));
                }
            }
            $customSummary = $effectiveCustomItems[0] ?? null;
            $orderType = $lines !== [] ? 'product' : 'custom';
            $customerId = $order->customer_id;
            if ($order->customer && ($validated['customer_name'] !== $order->customer->name || ($validated['customer_phone'] ?? null) !== $order->customer->phone)) {
                $customerId = null;
            }
            $amountPaid = (float) $order->amount_paid;
            $order->update([
                'customer_id' => $customerId,
                'customer_name' => $validated['customer_name'], 'customer_phone' => $validated['customer_phone'] ?? null,
                'pickup_at' => Carbon::parse($validated['pickup_at']), 'subtotal' => $subtotal, 'discount' => $discount,
                'discount_type' => $discountType, 'discount_value' => $discountValue, 'total' => $total,
                'material_talangan' => $materialTalangan,
                'payment_status' => $amountPaid >= $total && $total > 0 ? 'paid' : ($amountPaid > 0 ? 'dp' : 'unpaid'), 'notes' => $validated['notes'] ?? null,
                'order_type' => $orderType,
                'title' => $customSummary ? $this->customOrderTitle($effectiveCustomItems) : null,
                'description' => $customSummary['description'] ?? null,
                'specifications' => $customSummary['specifications'] ?? null,
            ]);
            $newItems = array_merge(
                array_map(fn ($line) => sprintf('%s × %s @ Rp %s', $line['product']->name, number_format((float) $line['quantity'], 3, ',', '.'), number_format((float) $line['product']->selling_price, 0, ',', '.')), $lines),
                array_map(fn ($item) => sprintf('%s × %s @ Rp %s', $item['name'], number_format((float) $item['quantity'], 3, ',', '.'), number_format((float) $item['unit_price'], 0, ',', '.')), $effectiveCustomItems)
            );
            $money = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
            $change = static function (array &$changes, string $key, string $label, string $before, string $after): void {
                if ($before !== $after) $changes[$key] = ['label' => $label, 'from' => $before, 'to' => $after];
            };
            $change($changes, 'items', 'Rincian item', implode("\n", $beforeItems) ?: '(kosong)', implode("\n", $newItems) ?: '(kosong)');
            $change($changes, 'customer', 'Customer', $before['customer_name'], (string) $validated['customer_name']);
            $change($changes, 'phone', 'Telepon', $before['customer_phone'], (string) ($validated['customer_phone'] ?? ''));
            $change($changes, 'pickup_at', 'Jadwal pengambilan', $before['pickup_at'], Carbon::parse($validated['pickup_at'])->format('d/m/Y H:i'));
            $change($changes, 'subtotal', 'Subtotal', $money($before['subtotal']), $money($subtotal));
            $change($changes, 'total', 'Total', $money($before['total']), $money($total));
            $change($changes, 'material_talangan', 'Material talangan', $money($before['material_talangan']), $money($materialTalangan));
            $discountLabel = fn ($type, $value, $amount) => $type === 'percent' ? rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') . '% (' . $money($amount) . ')' : $money($amount);
            $change($changes, 'discount', 'Diskon', $discountLabel($before['discount_type'], $before['discount_value'], $before['discount']), $discountLabel($discountType, $discountValue, $discount));
            $change($changes, 'notes', 'Catatan', $before['notes'], (string) (($validated['notes'] ?? '') ?: '(kosong)'));
            if ($before['title'] !== '' || $customSummary !== null) {
                $change($changes, 'title', 'Nama pesanan', $before['title'], $customSummary ? $this->customOrderTitle($effectiveCustomItems) : '');
                $change($changes, 'description', 'Deskripsi', $before['description'], (string) ($customSummary['description'] ?? ''));
                $change($changes, 'specifications', 'Spesifikasi', $before['specifications'], (string) ($customSummary['specifications'] ?? ''));
            }
            if ($changes !== []) {
                $audit = PosPreOrderAudit::query()->create(['company_unit_id' => $order->company_unit_id, 'pos_preorder_id' => $order->id, 'user_id' => (int) $request->session()->get('user_id'), 'changes' => $changes]);
                $auditId = (int) $audit->id;
            }
        });

        $this->storeReferencePhoto($request, $preOrder);
        $pickupAt = Carbon::parse($validated['pickup_at']);
        if ($changes !== [] && $auditId !== null) {
            $updatedOrder = PosPreOrder::query()->with(['items', 'customItems', 'companyUnit'])->findOrFail($preOrder->id);
            if (app(KirisanWhatsAppService::class)->sendPreOrderUpdated($updatedOrder, $changes, $auditId) === false) {
                return redirect()
                    ->route('preorders.receipt', $updatedOrder)
                    ->with('error', 'Pre-order tersimpan, tetapi notifikasi perubahan WhatsApp gagal dikirim. Silakan periksa log aplikasi.');
            }
        }

        return redirect()
            ->route('preorders.receipt', $preOrder)
            ->with('success', "Pre-order {$preOrder->order_number} berhasil diperbarui. Nota terbaru siap dicetak ulang.");
    }

    private function storeReferencePhoto(Request $request, PosPreOrder $order): void
    {
        if (! $request->hasFile('reference_photo')) {
            return;
        }

        $path = $request->file('reference_photo')->store('preorders', 'public');
        if (! $path) {
            throw new \RuntimeException('Foto contoh produk gagal disimpan.');
        }

        $previousPath = $order->reference_photo_path;
        $order->update(['reference_photo_path' => $path]);

        if ($previousPath && $previousPath !== $path && ! Storage::disk('public')->delete($previousPath)) {
            Log::warning('Foto pre-order lama gagal dihapus setelah penggantian.', [
                'preorder_id' => $order->id,
                'path' => $previousPath,
            ]);
        }
    }

    public function updateStatus(Request $request, PosPreOrder $preOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'ready', 'completed', 'cancelled'])],
            'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'min:3', 'max:1000'],
            'payment_method' => ['required_if:status,completed', 'nullable', 'in:cash,transfer,card,qris,ewallet'],
            'amount_received' => ['required_if:status,completed', 'nullable', 'numeric', 'min:0'],
            'return_to' => ['nullable', Rule::in(['pos'])],
        ]);

        $completedSaleId = null;
        $previousStatus = null;
        DB::transaction(function () use ($validated, $request, $preOrder, &$completedSaleId, &$previousStatus): void {
            $order = PosPreOrder::query()
                ->with(['items', 'customItems'])
                ->lockForUpdate()
                ->findOrFail($preOrder->id);
            $previousStatus = $order->status;
            $transitions = [
                'reserved' => ['confirmed', 'ready', 'cancelled'],
                'confirmed' => ['ready', 'cancelled'],
                'ready' => ['completed', 'cancelled'],
            ];

            if (! in_array($validated['status'], $transitions[$order->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status pre-order tidak valid.',
                ]);
            }

            if ($validated['status'] === 'cancelled') {
                $productReservations = InventoryMovement::query()
                    ->where('pos_preorder_id', $order->id)
                    ->whereIn('type', ['preorder_reserve', 'preorder_release', 'preorder_edit'])
                    ->get()->groupBy('product_id');
                foreach ($productReservations as $productId => $movements) {
                    $netQuantity = $movements->sum(fn ($movement) => (float) $movement->quantity);
                    if ($netQuantity >= -0.0001) continue;
                    $product = Product::query()->lockForUpdate()->findOrFail((int) $productId);
                    $quantity = abs($netQuantity);
                    $product->update(['stock' => (float) $product->stock + $quantity]);
                    InventoryMovement::query()->create([
                        'company_unit_id' => $order->company_unit_id,
                        'product_id' => $product->id,
                        'pos_preorder_id' => $order->id,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'type' => 'preorder_release',
                        'quantity' => $quantity,
                        'notes' => $order->order_number,
                    ]);
                }

                $ingredientReservations = IngredientStockMovement::query()
                    ->where('pos_preorder_id', $order->id)
                    ->whereIn('type', ['preorder_reserve', 'preorder_release', 'preorder_edit'])
                    ->get()->groupBy('ingredient_id');
                foreach ($ingredientReservations as $ingredientId => $movements) {
                    $netQuantity = $movements->sum(fn ($movement) => (float) $movement->quantity);
                    if ($netQuantity >= -0.0001) continue;
                    $ingredient = Ingredient::query()->lockForUpdate()->findOrFail((int) $ingredientId);
                    $quantity = abs($netQuantity);
                    $ingredient->update(['stock' => (float) $ingredient->stock + $quantity]);
                    IngredientStockMovement::query()->create([
                        'company_unit_id' => $order->company_unit_id,
                        'ingredient_id' => $ingredient->id,
                        'pos_preorder_id' => $order->id,
                        'user_id' => (int) $request->session()->get('user_id'),
                        'type' => 'preorder_release',
                        'quantity' => $quantity,
                        'notes' => $order->order_number,
                    ]);
                }

                $order->items->each(fn ($item) => $item->update(['stock_reserved' => false]));
                $reason = trim($validated['cancellation_reason']);
                $order->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
                PosPreOrderAudit::query()->create([
                    'company_unit_id' => $order->company_unit_id,
                    'pos_preorder_id' => $order->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'changes' => [
                        'status' => ['from' => $previousStatus, 'to' => 'cancelled'],
                        'cancellation_reason' => $reason,
                    ],
                ]);
                return;
            }

            if ($validated['status'] === 'completed') {
                $amountReceived = (float) $validated['amount_received'];
                $balanceDue = $order->balance_due;
                if ($amountReceived < $balanceDue) {
                    throw ValidationException::withMessages([
                        'amount_received' => 'Pembayaran kurang dari sisa tagihan pre-order.',
                    ]);
                }

                $unit = CompanyUnit::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail((int) $request->session()->get('company_unit_id'));
                $sequence = PosSale::query()
                    ->whereDate('sale_date', today())
                    ->count() + 1;
                $sale = PosSale::query()->create([
                    'company_unit_id' => $unit->id,
                    'customer_id' => $order->customer_id,
                    'cashier_id' => (int) $request->session()->get('user_id'),
                    'invoice_number' => sprintf('POS-%s-%s-%04d', $unit->code, now()->format('Ymd'), $sequence),
                    'sale_date' => now(),
                    'subtotal' => $order->subtotal,
                    'discount' => $order->discount,
                    'discount_type' => $order->discount_type,
                    'discount_value' => $order->discount_value,
                    'total' => $order->total,
                    'material_talangan' => $order->material_talangan,
                    'amount_received' => $amountReceived + (float) $order->amount_paid,
                    'change_amount' => max($amountReceived - $balanceDue, 0),
                    'payment_method' => $validated['payment_method'],
                    'status' => 'paid',
                    'notes' => 'Pre-order ' . $order->order_number,
                ]);

                if ($order->order_type === 'custom' && $order->customItems->isEmpty()) {
                    $sale->items()->create([
                        'company_unit_id' => $unit->id,
                        'item_type' => 'custom',
                        'product_name' => $order->title,
                        'item_description' => trim(implode("\n", array_filter([$order->description, $order->specifications]))),
                        'sku' => 'CUSTOM',
                        'quantity' => 1,
                        'unit_price' => $order->subtotal,
                        'unit_cost' => 0,
                        'subtotal' => $order->subtotal,
                    ]);
                }
                foreach ($order->customItems as $item) {
                    $sale->items()->create([
                        'company_unit_id' => $unit->id,
                        'item_type' => 'custom',
                        'product_name' => $item->name,
                        'item_description' => trim(implode("\n", array_filter([$item->description, $item->specifications]))),
                        'sku' => 'CUSTOM',
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'unit_cost' => 0,
                        'subtotal' => $item->subtotal,
                    ]);
                }
                foreach ($order->items as $item) {
                        $sale->items()->create([
                            'company_unit_id' => $unit->id,
                            'item_type' => 'product',
                            'product_id' => $item->product_id,
                            'product_name' => $item->product_name,
                            'sku' => $item->sku,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'unit_cost' => $item->unit_cost,
                            'subtotal' => $item->subtotal,
                        ]);
                }

                PosPreOrderPayment::query()->create([
                    'company_unit_id' => $unit->id,
                    'pos_preorder_id' => $order->id,
                    'pos_sale_id' => $sale->id,
                    'user_id' => (int) $request->session()->get('user_id'),
                    'payment_type' => (float) $order->amount_paid > 0 ? 'settlement' : 'cash',
                    'payment_method' => $validated['payment_method'],
                    'amount' => $balanceDue,
                    'paid_at' => now(),
                    'notes' => (float) $order->amount_paid > 0 ? 'Pelunasan pre-order' : 'Pembayaran penuh saat pengambilan',
                ]);

                $order->update([
                    'status' => 'completed',
                    'pos_sale_id' => $sale->id,
                    'amount_paid' => $order->total,
                    'payment_status' => 'paid',
                ]);
                $completedSaleId = $sale->id;
                return;
            }

            $order->update(['status' => $validated['status']]);
        });

        $updatedOrder = PosPreOrder::query()->with(['items', 'customItems', 'companyUnit'])->findOrFail($preOrder->id);
        $invoiceNumber = $completedSaleId
            ? PosSale::query()->findOrFail($completedSaleId)->invoice_number
            : null;
        $notificationSent = app(KirisanWhatsAppService::class)
            ->sendPreOrderStatusChanged($updatedOrder, (string) $previousStatus, $invoiceNumber);
        $flashType = $notificationSent === false ? 'error' : 'success';

        if ($completedSaleId && ($validated['return_to'] ?? null) === 'pos') {
            $message = $notificationSent === false
                ? 'Pre-order selesai dan pelunasan tersimpan, tetapi notifikasi WhatsApp gagal dikirim. Silakan periksa log aplikasi.'
                : 'Pengambilan pre-order berhasil diselesaikan dan pelunasan sudah dicatat.';

            return redirect()->route('pos.receipt', $completedSaleId)->with($flashType, $message);
        }

        $message = $notificationSent === false
            ? 'Status pre-order tersimpan, tetapi notifikasi WhatsApp gagal dikirim. Silakan periksa log aplikasi.'
            : 'Status pre-order berhasil diperbarui.';

        return back()->with($flashType, $message);
    }
}
