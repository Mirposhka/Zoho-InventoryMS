<?php

namespace App\Http\Controllers;

use App\Exports\ExportSuppliers;
use App\Imports\SuppliersImport;
use App\Purchase;
use App\Supplier;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class SupplierController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        return view('suppliers.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:suppliers,email'],
            'phone' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        Supplier::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Supplier created.',
        ]);
    }

    public function edit($id)
    {
        return Supplier::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('suppliers', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $supplier = Supplier::findOrFail($id);
        $supplier->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Supplier updated.',
        ]);
    }

    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);

        if (Purchase::where('supplier_id', $supplier->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a supplier with purchase history.',
            ], 422);
        }

        $supplier->delete();

        return response()->json([
            'success' => true,
            'message' => 'Supplier deleted.',
        ]);
    }

    public function apiSuppliers()
    {
        return DataTables::eloquent(Supplier::query())
            ->addColumn('action', function (Supplier $supplier) {
                return '<div class="ims-row-actions">'
                    .'<button type="button" onclick="editForm('.$supplier->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$supplier->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
                    .'</div>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function ImportExcel(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xls,xlsx', 'max:5120'],
        ]);

        try {
            DB::transaction(function () use ($request) {
                Excel::import(new SuppliersImport, $request->file('file'));
            });

            return redirect()->back()->with('success', 'Supplier data imported successfully.');
        } catch (ExcelValidationException $e) {
            $firstError = $e->failures()[0]->errors()[0] ?? 'Invalid spreadsheet rows.';
            $row = $e->failures()[0]->row() ?? '?';

            return redirect()->back()->with('error', "Import failed at row {$row}: {$firstError}");
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Import failed. Verify columns: name, address, email, phone.');
        }
    }

    public function exportSuppliersAll()
    {
        $suppliers = Supplier::orderBy('id')->get();
        $pdf = PDF::loadView('suppliers.SuppliersAllPDF', compact('suppliers'));

        return $pdf->download('suppliers.pdf');
    }

    public function exportExcel()
    {
        return (new ExportSuppliers)->download('suppliers.xlsx');
    }
}
