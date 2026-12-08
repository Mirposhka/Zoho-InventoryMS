<?php

namespace App\Exports;

use App\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;

class ExportProducts implements FromView
{
    use Exportable;

    public function __construct(private readonly ?Collection $products = null)
    {
    }

    public function view(): View
    {
        return view('products.ProductsAllExcel', [
            'products' => $this->products ?? Product::with('category')->orderBy('name')->get(),
        ]);
    }
}
