<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class MovimientosExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $movimientos;
    protected $filtros;

    public function __construct($movimientos, $filtros)
    {
        $this->movimientos = $movimientos;
        $this->filtros = $filtros;
    }

    public function collection()
    {
        return $this->movimientos;
    }

    public function headings(): array
    {
        return [
            'FECHA MOVIMIENTO',
            'TIPO DOCUMENTO',
            'N° DOCUMENTO',
            'CÓDIGO ITEM',
            'NOMBRE ITEM',
            'CATEGORÍA',
            'MARCA',
            'BODEGA',
            'TIPO MOVIMIENTO',
            'CANTIDAD',
            'PRECIO UNITARIO',
            'SUBTOTAL',
            'DEPARTAMENTO',
            'USUARIO',
            'OBSERVACIONES'
        ];
    }

    public function map($movimiento): array
    {
        // 🔥 Los datos vienen como arrays, NO como objetos
        return [
            isset($movimiento['fecha_movimiento']) ?
            (is_object($movimiento['fecha_movimiento']) ?
                $movimiento['fecha_movimiento']->format('d/m/Y H:i:s') :
                $movimiento['fecha_movimiento']) : '',
            $movimiento['tipo_documento'] ?? '',
            $movimiento['numero_documento'] ?? '',
            $movimiento['item_codigo'] ?? '',
            $movimiento['item_nombre'] ?? '',
            $movimiento['categoria'] ?? 'Sin categoría',
            $movimiento['marca'] ?? 'Sin marca',
            $movimiento['bodega'] ?? '',
            $movimiento['tipo_movimiento'] ?? '',
            $movimiento['cantidad'] ?? 0,
            $movimiento['precio_unitario'] ?? 0,
            $movimiento['subtotal'] ?? 0,
            $movimiento['departamento'] ?? '',
            $movimiento['usuario'] ?? '',
            $movimiento['observaciones'] ?? ''
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Movimientos';
    }
}