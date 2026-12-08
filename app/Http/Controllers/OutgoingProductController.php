<?php

namespace App\Http\Controllers;

use App\Customer;
use App\Exports\ExportOutgoingProducts;
use App\OutgoingProduct;
use App\Product;
use App\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class OutgoingProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        $products = Product::orderBy('name', 'ASC')->get(['id', 'sku', 'name', 'price', 'qty', 'unit']);
        $customers = Customer::orderBy('name', 'ASC')->pluck('name', 'id');

        return view('outgoing.index', compact('products', 'customers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:64'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit_price' => ['nullable', 'integer', 'min:0'],
            'date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updatedStocks = DB::transaction(function () use ($validated) {
            $product = Product::whereKey($validated['product_id'])->lockForUpdate()->firstOrFail();
            $qty = (int) $validated['qty'];

            if ($product->qty < $qty) {
                throw ValidationException::withMessages([
                    'qty' => ["Insufficient stock. Available quantity: {$product->qty}."],
                ]);
            }

            $unitPrice = isset($validated['unit_price']) && $validated['unit_price'] !== ''
                ? (int) $validated['unit_price']
                : (int) $product->price;

            $validated['unit_price'] = $unitPrice;
            $validated['total_price'] = $qty * $unitPrice;
            $validated['reference_no'] = isset($validated['reference_no']) && trim($validated['reference_no']) !== ''
                ? trim($validated['reference_no'])
                : null;

            $record = OutgoingProduct::create($validated);

            if (! $record->reference_no) {
                $record->reference_no = 'SO-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT);
                $record->save();
            }

            $before = (int) $product->qty;
            $product->qty = $before - $qty;
            $product->save();

            StockMovement::record(
                productId: $product->id,
                type: 'outgoing',
                qtyChange: -$qty,
                qtyBefore: $before,
                qtyAfter: (int) $product->qty,
                reason: "Outgoing {$record->reference_no}",
                referenceType: 'outgoing',
                referenceId: $record->id,
                occurredAt: $validated['date']
            );

            return [$product->id => ['name' => $product->name, 'qty' => (int) $product->qty, 'unit' => $product->unit ?: 'pcs']];
        });

        return response()->json([
            'success' => true,
            'message' => 'Outgoing product recorded.',
            'updated_stocks' => $updatedStocks,
        ]);
    }

    public function edit($id)
    {
        return OutgoingProduct::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:64'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'unit_price' => ['nullable', 'integer', 'min:0'],
            'date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updatedStocks = DB::transaction(function () use ($validated, $id) {
            $record = OutgoingProduct::whereKey($id)->lockForUpdate()->firstOrFail();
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
                : ($record->reference_no ?: 'SO-'.str_pad((string) $record->id, 5, '0', STR_PAD_LEFT));

            if ($oldProductId === $newProductId) {
                $product = $products->get($oldProductId);
                $before = (int) $product->qty;
                $available = $before + $oldQty;

                if ($available < $newQty) {
                    throw ValidationException::withMessages([
                        'qty' => ["Insufficient stock. Available quantity: {$available}."],
                    ]);
                }

                $product->qty = $available - $newQty;
                $product->save();

                if ((int) $product->qty !== $before) {
                    StockMovement::record(
                        productId: $product->id,
                        type: 'outgoing',
                        qtyChange: (int) $product->qty - $before,
                        qtyBefore: $before,
                        qtyAfter: (int) $product->qty,
                        reason: "Updated outgoing {$validated['reference_no']}",
                        referenceType: 'outgoing',
                        referenceId: $record->id,
                        occurredAt: $validated['date']
                    );
                }
            } else {
                $oldProduct = $products->get($oldProductId);
                $newProduct = $products->get($newProductId);

                if ($newProduct->qty < $newQty) {
                    throw ValidationException::withMessages([
                        'qty' => ["Insufficient stock for selected product. Available quantity: {$newProduct->qty}."],
                    ]);
                }

                $oldBefore = (int) $oldProduct->qty;
                $oldProduct->qty = $oldBefore + $oldQty;
                $oldProduct->save();

                $newBefore = (int) $newProduct->qty;
                $newProduct->qty = $newBefore - $newQty;
                $newProduct->save();

                StockMovement::record(
                    productId: $oldProduct->id,
                    type: 'reversal',
                    qtyChange: $oldQty,
                    qtyBefore: $oldBefore,
                    qtyAfter: (int) $oldProduct->qty,
                    reason: "Reassigned outgoing {$validated['reference_no']}",
                    referenceType: 'outgoing',
                    referenceId: $record->id,
                    occurredAt: $validated['date']
                );
                StockMovement::record(
                    productId: $newProduct->id,
                    type: 'outgoing',
                    qtyChange: -$newQty,
                    qtyBefore: $newBefore,
                    qtyAfter: (int) $newProduct->qty,
                    reason: "Outgoing {$validated['reference_no']}",
                    referenceType: 'outgoing',
                    referenceId: $record->id,
                    occurredAt: $validated['date']
                );
            }

            $record->update($validated);

            return $products->mapWithKeys(fn (Product $p) => [
                $p->id => ['name' => $p->name, 'qty' => (int) $p->qty, 'unit' => $p->unit ?: 'pcs'],
            ])->all();
        });

        return response()->json([
            'success' => true,
            'message' => 'Outgoing product updated.',
            'updated_stocks' => $updatedStocks,
        ]);
    }

    public function destroy($id)
    {
        $updatedStocks = DB::transaction(function () use ($id) {
            $record = OutgoingProduct::whereKey($id)->lockForUpdate()->firstOrFail();
            $product = Product::whereKey($record->product_id)->lockForUpdate()->first();
            $stocks = [];

            if ($product) {
                $before = (int) $product->qty;
                $product->qty = $before + (int) $record->qty;
                $product->save();

                $ref = $record->reference_no ?: "SO-#{$record->id}";
                StockMovement::record(
                    productId: $product->id,
                    type: 'reversal',
                    qtyChange: (int) $record->qty,
                    qtyBefore: $before,
                    qtyAfter: (int) $product->qty,
                    reason: "Deleted outgoing {$ref}",
                    referenceType: 'outgoing',
                    referenceId: $record->id
                );

                $stocks[$product->id] = ['name' => $product->name, 'qty' => (int) $product->qty, 'unit' => $product->unit ?: 'pcs'];
            }

            $record->delete();

            return $stocks;
        });

        return response()->json([
            'success' => true,
            'message' => 'Outgoing product deleted and stock restored.',
            'updated_stocks' => $updatedStocks,
        ]);
    }

    public function apiOutgoing(Request $request)
    {
        $query = $this->filteredQuery($request);

        return DataTables::eloquent($query)
            ->editColumn('reference_no', fn (OutgoingProduct $row) => $row->reference_no ?: 'SO-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT))
            ->addColumn('product_name', fn (OutgoingProduct $row) => $row->product?->name ?? '-')
            ->addColumn('customer_name', fn (OutgoingProduct $row) => $row->customer?->name ?? '-')
            ->editColumn('unit_price', fn (OutgoingProduct $row) => number_format((int) $row->unit_price))
            ->editColumn('total_price', fn (OutgoingProduct $row) => number_format((int) $row->total_price))
            ->addColumn('action', function (OutgoingProduct $row) {
                $invoiceUrl = e(route('exportPDF.outgoing', ['id' => $row->id]));

                return '<div class="ims-row-actions">'
                    .'<a href="'.$invoiceUrl.'" class="btn btn-default btn-xs" title="Download Invoice PDF"><i class="fa fa-file-pdf-o"></i> Invoice</a> '
                    .'<button type="button" onclick="editForm('.$row->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$row->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
                    .'</div>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function exportOutgoingAll(Request $request)
    {
        $outgoingProducts = $this->filteredQuery($request)->orderByDesc('date')->get();
        $pdf = PDF::loadView('outgoing.outgoingAllPDF', compact('outgoingProducts'));

        return $pdf->download('outgoing_products.pdf');
    }

    public function exportOutgoing($id)
    {
        $outgoingProduct = OutgoingProduct::with(['product', 'customer'])->findOrFail($id);
        $pdf = PDF::loadView('outgoing.outgoingInvoicePDF', compact('outgoingProduct'));

        return $pdf->download($outgoingProduct->id.'_outgoing_invoice.pdf');
    }

    public function exportExcel(Request $request)
    {
        $records = $this->filteredQuery($request)->orderByDesc('date')->get();

        return (new ExportOutgoingProducts($records))->download('outgoing_products.xlsx');
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = OutgoingProduct::with(['product', 'customer'])->select('outgoing_products.*');

        if ($request->filled('date_from')) {
            $query->whereDate('outgoing_products.date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('outgoing_products.date', '<=', $request->input('date_to'));
        }

        return $query;
    }
}
