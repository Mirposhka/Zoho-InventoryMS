<?php

namespace App\Exports;

use App\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;

class ExportStockMovements implements FromView
{
    use Exportable;

    public function __construct(private readonly ?Collection $movements = null)
    {
    }

    public function view(): View
    {
        return view('stock_movements.MovementsAllExcel', [
            'movements' => $this->movements ?? StockMovement::with(['product', 'user'])->orderByDesc('occurred_at')->orderByDesc('id')->get(),
        ]);
    }
}
