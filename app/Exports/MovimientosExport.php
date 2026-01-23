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
        // Determinar tipo de documento
        $esTransferencia = ($movimiento['tipo_documento'] ?? '') === 'TRF';
        $mostrarStock = ($movimiento['tipo_documento'] ?? '') !== 'TEMP';
        $esOP = ($movimiento['tipo_documento'] ?? '') === 'OP';
        $esDEV = ($movimiento['tipo_documento'] ?? '') === 'DEV';

        // 🔥 CALCULAR INV_TOTAL = PRECIO UNITARIO × STOCK ACTUAL
        $precioUnitario = floatval($movimiento['precio_unitario'] ?? 0);
        $stockActual = $mostrarStock && isset($movimiento['stock_actual']) ? floatval($movimiento['stock_actual']) : 0;
        $invTotal = $precioUnitario * $stockActual;

        // 🔥 N° DOCUMENTO: Si es OP, agregar código de operación
        $numeroDocumento = $movimiento['numero_documento'] ?? '';
        if ($esOP && !empty($movimiento['codigo_operacion'])) {
            $numeroDocumento .= ' - OP: ' . $movimiento['codigo_operacion'];
        }

        // 🎯 BODEGA ORIGEN y DESTINO: Lógica actualizada
        $bodegaOrigen = $movimiento['bodega'] ?? '';
        $bodegaDestino = 'N/A';

        if ($esDEV && isset($movimiento['es_zona_merma']) && $movimiento['es_zona_merma']) {
            // Para DEV en zona de merma: mostrar "ZONA DE MERMA" en origen
            $bodegaOrigen = 'ZONA DE MERMA';
            $bodegaDestino = 'N/A';
        } elseif ($esTransferencia) {
            // Para transferencias: mostrar bodega destino
            $bodegaDestino = $movimiento['bodega_destino'] ?? 'N/A';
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

            // Bodega Origen (ZONA DE MERMA si aplica)
            $bodegaOrigen,

            // Bodega Destino (con lógica para TRF)
            $bodegaDestino,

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
            'J' => 12,  // CANTIDAD
            'K' => 14,  // STOCK ANTERIOR
            'L' => 14,  // STOCK ACTUAL
            'M' => 16,  // PRECIO UNITARIO
            'N' => 16,  // INV_TOTAL
            'O' => 25,  // DEPARTAMENTO
            'P' => 20,  // USUARIO
            'Q' => 35,  // OBSERVACIONES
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

                // Centrar fechas
                $sheet->getStyle('A2:A' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Centrar tipo documento
                $sheet->getStyle('B2:B' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Alinear números a la derecha (J a N ahora)
                $sheet->getStyle('J2:N' . $highestRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Formato de moneda para precios (M y N ahora)
                $sheet->getStyle('M2:N' . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode('$#,##0.00');

                // Formato numérico para cantidad
                $sheet->getStyle('J2:J' . $highestRow)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0');

                // Formato numérico para stocks (K y L ahora)
                $sheet->getStyle('K2:L' . $highestRow)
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

                // Alternar colores de filas
                for ($row = 2; $row <= $highestRow; $row++) {
                    if ($row % 2 == 0) {
                        $sheet->getStyle('A' . $row . ':' . $highestColumn . $row)
                            ->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('F2F2F2');
                    }
                }

                // Aplicar colores a Stock Actual (columna L ahora)
                for ($row = 2; $row <= $highestRow; $row++) {
                    $stockActual = $sheet->getCell('L' . $row)->getValue();

                    if ($stockActual !== '-' && is_numeric($stockActual)) {
                        if ($stockActual <= 0) {
                            $sheet->getStyle('L' . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('FF6B6B');
                            $sheet->getStyle('L' . $row)
                                ->getFont()
                                ->getColor()
                                ->setRGB('FFFFFF');
                        } elseif ($stockActual < 10) {
                            $sheet->getStyle('L' . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('FFD93D');
                        } else {
                            $sheet->getStyle('L' . $row)
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()
                                ->setRGB('6BCB77');
                            $sheet->getStyle('L' . $row)
                                ->getFont()
                                ->getColor()
                                ->setRGB('FFFFFF');
                        }

                        $sheet->getStyle('L' . $row)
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