<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\Customer;
use App\Models\PosPreOrder;
use App\Models\PosSale;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todaySales = PosSale::query()->whereDate('sale_date', today());
        $monthSales = PosSale::query()
            ->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year);

        return view('home.pos-dashboard', [
            'pageTitle' => 'Dashboard',
            'unit' => CompanyUnit::query()->findOrFail(session('company_unit_id')),
            'todaySalesCount' => (clone $todaySales)->where('status', 'paid')->count(),
            'todaySalesTotal' => (clone $todaySales)->where('status', 'paid')->sum('total'),
            'monthSalesTotal' => (clone $monthSales)->where('status', 'paid')->sum('total'),
            'productCount' => Product::query()->where('is_active', true)->count(),
            'customerCount' => Customer::query()->where('is_active', true)->count(),
            'lowStockCount' => Product::query()
                ->with('ingredients')
                ->where('is_active', true)
                ->where('track_stock', true)
                ->get()
                ->filter(fn (Product $product) => $product->available_quantity <= (float) $product->minimum_stock)
                ->count(),
            'recentSales' => PosSale::query()->with('cashier')->latest('sale_date')->limit(8)->get(),
            'overduePickupCount' => PosPreOrder::query()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where('pickup_at', '<', now())
                ->count(),
            'todayPickupCount' => PosPreOrder::query()
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->whereDate('pickup_at', today())
                ->count(),
            'pickupNotifications' => PosPreOrder::query()
                ->with(['items', 'customItems'])
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where('pickup_at', '<=', now()->addDays(3)->endOfDay())
                ->orderBy('pickup_at')
                ->limit(6)
                ->get(),
        ]);
    }
}
