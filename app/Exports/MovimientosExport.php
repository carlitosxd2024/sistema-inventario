<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class MovimientosExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithTitle,
    WithColumnWidths,
    WithEvents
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
            'BODEGA ORIGEN',
            'BODEGA DESTINO',
            'TIPO MOVIMIENTO',
            'CANTIDAD',
            'STOCK ANTERIOR',
            'STOCK ACTUAL',
            'PRECIO UNITARIO',
            'INV_TOTAL',
            'DEPARTAMENTO',
            'USUARIO',
            'OBSERVACIONES'
        ];
    }
    public function map($movimiento): array
    {
        // Determinar si es transferencia
        $esTransferencia = ($movimiento['tipo_documento'] ?? '') === 'TRF';
        $mostrarStock = ($movimiento['tipo_documento'] ?? '') !== 'TEMP';
        $esOP = ($movimiento['tipo_documento'] ?? '') === 'OP';

        // 🔥 CALCULAR INV_TOTAL = PRECIO UNITARIO × STOCK ACTUAL
        $precioUnitario = floatval($movimiento['precio_unitario'] ?? 0);
        $stockActual = $mostrarStock && isset($movimiento['stock_actual']) ? floatval($movimiento['stock_actual']) : 0;
        $invTotal = $precioUnitario * $stockActual;

        // 🔥 N° DOCUMENTO: Si es OP, agregar código de operación
        $numeroDocumento = $movimiento['numero_documento'] ?? '';
        if ($esOP && !empty($movimiento['codigo_operacion'])) {
            $numeroDocumento .= ' - OP: ' . $movimiento['codigo_operacion'];
        }

        return [
            // Fecha
            isset($movimiento['fecha_movimiento']) ?
            (is_object($movimiento['fecha_movimiento']) ?
                $movimiento['fecha_movimiento']->format('d/m/Y H:i:s') :
                date('d/m/Y H:i:s', strtotime($movimiento['fecha_movimiento']))) : '',

            // Tipo Documento
            $movimiento['tipo_documento'] ?? '',

            // N° Documento (con código OP si aplica)
            $numeroDocumento,

            // Código Item
            $movimiento['item_codigo'] ?? '',

            // Nombre Item
            $movimiento['item_nombre'] ?? '',

            // Categoría
            $movimiento['categoria'] ?? 'Sin categoría',

            // Marca
            $movimiento['marca'] ?? 'Sin marca',

            // Bodega Origen (siempre la bodega principal)
            $movimiento['bodega'] ?? '',

            // Bodega Destino (solo para transferencias)
            $esTransferencia ? ($movimiento['bodega_destino'] ?? 'N/A') : 'N/A',

            // Tipo Movimiento
            strtoupper($movimiento['tipo_movimiento'] ?? ''),

            // Cantidad
            $movimiento['cantidad'] ?? 0,

            // Stock Anterior
            $mostrarStock && isset($movimiento['stock_anterior']) ?
            $movimiento['stock_anterior'] : '-',

            // Stock Actual
            $mostrarStock && isset($movimiento['stock_actual']) ?
            $movimiento['stock_actual'] : '-',

            // Precio Unitario
            $precioUnitario,

            // INV_TOTAL (Precio Unitario × Stock Actual)
            $invTotal,

            // Departamento
            $movimiento['departamento'] ?? '',

            // Usuario
            $movimiento['usuario'] ?? '',

            // Observaciones
            $movimiento['observaciones'] ?? ''
        ];
    }
    public function columnWidths(): array
    {
        return [
            'A' => 20,  // FECHA MOVIMIENTO
            'B' => 18,  // TIPO DOCUMENTO
            'C' => 16,  // N° DOCUMENTO
            'D' => 15,  // CÓDIGO ITEM
            'E' => 40,  // NOMBRE ITEM
            'F' => 20,  // CATEGORÍA
            'G' => 18,  // MARCA
            'H' => 25,  // BODEGA ORIGEN
            'I' => 25,  // BODEGA DESTINO
            'J' => 20,  // TIPO MOVIMIENTO
            'K' => 12,  // CANTIDAD
            'L' => 14,  // STOCK ANTERIOR
            'M' => 14,  // STOCK ACTUAL
            'N' => 16,  // PRECIO UNITARIO
            'O' => 16,  // SUBTOTAL
            'P' => 25,  // DEPARTAMENTO
            'Q' => 20,  // USUARIO
            'R' => 35,  // OBSERVACIONES
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Estilo del encabezado
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 11,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();

                // Aplicar bordes a todas las celdas con datos
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)
                    ->applyFromArray([
                            'borders' => [
                                'allBorders' => [
                                    'borderStyle' => Border::BORDER_THIN,
                                    'color' => ['rgb' => 'CCCCCC'],
                                ],
                            ],
                        ]);

                // Alineación general del contenido
                $sheet->getStyle('A2:' . $highestColumn . $highestRow)
                    ->applyFromArray([
                            'alignment' => [
                                'vertical' => Alignment::VERTICAL_CENTER,
                                'wrapText' => true,
                            ],
                        ]);

                // Alineación específica por columnas
                // Centrar fechas
                $sheet->getStyle('A2:A' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Centrar tipo documento y tipo movimiento
                $sheet->getStyle('B2:B' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle('J2:J' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Alinear números a la derecha
                $sheet->getStyle('K2:O' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Formato de moneda para precios y subtotales
                $sheet->getStyle('N2:O' . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode('$#,##0.00');

                // Formato numérico para cantidad
                $sheet->getStyle('K2:K' . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00');

                // Formato numérico para stocks (sin decimales)
                $sheet->getStyle('L2:M' . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0');

                // Ajustar altura de las filas
                $sheet->getDefaultRowDimension()->setRowHeight(20);

                // Altura mayor para el encabezado
                $sheet->getRowDimension(1)->setRowHeight(35);

                // Fijar la primera fila (encabezados)
                $sheet->freezePane('A2');

                // Aplicar filtros automáticos
                $sheet->setAutoFilter('A1:' . $highestColumn . '1');

                // Alternar colores de filas para mejor lectura
                for ($row = 2; $row <= $highestRow; $row++) {
                    if ($row % 2 == 0) {
                        $sheet->getStyle('A' . $row . ':' . $highestColumn . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('F2F2F2');
                    }
                }

                // Aplicar colores condicionales a Stock Actual
                for ($row = 2; $row <= $highestRow; $row++) {
                    $stockActual = $sheet->getCell('M' . $row)->getValue();

                    // Solo aplicar color si no es "-"
                    if ($stockActual !== '-' && is_numeric($stockActual)) {
                        if ($stockActual <= 0) {
                            // Rojo para stock 0 o negativo
                            $sheet->getStyle('M' . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('FF6B6B');
                            $sheet->getStyle('M' . $row)
                                ->getFont()
                                ->getColor()
                                ->setRGB('FFFFFF');
                        } elseif ($stockActual < 10) {
                            // Amarillo para stock bajo
                            $sheet->getStyle('M' . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('FFD93D');
                        } else {
                            // Verde para stock normal
                            $sheet->getStyle('M' . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('6BCB77');
                            $sheet->getStyle('M' . $row)
                                ->getFont()
                                ->getColor()
                                ->setRGB('FFFFFF');
                        }

                        // Negrita para stocks
                        $sheet->getStyle('M' . $row)
                            ->getFont()
                            ->setBold(true);
                    }
                }
            },
        ];
    }

    public function title(): string
    {
        return 'Movimientos';
    }
}