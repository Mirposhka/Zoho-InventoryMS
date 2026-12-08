<?php

namespace App\Http\Controllers;

use App\Category;
use App\Exports\ExportCategories;
use App\Product;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        return view('categories.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        Category::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Category created.',
        ]);
    }

    public function edit($id)
    {
        return Category::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $category = Category::findOrFail($id);
        $category->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Category updated.',
        ]);
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        if (Product::where('category_id', $category->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a category that still has products assigned.',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted.',
        ]);
    }

    public function apiCategories()
    {
        return DataTables::eloquent(Category::query())
            ->addColumn('action', function (Category $category) {
                return '<div class="ims-row-actions">'
                    .'<button type="button" onclick="editForm('.$category->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$category->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
                    .'</div>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function exportCategoriesAll()
    {
        $categories = Category::orderBy('id')->get();
        $pdf = PDF::loadView('categories.CategoriesAllPDF', compact('categories'));

        return $pdf->download('categories.pdf');
    }

    public function exportExcel()
    {
        return (new ExportCategories)->download('categories.xlsx');
    }
}
