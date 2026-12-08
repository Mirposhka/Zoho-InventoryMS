<?php

namespace App\Http\Controllers;

use App\Exports\ExportSales;
use App\Imports\SalesImport;
use App\Sale;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class SaleController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        return view('sales.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:sales,email'],
            'phone' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        Sale::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Sales representative created.',
        ]);
    }

    public function edit($id)
    {
        return Sale::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('sales', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $sale = Sale::findOrFail($id);
        $sale->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Sales representative updated.',
        ]);
    }

    public function destroy($id)
    {
        $sale = Sale::findOrFail($id);
        $sale->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sales representative deleted.',
        ]);
    }

    public function apiSales()
    {
        return DataTables::eloquent(Sale::query())
            ->addColumn('action', function (Sale $sale) {
                return '<div class="ims-row-actions">'
                    .'<button type="button" onclick="editForm('.$sale->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$sale->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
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
                Excel::import(new SalesImport, $request->file('file'));
            });

            return redirect()->back()->with('success', 'Sales data imported successfully.');
        } catch (ExcelValidationException $e) {
            $firstError = $e->failures()[0]->errors()[0] ?? 'Invalid spreadsheet rows.';
            $row = $e->failures()[0]->row() ?? '?';

            return redirect()->back()->with('error', "Import failed at row {$row}: {$firstError}");
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Import failed. Verify columns: name, address, email, phone.');
        }
    }

    public function exportSalesAll()
    {
        $sales = Sale::orderBy('id')->get();
        $pdf = PDF::loadView('sales.SalesAllPDF', compact('sales'));

        return $pdf->download('sales.pdf');
    }

    public function exportExcel()
    {
        return (new ExportSales)->download('sales.xlsx');
    }
}
