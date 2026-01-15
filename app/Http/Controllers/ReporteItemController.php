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
use App\Models\Transferencia;
use App\Models\Inventario;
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

        // 🔥 CALCULAR STOCKS CRONOLÓGICAMENTE
        $movimientos = $this->calcularStocksCronologicos($movimientos, $request);

        // Agrupar solo los documentos OP para la vista
        $movimientosAgrupados = $movimientos->groupBy(function ($mov) {
            if ($mov['tipo_documento'] === 'OP') {
                return 'OP-' . $mov['numero_documento'];
            }
            return uniqid();
        });

        Log::info("📊 Total movimientos encontrados: {$movimientosAgrupados->count()}");

        if ($movimientosAgrupados->isEmpty()) {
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

        // Pasar ambas variables: movimientos sin agrupar (para el modal) y agrupados (para la tabla)
        return view('admin.reportes.items.vista_previa', compact('movimientos', 'movimientosAgrupados', 'totales'));
    }

    /**
     * 🔥 CÁLCULO CORRECTO DE STOCKS
     * Parte del stock ACTUAL del inventario y calcula hacia atrás en el tiempo
     */
    private function calcularStocksCronologicos($movimientos, $request)
    {
        if ($movimientos->isEmpty()) {
            return $movimientos;
        }

        // 1️⃣ Ordenar del MÁS RECIENTE al MÁS ANTIGUO
        $movimientosArray = $movimientos
            ->sortByDesc('fecha_movimiento')
            ->values()
            ->toArray();

        // 2️⃣ Obtener el stock ACTUAL del inventario (punto de partida)
        $stocksPorItemBodega = [];

        foreach ($movimientosArray as $index => $movimiento) {
            // ❌ TEMP no afecta stock
            if (($movimiento['tipo_documento'] ?? '') === 'TEMP') {
                $movimientosArray[$index]['stock_anterior'] = null;
                $movimientosArray[$index]['stock_actual'] = null;
                $movimientosArray[$index]['subtotal'] = 0;
                continue;
            }

            $itemId = $movimiento['item_id'];
            $bodegaId = $movimiento['bodega_id'] ?? 1;
            $key = "{$itemId}_{$bodegaId}";

            // 3️⃣ Inicializar stock ACTUAL desde el inventario (solo la primera vez)
            if (!isset($stocksPorItemBodega[$key])) {
                $inventario = Inventario::where('item_id', $itemId)
                    ->where('bodega_id', $bodegaId)
                    ->where('estado', 1)
                    ->first();

                $stocksPorItemBodega[$key] = $inventario ? $inventario->stock : 0;
            }

            // 4️⃣ El stock ACTUAL es el que tenemos AHORA (antes de procesar este movimiento hacia atrás)
            $stockActual = $stocksPorItemBodega[$key];

            // 5️⃣ Calcular el stock ANTERIOR según el tipo de movimiento
            // Como vamos del presente al pasado, invertimos la lógica:
            if ($movimiento['tipo_movimiento'] === 'ENTRADA') {
                // Si fue una ENTRADA, antes tenía MENOS
                // Stock Anterior = Stock Actual - Cantidad Entrante
                $stockAnterior = max(0, $stockActual - $movimiento['cantidad']);
            } elseif (
                in_array($movimiento['tipo_movimiento'], [
                    'SALIDA',
                    'TRANSFERENCIA_BODEGA',
                    'TRANSFERENCIA_INTERNA'
                ])
            ) {
                // Si fue una SALIDA, antes tenía MÁS
                // Stock Anterior = Stock Actual + Cantidad Saliente
                $stockAnterior = $stockActual + $movimiento['cantidad'];
            } else {
                $stockAnterior = $stockActual;
            }

            // 6️⃣ Actualizar el stock "actual" para el siguiente movimiento (que es más antiguo)
            $stocksPorItemBodega[$key] = $stockAnterior;

            // 7️⃣ Asignar valores al movimiento
            $movimientosArray[$index]['stock_anterior'] = $stockAnterior;
            $movimientosArray[$index]['stock_actual'] = $stockActual;

            // 8️⃣ SUBTOTAL = precio_unitario * stock_actual
            $precioUnitario = $movimiento['precio_unitario'] ?? 0;
            $movimientosArray[$index]['subtotal'] = $precioUnitario * $stockActual;
        }

        // 9️⃣ Reordenar de MÁS ANTIGUO a MÁS RECIENTE para mostrar
        $movimientosArray = array_reverse($movimientosArray);

        return collect($movimientosArray);
    }

    private function obtenerMovimientos(Request $request)
    {
        $fechaDesde = $request->fecha_desde . ' 00:00:00';
        $fechaHasta = $request->fecha_hasta . ' 23:59:59';
        $movimientos = collect();

        // Si selecciona "Ninguno" en tipo_documento, retornar vacío
        if ($request->tipo_documento === 'NONE') {
            return $movimientos;
        }

        // 1️⃣ REQC - SOLICITUDES DE COMPRA (ENTRADAS)
        // Solo ejecutar si NO hay filtro de tipo, o si el filtro es ALL o REQC
        $debeTraerCompras = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'REQC';

        if ($debeTraerCompras) {
            try {
                $query = SolicitudCompra::with(['detalles.item.categoria', 'detalles.item.marca', 'usuario.departamento'])
                    ->where('estado', 'Recibido')
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta]);

                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                // 🔥 FILTRO POR ITEM: Si se selecciona un item específico, filtrar por él
                if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('item_id', $request->item_id);
                    });
                }

                $compras = $query->get();

                foreach ($compras as $compra) {
                    foreach ($compra->detalles as $detalle) {
                        if ($this->aplicarFiltros($detalle->item, $request, $detalle->bodega_id ?? 1)) {
                            $departamento = 'N/A';
                            if ($compra->usuario && $compra->usuario->departamento) {
                                $departamento = $compra->usuario->departamento->nombre;
                            }

                            $precioUnitario = $detalle->item->precio ?? 0;

                            $movimientos->push([
                                'fecha_movimiento' => $compra->created_at,
                                'tipo_documento' => 'REQC',
                                'numero_documento' => $compra->codigo,
                                'codigo_operacion' => null,
                                'tipo_movimiento' => 'ENTRADA',
                                'item_id' => $detalle->item_id,
                                'item_codigo' => $detalle->item->codigo,
                                'item_nombre' => $detalle->item->nombre,
                                'categoria' => $detalle->item->categoria->nombre ?? 'N/A',
                                'marca' => $detalle->item->marca->nombre ?? 'N/A',
                                'cantidad' => $detalle->cantidad,
                                'precio_unitario' => $precioUnitario,
                                'subtotal' => 0,
                                'stock_anterior' => 0,
                                'stock_actual' => 0,
                                'bodega_id' => $detalle->bodega_id ?? 1,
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

        // 2️⃣ REQI - SOLICITUDES DE SUMINISTRO (SALIDAS) y OP
        // 🔥 LÓGICA MEJORADA: Si filtro OP o REQI, traer AMBOS tipos relacionados
        // Solo ejecutar si NO hay filtro de tipo, o si el filtro es ALL, REQI, o OP
        $debeTraerSuministros = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'REQI' ||
            $request->tipo_documento === 'OP';

        if ($debeTraerSuministros) {
            try {
                $query = SolicitudSuministro::with(['detalles.item.categoria', 'detalles.item.marca', 'detalles.bodega', 'usuario.departamento'])
                    ->where('estado', 'Despachado')
                    ->whereBetween('updated_at', [$fechaDesde, $fechaHasta]);

                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                // 🔥 FILTRO POR ITEM: Si se selecciona un item específico, filtrar por él
                if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('item_id', $request->item_id);
                    });
                }

                // 🔥 NUEVA LÓGICA: Si filtro por OP o REQI, traer todos los relacionados
                if ($request->tipo_documento === 'OP') {
                    // Traer todas las solicitudes que tengan código de operación
                    $query->whereNotNull('codigo_operacion')
                        ->where('codigo_operacion', '!=', '');
                } elseif ($request->tipo_documento === 'REQI') {
                    // Obtener códigos de operación únicos que existen
                    $codigosOP = SolicitudSuministro::where('estado', 'Despachado')
                        ->whereBetween('updated_at', [$fechaDesde, $fechaHasta])
                        ->whereNotNull('codigo_operacion')
                        ->where('codigo_operacion', '!=', '')
                        ->distinct()
                        ->pluck('codigo_operacion');

                    // Si hay códigos OP, incluir todos los REQI (con o sin OP) que compartan esos códigos
                    if ($codigosOP->isNotEmpty()) {
                        $query->where(function ($q) use ($codigosOP) {
                            $q->whereIn('codigo_operacion', $codigosOP)
                                ->orWhere(function ($subQ) {
                                    $subQ->whereNull('codigo_operacion')
                                        ->orWhere('codigo_operacion', '');
                                });
                        });
                    } else {
                        // Si no hay OP, solo traer REQI sin código
                        $query->where(function ($q) {
                            $q->whereNull('codigo_operacion')
                                ->orWhere('codigo_operacion', '');
                        });
                    }
                }

                $suministros = $query->get();

                foreach ($suministros as $suministro) {
                    $esOP = !empty($suministro->codigo_operacion);

                    foreach ($suministro->detalles as $detalle) {
                        if ($this->aplicarFiltros($detalle->item, $request, $detalle->bodega_id)) {
                            $precioUnitario = $detalle->item->precio ?? 0;

                            $movimientos->push([
                                'fecha_movimiento' => $suministro->updated_at,
                                'tipo_documento' => $esOP ? 'OP' : 'REQI',
                                'numero_documento' => $suministro->codigo,
                                'codigo_operacion' => $suministro->codigo_operacion ?? null,
                                'tipo_movimiento' => 'SALIDA',
                                'item_id' => $detalle->item_id,
                                'item_codigo' => $detalle->item->codigo,
                                'item_nombre' => $detalle->item->nombre,
                                'categoria' => $detalle->item->categoria->nombre ?? 'N/A',
                                'marca' => $detalle->item->marca->nombre ?? 'N/A',
                                'cantidad' => $detalle->cantidad,
                                'precio_unitario' => $precioUnitario,
                                'subtotal' => 0,
                                'stock_anterior' => 0,
                                'stock_actual' => 0,
                                'bodega_id' => $detalle->bodega_id,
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

        // 3️⃣ TEMP - SOLICITUDES TEMPORALES
        // Solo ejecutar si NO hay filtro de tipo, o si el filtro es ALL o TEMP
        // 🔥 IMPORTANTE: Si hay filtro de item, categoría o marca, NO traer TEMP porque no tienen esos datos
        $debeTraerTemporales = (!$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'TEMP') &&
            (!$request->filled('item_id') || $request->item_id === 'ALL') &&
            (!$request->filled('categoria_id') || $request->categoria_id === 'ALL') &&
            (!$request->filled('marca_id') || $request->marca_id === 'ALL');

        if ($debeTraerTemporales) {
            try {
                $query = SolicitudTemporal::with(['user.departamento', 'bodega'])
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta]);

                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $query->where('bodega_id', $request->bodega_id);
                }

                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('user', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                $temporales = $query->get();

                foreach ($temporales as $temporal) {
                    $movimientos->push([
                        'fecha_movimiento' => $temporal->created_at,
                        'tipo_documento' => 'TEMP',
                        'numero_documento' => $temporal->codigo,
                        'codigo_operacion' => null,
                        'tipo_movimiento' => 'TEMPORAL',
                        'item_id' => null,
                        'item_codigo' => 'N/A',
                        'item_nombre' => 'N/A',
                        'categoria' => 'N/A',
                        'marca' => 'N/A',
                        'cantidad' => 0,
                        'precio_unitario' => 0,
                        'subtotal' => 0,
                        'stock_anterior' => null,
                        'stock_actual' => null,
                        'bodega_id' => $temporal->bodega_id,
                        'bodega' => $temporal->bodega->nombre ?? 'N/A',
                        'departamento' => $temporal->user->departamento->nombre ?? 'N/A',
                        'usuario' => $temporal->user->name ?? 'N/A',
                        'observaciones' => $temporal->descripcion ?? '',
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar solicitudes temporales: ' . $e->getMessage());
            }
        }

        // 4️⃣ TRF - TRANSFERENCIAS
        // Solo ejecutar si NO hay filtro de tipo, o si el filtro es ALL o TRF
        $debeTraerTransferencias = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'TRF';

        if ($debeTraerTransferencias) {
            try {
                $query = Transferencia::with(['item.categoria', 'item.marca', 'bodegaOrigen', 'bodegaDestino', 'usuarioAuditoria.departamento'])
                    ->where('estado', true)
                    ->whereBetween('fecha_transferencia', [$fechaDesde, $fechaHasta]);

                $transferencias = $query->get();

                foreach ($transferencias as $transf) {
                    $tipoMov = ($transf->bodega_origen_id == $transf->bodega_destino_id)
                        ? 'TRANSFERENCIA_INTERNA'
                        : 'TRANSFERENCIA_BODEGA';

                    if ($request->filled('subtipo_transferencia') && $request->subtipo_transferencia !== 'ALL') {
                        if ($request->subtipo_transferencia !== $tipoMov) {
                            continue;
                        }
                    }

                    if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                        if (
                            !$transf->usuarioAuditoria ||
                            !$transf->usuarioAuditoria->departamento ||
                            $transf->usuarioAuditoria->departamento->id != $request->departamento_id
                        ) {
                            continue;
                        }
                    }

                    if ($this->aplicarFiltros($transf->item, $request, $transf->bodega_origen_id)) {
                        $precioUnitario = $transf->item->precio ?? 0;

                        $movimientos->push([
                            'fecha_movimiento' => $transf->fecha_transferencia,
                            'tipo_documento' => 'TRF',
                            'numero_documento' => $transf->codigo_transferencia,
                            'codigo_operacion' => null,
                            'tipo_movimiento' => $tipoMov,
                            'item_id' => $transf->item_id,
                            'item_codigo' => $transf->item->codigo,
                            'item_nombre' => $transf->item->nombre,
                            'categoria' => $transf->item->categoria->nombre ?? 'N/A',
                            'marca' => $transf->item->marca->nombre ?? 'N/A',
                            'cantidad' => $transf->cantidad,
                            'precio_unitario' => $precioUnitario,
                            'subtotal' => 0,
                            'stock_anterior' => 0,
                            'stock_actual' => 0,
                            'bodega_id' => $transf->bodega_origen_id,
                            'bodega' => $transf->bodegaOrigen->nombre ?? 'N/A',
                            'bodega_destino' => $transf->bodegaDestino->nombre ?? 'N/A',
                            'departamento' => $transf->usuarioAuditoria->departamento->nombre ?? 'N/A',
                            'usuario' => $transf->usuarioAuditoria->name ?? 'Sistema',
                            'observaciones' => 'Transferencia completada',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar transferencias: ' . $e->getMessage());
            }
        }

        return $movimientos->sortBy('fecha_movimiento')->values();
    }

    private function aplicarFiltros($item, $request, $bodegaId = null)
    {
        if ($request->filled('item_id') && $request->item_id !== 'ALL' && $item->id != $request->item_id) {
            return false;
        }

        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL' && $bodegaId && $bodegaId != $request->bodega_id) {
            return false;
        }

        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL' && $item->categoria_id != $request->categoria_id) {
            return false;
        }

        if ($request->filled('marca_id') && $request->marca_id !== 'ALL' && $item->marca_id != $request->marca_id) {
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

        // 🔥 CALCULAR STOCKS ANTES DE GENERAR REPORTES
        $movimientos = $this->calcularStocksCronologicos($movimientos, $request);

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

        if ($request->filled('tipo_documento') && $request->tipo_documento !== 'ALL') {
            $tipos = [
                'REQC' => 'Solicitud de Compra (Entradas)',
                'REQI' => 'Solicitud de Suministro (Salidas)',
                'TEMP' => 'Solicitud Temporal',
                'TRF' => 'Transferencias',
                'OP' => 'Orden de Producción'
            ];
            $filtros['tipo_documento'] = $tipos[$request->tipo_documento] ?? $request->tipo_documento;
        }

        if ($request->filled('subtipo_transferencia') && $request->subtipo_transferencia !== 'ALL') {
            $subtipos = [
                'TRANSFERENCIA_INTERNA' => 'Transferencias Internas (Misma Bodega)',
                'TRANSFERENCIA_BODEGA' => 'Transferencias Entre Bodegas'
            ];
            $filtros['subtipo_transferencia'] = $subtipos[$request->subtipo_transferencia];
        }

        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
            $item = Item::find($request->item_id);
            $filtros['item'] = $item ? $item->nombre : null;
        }

        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
            $bodega = Bodega::find($request->bodega_id);
            $filtros['bodega'] = $bodega ? $bodega->nombre : null;
        }

        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
            $categoria = Categoria::find($request->categoria_id);
            $filtros['categoria'] = $categoria ? $categoria->nombre : null;
        }

        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
            $marca = Marca::find($request->marca_id);
            $filtros['marca'] = $marca ? $marca->nombre : null;
        }

        if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
            $departamento = Departamento::find($request->departamento_id);
            $filtros['departamento'] = $departamento ? $departamento->nombre : null;
        }

        return $filtros;
    }
}