<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'productCount' => Product::where('status', 'Active')->count(),
            'customerCount' => Customer::count(),
            'orderCount' => Order::count(),
            'pendingOrderCount' => Order::where('status', 'Pending')->count(),
            'latestOrders' => Order::with('customer')->latest('order_id')->limit(5)->get(),
            'orderStatusLabels' => Order::STATUSES,
            'lowStockCount' => Product::query()
                ->where('status', 'Active')
                ->whereRaw('(select coalesce(sum(stock_quantity), 0) from product_size_mappings where product_size_mappings.product_id = products.product_id and product_size_mappings.is_active = 1) <= ?', [5])
                ->count(),
            'latestProducts' => Product::where('status', 'Active')->with(['category', 'brand'])->latest('product_id')->limit(5)->get(),
        ]);
    }
}
