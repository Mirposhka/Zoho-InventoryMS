<?php

namespace App\Exports;

use App\OutgoingProduct;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;

class ExportOutgoingProducts implements FromView
{
    use Exportable;

    public function __construct(private readonly ?Collection $records = null)
    {
    }

    public function view(): View
    {
        return view('outgoing.outgoingAllExcel', [
            'outgoingProducts' => $this->records ?? OutgoingProduct::with(['product', 'customer'])->orderByDesc('date')->get(),
        ]);
    }
}
