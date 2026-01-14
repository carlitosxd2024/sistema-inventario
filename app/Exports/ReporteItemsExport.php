<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReporteItemsExport implements WithMultipleSheets
{
    protected $datos;
    protected $filtros;

    public function __construct($datos, $filtros)
    {
        $this->datos = $datos;
        $this->filtros = $filtros;
    }

    public function sheets(): array
    {
        $sheets = [];
        $tipoReporte = $this->filtros['tipo_reporte'];

        if ($tipoReporte === 'movimientos' || $tipoReporte === 'todos') {
            $sheets[] = new MovimientosSheet($this->datos['movimientos'] ?? $this->datos);
        }

        if ($tipoReporte === 'stock' || $tipoReporte === 'todos') {
            $sheets[] = new StockSheet($this->datos['stock'] ?? $this->datos);
        }

        if ($tipoReporte === 'rotacion' || $tipoReporte === 'todos') {
            $sheets[] = new RotacionSheet($this->datos['rotacion'] ?? $this->datos);
        }

        if ($tipoReporte === 'despachos' || $tipoReporte === 'todos') {
            $sheets[] = new DespachosSheet($this->datos['despachos'] ?? $this->datos);
        }

        return $sheets;
    }
}

class MovimientosSheet implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $datos;

    public function __construct($datos)
    {
        $this->datos = $datos;
    }

    public function collection()
    {
        return collect($this->datos['movimientos'])->map(function ($mov) {
            return [
                'fecha' => $mov->fecha_movimiento->format('d/m/Y H:i'),
                'tipo' => $mov->tipo_movimiento,
                'documento' => $mov->documento_referencia,
                'item' => $mov->item->nombre,
                'marca' => $mov->item->marca->nombre,
                'cantidad' => $mov->cantidad,
                'stock_anterior' => $mov->stock_anterior,
                'stock_nuevo' => $mov->stock_nuevo,
                'bodega_origen' => $mov->bodegaOrigen->nombre ?? '-',
                'bodega_destino' => $mov->bodegaDestino->nombre ?? '-',
                'usuario' => $mov->usuario->name,
                'observaciones' => $mov->observaciones
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Fecha',
            'Tipo Movimiento',
            'Documento',
            'Item',
            'Marca',
            'Cantidad',
            'Stock Anterior',
            'Stock Nuevo',
            'Bodega Origen',
            'Bodega Destino',
            'Usuario',
            'Observaciones'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']]],
        ];
    }

    public function title(): string
    {
        return 'Movimientos';
    }
}

class StockSheet implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $datos;

    public function __construct($datos)
    {
        $this->datos = $datos;
    }

    public function collection()
    {
        $rows = collect();

        foreach ($this->datos['items'] as $item) {
            $rows->push([
                'codigo' => $item['item']->codigo,
                'nombre' => $item['item']->nombre,
                'categoria' => $item['item']->categoria->nombre,
                'marca' => $item['item']->marca->nombre,
                'stock_total' => $item['stock_total'],
                'precio' => $item['item']->precio,
                'valor_total' => $item['stock_total'] * $item['item']->precio,
                'unidad' => $item['item']->unidadMedida->nombre
            ]);

            foreach ($item['stock_por_bodega'] as $inv) {
                $rows->push([
                    'codigo' => '',
                    'nombre' => '  └ ' . $inv->bodega->nombre,
                    'categoria' => '',
                    'marca' => '',
                    'stock_total' => $inv->stock,
                    'precio' => '',
                    'valor_total' => '',
                    'unidad' => ''
                ]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Código',
            'Item',
            'Categoría',
            'Marca',
            'Stock Total',
            'Precio Unitario',
            'Valor Total',
            'Unidad Medida'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '70AD47']]],
        ];
    }

    public function title(): string
    {
        return 'Stock Actual';
    }
}

class RotacionSheet implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $datos;

    public function __construct($datos)
    {
        $this->datos = $datos;
    }

    public function collection()
    {
        return collect($this->datos['items'])->map(function ($item) {
            return [
                'codigo' => $item['item']->codigo,
                'item' => $item['item']->nombre,
                'categoria' => $item['item']->categoria->nombre,
                'entradas' => $item['entradas'],
                'salidas' => $item['salidas'],
                'stock_promedio' => $item['stock_promedio'],
                'indice_rotacion' => $item['rotacion'],
                'dias_inventario' => $item['dias_inventario']
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Código',
            'Item',
            'Categoría',
            'Entradas',
            'Salidas',
            'Stock Promedio',
            'Índice Rotación',
            'Días Inventario'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FFC000']]],
        ];
    }

    public function title(): string
    {
        return 'Rotación';
    }
}

class DespachosSheet implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $datos;

    public function __construct($datos)
    {
        $this->datos = $datos;
    }

    public function collection()
    {
        return collect($this->datos['despachos'])->map(function ($desp) {
            return [
                'codigo' => $desp->codigo,
                'item' => $desp->nombre,
                'total_despachado' => $desp->total_despachado,
                'total_solicitudes' => $desp->total_solicitudes,
                'usuarios_distintos' => $desp->usuarios_distintos,
                'departamentos_distintos' => $desp->departamentos_distintos
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Código',
            'Item',
            'Total Despachado',
            'Nº Solicitudes',
            'Usuarios Distintos',
            'Departamentos Distintos'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'C00000']]],
        ];
    }

    public function title(): string
    {
        return 'Despachos';
    }
}