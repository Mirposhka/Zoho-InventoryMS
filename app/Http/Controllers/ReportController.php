<?php

namespace App\Http\Controllers;

use App\Category;
use App\Customer;
use App\OutgoingProduct;
use App\Product;
use App\Purchase;
use App\Supplier;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index(Request $request)
    {
        $data = $this->buildReportData($request);

        return view('reports.index', $data);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request);
        $pdf = PDF::loadView('reports.reportPDF', $data);

        return $pdf->download('inventory_report_'.$data['dateFrom'].'_to_'.$data['dateTo'].'.pdf');
    }

    public function globalSearch(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 1) {
            return response()->json(['results' => []]);
        }

        $like = '%'.$term.'%';
        $results = [];

        Product::with('category')
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)->orWhere('sku', 'like', $like);
            })
            ->orderBy('name')
            ->limit(6)
            ->get()
            ->each(function (Product $p) use (&$results) {
                $results[] = [
                    'group' => 'Products',
                    'title' => $p->name,
                    'meta' => trim(($p->sku ? $p->sku.' · ' : '').$p->qty.' '.($p->unit ?: 'pcs').' in stock'),
                    'url' => route('products.show', $p->id),
                ];
            });

        Customer::where('name', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->each(function (Customer $c) use (&$results) {
                $results[] = [
                    'group' => 'Customers',
                    'title' => $c->name,
                    'meta' => $c->email,
                    'url' => route('customers.index'),
                ];
            });

        Supplier::where('name', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->each(function (Supplier $s) use (&$results) {
                $results[] = [
                    'group' => 'Suppliers',
                    'title' => $s->name,
                    'meta' => $s->email,
                    'url' => route('suppliers.index'),
                ];
            });

        return response()->json(['results' => $results]);
    }

    private function buildReportData(Request $request): array
    {
        $dateFrom = $request->input('date_from') ?: now()->subDays(30)->toDateString();
        $dateTo = $request->input('date_to') ?: now()->toDateString();
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;

        $categories = Category::orderBy('name')->pluck('name', 'id');

        $productQuery = Product::query();
        if ($categoryId) {
            $productQuery->where('category_id', $categoryId);
        }

        $productIds = $categoryId ? (clone $productQuery)->pluck('id')->all() : null;

        $purchaseQuery = Purchase::whereDate('date', '>=', $dateFrom)->whereDate('date', '<=', $dateTo);
        $outgoingQuery = OutgoingProduct::whereDate('date', '>=', $dateFrom)->whereDate('date', '<=', $dateTo);

        if ($productIds !== null) {
            $purchaseQuery->whereIn('product_id', $productIds);
            $outgoingQuery->whereIn('product_id', $productIds);
        }

        $summary = [
            'inventory_value' => (int) (clone $productQuery)->sum(DB::raw('price * qty')),
            'total_units' => (int) (clone $productQuery)->sum('qty'),
            'purchase_spend' => (int) (clone $purchaseQuery)->sum('total_price'),
            'units_purchased' => (int) (clone $purchaseQuery)->sum('qty'),
            'outgoing_value' => (int) (clone $outgoingQuery)->sum('total_price'),
            'units_dispatched' => (int) (clone $outgoingQuery)->sum('qty'),
        ];

        $topMoving = (clone $outgoingQuery)
            ->select('product_id', DB::raw('SUM(qty) as dispatched_qty'), DB::raw('SUM(total_price) as dispatched_value'))
            ->groupBy('product_id')
            ->orderByDesc('dispatched_qty')
            ->limit(10)
            ->with('product.category')
            ->get();

        $movedIds = (clone $outgoingQuery)->distinct()->pluck('product_id')->all();

        $deadStock = (clone $productQuery)
            ->with('category')
            ->where('qty', '>', 0)
            ->when(count($movedIds) > 0, fn ($q) => $q->whereNotIn('id', $movedIds))
            ->orderByDesc(DB::raw('price * qty'))
            ->limit(15)
            ->get();

        $categoryBreakdown = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->select(
                DB::raw('COALESCE(categories.name, "Uncategorized") as category_name'),
                DB::raw('COUNT(products.id) as sku_count'),
                DB::raw('SUM(products.qty) as total_qty'),
                DB::raw('SUM(products.price * products.qty) as total_value')
            )
            ->groupBy('categories.name')
            ->orderByDesc('total_value')
            ->get();

        return compact(
            'dateFrom',
            'dateTo',
            'categoryId',
            'categories',
            'summary',
            'topMoving',
            'deadStock',
            'categoryBreakdown'
        );
    }
}
