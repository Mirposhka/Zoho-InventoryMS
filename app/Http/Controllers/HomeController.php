<?php

namespace App\Http\Controllers;

use App\Category;
use App\Customer;
use App\OutgoingProduct;
use App\Product;
use App\Purchase;
use App\Supplier;
use App\User;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $since30d = now()->subDays(30)->toDateString();
        $since14d = now()->subDays(13)->toDateString();

        $stats = [
            'products' => Product::count(),
            'total_units' => (int) Product::sum('qty'),
            'inventory_value' => (int) Product::sum(DB::raw('price * qty')),
            'low_stock_count' => Product::where('qty', '>', 0)->whereColumn('qty', '<=', 'reorder_level')->count(),
            'out_of_stock_count' => Product::where('qty', '<=', 0)->count(),
            'categories' => Category::count(),
            'customers' => Customer::count(),
            'suppliers' => Supplier::count(),
            'purchases' => Purchase::count(),
            'outgoing' => OutgoingProduct::count(),
            'units_in_30d' => (int) Purchase::whereDate('date', '>=', $since30d)->sum('qty'),
            'units_out_30d' => (int) OutgoingProduct::whereDate('date', '>=', $since30d)->sum('qty'),
            'spend_30d' => (int) Purchase::whereDate('date', '>=', $since30d)->sum('total_price'),
            'revenue_30d' => (int) OutgoingProduct::whereDate('date', '>=', $since30d)->sum('total_price'),
            'users' => User::count(),
        ];

        $inByDay = Purchase::whereDate('date', '>=', $since14d)
            ->select('date', DB::raw('SUM(qty) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        $outByDay = OutgoingProduct::whereDate('date', '>=', $since14d)
            ->select('date', DB::raw('SUM(qty) as total'))
            ->groupBy('date')
            ->pluck('total', 'date');

        $dailyFlow = [];
        $maxDailyUnits = 1;
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->toDateString();
            $in = (int) ($inByDay[$key] ?? 0);
            $out = (int) ($outByDay[$key] ?? 0);
            $maxDailyUnits = max($maxDailyUnits, $in, $out);
            $dailyFlow[] = [
                'date' => $key,
                'label' => $day->format('M j'),
                'short' => $day->format('j'),
                'in' => $in,
                'out' => $out,
            ];
        }

        $categoryValuation = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->select(
                DB::raw('COALESCE(categories.name, "Uncategorized") as name'),
                DB::raw('COUNT(products.id) as sku_count'),
                DB::raw('SUM(products.price * products.qty) as total_value')
            )
            ->groupBy('categories.name')
            ->orderByDesc('total_value')
            ->limit(6)
            ->get();

        $lowStockProducts = Product::with('category')
            ->whereColumn('qty', '<=', 'reorder_level')
            ->orderBy('qty', 'ASC')
            ->limit(8)
            ->get();

        $recentPurchases = Purchase::with(['product', 'supplier'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $recentOutgoing = OutgoingProduct::with(['product', 'customer'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('home', compact(
            'stats',
            'dailyFlow',
            'maxDailyUnits',
            'categoryValuation',
            'lowStockProducts',
            'recentPurchases',
            'recentOutgoing'
        ));
    }
}
