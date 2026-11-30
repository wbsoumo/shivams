<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImportItem;
use App\Models\Reel;
use App\Models\User;
use App\Models\WholesaleInquiry;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display AdminLTE 3 Dashboard with key metrics and quick queues.
     */
    public function index(): View
    {
        $stats = [
            'total_customers' => User::query()->where('role', 'customer')->count(),
            'approved_customers' => User::query()->where('role', 'customer')->where('price_access', true)->count(),
            'price_requests' => User::query()->where('role', 'customer')->where('price_access', false)->whereNotNull('price_access_requested_at')->count(),
            'total_products' => Product::query()->count(),
            'active_products' => Product::query()->where('is_active', true)->count(),
            'inactive_products' => Product::query()->where('is_active', false)->count(),
            'pending_reviews' => ProductImportItem::query()->where('status', 'pending')->count(),
            'total_orders' => Order::query()->count(),
            'pending_orders' => Order::query()->where('status', 'Pending')->count(),
            'categories_count' => Category::query()->count(),
            'reels_count' => Reel::query()->where('is_active', true)->count(),
            'new_inquiries' => WholesaleInquiry::query()->where('status', 'new')->count(),
        ];

        $recentOrders = Order::query()->latest()->limit(7)->get();
        $pendingPriceRequests = User::query()
            ->where('role', 'customer')
            ->where('price_access', false)
            ->whereNotNull('price_access_requested_at')
            ->latest('price_access_requested_at')
            ->limit(5)
            ->get();

        $pendingImportItems = ProductImportItem::query()
            ->where('status', 'pending')
            ->with('batch')
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'pendingPriceRequests' => $pendingPriceRequests,
            'pendingImportItems' => $pendingImportItems,
        ]);
    }
}
