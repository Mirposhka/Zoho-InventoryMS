<?php

namespace App\Http\Controllers;

use App\Exports\ExportPurchases;
use App\Product;
use App\Purchase;
use App\StockMovement;
use App\Supplier;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class PurchaseController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        $products = Product::orderBy('name', 'ASC')->get(['id', 'sku', 'name', 'price', 'qty', 'unit']);
        $suppliers = Supplier::orderBy('name', 'ASC')->pluck('name', 'id');

        return view('purchases.index', compact('products', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:64'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit_price' => ['nullable', 'integer', 'min:0'],
            'date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated) {
            $product = Product::whereKey($validated['product_id'])->lockForUpdate()->firstOrFail();
            $qty = (int) $validated['qty'];
            $unitPrice = isset($validated['unit_price']) && $validated['unit_price'] !== ''
                ? (int) $validated['unit_price']
                : (int) $product->price;

            $validated['unit_price'] = $unitPrice;
            $validated['total_price'] = $qty * $unitPrice;
            $validated['reference_no'] = isset($validated['reference_no']) && trim($validated['reference_no']) !== ''
                ? trim($validated['reference_no'])
                : null;

            $record = Purchase::create($validated);

            if (! $record->reference_no) {
                $record->reference_no = 'PO-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT);
                $record->save();
            }

            $before = (int) $product->qty;
            $product->qty = $before + $qty;
            $product->save();

            StockMovement::record(
                productId: $product->id,
                type: 'purchase',
                qtyChange: $qty,
                qtyBefore: $before,
                qtyAfter: (int) $product->qty,
                reason: "Purchase {$record->reference_no}",
                referenceType: 'purchase',
                referenceId: $record->id,
                occurredAt: $validated['date']
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase recorded.',
        ]);
    }

    public function edit($id)
    {
        return Purchase::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:64'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit_price' => ['nullable', 'integer', 'min:0'],
            'date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $id) {
            $record = Purchase::whereKey($id)->lockForUpdate()->firstOrFail();
            $oldProductId = (int) $record->product_id;
            $newProductId = (int) $validated['product_id'];
            $oldQty = (int) $record->qty;
            $newQty = (int) $validated['qty'];

            $productIds = array_values(array_unique([$oldProductId, $newProductId]));
            sort($productIds);
            $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $targetProduct = $products->get($newProductId);
            $unitPrice = isset($validated['unit_price']) && $validated['unit_price'] !== ''
                ? (int) $validated['unit_price']
                : ((int) $record->unit_price ?: (int) $targetProduct->price);
            $validated['unit_price'] = $unitPrice;
            $validated['total_price'] = $newQty * $unitPrice;
            $validated['reference_no'] = isset($validated['reference_no']) && trim($validated['reference_no']) !== ''
                ? trim($validated['reference_no'])
                : ($record->reference_no ?: 'PO-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT));

            if ($oldProductId === $newProductId) {
                $product = $products->get($oldProductId);
                $before = (int) $product->qty;
                $updatedStock = $before - $oldQty + $newQty;

                if ($updatedStock < 0) {
                    $minQty = max(1, $oldQty - $before);
                    throw ValidationException::withMessages([
                        'qty' => ["Cannot reduce purchase below dispatched stock (minimum quantity: {$minQty})."],
                    ]);
                }

                $product->qty = $updatedStock;
                $product->save();

                if ($updatedStock !== $before) {
                    StockMovement::record(
                        productId: $product->id,
                        type: 'purchase',
                        qtyChange: $updatedStock - $before,
                        qtyBefore: $before,
                        qtyAfter: $updatedStock,
                        reason: "Updated purchase {$validated['reference_no']}",
                        referenceType: 'purchase',
                        referenceId: $record->id,
                        occurredAt: $validated['date']
                    );
                }
            } else {
                $oldProduct = $products->get($oldProductId);
                $newProduct = $products->get($newProductId);

                if ($oldProduct->qty < $oldQty) {
                    throw ValidationException::withMessages([
                        'product_id' => ['Cannot change product because units from this purchase have already been dispatched.'],
                    ]);
                }

                $oldBefore = (int) $oldProduct->qty;
                $oldProduct->qty = $oldBefore - $oldQty;
                $oldProduct->save();

                $newBefore = (int) $newProduct->qty;
                $newProduct->qty = $newBefore + $newQty;
                $newProduct->save();

                StockMovement::record(
                    productId: $oldProduct->id,
                    type: 'reversal',
                    qtyChange: -$oldQty,
                    qtyBefore: $oldBefore,
                    qtyAfter: (int) $oldProduct->qty,
                    reason: "Reassigned purchase {$validated['reference_no']}",
                    referenceType: 'purchase',
                    referenceId: $record->id,
                    occurredAt: $validated['date']
                );
                StockMovement::record(
                    productId: $newProduct->id,
                    type: 'purchase',
                    qtyChange: $newQty,
                    qtyBefore: $newBefore,
                    qtyAfter: (int) $newProduct->qty,
                    reason: "Purchase {$validated['reference_no']}",
                    referenceType: 'purchase',
                    referenceId: $record->id,
                    occurredAt: $validated['date']
                );
            }

            $record->update($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase updated.',
        ]);
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $record = Purchase::whereKey($id)->lockForUpdate()->firstOrFail();
            $product = Product::whereKey($record->product_id)->lockForUpdate()->first();

            if ($product && $product->qty < $record->qty) {
                throw ValidationException::withMessages([
                    'qty' => ["Cannot delete purchase: current stock ({$product->qty}) is lower than purchased quantity ({$record->qty})."],
                ]);
            }

            if ($product) {
                $before = (int) $product->qty;
                $product->qty = $before - (int) $record->qty;
                $product->save();

                $ref = $record->reference_no ?: "PO-#{$record->id}";
                StockMovement::record(
                    productId: $product->id,
                    type: 'reversal',
                    qtyChange: -(int) $record->qty,
                    qtyBefore: $before,
                    qtyAfter: (int) $product->qty,
                    reason: "Deleted purchase {$ref}",
                    referenceType: 'purchase',
                    referenceId: $record->id
                );
            }

            $record->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchase deleted and stock adjusted.',
        ]);
    }

    public function apiPurchases(Request $request)
    {
        $query = $this->filteredQuery($request);

        return DataTables::eloquent($query)
            ->editColumn('reference_no', fn (Purchase $row) => $row->reference_no ?: 'PO-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT))
            ->addColumn('product_name', fn (Purchase $row) => $row->product?->name ?? '-')
            ->addColumn('supplier_name', fn (Purchase $row) => $row->supplier?->name ?? '-')
            ->editColumn('unit_price', fn (Purchase $row) => number_format((int) $row->unit_price))
            ->editColumn('total_price', fn (Purchase $row) => number_format((int) $row->total_price))
            ->addColumn('action', function (Purchase $row) {
                $invoiceUrl = e(route('exportPDF.purchase', ['id' => $row->id]));

                return '<div class="ims-row-actions">'
                    .'<a href="'.$invoiceUrl.'" class="btn btn-default btn-xs" title="Download Invoice PDF"><i class="fa fa-file-pdf-o"></i> Invoice</a> '
                    .'<button type="button" onclick="editForm('.$row->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$row->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
                    .'</div>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function exportPurchasesAll(Request $request)
    {
        $purchases = $this->filteredQuery($request)->orderByDesc('date')->get();
        $pdf = PDF::loadView('purchases.purchasesAllPDF', compact('purchases'));

        return $pdf->download('purchases.pdf');
    }

    public function exportPurchase($id)
    {
        $purchase = Purchase::with(['product', 'supplier'])->findOrFail($id);
        $pdf = PDF::loadView('purchases.purchaseInvoicePDF', compact('purchase'));

        return $pdf->download($purchase->id.'_purchase_invoice.pdf');
    }

    public function exportExcel(Request $request)
    {
        $records = $this->filteredQuery($request)->orderByDesc('date')->get();

        return (new ExportPurchases($records))->download('purchases.xlsx');
    }

    private function filteredQuery(Request $request)
    {
        $query = Purchase::with(['product', 'supplier'])->select('purchases.*');

        if ($request->filled('date_from')) {
            $query->whereDate('purchases.date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('purchases.date', '<=', $request->input('date_to'));
        }

        return $query;
    }
}
