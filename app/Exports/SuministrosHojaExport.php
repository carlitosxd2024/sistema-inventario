<?php

namespace App\Exports;

use App\Models\SolicitudSuministro;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SuministrosHojaExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithCustomStartCell, WithEvents
{
    private $rows = 0;

    public function title(): string
    {
        return 'SOLICITUDES DE SUMINISTRO';
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function collection()
    {
        return SolicitudSuministro::with(['usuario.departamento', 'detalles.item.marca'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'CÓDIGO',
            'SOLICITANTE',
            'DEPARTAMENTO',
            'FECHA',
            'ESTADO',
            'DETALLES PRODUCTOS',
            'DESCRIPCIÓN',
            'OBSERVACIÓN DESPACHO'
        ];
    }

    public function map($solicitud): array
    {
        $this->rows++;
        $detalles = $solicitud->detalles->map(function ($d) {
            $nombre = $d->item->nombre ?? 'N/A';
            $marca = $d->item->marca->nombre ?? 'S/M';
            $modelo = $d->item->modelo ?? 'S/M';
            $bodega = $d->item->bodega->nombre ?? 'S/N';

            return "{$nombre} - {$marca} - {$modelo} ({$d->cantidad}) - {$bodega}";
        })->implode(' | ');

        return [
            $this->rows,
            $solicitud->codigo,
            $solicitud->usuario->name,
            $solicitud->usuario->departamento->nombre ?? 'N/A',
            $solicitud->created_at->format('d/m/Y'),
            $solicitud->estado,
            $detalles,
            $solicitud->descripcion,
            $solicitud->observacion_despacho
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            3 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17A2B8']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ]
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $ultimaFila = $this->rows + 3;

                // Título Superior
                $sheet->mergeCells('A1:I1');
                $sheet->setCellValue('A1', 'CONSULTA DE SOLICITUDES DE SUMINISTRO');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                for ($i = 4; $i <= $ultimaFila; $i++) {
                    $estadoVal = $sheet->getCell('F' . $i)->getValue();
                    $color = null;

                    if (str_contains($estadoVal, 'Pendiente')) {
                        $color = 'BDBDBD'; // Gris Medio
                    } elseif (str_contains($estadoVal, 'Aprobado')) {
                        $color = '8BC34A'; // Verde Lima
                    } elseif (str_contains($estadoVal, 'Despachado')) {
                        $color = '90CAF9'; // Celeste balanceado
                    }

                    if ($color) {
                        $sheet->getStyle("A{$i}:I{$i}")->getFill()->applyFromArray([
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => $color]
                        ]);
                    }
                }

                // Bordes y Alineación
                $sheet->getStyle('A3:I' . $ultimaFila)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getStyle('H4:I' . $ultimaFila)->getAlignment()->setWrapText(true);
            }
        ];
    }
}