<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeeWorkSchedule;
use App\Models\Ingredient;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\PosPreOrder;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function sales(Request $request): View
    {
        $range = $this->periodRange($request);
        $sales = $this->paidSales($range);
        $saleRows = (clone $sales)->get(['id', 'sale_date', 'subtotal', 'discount', 'total']);
        $items = PosSaleItem::query()
            ->with('product.category')
            ->whereHas('sale', fn (Builder $query) => $this->applyRange($query->where('status', 'paid'), $range))
            ->get();

        $productRows = $items->groupBy('product_name')->map(fn ($productItems, $name) => [
            'name' => $name,
            'category' => $productItems->first()->product?->category?->name ?? match ($productItems->first()->item_type) {
                'ingredient' => 'Bahan Baku',
                'custom' => 'Custom',
                default => 'Tanpa Kategori',
            },
            'quantity' => $productItems->sum(fn (PosSaleItem $item) => (float) $item->quantity),
            'sales' => $productItems->sum(fn (PosSaleItem $item) => (float) $item->subtotal),
            'cost' => $productItems->sum(fn (PosSaleItem $item) => (float) $item->quantity * (float) $item->unit_cost),
        ])->sortByDesc('quantity')->values();

        $categoryRows = $items->groupBy(function (PosSaleItem $item): string {
            if ($item->product?->category?->name) {
                return $item->product->category->name;
            }

            return match ($item->item_type) {
                'ingredient' => 'Bahan Baku',
                'custom' => 'Custom',
                default => 'Tanpa Kategori',
            };
        })->map(fn ($categoryItems, $name) => [
            'name' => $name,
            'quantity' => $categoryItems->sum(fn (PosSaleItem $item) => (float) $item->quantity),
            'sales' => $categoryItems->sum(fn (PosSaleItem $item) => (float) $item->subtotal),
        ])->sortByDesc('sales')->values();

        $dailyRows = $saleRows->groupBy(fn (PosSale $sale) => $sale->sale_date->toDateString())
            ->map(fn ($dailySales, $date) => [
                'date' => $date,
                'transactions' => $dailySales->count(),
                'gross_sales' => $dailySales->sum(fn (PosSale $sale) => (float) $sale->subtotal),
                'discount' => $dailySales->sum(fn (PosSale $sale) => (float) $sale->discount),
                'sales' => $dailySales->sum(fn (PosSale $sale) => (float) $sale->total),
            ])->sortBy('date')->values();

        return view('modules.pos-reports', [
            'pageTitle' => 'Laporan Penjualan',
            'salesCount' => $saleRows->count(),
            'grossSales' => $saleRows->sum(fn (PosSale $sale) => (float) $sale->subtotal),
            'salesDiscount' => $saleRows->sum(fn (PosSale $sale) => (float) $sale->discount),
            'salesTotal' => $saleRows->sum(fn (PosSale $sale) => (float) $sale->total),
            'productRows' => $productRows,
            'categoryRows' => $categoryRows,
            'dailyRows' => $dailyRows,
            ...$this->filterViewData($range),
        ]);
    }

    public function transactions(Request $request): View
    {
        $range = $this->periodRange($request);
        $sales = $this->allSales($range);
        $saleRows = (clone $sales)->get(['id', 'payment_method', 'status', 'total', 'amount_received', 'change_amount']);
        $paymentRows = $saleRows->groupBy('payment_method')->map(fn ($methodSales, $method) => [
            'method' => $method,
            'label' => $this->paymentMethodLabel((string) $method),
            'count' => $methodSales->count(),
            'total' => $methodSales->sum(fn (PosSale $sale) => (float) $sale->total),
        ])->sortByDesc('total')->values();
        $paidRows = $saleRows->where('status', 'paid');
        $cashRows = $paidRows->where('payment_method', 'cash');

        return view('modules.transaction-report', [
            'pageTitle' => 'Laporan Transaksi',
            'transactionCount' => $saleRows->count(),
            'salesTotal' => $paidRows->sum(fn (PosSale $sale) => (float) $sale->total),
            'cashReceived' => $cashRows->sum(fn (PosSale $sale) => (float) $sale->amount_received),
            'cashChange' => $cashRows->sum(fn (PosSale $sale) => (float) $sale->change_amount),
            'paymentRows' => $paymentRows,
            'transactions' => (clone $sales)->with(['customer', 'cashier', 'audits.user'])->latest('sale_date')->paginate(30)->withQueryString(),
            ...$this->filterViewData($range),
        ]);
    }

    public function inventory(Request $request): View
    {
        $range = $this->periodRange($request);
        $ingredients = Ingredient::query()->orderBy('name')->get();
        $products = Product::query()->with(['ingredients', 'category'])
            ->where('track_stock', true)
            ->orderBy('name')
            ->get();
        $ingredientFlows = IngredientStockMovement::query()
            ->select('ingredient_id')
            ->selectRaw('SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END) AS quantity_in')
            ->selectRaw('SUM(CASE WHEN quantity < 0 THEN quantity * -1 ELSE 0 END) AS quantity_out')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->with('ingredient')
            ->groupBy('ingredient_id')
            ->get()
            ->map(fn (IngredientStockMovement $movement) => [
                'name' => $movement->ingredient?->name ?? 'Bahan baku dihapus',
                'unit' => $movement->ingredient?->unit ?? '-',
                'quantity_in' => (float) $movement->quantity_in,
                'quantity_out' => (float) $movement->quantity_out,
                'type' => 'Bahan Baku',
            ]);
        $productFlows = InventoryMovement::query()
            ->select('product_id')
            ->selectRaw('SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END) AS quantity_in')
            ->selectRaw('SUM(CASE WHEN quantity < 0 THEN quantity * -1 ELSE 0 END) AS quantity_out')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->with('product')
            ->groupBy('product_id')
            ->get()
            ->map(fn (InventoryMovement $movement) => [
                'name' => $movement->product?->name ?? 'Produk dihapus',
                'unit' => $movement->product?->unit ?? '-',
                'quantity_in' => (float) $movement->quantity_in,
                'quantity_out' => (float) $movement->quantity_out,
                'type' => 'Produk',
            ]);
        $stockOpnames = StockOpname::query()
            ->with('items')
            ->whereBetween('opname_date', [$range['from'], $range['to']])
            ->latest('opname_date')
            ->get();
        $varianceItems = StockOpnameItem::query()
            ->whereHas('stockOpname', fn (Builder $query) => $query->whereBetween('opname_date', [$range['from'], $range['to']]))
            ->selectRaw('COUNT(*) AS item_count, SUM(difference) AS net_difference, SUM(ABS(difference)) AS absolute_difference')
            ->first();

        $trackedProducts = $products->filter(fn (Product $product) => $product->ingredients->isEmpty());

        $ingredientStockValue = $ingredients->sum(fn (Ingredient $ingredient) => (float) $ingredient->stock * (float) $ingredient->unit_cost);
        $productStockValue = $trackedProducts->sum(fn (Product $product) => (float) $product->stock * (float) $product->cost_price);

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
            'ingredientStockValue' => $ingredientStockValue,
            'productStockValue' => $productStockValue,
            'stockValue' => $ingredientStockValue + $productStockValue,
            'movementRows' => $ingredientFlows->concat($productFlows)->sortBy('name')->values(),
            'stockOpnames' => $stockOpnames,
            'opnameItemCount' => (int) ($varianceItems->item_count ?? 0),
            'opnameNetDifference' => (float) ($varianceItems->net_difference ?? 0),
            'opnameAbsoluteDifference' => (float) ($varianceItems->absolute_difference ?? 0),
            ...$this->filterViewData($range),
        ]);
    }

    public function financial(Request $request): View
    {
        $range = $this->periodRange($request);
        $sales = $this->paidSales($range);
        $costOfGoodsSold = (float) PosSaleItem::query()
            ->whereHas('sale', fn (Builder $query) => $this->applyRange($query->where('status', 'paid'), $range))
            ->sum(DB::raw('quantity * unit_cost'));
        $grossSales = (float) (clone $sales)->sum('subtotal');
        $discount = (float) (clone $sales)->sum('discount');
        $netSales = (float) (clone $sales)->sum('total');

        return view('modules.financial-report', [
            'pageTitle' => 'Laporan Keuangan',
            'grossSales' => $grossSales,
            'discount' => $discount,
            'netSales' => $netSales,
            'costOfGoodsSold' => $costOfGoodsSold,
            'grossProfit' => $netSales - $costOfGoodsSold,
            ...$this->filterViewData($range),
        ]);
    }

    public function cashiers(Request $request): View
    {
        $range = $this->periodRange($request);
        $sales = $this->paidSales($range)->with('cashier')->get();
        $saleRows = $sales->groupBy('cashier_id')->map(function ($cashierSales) {
            $cashSales = $cashierSales->where('payment_method', 'cash');

            return [
                'cashier' => $cashierSales->first()->cashier?->name ?? 'Kasir tidak diketahui',
                'count' => $cashierSales->count(),
                'gross_sales' => $cashierSales->sum(fn (PosSale $sale) => (float) $sale->subtotal),
                'discount' => $cashierSales->sum(fn (PosSale $sale) => (float) $sale->discount),
                'sales' => $cashierSales->sum(fn (PosSale $sale) => (float) $sale->total),
                'cash_received' => $cashSales->sum(fn (PosSale $sale) => (float) $sale->amount_received),
                'cash_change' => $cashSales->sum(fn (PosSale $sale) => (float) $sale->change_amount),
            ];
        })->sortByDesc('sales')->values();

        $employees = Employee::query()
            ->whereHas('user', fn (Builder $query) => $query->where('company_unit_id', (int) session('company_unit_id')))
            ->with([
                'user',
                'attendances' => fn (Builder $query) => $query->whereBetween('attendance_date', [$range['from'], $range['to']]),
            ])
            ->get();
        $schedules = EmployeeWorkSchedule::query()
            ->with('shift')
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('work_date', [$range['from'], $range['to']])
            ->get()
            ->groupBy('employee_id');
        $workRows = $employees->map(function (Employee $employee) use ($schedules) {
            $minutes = $employee->attendances->sum(function ($attendance): int {
                if (! $attendance->check_in_at || ! $attendance->check_out_at) {
                    return 0;
                }

                return max(0, (int) $attendance->check_in_at->diffInMinutes($attendance->check_out_at));
            });
            $employeeSchedules = $schedules->get($employee->id, collect());

            return [
                'name' => $employee->name,
                'attendance_days' => $employee->attendances->count(),
                'work_hours' => round($minutes / 60, 2),
                'scheduled_days' => $employeeSchedules->count(),
                'shifts' => $employeeSchedules->pluck('shift.name')->filter()->unique()->values()->implode(', '),
            ];
        })->sortBy('name')->values();

        return view('modules.cashier-report', [
            'pageTitle' => 'Laporan Karyawan & Kasir',
            'cashierRows' => $saleRows,
            'workRows' => $workRows,
            'salesTotal' => $saleRows->sum('sales'),
            'transactionCount' => $saleRows->sum('count'),
            ...$this->filterViewData($range),
        ]);
    }

    public function customers(Request $request): View
    {
        $range = $this->periodRange($request);
        $sales = $this->paidSales($range)->with('customer')->whereNotNull('customer_id')->get();
        $customerRows = $sales->groupBy('customer_id')->map(fn ($customerSales) => [
            'name' => $customerSales->first()->customer?->name ?? 'Customer dihapus',
            'transactions' => $customerSales->count(),
            'total' => $customerSales->sum(fn (PosSale $sale) => (float) $sale->total),
            'last_sale' => $customerSales->max('sale_date'),
        ])->sortByDesc('total')->values();
        $receivables = PosPreOrder::query()
            ->with('customer')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereColumn('amount_paid', '<', 'total')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->orderBy('pickup_at')
            ->get();

        return view('modules.customer-report', [
            'pageTitle' => 'Laporan Pelanggan & Piutang',
            'customerRows' => $customerRows,
            'receivables' => $receivables,
            'receivableTotal' => $receivables->sum(fn (PosPreOrder $order) => $order->balance_due),
            ...$this->filterViewData($range),
        ]);
    }

    private function periodRange(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly'],
            'date' => ['nullable', 'date'],
        ]);

        $period = $validated['period'] ?? 'monthly';
        $date = CarbonImmutable::parse($validated['date'] ?? today()->toDateString());
        [$from, $to] = match ($period) {
            'daily' => [$date, $date],
            'weekly' => [$date->startOfWeek(Carbon::MONDAY), $date->endOfWeek(Carbon::SUNDAY)],
            default => [$date->startOfMonth(), $date->endOfMonth()],
        };

        return [
            'period' => $period,
            'date' => $date->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'start' => $from->startOfDay(),
            'end' => $to->endOfDay(),
        ];
    }

    private function filterViewData(array $range): array
    {
        return [
            'period' => $range['period'],
            'date' => $range['date'],
            'rangeStart' => $range['from'],
            'rangeEnd' => $range['to'],
        ];
    }

    private function paidSales(array $range): Builder
    {
        return $this->applyRange(PosSale::query()->where('status', 'paid'), $range);
    }

    private function allSales(array $range): Builder
    {
        return $this->applyRange(PosSale::query(), $range);
    }

    private function applyRange(Builder $query, array $range): Builder
    {
        return $query->whereBetween('sale_date', [$range['start'], $range['end']]);
    }

    private function paymentMethodLabel(string $method): string
    {
        return [
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            'card' => 'Kartu',
            'ewallet' => 'E-wallet',
        ][$method] ?? ucfirst($method);
    }
}
