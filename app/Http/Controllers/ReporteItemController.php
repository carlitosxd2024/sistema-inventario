<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Bodega;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\ReporteMovimientoItem;
use App\Models\SolicitudCompra;
use App\Models\SolicitudSuministro;
use App\Models\Transferencia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReporteItemsExport;

class ReporteItemController extends Controller
{
    public function index()
    {
        $items = Item::with(['categoria', 'marca', 'unidadMedida'])
            ->where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $bodegas = Bodega::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $categorias = Categoria::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $marcas = Marca::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        return view('admin.reportes.items.index', compact('items', 'bodegas', 'categorias', 'marcas'));
    }

    // MÉTODO NUEVO PARA VISTA PREVIA
    public function vistaPrevia(Request $request)
    {
        $validated = $request->validate([
            'tipo_reporte' => 'required|in:movimientos,stock,rotacion,despachos,todos',
            'item_id' => 'nullable|exists:items,id',
            'bodega_id' => 'nullable|exists:bodegas,id',
            'categoria_id' => 'nullable|exists:categorias,id',
            'marca_id' => 'nullable|exists:marcas,id',
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde'
        ]);

        $datos = $this->obtenerDatosReporte($validated);

        // Retornar vista HTML para AJAX
        return view('admin.reportes.items.vista_previa', [
            'datos' => $datos,
            'filtros' => $validated,
            'fecha_generacion' => now()
        ])->render();
    }

    public function generarReporte(Request $request)
    {
        $validated = $request->validate([
            'tipo_reporte' => 'required|in:movimientos,stock,rotacion,despachos,todos',
            'item_id' => 'nullable|exists:items,id',
            'bodega_id' => 'nullable|exists:bodegas,id',
            'categoria_id' => 'nullable|exists:categorias,id',
            'marca_id' => 'nullable|exists:marcas,id',
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde',
            'formato' => 'required|in:pdf,excel'
        ]);

        $datos = $this->obtenerDatosReporte($validated);

        if ($validated['formato'] === 'pdf') {
            return $this->generarPDF($datos, $validated);
        } else {
            return $this->generarExcel($datos, $validated);
        }
    }

    private function obtenerDatosReporte($filtros)
    {
        $desde = Carbon::parse($filtros['fecha_desde'])->startOfDay();
        $hasta = Carbon::parse($filtros['fecha_hasta'])->endOfDay();
        $tipoReporte = $filtros['tipo_reporte'];

        $datos = [];

        switch ($tipoReporte) {
            case 'movimientos':
                $datos = $this->obtenerMovimientos($desde, $hasta, $filtros);
                break;
            case 'stock':
                $datos = $this->obtenerStock($filtros);
                break;
            case 'rotacion':
                $datos = $this->obtenerRotacion($desde, $hasta, $filtros);
                break;
            case 'despachos':
                $datos = $this->obtenerDespachos($desde, $hasta, $filtros);
                break;
            case 'todos':
                $datos = [
                    'movimientos' => $this->obtenerMovimientos($desde, $hasta, $filtros),
                    'stock' => $this->obtenerStock($filtros),
                    'rotacion' => $this->obtenerRotacion($desde, $hasta, $filtros),
                    'despachos' => $this->obtenerDespachos($desde, $hasta, $filtros)
                ];
                break;
        }

        return $datos;
    }

    private function obtenerMovimientos($desde, $hasta, $filtros)
    {
        $query = ReporteMovimientoItem::with(['item.categoria', 'item.marca', 'bodegaOrigen', 'bodegaDestino', 'usuario'])
            ->entreFechas($desde, $hasta);

        if (isset($filtros['item_id'])) {
            $query->where('item_id', $filtros['item_id']);
        }

        if (isset($filtros['bodega_id'])) {
            $query->porBodega($filtros['bodega_id']);
        }

        if (isset($filtros['categoria_id'])) {
            $query->whereHas('item', function ($q) use ($filtros) {
                $q->where('categoria_id', $filtros['categoria_id']);
            });
        }

        if (isset($filtros['marca_id'])) {
            $query->whereHas('item', function ($q) use ($filtros) {
                $q->where('marca_id', $filtros['marca_id']);
            });
        }

        $movimientos = $query->orderBy('fecha_movimiento', 'desc')->get();

        $resumen = [
            'total_movimientos' => $movimientos->count(),
            'entradas' => $movimientos->where('tipo_movimiento', 'ENTRADA')->sum('cantidad'),
            'salidas' => $movimientos->where('tipo_movimiento', 'SALIDA')->sum('cantidad'),
            'transferencias' => $movimientos->where('tipo_movimiento', 'TRANSFERENCIA')->count()
        ];

        return [
            'movimientos' => $movimientos,
            'resumen' => $resumen
        ];
    }

    private function obtenerStock($filtros)
    {
        $query = Item::with(['categoria', 'marca', 'unidadMedida', 'inventarios.bodega'])
            ->where('estado', 1);

        if (isset($filtros['item_id'])) {
            $query->where('id', $filtros['item_id']);
        }

        if (isset($filtros['categoria_id'])) {
            $query->where('categoria_id', $filtros['categoria_id']);
        }

        if (isset($filtros['marca_id'])) {
            $query->where('marca_id', $filtros['marca_id']);
        }

        $items = $query->get()->map(function ($item) use ($filtros) {
            $stockPorBodega = $item->inventarios;

            if (isset($filtros['bodega_id'])) {
                $stockPorBodega = $stockPorBodega->where('bodega_id', $filtros['bodega_id']);
            }

            return [
                'item' => $item,
                'stock_total' => $stockPorBodega->sum('stock'),
                'stock_por_bodega' => $stockPorBodega
            ];
        });

        return [
            'items' => $items,
            'total_items' => $items->count(),
            'valor_total' => $items->sum(function ($i) {
                return $i['stock_total'] * $i['item']->precio;
            })
        ];
    }

    private function obtenerRotacion($desde, $hasta, $filtros)
    {
        $query = Item::with(['categoria', 'marca']);

        if (isset($filtros['item_id'])) {
            $query->where('id', $filtros['item_id']);
        }

        if (isset($filtros['categoria_id'])) {
            $query->where('categoria_id', $filtros['categoria_id']);
        }

        if (isset($filtros['marca_id'])) {
            $query->where('marca_id', $filtros['marca_id']);
        }

        $items = $query->get()->map(function ($item) use ($desde, $hasta, $filtros) {
            $movimientos = ReporteMovimientoItem::where('item_id', $item->id)
                ->entreFechas($desde, $hasta);

            if (isset($filtros['bodega_id'])) {
                $movimientos->porBodega($filtros['bodega_id']);
            }

            $salidas = $movimientos->where('tipo_movimiento', 'SALIDA')->sum('cantidad');
            $entradas = $movimientos->where('tipo_movimiento', 'ENTRADA')->sum('cantidad');
            $stockPromedio = ($item->stock_total + $salidas - $entradas) / 2;

            return [
                'item' => $item,
                'entradas' => $entradas,
                'salidas' => $salidas,
                'stock_promedio' => $stockPromedio,
                'rotacion' => $stockPromedio > 0 ? round($salidas / $stockPromedio, 2) : 0,
                'dias_inventario' => $stockPromedio > 0 && $salidas > 0
                    ? round(($stockPromedio / $salidas) * $desde->diffInDays($hasta), 0)
                    : 0
            ];
        })->sortByDesc('rotacion');

        return [
            'items' => $items,
            'total_entradas' => $items->sum('entradas'),
            'total_salidas' => $items->sum('salidas')
        ];
    }

    private function obtenerDespachos($desde, $hasta, $filtros)
    {
        $query = DB::table('solicitud_suministro_detalle as ssd')
            ->join('solicitud_suministros as ss', 'ssd.solicitud_id', '=', 'ss.id')
            ->join('items as i', 'ssd.item_id', '=', 'i.id')
            ->join('users as u', 'ss.user_id', '=', 'u.id')
            ->leftJoin('departamentos as d', 'u.departamento_id', '=', 'd.id')
            ->select(
                'i.id as item_id',
                'i.codigo',
                'i.nombre',
                'i.categoria_id',
                'i.marca_id',
                DB::raw('SUM(ssd.cantidad_despachada) as total_despachado'),
                DB::raw('COUNT(DISTINCT ss.id) as total_solicitudes'),
                DB::raw('COUNT(DISTINCT u.id) as usuarios_distintos'),
                DB::raw('COUNT(DISTINCT d.id) as departamentos_distintos')
            )
            ->whereBetween('ss.fecha_solicitud', [$desde, $hasta])
            ->where('ss.estado', 'APROBADO')
            ->groupBy('i.id', 'i.codigo', 'i.nombre', 'i.categoria_id', 'i.marca_id');

        if (isset($filtros['item_id'])) {
            $query->where('i.id', $filtros['item_id']);
        }

        if (isset($filtros['categoria_id'])) {
            $query->where('i.categoria_id', $filtros['categoria_id']);
        }

        if (isset($filtros['marca_id'])) {
            $query->where('i.marca_id', $filtros['marca_id']);
        }

        $despachos = $query->orderBy('total_despachado', 'desc')->get();

        $detallePorUsuario = DB::table('solicitud_suministro_detalle as ssd')
            ->join('solicitud_suministros as ss', 'ssd.solicitud_id', '=', 'ss.id')
            ->join('users as u', 'ss.user_id', '=', 'u.id')
            ->join('items as i', 'ssd.item_id', '=', 'i.id')
            ->select(
                'u.name as usuario',
                'i.nombre as item',
                DB::raw('SUM(ssd.cantidad_despachada) as cantidad')
            )
            ->whereBetween('ss.fecha_solicitud', [$desde, $hasta])
            ->where('ss.estado', 'APROBADO')
            ->groupBy('u.id', 'u.name', 'i.id', 'i.nombre')
            ->orderBy('cantidad', 'desc')
            ->get();

        return [
            'despachos' => $despachos,
            'detalle_usuarios' => $detallePorUsuario,
            'total_items_despachados' => $despachos->sum('total_despachado'),
            'total_solicitudes' => $despachos->sum('total_solicitudes')
        ];
    }

    private function generarPDF($datos, $filtros)
    {
        $pdf = Pdf::loadView('admin.reportes.items.pdf', [
            'datos' => $datos,
            'filtros' => $filtros,
            'fecha_generacion' => now()
        ]);

        $pdf->setPaper('A4', 'landscape');

        $nombreArchivo = 'reporte_items_' . $filtros['tipo_reporte'] . '_' . date('YmdHis') . '.pdf';

        return $pdf->download($nombreArchivo);
    }

    private function generarExcel($datos, $filtros)
    {
        $nombreArchivo = 'reporte_items_' . $filtros['tipo_reporte'] . '_' . date('YmdHis') . '.xlsx';

        return Excel::download(
            new ReporteItemsExport($datos, $filtros),
            $nombreArchivo
        );
    }

    public function registrarMovimiento($data)
    {
        try {
            ReporteMovimientoItem::create([
                'item_id' => $data['item_id'],
                'tipo_movimiento' => $data['tipo_movimiento'],
                'documento_referencia' => $data['documento_referencia'] ?? null,
                'bodega_origen_id' => $data['bodega_origen_id'] ?? null,
                'bodega_destino_id' => $data['bodega_destino_id'] ?? null,
                'cantidad' => $data['cantidad'],
                'stock_anterior' => $data['stock_anterior'],
                'stock_nuevo' => $data['stock_nuevo'],
                'user_id' => auth()->id(),
                'observaciones' => $data['observaciones'] ?? null,
                'fecha_movimiento' => now()
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error('Error registrando movimiento: ' . $e->getMessage());
            return false;
        }
    }
}