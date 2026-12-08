<?php

namespace App\Http\Controllers;

use App\Category;
use App\Exports\ExportProducts;
use App\OutgoingProduct;
use App\Product;
use App\Purchase;
use App\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        $category = Category::orderBy('name', 'ASC')->pluck('name', 'id');

        return view('products.index', compact('category'));
    }

    public function show($id)
    {
        $product = Product::with(['category', 'stockMovements.user'])->findOrFail($id);
        $totalPurchased = (int) $product->purchases()->sum('qty');
        $totalOutgoing = (int) $product->outgoing()->sum('qty');

        return view('products.show', compact('product', 'totalPurchased', 'totalOutgoing'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:64', 'unique:products,sku'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'qty' => ['required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:32'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ]);

        $validated['sku'] = isset($validated['sku']) && trim($validated['sku']) !== ''
            ? strtoupper(trim($validated['sku']))
            : null;
        $validated['unit'] = isset($validated['unit']) && trim($validated['unit']) !== ''
            ? trim($validated['unit'])
            : 'pcs';
        $validated['reorder_level'] = $validated['reorder_level'] ?? 5;

        $uploadedPath = null;
        if ($request->hasFile('image')) {
            $uploadedPath = $this->storeImage($request, $validated['name']);
        }
        $validated['image'] = $uploadedPath;

        try {
            DB::transaction(function () use ($validated) {
                $product = Product::create($validated);

                if ((int) $product->qty > 0) {
                    StockMovement::record(
                        productId: $product->id,
                        type: 'adjustment',
                        qtyChange: (int) $product->qty,
                        qtyBefore: 0,
                        qtyAfter: (int) $product->qty,
                        reason: 'Initial opening stock',
                        referenceType: 'manual',
                        referenceId: null
                    );
                }
            });
        } catch (Throwable $e) {
            $this->deleteImage($uploadedPath);
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Product created.',
        ]);
    }

    public function edit($id)
    {
        return Product::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($id)],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'qty' => ['required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:32'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $product = Product::findOrFail($id);
        $oldImage = $product->image;
        $newImage = null;
        $removeImage = $request->boolean('remove_image');
        unset($validated['remove_image']);

        if (array_key_exists('sku', $validated)) {
            $validated['sku'] = isset($validated['sku']) && trim((string) $validated['sku']) !== ''
                ? strtoupper(trim((string) $validated['sku']))
                : null;
        }
        if (array_key_exists('unit', $validated)) {
            $validated['unit'] = isset($validated['unit']) && trim((string) $validated['unit']) !== ''
                ? trim((string) $validated['unit'])
                : ($product->unit ?: 'pcs');
        }
        if (array_key_exists('reorder_level', $validated) && $validated['reorder_level'] === null) {
            $validated['reorder_level'] = $product->reorder_level ?? 5;
        }

        if ($request->hasFile('image')) {
            $newImage = $this->storeImage($request, $validated['name']);
            $validated['image'] = $newImage;
        } elseif ($removeImage) {
            $validated['image'] = null;
        } else {
            unset($validated['image']);
        }

        try {
            DB::transaction(function () use ($product, $validated) {
                $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                $qtyBefore = (int) $locked->qty;
                $locked->update($validated);
                $qtyAfter = (int) $locked->qty;

                if ($qtyBefore !== $qtyAfter) {
                    StockMovement::record(
                        productId: $locked->id,
                        type: 'adjustment',
                        qtyChange: $qtyAfter - $qtyBefore,
                        qtyBefore: $qtyBefore,
                        qtyAfter: $qtyAfter,
                        reason: 'Direct product quantity edit',
                        referenceType: 'manual',
                        referenceId: null
                    );
                }
            });
        } catch (Throwable $e) {
            $this->deleteImage($newImage);
            throw $e;
        }

        if ($newImage !== null || $removeImage) {
            $this->deleteImage($oldImage);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product updated.',
        ]);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if (
            Purchase::where('product_id', $product->id)->exists() ||
            OutgoingProduct::where('product_id', $product->id)->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a product with stock transaction history.',
            ], 422);
        }

        $imagePath = $product->image;
        $product->delete();
        $this->deleteImage($imagePath);

        return response()->json([
            'success' => true,
            'message' => 'Product deleted.',
        ]);
    }

    public function apiProducts(Request $request)
    {
        $query = $this->filteredQuery($request);

        return DataTables::eloquent($query)
            ->editColumn('sku', fn (Product $product) => $product->sku ?? '-')
            ->addColumn('product_link', function (Product $product) {
                $url = e(route('products.show', $product->id));

                return '<a href="'.$url.'" class="ims-product-link">'.e($product->name).'</a>';
            })
            ->addColumn('category_name', fn (Product $product) => $product->category?->name ?? '-')
            ->editColumn('price', fn (Product $product) => number_format((int) $product->price))
            ->editColumn('qty', function (Product $product) {
                $qty = (int) $product->qty;
                $unit = e($product->unit ?: 'pcs');
                $status = $product->stockStatus();

                if ($status === 'out') {
                    return '<span class="ims-badge ims-badge-danger">0 '.$unit.' &middot; Out</span>';
                }
                if ($status === 'low') {
                    return '<span class="ims-badge ims-badge-warning">'.$qty.' '.$unit.' &middot; Low</span>';
                }

                return '<span class="ims-badge ims-badge-success">'.$qty.' '.$unit.'</span>';
            })
            ->addColumn('show_photo', function (Product $product) {
                if (! $product->image) {
                    return '<span class="ims-no-img">No image</span>';
                }

                return '<img class="ims-thumb" width="44" height="44" src="'.e(url($product->image)).'" alt="'.e($product->name).'">';
            })
            ->addColumn('action', function (Product $product) {
                $showUrl = e(route('products.show', $product->id));

                return '<div class="ims-row-actions">'
                    .'<a href="'.$showUrl.'" class="btn btn-default btn-xs" title="Stock Card"><i class="fa fa-history"></i> Card</a> '
                    .'<button type="button" onclick="editForm('.$product->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$product->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
                    .'</div>';
            })
            ->rawColumns(['product_link', 'qty', 'show_photo', 'action'])
            ->make(true);
    }

    public function exportProductsAll(Request $request)
    {
        $products = $this->filteredQuery($request)->orderBy('products.name')->get();
        $pdf = PDF::loadView('products.ProductsAllPDF', compact('products'));

        return $pdf->download('products.pdf');
    }

    public function exportExcel(Request $request)
    {
        $products = $this->filteredQuery($request)->orderBy('products.name')->get();

        return (new ExportProducts($products))->download('products.xlsx');
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = Product::with('category')->select('products.*');

        if ($request->filled('category_id')) {
            $query->where('products.category_id', (int) $request->input('category_id'));
        }

        match ($request->input('stock_status')) {
            'out_of_stock' => $query->where('products.qty', '<=', 0),
            'low_stock' => $query->where('products.qty', '>', 0)->whereColumn('products.qty', '<=', 'products.reorder_level'),
            'in_stock' => $query->whereColumn('products.qty', '>', 'products.reorder_level'),
            default => null,
        };

        return $query;
    }

    private function storeImage(Request $request, string $name): string
    {
        $file = $request->file('image');
        $slug = Str::slug($name) ?: 'product';
        $filename = $slug.'-'.Str::uuid().'.'.$file->extension();
        $directory = public_path('upload/products');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $file->move($directory, $filename);

        return '/upload/products/'.$filename;
    }

    private function deleteImage(?string $path): void
    {
        if (! $path) {
            return;
        }

        $fullPath = public_path(ltrim($path, '/'));
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
