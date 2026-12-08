<?php

namespace App\Exports;

use App\Purchase;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;

class ExportPurchases implements FromView
{
    use Exportable;

    public function __construct(private readonly ?Collection $records = null)
    {
    }

    public function view(): View
    {
        return view('purchases.purchasesAllExcel', [
            'purchases' => $this->records ?? Purchase::with(['product', 'supplier'])->orderByDesc('date')->get(),
        ]);
    }
}
