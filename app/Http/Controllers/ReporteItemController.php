<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\Bodega;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Departamento;
use App\Models\SolicitudCompra;
use App\Models\SolicitudSuministro;
use App\Models\SolicitudTemporal;
use App\Models\Movimiento;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MovimientosExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReporteItemController extends Controller
{
    public function index()
    {
        $items = Item::with('marca')->orderBy('nombre')->get();
        $bodegas = Bodega::orderBy('nombre')->get();
        $categorias = Categoria::orderBy('nombre')->get();
        $marcas = Marca::orderBy('nombre')->get();
        $departamentos = Departamento::orderBy('nombre')->get();

        return view('admin.reportes.items.index', compact(
            'items',
            'bodegas',
            'categorias',
            'marcas',
            'departamentos'
        ));
    }

    public function vistaPrevia(Request $request)
    {
        Log::info('🔍 Iniciando vista previa de reportes');
        Log::info('📋 Filtros:', $request->all());

        $movimientos = $this->obtenerMovimientos($request);

        Log::info("📊 Total movimientos encontrados: {$movimientos->count()}");

        if ($movimientos->isEmpty()) {
            return '<div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> 
                No se encontraron movimientos para los filtros seleccionados.
            </div>';
        }

        $totales = [
            'total_entradas' => $movimientos->where('tipo_movimiento', 'ENTRADA')->sum('cantidad'),
            'total_salidas' => $movimientos->where('tipo_movimiento', 'SALIDA')->sum('cantidad'),
            'total_transferencias_internas' => $movimientos->where('tipo_movimiento', 'TRANSFERENCIA_INTERNA')->sum('cantidad'),
            'total_transferencias_bodegas' => $movimientos->where('tipo_movimiento', 'TRANSFERENCIA_BODEGA')->sum('cantidad'),
            'valor_entradas' => $movimientos->where('tipo_movimiento', 'ENTRADA')->sum('subtotal'),
            'valor_salidas' => $movimientos->where('tipo_movimiento', 'SALIDA')->sum('subtotal'),
        ];

        return view('admin.reportes.items.vista_previa', compact('movimientos', 'totales'));
    }

    private function obtenerMovimientos(Request $request)
    {
        $fechaDesde = $request->fecha_desde . ' 00:00:00';
        $fechaHasta = $request->fecha_hasta . ' 23:59:59';
        $movimientos = collect();

        // 🔥 Si selecciona "Ninguno" en tipo_documento o tipo_movimiento, retornar vacío
        if ($request->tipo_documento === 'NONE' || $request->tipo_movimiento === 'NONE') {
            return $movimientos;
        }

        // 1️⃣ SOLICITUDES DE COMPRA (ENTRADAS)
        if (!$request->filled('tipo_documento') || $request->tipo_documento === '' || $request->tipo_documento === 'ALL' || $request->tipo_documento === 'REQC') {
            if (!$request->filled('tipo_movimiento') || $request->tipo_movimiento === '' || $request->tipo_movimiento === 'ALL' || $request->tipo_movimiento === 'ENTRADA') {
                try {
                    $compras = SolicitudCompra::with(['detalles.item.categoria', 'detalles.item.marca', 'usuario'])
                        ->where('estado', 'Recibido')
                        ->whereBetween('created_at', [$fechaDesde, $fechaHasta])
                        ->get();

                    foreach ($compras as $compra) {
                        foreach ($compra->detalles as $detalle) {
                            if ($this->aplicarFiltros($detalle->item, $request)) {
                                $departamento = 'N/A';
                                if ($compra->usuario && method_exists($compra->usuario, 'departamento')) {
                                    $dept = $compra->usuario->departamento;
                                    $departamento = $dept ? $dept->nombre : 'N/A';
                                }

                                $movimientos->push([
                                    'fecha_movimiento' => $compra->created_at,
                                    'tipo_documento' => 'REQC',
                                    'numero_documento' => $compra->codigo,
                                    'tipo_movimiento' => 'ENTRADA',
                                    'item_codigo' => $detalle->item->codigo,
                                    'item_nombre' => $detalle->item->nombre,
                                    'categoria' => $detalle->item->categoria->nombre ?? 'N/A',
                                    'marca' => $detalle->item->marca->nombre ?? 'N/A',
                                    'cantidad' => $detalle->cantidad,
                                    'precio_unitario' => 0,
                                    'subtotal' => 0,
                                    'bodega' => 'Bodega Matriz',
                                    'departamento' => $departamento,
                                    'usuario' => $compra->usuario->name ?? 'N/A',
                                    'observaciones' => $compra->descripcion ?? '',
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('⚠️ Error al consultar solicitudes de compra: ' . $e->getMessage());
                }
            }
        }

        // 2️⃣ SOLICITUDES DE SUMINISTRO (SALIDAS)
        if (!$request->filled('tipo_documento') || $request->tipo_documento === '' || $request->tipo_documento === 'ALL' || $request->tipo_documento === 'REQI') {
            if (!$request->filled('tipo_movimiento') || $request->tipo_movimiento === '' || $request->tipo_movimiento === 'ALL' || $request->tipo_movimiento === 'SALIDA') {
                try {
                    $suministros = SolicitudSuministro::with(['detalles.item.categoria', 'detalles.item.marca', 'detalles.bodega', 'usuario.departamento'])
                        ->where('estado', 'Despachado')
                        ->whereBetween('updated_at', [$fechaDesde, $fechaHasta])
                        ->get();

                    foreach ($suministros as $suministro) {
                        foreach ($suministro->detalles as $detalle) {
                            if ($this->aplicarFiltros($detalle->item, $request, $detalle->bodega_id)) {
                                $movimientos->push([
                                    'fecha_movimiento' => $suministro->updated_at,
                                    'tipo_documento' => 'REQI',
                                    'numero_documento' => $suministro->codigo,
                                    'tipo_movimiento' => 'SALIDA',
                                    'item_codigo' => $detalle->item->codigo,
                                    'item_nombre' => $detalle->item->nombre,
                                    'categoria' => $detalle->item->categoria->nombre ?? 'N/A',
                                    'marca' => $detalle->item->marca->nombre ?? 'N/A',
                                    'cantidad' => $detalle->cantidad,
                                    'precio_unitario' => 0,
                                    'subtotal' => 0,
                                    'bodega' => $detalle->bodega->nombre ?? 'N/A',
                                    'departamento' => $suministro->usuario->departamento->nombre ?? 'N/A',
                                    'usuario' => $suministro->usuario->name ?? 'N/A',
                                    'observaciones' => $suministro->observacion_despacho ?? '',
                                ]);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('⚠️ Error al consultar solicitudes de suministro: ' . $e->getMessage());
                }
            }
        }

        // 3️⃣ SOLICITUDES TEMPORALES
        if (!$request->filled('tipo_documento') || $request->tipo_documento === '' || $request->tipo_documento === 'ALL' || $request->tipo_documento === 'TEMP') {
            try {
                $temporales = SolicitudTemporal::with(['user.departamento', 'bodega'])
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta])
                    ->get();

                foreach ($temporales as $temporal) {
                    if ((!$request->filled('bodega_id') || $request->bodega_id === '' || $request->bodega_id === 'ALL') || $request->bodega_id == $temporal->bodega_id) {
                        $movimientos->push([
                            'fecha_movimiento' => $temporal->created_at,
                            'tipo_documento' => 'TEMP',
                            'numero_documento' => $temporal->codigo,
                            'tipo_movimiento' => 'TEMPORAL',
                            'item_codigo' => 'N/A',  // 🔥 CAMBIADO
                            'item_nombre' => 'N/A',  // 🔥 CAMBIADO
                            'categoria' => 'N/A',    // 🔥 CAMBIADO
                            'marca' => 'N/A',        // 🔥 CAMBIADO
                            'cantidad' => 0,
                            'precio_unitario' => 0,
                            'subtotal' => 0,
                            'bodega' => $temporal->bodega->nombre ?? 'N/A',
                            'departamento' => $temporal->user->departamento->nombre ?? 'N/A',
                            'usuario' => $temporal->user->name ?? 'N/A',
                            'observaciones' => $temporal->descripcion ?? '',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar solicitudes temporales: ' . $e->getMessage());
            }
        }

        // 4️⃣ TRANSFERENCIAS/REUBICACIONES
        if (!$request->filled('tipo_documento') || $request->tipo_documento === '' || $request->tipo_documento === 'ALL' || $request->tipo_documento === 'TRF') {
            try {
                $transferencias = Movimiento::with(['item.categoria', 'item.marca', 'bodegaOrigen', 'bodegaDestino', 'usuario.departamento'])
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta])
                    ->get();

                foreach ($transferencias as $mov) {
                    $tipoMov = ($mov->bodega_origen_id == $mov->bodega_destino_id)
                        ? 'TRANSFERENCIA_INTERNA'
                        : 'TRANSFERENCIA_BODEGA';

                    if ($request->filled('tipo_movimiento') && $request->tipo_movimiento !== '' && $request->tipo_movimiento !== 'ALL' && $request->tipo_movimiento !== $tipoMov) {
                        continue;
                    }

                    if ($this->aplicarFiltros($mov->item, $request, $mov->bodega_origen_id)) {
                        $movimientos->push([
                            'fecha_movimiento' => $mov->created_at,
                            'tipo_documento' => 'TRF',
                            'numero_documento' => 'MOV-' . $mov->id,
                            'tipo_movimiento' => $tipoMov,
                            'item_codigo' => $mov->item->codigo,
                            'item_nombre' => $mov->item->nombre,
                            'categoria' => $mov->item->categoria->nombre ?? 'N/A',
                            'marca' => $mov->item->marca->nombre ?? 'N/A',
                            'cantidad' => $mov->cantidad,
                            'precio_unitario' => 0,
                            'subtotal' => 0,
                            'bodega' => $mov->bodegaOrigen->nombre ?? 'N/A',
                            'bodega_destino' => $mov->bodegaDestino->nombre ?? 'N/A',
                            'departamento' => $mov->usuario->departamento->nombre ?? 'N/A',
                            'usuario' => $mov->usuario->name ?? 'Sistema',
                            'observaciones' => $mov->observaciones ?? '',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar transferencias: ' . $e->getMessage());
            }
        }

        // Ordenar por fecha descendente
        return $movimientos->sortByDesc('fecha_movimiento')->values();
    }

    private function aplicarFiltros($item, $request, $bodegaId = null)
    {
        // Filtro por item específico
        if ($request->filled('item_id') && $request->item_id !== '' && $request->item_id !== 'ALL' && $item->id != $request->item_id) {
            return false;
        }

        // Filtro por bodega
        if ($request->filled('bodega_id') && $request->bodega_id !== '' && $request->bodega_id !== 'ALL' && $bodegaId && $bodegaId != $request->bodega_id) {
            return false;
        }

        // Filtro por categoría
        if ($request->filled('categoria_id') && $request->categoria_id !== '' && $request->categoria_id !== 'ALL' && $item->categoria_id != $request->categoria_id) {
            return false;
        }

        // Filtro por marca
        if ($request->filled('marca_id') && $request->marca_id !== '' && $request->marca_id !== 'ALL' && $item->marca_id != $request->marca_id) {
            return false;
        }

        return true;
    }

    public function generarReporte(Request $request)
    {
        $request->validate([
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde',
            'formato' => 'required|in:pdf,excel'
        ]);

        $movimientos = $this->obtenerMovimientos($request);

        if ($request->formato === 'pdf') {
            return $this->generarPDF($movimientos, $request);
        } else {
            return $this->generarExcel($movimientos, $request);
        }
    }

    private function generarPDF($movimientos, $request)
    {
        $totales = [
            'total_entradas' => $movimientos->where('tipo_movimiento', 'ENTRADA')->sum('cantidad'),
            'total_salidas' => $movimientos->where('tipo_movimiento', 'SALIDA')->sum('cantidad'),
            'valor_entradas' => $movimientos->where('tipo_movimiento', 'ENTRADA')->sum('subtotal'),
            'valor_salidas' => $movimientos->where('tipo_movimiento', 'SALIDA')->sum('subtotal'),
        ];

        $filtros = $this->obtenerFiltrosAplicados($request);

        $pdf = PDF::loadView('admin.reportes.items.pdf', compact('movimientos', 'totales', 'filtros'));

        return $pdf->stream('reporte_movimientos_' . date('Y-m-d_His') . '.pdf');
    }

    private function generarExcel($movimientos, $request)
    {
        $filtros = $this->obtenerFiltrosAplicados($request);

        return Excel::download(
            new MovimientosExport($movimientos, $filtros),
            'reporte_movimientos_' . date('Y-m-d_His') . '.xlsx'
        );
    }

    private function obtenerFiltrosAplicados(Request $request)
    {
        $filtros = [
            'fecha_desde' => $request->fecha_desde,
            'fecha_hasta' => $request->fecha_hasta,
        ];

        if ($request->filled('tipo_documento')) {
            $tipos = [
                'REQC' => 'Solicitud de Compra',
                'REQI' => 'Solicitud de Suministro',
                'TEMP' => 'Solicitud Temporal',
                'TRF' => 'Transferencias'
            ];
            $filtros['tipo_documento'] = $tipos[$request->tipo_documento] ?? $request->tipo_documento;
        }

        if ($request->filled('tipo_movimiento')) {
            $filtros['tipo_movimiento'] = $request->tipo_movimiento;
        }

        if ($request->filled('item_id')) {
            $item = Item::find($request->item_id);
            $filtros['item'] = $item ? $item->nombre : null;
        }

        if ($request->filled('bodega_id')) {
            $bodega = Bodega::find($request->bodega_id);
            $filtros['bodega'] = $bodega ? $bodega->nombre : null;
        }

        if ($request->filled('categoria_id')) {
            $categoria = Categoria::find($request->categoria_id);
            $filtros['categoria'] = $categoria ? $categoria->nombre : null;
        }

        if ($request->filled('marca_id')) {
            $marca = Marca::find($request->marca_id);
            $filtros['marca'] = $marca ? $marca->nombre : null;
        }

        if ($request->filled('departamento_id')) {
            $departamento = Departamento::find($request->departamento_id);
            $filtros['departamento'] = $departamento ? $departamento->nombre : null;
        }

        return $filtros;
    }
}