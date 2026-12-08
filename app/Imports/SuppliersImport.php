<?php

namespace App\Imports;

use App\Supplier;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SuppliersImport implements SkipsEmptyRows, ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row)
    {
        Supplier::updateOrCreate(
            ['email' => trim((string) $row['email'])],
            [
                'name' => trim((string) $row['name']),
                'address' => trim((string) $row['address']),
                'phone' => trim((string) $row['phone']),
            ]
        );

        return null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:1000'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'max:50'],
        ];
    }
}
