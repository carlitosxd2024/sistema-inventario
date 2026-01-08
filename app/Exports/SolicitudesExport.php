<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SolicitudesExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new ComprasHojaExport(),
            new SuministrosHojaExport(),
            new TemporalesHojaExport(),
        ];
    }
}