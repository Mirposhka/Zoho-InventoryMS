<?php

namespace App\Http\Controllers;

use App\Customer;
use App\Exports\ExportCustomers;
use App\Imports\CustomersImport;
use App\OutgoingProduct;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,staff');
    }

    public function index()
    {
        return view('customers.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        Customer::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Customer created.',
        ]);
    }

    public function edit($id)
    {
        return Customer::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $customer = Customer::findOrFail($id);
        $customer->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Customer updated.',
        ]);
    }

    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);

        if (OutgoingProduct::where('customer_id', $customer->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete a customer with outgoing order history.',
            ], 422);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted.',
        ]);
    }

    public function apiCustomers()
    {
        return DataTables::eloquent(Customer::query())
            ->addColumn('action', function (Customer $customer) {
                return '<div class="ims-row-actions">'
                    .'<button type="button" onclick="editForm('.$customer->id.')" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</button> '
                    .'<button type="button" onclick="deleteData('.$customer->id.')" class="btn btn-danger btn-xs"><i class="fa fa-trash-o"></i> Delete</button>'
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
                Excel::import(new CustomersImport, $request->file('file'));
            });

            return redirect()->back()->with('success', 'Customer data imported successfully.');
        } catch (ExcelValidationException $e) {
            $firstError = $e->failures()[0]->errors()[0] ?? 'Invalid spreadsheet rows.';
            $row = $e->failures()[0]->row() ?? '?';

            return redirect()->back()->with('error', "Import failed at row {$row}: {$firstError}");
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Import failed. Verify columns: name, address, email, phone.');
        }
    }

    public function exportCustomersAll()
    {
        $customers = Customer::orderBy('id')->get();
        $pdf = PDF::loadView('customers.CustomersAllPDF', compact('customers'));

        return $pdf->download('customers.pdf');
    }

    public function exportExcel()
    {
        return (new ExportCustomers)->download('customers.xlsx');
    }
}
