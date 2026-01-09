<?php

namespace App\Exports;

use App\Models\SolicitudTemporal;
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

class TemporalesHojaExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle, WithCustomStartCell, WithEvents
{
    private $rows = 0;

    public function title(): string
    {
        return 'SOLICITUDES TEMPORALES';
    }

    public function startCell(): string
    {
        return 'A3';
    }

    public function collection()
    {
        return SolicitudTemporal::with(['user.departamento', 'bodega'])->latest()->get();
    }

    public function headings(): array
    {
        return ['#', 'CÓDIGO', 'SOLICITANTE', 'DEPARTAMENTO', 'BODEGA DESTINO', 'INICIO', 'FIN', 'ESTADO', 'DESCRIPCIÓN'];
    }

    public function map($st): array
    {
        $this->rows++;
        return [
            $this->rows,
            $st->codigo,
            $st->user->name ?? 'N/A',
            $st->user->departamento->nombre ?? 'N/A',
            $st->bodega->nombre ?? 'N/A',
            \Carbon\Carbon::parse($st->fecha_inicio)->format('d/m/Y'),
            \Carbon\Carbon::parse($st->fecha_fin)->format('d/m/Y'),
            $st->estado,
            $st->descripcion
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [3 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '28A745']], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $ultimaFila = $this->rows + 3;

                // Título
                $sheet->mergeCells('A1:I1');
                $sheet->setCellValue('A1', 'CONSULTA DE SOLICITUDES TEMPORALES');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                for ($i = 4; $i <= $ultimaFila; $i++) {
                    // El estado está en la columna H (posición 8)
                    $estadoVal = $sheet->getCell('H' . $i)->getValue();
                    $color = null;

                    if (str_contains($estadoVal, 'Pendiente')) {
                        $color = 'BDBDBD'; // Gris Medio
                    } elseif (str_contains($estadoVal, 'Entregado')) {
                        $color = '8BC34A'; // Verde Lima (Tu pedido especial)
                    } elseif (str_contains($estadoVal, 'Recibido')) {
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

                // Ajuste de texto para descripción
                $sheet->getStyle('I4:I' . $ultimaFila)->getAlignment()->setWrapText(true);
            }
        ];
    }
}