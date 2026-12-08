<?php

namespace App\Http\Controllers;

use App\Exports\ExportStockMovements;
use App\Product;
use App\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class StockMovementController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index(Request $request)
    {
        $products = Product::orderBy('name', 'ASC')->get(['id', 'sku', 'name', 'qty', 'unit']);
        $selectedProductId = $request->query('product_id', '');

        return view('stock_movements.index', compact('products', 'selectedProductId'));
    }

    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'mode' => ['required', Rule::in(['add', 'subtract', 'set'])],
            'qty' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'min:2', 'max:255'],
            'occurred_at' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (in_array($validated['mode'], ['add', 'subtract'], true) && (int) $validated['qty'] < 1) {
            throw ValidationException::withMessages([
                'qty' => ['Quantity must be at least 1 for add or remove adjustments.'],
            ]);
        }

        $result = DB::transaction(function () use ($validated) {
            $product = Product::whereKey($validated['product_id'])->lockForUpdate()->firstOrFail();
            $before = (int) $product->qty;
            $qty = (int) $validated['qty'];

            $after = match ($validated['mode']) {
                'add' => $before + $qty,
                'subtract' => $before - $qty,
                'set' => $qty,
            };

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'qty' => ["Insufficient stock to remove {$qty}. Current stock: {$before}."],
                ]);
            }

            if ($after === $before) {
                throw ValidationException::withMessages([
                    'qty' => ["Product already has {$before} units on hand."],
                ]);
            }

            $product->qty = $after;
            $product->save();

            StockMovement::record(
                productId: $product->id,
                type: 'adjustment',
                qtyChange: $after - $before,
                qtyBefore: $before,
                qtyAfter: $after,
                reason: trim($validated['reason']),
                referenceType: 'manual',
                referenceId: null,
                occurredAt: $validated['occurred_at'] ?? now()->toDateString()
            );

            return [
                'product_id' => $product->id,
                'qty_after' => $after,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Stock adjustment applied.',
            'data' => $result,
        ]);
    }

    public function apiMovements(Request $request)
    {
        $query = $this->filteredQuery($request);

        return DataTables::eloquent($query)
            ->addColumn('product_name', function (StockMovement $m) {
                if (! $m->product) {
                    return '-';
                }
                $url = e(route('products.show', $m->product->id));

                return '<a href="'.$url.'" class="ims-product-link">'.e($m->product->name).'</a>';
            })
            ->addColumn('user_name', fn (StockMovement $m) => $m->user?->name ?? 'System')
            ->editColumn('type', function (StockMovement $m) {
                $class = match ($m->type) {
                    'purchase' => 'ims-badge-success',
                    'outgoing' => 'ims-badge-warning',
                    'reversal' => 'ims-badge-neutral',
                    default => 'ims-badge-accent',
                };

                return '<span class="ims-badge '.$class.'">'.e(ucfirst($m->type)).'</span>';
            })
            ->editColumn('qty_change', function (StockMovement $m) {
                $val = (int) $m->qty_change;
                $color = $val >= 0 ? 'var(--ims-success)' : 'var(--ims-danger)';
                $prefix = $val >= 0 ? '+' : '';

                return '<span class="ims-num" style="font-weight: 600; color: '.$color.';">'.$prefix.$val.'</span>';
            })
            ->addColumn('balance', fn (StockMovement $m) => $m->qty_before.' -> '.$m->qty_after)
            ->rawColumns(['product_name', 'type', 'qty_change'])
            ->make(true);
    }

    public function exportPdf(Request $request)
    {
        $movements = $this->filteredQuery($request)->orderByDesc('occurred_at')->orderByDesc('id')->get();
        $pdf = PDF::loadView('stock_movements.MovementsAllPDF', compact('movements'));

        return $pdf->download('stock_ledger.pdf');
    }

    public function exportExcel(Request $request)
    {
        $movements = $this->filteredQuery($request)->orderByDesc('occurred_at')->orderByDesc('id')->get();

        return (new ExportStockMovements($movements))->download('stock_ledger.xlsx');
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = StockMovement::with(['product', 'user'])->select('stock_movements.*');

        if ($request->filled('product_id')) {
            $query->where('stock_movements.product_id', (int) $request->input('product_id'));
        }

        if ($request->filled('type')) {
            $query->where('stock_movements.type', $request->input('type'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('stock_movements.occurred_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('stock_movements.occurred_at', '<=', $request->input('date_to'));
        }

        return $query;
    }
}
