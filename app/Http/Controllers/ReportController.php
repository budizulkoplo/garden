<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\EmployeeWorkSchedule;
use App\Models\Ingredient;
use App\Models\IngredientPurchase;
use App\Models\IngredientPurchasePayment;
use App\Models\IngredientStockMovement;
use App\Models\InventoryMovement;
use App\Models\OperationalExpense;
use App\Models\PosPreOrder;
use App\Models\PosPreOrderPayment;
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
    public function daily(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'print' => ['nullable', 'in:recap'],
        ]);
        $date = Carbon::parse($validated['date'] ?? today()->toDateString());
        $dateValue = $date->toDateString();
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $directSales = PosSale::query()
            ->where('status', 'paid')
            ->whereDoesntHave('preOrder')
            ->whereBetween('sale_date', [$start, $end])
            ->with(['customer', 'cashier'])
            ->orderBy('sale_date')
            ->get();
        $preOrderPayments = PosPreOrderPayment::query()
            ->with(['preOrder.payments', 'user'])
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();
        $paymentMethodRows = collect(['cash', 'transfer', 'card', 'qris', 'ewallet'])
            ->mapWithKeys(fn (string $method) => [$method => [
                'method' => $method,
                'label' => $this->paymentMethodLabel($method),
                'pos_count' => 0,
                'pos_total' => 0.0,
                'preorder_count' => 0,
                'preorder_total' => 0.0,
            ]]);
        foreach ($directSales as $sale) {
            $method = (string) $sale->payment_method;
            $row = $paymentMethodRows->get($method) ?? [
                'method' => $method,
                'label' => $this->paymentMethodLabel($method),
                'pos_count' => 0,
                'pos_total' => 0.0,
                'preorder_count' => 0,
                'preorder_total' => 0.0,
            ];
            $row['pos_count']++;
            $row['pos_total'] += (float) $sale->total;
            $paymentMethodRows->put($method, $row);
        }
        foreach ($preOrderPayments as $payment) {
            $method = (string) $payment->payment_method;
            $row = $paymentMethodRows->get($method) ?? [
                'method' => $method,
                'label' => $this->paymentMethodLabel($method),
                'pos_count' => 0,
                'pos_total' => 0.0,
                'preorder_count' => 0,
                'preorder_total' => 0.0,
            ];
            $row['preorder_count']++;
            $row['preorder_total'] += (float) $payment->amount;
            $paymentMethodRows->put($method, $row);
        }
        $paymentMethodRows = $paymentMethodRows->map(fn (array $row) => $row + [
            'total_count' => $row['pos_count'] + $row['preorder_count'],
            'total' => $row['pos_total'] + $row['preorder_total'],
        ]);
        $purchases = IngredientPurchase::query()
            ->with('items')
            ->whereDate('purchase_date', $dateValue)
            ->orderBy('id')
            ->get();
        $supplierPayments = IngredientPurchasePayment::query()
            ->with('purchase')
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();
        $operationalExpenses = OperationalExpense::query()
            ->with('creator')
            ->whereDate('expense_date', $dateValue)
            ->orderBy('id')
            ->get();

        $transactions = collect();
        foreach ($directSales as $sale) {
            $materialTalangan = (float) $sale->material_talangan;
            $transactions->push([
                'sort_at' => $sale->sale_date->timestamp,
                'date' => $sale->sale_date,
                'type' => 'Penjualan POS',
                'reference' => $sale->invoice_number,
                'description' => $sale->customer?->name ?? 'Pelanggan umum',
                'amount' => (float) $sale->total,
                'material_talangan' => $materialTalangan,
                'discount' => (float) $sale->discount,
                'recognized_revenue' => max((float) $sale->total - $materialTalangan, 0),
            ]);
        }

        foreach ($preOrderPayments as $payment) {
            $paymentType = match ($payment->payment_type) {
                'dp' => 'DP Pre-order',
                'settlement' => 'Pelunasan Pre-order',
                default => 'Pembayaran Pre-order',
            };
            $transactions->push([
                'sort_at' => $payment->paid_at->timestamp,
                'date' => $payment->paid_at,
                'type' => $paymentType,
                'reference' => $payment->preOrder?->order_number ?? 'Pre-order dihapus',
                'description' => $payment->payment_method.' · '.($payment->user?->name ?? 'Kasir'),
                'amount' => (float) $payment->amount,
                'material_talangan' => $payment->recognized_material_talangan,
                'discount' => $payment->recognized_discount_share,
                'recognized_revenue' => $payment->recognized_revenue,
            ]);
        }

        foreach ($purchases as $purchase) {
            $transactions->push([
                'sort_at' => Carbon::parse($purchase->purchase_date)->startOfDay()->timestamp,
                'date' => Carbon::parse($purchase->purchase_date),
                'type' => 'Belanja stok',
                'reference' => $purchase->invoice_number,
                'description' => $purchase->supplier_name ?: 'Supplier tidak diisi',
                'amount' => (float) $purchase->total,
                'material_talangan' => 0,
                'discount' => 0,
                'recognized_revenue' => 0,
            ]);
        }

        foreach ($supplierPayments as $payment) {
            $transactions->push([
                'sort_at' => $payment->paid_at->timestamp,
                'date' => $payment->paid_at,
                'type' => 'Pembayaran supplier',
                'reference' => $payment->purchase?->invoice_number ?? 'Pembelian dihapus',
                'description' => $payment->purchase?->supplier_name ?: 'Supplier tidak diisi',
                'amount' => (float) $payment->amount,
                'material_talangan' => 0,
                'discount' => 0,
                'recognized_revenue' => 0,
            ]);
        }

        foreach ($operationalExpenses as $expense) {
            $transactions->push([
                'sort_at' => $expense->expense_date->startOfDay()->timestamp,
                'date' => $expense->expense_date,
                'type' => 'Pengeluaran operasional',
                'reference' => 'EXP-'.$expense->id,
                'description' => $expense->category.' · '.$expense->description,
                'amount' => (float) $expense->amount,
                'material_talangan' => 0,
                'discount' => 0,
                'recognized_revenue' => 0,
            ]);
        }

        $posSalesTotal = $directSales->sum(fn (PosSale $sale) => max((float) $sale->total - (float) $sale->material_talangan, 0));
        $preOrderSalesTotal = $preOrderPayments->sum(fn (PosPreOrderPayment $payment) => $payment->recognized_revenue);
        $preOrderDpTotal = $preOrderPayments
            ->where('payment_type', 'dp')
            ->sum(fn (PosPreOrderPayment $payment) => (float) $payment->amount);
        $preOrderSettlementTotal = $preOrderPayments
            ->where('payment_type', 'settlement')
            ->sum(fn (PosPreOrderPayment $payment) => (float) $payment->amount);
        $purchasesTotal = $purchases->sum(fn (IngredientPurchase $purchase) => (float) $purchase->total);
        $operationalExpensesTotal = $operationalExpenses->sum(fn (OperationalExpense $expense) => (float) $expense->amount);

        $viewData = [
            'pageTitle' => 'Laporan Harian',
            'date' => $dateValue,
            'paymentMethodRows' => $paymentMethodRows,
            'transactions' => $transactions->sortBy('sort_at')->values(),
            'posSalesTotal' => $posSalesTotal,
            'preOrderSalesTotal' => $preOrderSalesTotal,
            'recognizedSalesTotal' => $posSalesTotal + $preOrderSalesTotal,
            'preOrderDpTotal' => $preOrderDpTotal,
            'preOrderSettlementTotal' => $preOrderSettlementTotal,
            'materialTalanganTotal' => $directSales->sum(fn (PosSale $sale) => (float) $sale->material_talangan)
                + $preOrderPayments->sum(fn (PosPreOrderPayment $payment) => $payment->recognized_material_talangan),
            'discountTotal' => $directSales->sum(fn (PosSale $sale) => (float) $sale->discount)
                + $preOrderPayments->sum(fn (PosPreOrderPayment $payment) => $payment->recognized_discount_share),
            'purchasesTotal' => $purchasesTotal,
            'supplierPaymentsTotal' => $supplierPayments->sum(fn (IngredientPurchasePayment $payment) => (float) $payment->amount),
            'operationalExpensesTotal' => $operationalExpensesTotal,
            'dailyNetTotal' => $posSalesTotal + $preOrderSalesTotal - $purchasesTotal - $operationalExpensesTotal,
        ];

        if (($validated['print'] ?? null) === 'recap') {
            return view('modules.daily-report-recap', [
                'pageTitle' => 'Cetak rekapan',
                'date' => $dateValue,
                'paymentMethodRows' => $paymentMethodRows,
                'transactions' => $viewData['transactions'],
                'recognizedSalesTotal' => $viewData['recognizedSalesTotal'],
                'purchasesTotal' => $purchasesTotal,
                'operationalExpensesTotal' => $operationalExpensesTotal,
                'dailyNetTotal' => $viewData['dailyNetTotal'],
                'companyUnit' => \App\Models\CompanyUnit::query()->find($request->session()->get('company_unit_id')),
            ]);
        }

        return view('modules.daily-report', $viewData);
    }

    public function monthly(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $month = (int) ($validated['month'] ?? now()->month);
        $year = (int) ($validated['year'] ?? now()->year);
        $monthStart = CarbonImmutable::createFromDate($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->endOfMonth();
        $days = [];

        for ($day = 1; $day <= $monthStart->daysInMonth; $day++) {
            $date = $monthStart->setDay($day)->toDateString();
            $days[$date] = [
                'date' => $date,
                'sales' => 0.0,
                'dp' => 0.0,
                'discount' => 0.0,
                'purchases' => 0.0,
                'expenses' => 0.0,
            ];
        }

        $directSales = PosSale::query()
            ->where('status', 'paid')
            ->whereDoesntHave('preOrder')
            ->whereBetween('sale_date', [$monthStart->startOfDay(), $monthEnd->endOfDay()])
            ->get(['sale_date', 'total', 'material_talangan', 'discount']);
        foreach ($directSales as $sale) {
            $date = $sale->sale_date->toDateString();
            $days[$date]['sales'] += max((float) $sale->total - (float) $sale->material_talangan, 0);
            $days[$date]['discount'] += (float) $sale->discount;
        }

        $preOrderPayments = PosPreOrderPayment::query()
            ->with('preOrder.payments')
            ->whereBetween('paid_at', [$monthStart->startOfDay(), $monthEnd->endOfDay()])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();
        foreach ($preOrderPayments as $payment) {
            $date = $payment->paid_at->toDateString();
            $recognizedRevenue = $payment->recognized_revenue;
            if ($payment->payment_type === 'dp') {
                $days[$date]['dp'] += $recognizedRevenue;
            } else {
                $days[$date]['sales'] += $recognizedRevenue;
            }
            $days[$date]['discount'] += $payment->recognized_discount_share;
        }

        $purchases = IngredientPurchase::query()
            ->whereDate('purchase_date', '>=', $monthStart->toDateString())
            ->whereDate('purchase_date', '<=', $monthEnd->toDateString())
            ->get(['purchase_date', 'total']);
        foreach ($purchases as $purchase) {
            $date = Carbon::parse($purchase->purchase_date)->toDateString();
            $days[$date]['purchases'] += (float) $purchase->total;
        }

        $expenses = OperationalExpense::query()
            ->whereDate('expense_date', '>=', $monthStart->toDateString())
            ->whereDate('expense_date', '<=', $monthEnd->toDateString())
            ->get(['expense_date', 'amount']);
        foreach ($expenses as $expense) {
            $date = $expense->expense_date->toDateString();
            $days[$date]['expenses'] += (float) $expense->amount;
        }

        $dailyRows = collect($days)->map(function (array $row): array {
            $row['sales'] = round($row['sales'], 2);
            $row['dp'] = round($row['dp'], 2);
            $row['discount'] = round($row['discount'], 2);
            $row['purchases'] = round($row['purchases'], 2);
            $row['expenses'] = round($row['expenses'], 2);
            $row['net_total'] = round($row['sales'] + $row['dp'] - $row['purchases'] - $row['expenses'], 2);

            return $row;
        })->values();

        return view('modules.monthly-report', [
            'pageTitle' => 'Laporan Bulanan',
            'month' => $month,
            'year' => $year,
            'dailyRows' => $dailyRows,
        ]);
    }

    public function sales(Request $request): View
    {
        $range = $this->periodRange($request);
        $revenue = $this->revenueData($range);
        $items = PosSaleItem::query()
            ->with(['product.category', 'sale'])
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
            'sales' => $productItems->sum(fn (PosSaleItem $item) => $this->recognizedItemSales($item)),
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
            'sales' => $categoryItems->sum(fn (PosSaleItem $item) => $this->recognizedItemSales($item)),
        ])->sortByDesc('sales')->values();

        $dailyTotals = [];
        foreach ($revenue['directSales']->groupBy(fn (PosSale $sale) => $sale->sale_date->toDateString()) as $date => $dailySales) {
            $dailyTotals[$date] = [
                'date' => $date,
                'transactions' => $dailySales->count(),
                'gross_sales' => $dailySales->sum(fn (PosSale $sale) => (float) $sale->subtotal - (float) $sale->material_talangan),
                'discount' => $dailySales->sum(fn (PosSale $sale) => (float) $sale->discount),
                'sales' => $dailySales->sum(fn (PosSale $sale) => (float) $sale->total - (float) $sale->material_talangan),
            ];
        }
        foreach ($revenue['payments']->groupBy(fn (PosPreOrderPayment $payment) => $payment->paid_at->toDateString()) as $date => $dailyPayments) {
            $day = $dailyTotals[$date] ?? [
                'date' => $date,
                'transactions' => 0,
                'gross_sales' => 0,
                'discount' => 0,
                'sales' => 0,
            ];
            $day['transactions'] += $dailyPayments->count();
            $day['sales'] += $dailyPayments->sum(fn (PosPreOrderPayment $payment) => $payment->recognized_revenue);
            $day['discount'] += $dailyPayments->sum(fn (PosPreOrderPayment $payment) => $this->paymentDiscountShare($payment));
            $day['gross_sales'] += $dailyPayments->sum(fn (PosPreOrderPayment $payment) => $payment->recognized_revenue + $this->paymentDiscountShare($payment));
            $dailyTotals[$date] = $day;
        }
        $dailyRows = collect($dailyTotals)->sortBy('date')->values();

        return view('modules.pos-reports', [
            'pageTitle' => 'Laporan Penjualan',
            'salesCount' => $revenue['directSales']->count() + $revenue['payments']->count(),
            'grossSales' => $revenue['grossSales'],
            'salesDiscount' => $revenue['discount'],
            'salesTotal' => $revenue['salesTotal'],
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
        $revenue = $this->revenueData($range);
        $paymentSummaryRows = $revenue['directSales']->map(fn (PosSale $sale) => [
            'method' => $sale->payment_method,
            'total' => max((float) $sale->total - (float) $sale->material_talangan, 0),
        ])->concat($revenue['payments']->map(fn (PosPreOrderPayment $payment) => [
            'method' => $payment->payment_method,
            'total' => $payment->recognized_revenue,
        ]));
        $paymentRows = $paymentSummaryRows->groupBy('method')->map(fn ($methodSales, $method) => [
            'method' => $method,
            'label' => $this->paymentMethodLabel((string) $method),
            'count' => $methodSales->count(),
            'total' => $methodSales->sum('total'),
        ])->sortByDesc('total')->values();
        $directCashSales = $revenue['directSales']->where('payment_method', 'cash');
        $preOrderCashPayments = $revenue['payments']->where('payment_method', 'cash');
        $directTransactionsCount = (clone $sales)->whereDoesntHave('preOrder')->count();

        return view('modules.transaction-report', [
            'pageTitle' => 'Laporan Transaksi',
            'transactionCount' => $directTransactionsCount + $revenue['payments']->count(),
            'salesTotal' => $revenue['salesTotal'],
            'cashReceived' => $directCashSales->sum(fn (PosSale $sale) => (float) $sale->amount_received)
                + $preOrderCashPayments->sum(fn (PosPreOrderPayment $payment) => (float) $payment->amount),
            'cashChange' => $directCashSales->sum(fn (PosSale $sale) => (float) $sale->change_amount),
            'paymentRows' => $paymentRows,
            'preOrderPayments' => $revenue['payments'],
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
        $revenue = $this->revenueData($range);
        $costOfGoodsSold = (float) PosSaleItem::query()
            ->whereHas('sale', fn (Builder $query) => $this->applyRange($query->where('status', 'paid'), $range))
            ->sum(DB::raw('quantity * unit_cost'));
        $operationalExpenses = (float) OperationalExpense::query()
            ->whereDate('expense_date', '>=', $range['from'])
            ->whereDate('expense_date', '<=', $range['to'])
            ->sum('amount');
        $grossProfit = $revenue['salesTotal'] - $costOfGoodsSold;

        return view('modules.financial-report', [
            'pageTitle' => 'Laporan Keuangan',
            'grossSales' => $revenue['grossSales'],
            'discount' => $revenue['discount'],
            'netSales' => $revenue['salesTotal'],
            'costOfGoodsSold' => $costOfGoodsSold,
            'grossProfit' => $grossProfit,
            'operationalExpenses' => $operationalExpenses,
            'netProfit' => $grossProfit - $operationalExpenses,
            ...$this->filterViewData($range),
        ]);
    }

    public function cashiers(Request $request): View
    {
        $range = $this->periodRange($request);
        $directSales = $this->paidSales($range)
            ->whereDoesntHave('preOrder')
            ->with('cashier')
            ->get();
        $preOrderPayments = PosPreOrderPayment::query()
            ->with(['user', 'preOrder.payments'])
            ->whereBetween('paid_at', [$range['start'], $range['end']])
            ->get();
        $cashierRows = [];
        foreach ($directSales as $sale) {
            $id = (int) ($sale->cashier_id ?? 0);
            $cashierRows[$id] ??= [
                'cashier' => $sale->cashier?->name ?? 'Kasir tidak diketahui',
                'count' => 0,
                'gross_sales' => 0,
                'discount' => 0,
                'sales' => 0,
                'cash_received' => 0,
                'cash_change' => 0,
            ];
            $cashierRows[$id]['count']++;
            $cashierRows[$id]['gross_sales'] += max((float) $sale->subtotal - (float) $sale->material_talangan, 0);
            $cashierRows[$id]['discount'] += (float) $sale->discount;
            $cashierRows[$id]['sales'] += max((float) $sale->total - (float) $sale->material_talangan, 0);
            if ($sale->payment_method === 'cash') {
                $cashierRows[$id]['cash_received'] += (float) $sale->amount_received;
                $cashierRows[$id]['cash_change'] += (float) $sale->change_amount;
            }
        }
        foreach ($preOrderPayments as $payment) {
            $id = (int) ($payment->user_id ?? 0);
            $cashierRows[$id] ??= [
                'cashier' => $payment->user?->name ?? 'Kasir tidak diketahui',
                'count' => 0,
                'gross_sales' => 0,
                'discount' => 0,
                'sales' => 0,
                'cash_received' => 0,
                'cash_change' => 0,
            ];
            $discountShare = $this->paymentDiscountShare($payment);
            $cashierRows[$id]['count']++;
            $cashierRows[$id]['gross_sales'] += $payment->recognized_revenue + $discountShare;
            $cashierRows[$id]['discount'] += $discountShare;
            $cashierRows[$id]['sales'] += $payment->recognized_revenue;
            if ($payment->payment_method === 'cash') {
                $cashierRows[$id]['cash_received'] += (float) $payment->amount;
            }
        }
        $cashierRows = collect($cashierRows)->sortByDesc('sales')->values();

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
            'cashierRows' => $cashierRows,
            'workRows' => $workRows,
            'salesTotal' => $cashierRows->sum('sales'),
            'transactionCount' => $cashierRows->sum('count'),
            ...$this->filterViewData($range),
        ]);
    }

    public function customers(Request $request): View
    {
        $range = $this->periodRange($request);
        $directSales = $this->paidSales($range)
            ->whereDoesntHave('preOrder')
            ->with('customer')
            ->whereNotNull('customer_id')
            ->get();
        $preOrderPayments = PosPreOrderPayment::query()
            ->with(['preOrder.customer', 'preOrder.payments'])
            ->whereHas('preOrder', fn (Builder $query) => $query->whereNotNull('customer_id'))
            ->whereBetween('paid_at', [$range['start'], $range['end']])
            ->get();
        $customerRows = [];
        foreach ($directSales as $sale) {
            $id = (int) $sale->customer_id;
            $customerRows[$id] ??= [
                'name' => $sale->customer?->name ?? 'Customer dihapus',
                'transactions' => 0,
                'total' => 0,
                'last_sale' => null,
            ];
            $customerRows[$id]['transactions']++;
            $customerRows[$id]['total'] += max((float) $sale->total - (float) $sale->material_talangan, 0);
            if (! $customerRows[$id]['last_sale'] || $sale->sale_date->greaterThan($customerRows[$id]['last_sale'])) {
                $customerRows[$id]['last_sale'] = $sale->sale_date;
            }
        }
        foreach ($preOrderPayments as $payment) {
            $customer = $payment->preOrder?->customer;
            $id = (int) ($payment->preOrder?->customer_id ?? 0);
            $customerRows[$id] ??= [
                'name' => $customer?->name ?? 'Customer dihapus',
                'transactions' => 0,
                'total' => 0,
                'last_sale' => null,
            ];
            $customerRows[$id]['transactions']++;
            $customerRows[$id]['total'] += $payment->recognized_revenue;
            if (! $customerRows[$id]['last_sale'] || $payment->paid_at->greaterThan($customerRows[$id]['last_sale'])) {
                $customerRows[$id]['last_sale'] = $payment->paid_at;
            }
        }
        $customerRows = collect($customerRows)->sortByDesc('total')->values();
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

    private function revenueData(array $range): array
    {
        $directSales = $this->paidSales($range)
            ->whereDoesntHave('preOrder')
            ->get(['id', 'sale_date', 'subtotal', 'discount', 'total', 'material_talangan', 'amount_received', 'change_amount', 'payment_method']);
        $payments = PosPreOrderPayment::query()
            ->with('preOrder.payments')
            ->whereBetween('paid_at', [$range['start'], $range['end']])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $paymentRevenue = $payments->sum(fn (PosPreOrderPayment $payment) => $payment->recognized_revenue);
        $paymentDiscount = $payments->sum(fn (PosPreOrderPayment $payment) => $this->paymentDiscountShare($payment));

        return [
            'directSales' => $directSales,
            'payments' => $payments,
            'grossSales' => $directSales->sum(fn (PosSale $sale) => max((float) $sale->subtotal - (float) $sale->material_talangan, 0))
                + $paymentRevenue + $paymentDiscount,
            'discount' => $directSales->sum(fn (PosSale $sale) => (float) $sale->discount) + $paymentDiscount,
            'salesTotal' => $directSales->sum(fn (PosSale $sale) => max((float) $sale->total - (float) $sale->material_talangan, 0))
                + $paymentRevenue,
        ];
    }

    private function paymentDiscountShare(PosPreOrderPayment $payment): float
    {
        return $payment->recognized_discount_share;
    }

    private function recognizedItemSales(PosSaleItem $item): float
    {
        $sale = $item->sale;
        if (! $sale || (float) $sale->subtotal <= 0) {
            return 0;
        }

        $recognizedTotal = max((float) $sale->total - (float) $sale->material_talangan, 0);

        return (float) $item->subtotal * $recognizedTotal / (float) $sale->subtotal;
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
