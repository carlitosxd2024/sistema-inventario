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
use App\Models\Devolucion;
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
        $items = Item::with('marca')->orderBy('id')->get();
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

        //  OBTENER MOVIMIENTOS CON FILTROS APLICADOS
        $movimientos = $this->obtenerMovimientos($request);

        // 🔥 FILTRAR POR BODEGA DESPUÉS DE CONSTRUIR TODOS LOS MOVIMIENTOS
        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL' && $request->bodega_id !== '') {
            $bodegaFiltro = (int) $request->bodega_id;
            $movimientos = $movimientos->filter(function ($mov) use ($bodegaFiltro) {
                return in_array($bodegaFiltro, $mov['bodegas_involucradas'] ?? []);
            })->values();
        }

        //  CALCULAR STOCKS CRONOLÓGICOS
        $movimientosCalculados = $this->calcularStocksCronologicos($movimientos, $request);

        // Agrupar solo los documentos OP para la vista
        $movimientosAgrupados = $movimientosCalculados->groupBy(function ($mov) {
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
            'total_entradas' => $movimientosCalculados->where('tipo_movimiento', 'ENTRADA')->sum('cantidad'),
            'total_salidas' => $movimientosCalculados->where('tipo_movimiento', 'SALIDA')->sum('cantidad'),
            'total_transferencias_internas' => $movimientosCalculados->where('tipo_movimiento', 'TRANSFERENCIA_INTERNA')->sum('cantidad'),
            'total_transferencias_bodegas' => $movimientosCalculados->where('tipo_movimiento', 'TRANSFERENCIA_BODEGA')->sum('cantidad'),
            'valor_entradas' => $movimientosCalculados->where('tipo_movimiento', 'ENTRADA')->sum('subtotal'),
            'valor_salidas' => $movimientosCalculados->where('tipo_movimiento', 'SALIDA')->sum('subtotal'),
        ];

        return view('admin.reportes.items.vista_previa', compact('movimientos', 'movimientosAgrupados', 'totales'));
    }

    private function calcularStocksCronologicos($movimientos, $request)
    {
        if ($movimientos->isEmpty()) {
            return $movimientos;
        }

        $movimientosArray = $movimientos
            ->sortByDesc('fecha_movimiento')
            ->values()
            ->toArray();

        $itemIds = collect($movimientosArray)
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        // 🔥 OBTENER TODAS LAS BODEGAS INVOLUCRADAS (incluyendo origen y destino de transferencias)
        // Esto es crítico: usamos 'bodegas_involucradas' en lugar de solo 'bodega_id'
        // para que las transferencias muestren AMBAS bodegas (origen Y destino)
        $bodegaIds = collect($movimientosArray)
            ->flatMap(function ($mov) {
                return $mov['bodegas_involucradas'] ?? [];
            })
            ->filter()
            ->unique()
            ->values();

        // 🔍 OBTENER ZONA DE MERMA
        $zonaMerma = \App\Models\Ubicacion::where('bodega_id', 1)
            ->where('tipo', 'ZONA')
            ->where('nombre_principal', 'ZONA DE MERMA')
            ->where('estado', 1)
            ->first();

        Log::info('🎯 Zona de Merma encontrada:', ['id' => $zonaMerma->id ?? 'NO ENCONTRADA']);

        // 📊 OBTENER STOCKS ACTUALES DE INVENTARIO
        $stocksRealesQuery = Inventario::where('estado', 1);

        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
            $stocksRealesQuery->where('item_id', $request->item_id);
        } else {
            $stocksRealesQuery->whereIn('item_id', $itemIds);
        }

        // 🔥 IMPORTANTE: Si hay filtro de bodega específico, filtrar por esa bodega
        // Si NO hay filtro (ALL), traer TODAS las bodegas involucradas en los movimientos
        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL' && $request->bodega_id !== '') {
            $stocksRealesQuery->where('bodega_id', $request->bodega_id);
        } else {
            // Traer stocks de TODAS las bodegas involucradas en los movimientos
            if ($bodegaIds->isNotEmpty()) {
                $stocksRealesQuery->whereIn('bodega_id', $bodegaIds);
            }
        }

        // 🔥 OBTENER STOCKS NORMALES Y DE DEVOLUCIÓN
        $stocksReales = $stocksRealesQuery
            ->get()
            ->mapWithKeys(function ($inv) use ($zonaMerma) {
                $key = "{$inv->item_id}_{$inv->bodega_id}";

                // 🎯 SI ES ZONA DE MERMA, USAR stock_devolucion
                $esZonaMerma = ($zonaMerma && $inv->ubicacion_id == $zonaMerma->id);
                $stockFinal = $esZonaMerma ? (int) ($inv->stock_devolucion ?? 0) : (int) $inv->stock;

                return [
                    $key => [
                        'stock' => $stockFinal,
                        'es_zona_merma' => $esZonaMerma,
                        'ubicacion_id' => $inv->ubicacion_id
                    ]
                ];
            })
            ->toArray();

        Log::info('📊 Stocks reales obtenidos:', $stocksReales);

        $stocksPorItemBodega = collect($stocksReales)->pluck('stock')->toArray();

        foreach ($movimientosArray as $index => $movimiento) {
            if (($movimiento['tipo_documento'] ?? '') === 'TEMP') {
                $movimientosArray[$index]['stock_anterior'] = null;
                $movimientosArray[$index]['stock_actual'] = null;
                $movimientosArray[$index]['subtotal'] = 0;
                continue;
            }
            // 🔴 NO recalcular DEV: ya viene con stock correcto (normal o merma)
            if (($movimiento['tipo_documento'] ?? '') === 'DEV') {
                // Mantener stocks calculados en obtenerMovimientos()
                $movimientosArray[$index]['stock_anterior'] = $movimiento['stock_anterior'];
                $movimientosArray[$index]['stock_actual'] = $movimiento['stock_actual'];

                // ❌ NO tocar $stocksPorItemBodega (no afecta stock normal)
                continue;
            }
            $itemId = $movimiento['item_id'];
            $bodegaId = $movimiento['bodega_id'] ?? 1;

            // 🎯 PARA TRANSFERENCIAS
            if ($movimiento['tipo_documento'] === 'TRF') {

                // 👉 SOLO forzar bodega cuando el usuario filtra UNA bodega
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $bodegaId = (int) $request->bodega_id;
                } else {
                    // 👉 Si es ALL, usar la bodega REAL del movimiento
                    $bodegaId = $movimiento['bodega_id'];
                }
            }

            $key = "{$itemId}_{$bodegaId}";

            // 🔥 SI NO EXISTE, CONSULTAR DINÁMICAMENTE
            if (!isset($stocksPorItemBodega[$key])) {
                // 🎯 PARA DEVOLUCIONES, BUSCAR EN ZONA DE MERMA
                if ($movimiento['tipo_documento'] === 'DEV' && $zonaMerma) {
                    $inventarioZonaMerma = Inventario::where('item_id', $itemId)
                        ->where('bodega_id', $bodegaId)
                        ->where('ubicacion_id', $zonaMerma->id)
                        ->where('estado', 1)
                        ->first();

                    if ($inventarioZonaMerma) {
                        $stocksPorItemBodega[$key] = (int) ($inventarioZonaMerma->stock_devolucion ?? 0);
                        Log::info("🔍 DEV - Stock Devolución encontrado: Item {$itemId}, Stock: {$stocksPorItemBodega[$key]}");
                    } else {
                        $stocksPorItemBodega[$key] = 0;
                    }
                } else {
                    // 🎯 OTROS DOCUMENTOS: Stock normal
                    $stockReal = Inventario::where('item_id', $itemId)
                        ->where('bodega_id', $bodegaId)
                        ->where('estado', 1)
                        ->value('stock');

                    $stocksPorItemBodega[$key] = $stockReal ?? 0;
                }
            }

            //  OBTENER STOCK ACTUAL DE LA BD (Estado DESPUÉS del movimiento)
            $stockDespuesDelMovimiento = $stocksPorItemBodega[$key];
            $cantidad = (int) $movimiento['cantidad'];

            // 🎯 CALCULAR STOCK ANTERIOR (Estado ANTES del movimiento)
            if ($movimiento['tipo_documento'] === 'TRF') {
                $bodegaOrigenId = $movimiento['bodega_id'];
                $bodegaDestinoId = $movimiento['bodega_destino_id'] ?? null;

                if ($bodegaId == $bodegaOrigenId) {
                    $stockAnterior = $stockDespuesDelMovimiento + $cantidad;
                } elseif ($bodegaId == $bodegaDestinoId) {
                    $stockAnterior = max(0, $stockDespuesDelMovimiento - $cantidad);
                } else {
                    $stockAnterior = $stockDespuesDelMovimiento;
                }
            } else {
                switch ($movimiento['tipo_movimiento']) {
                    case 'ENTRADA':
                        // Si es ENTRADA: Stock Anterior = Stock Actual - Cantidad
                        $stockAnterior = max(0, $stockDespuesDelMovimiento - $cantidad);
                        break;

                    case 'SALIDA':
                    case 'TRANSFERENCIA_INTERNA':
                        // Si es SALIDA: Stock Anterior = Stock Actual + Cantidad
                        $stockAnterior = $stockDespuesDelMovimiento + $cantidad;
                        break;

                    default:
                        $stockAnterior = $stockDespuesDelMovimiento;
                        break;
                }
            }

            //  GUARDAR LOS STOCKS EN EL MOVIMIENTO
            $movimientosArray[$index]['stock_anterior'] = $stockAnterior;
            $movimientosArray[$index]['stock_actual'] = $stockDespuesDelMovimiento;

            //  ACTUALIZAR EL ARRAY PARA EL SIGUIENTE MOVIMIENTO (hacia atrás en el tiempo)
            // El siguiente movimiento usará este stock_anterior como su stock_actual
            $stocksPorItemBodega[$key] = $stockAnterior;

            // 🎯 CALCULAR SUBTOTAL
            $precioUnitario = $movimiento['precio_unitario'] ?? 0;
            $movimientosArray[$index]['subtotal'] =
                $movimiento['tipo_movimiento'] === 'ENTRADA'
                ? $precioUnitario * $cantidad
                : 0;

            // 🔍 LOG PARA DEBUGGING
            Log::info("📊 {$movimiento['tipo_documento']} #{$index} - {$movimiento['numero_documento']}", [
                'item_id' => $itemId,
                'cantidad' => $cantidad,
                'tipo_movimiento' => $movimiento['tipo_movimiento'],
                'stock_anterior' => $stockAnterior,
                'stock_actual' => $stockDespuesDelMovimiento,
            ]);
        }

        return collect($movimientosArray)->sortBy('fecha_movimiento')->values();
    }

    private function obtenerMovimientos(Request $request)
    {
        $fechaDesde = $request->fecha_desde . ' 00:00:00';
        $fechaHasta = $request->fecha_hasta . ' 23:59:59';
        $movimientos = collect();

        if ($request->tipo_documento === 'NONE') {
            return $movimientos;
        }

        //  DETERMINAR SI SE DEBE TRAER CADA TIPO DE DOCUMENTO
        $tipoDoc = $request->tipo_documento ?? 'NONE';

        Log::info("🎯 FILTRO TIPO DOCUMENTO: '{$tipoDoc}'", [
            'filled' => $request->filled('tipo_documento'),
            'value' => $request->tipo_documento,
            'bodega_id' => $request->bodega_id,
            'item_id' => $request->item_id,
        ]);

        // 🔥 COMPRAS (REQC)
        $debeTraerCompras = $tipoDoc === 'ALL' || $tipoDoc === 'REQC';

        if ($debeTraerCompras) {
            try {
                $query = SolicitudCompra::with(['detalles.item.categoria', 'detalles.item.marca', 'detalles.bodega', 'usuario.departamento'])
                    ->where('estado', 'Recibido')
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta]);

                // 🔥 FILTROS A NIVEL DE QUERY (solo los que aplican a toda la solicitud)
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                $compras = $query->get();

                Log::info("🔍 REQC encontradas ANTES de filtrar: {$compras->count()}");

                foreach ($compras as $compra) {
                    foreach ($compra->detalles as $detalle) {
                        if ($detalle->cantidad_comprada <= 0) {
                            continue;
                        }

                        // 🔥 FILTROS A NIVEL DE DETALLE (SIN BODEGA)
                        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                            if ($detalle->item_id != $request->item_id) {
                                continue;
                            }
                        }

                        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                            if ($detalle->item->categoria_id != $request->categoria_id) {
                                continue;
                            }
                        }

                        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                            if ($detalle->item->marca_id != $request->marca_id) {
                                continue;
                            }
                        }

                        $departamento = 'N/A';
                        if ($compra->usuario && $compra->usuario->departamento) {
                            $departamento = $compra->usuario->departamento->nombre;
                        }

                        $precioUnitario = $detalle->item->precio ?? 0;
                        $bodegaId = $detalle->bodega_id ?? 1;
                        $bodegaNombre = $detalle->bodega->nombre ?? 'Bodega Matriz';

                        Log::info("✅ Agregando REQC: {$compra->codigo} - Item: {$detalle->item->nombre} - Bodega: {$bodegaNombre} (ID: {$bodegaId})");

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
                            'cantidad' => $detalle->cantidad_comprada,
                            'precio_unitario' => $precioUnitario,
                            'subtotal' => 0,
                            'stock_anterior' => 0,
                            'stock_actual' => 0,
                            'bodega_id' => $bodegaId,
                            'bodega' => $bodegaNombre,
                            'bodegas_involucradas' => [$bodegaId],
                            'departamento' => $departamento,
                            'usuario' => $compra->usuario->name ?? 'N/A',
                            'observaciones' => $compra->descripcion ?? '',
                        ]);
                    }
                }

                Log::info("✅ REQC agregadas DESPUÉS de filtrar: {$movimientos->where('tipo_documento', 'REQC')->count()}");

            } catch (\Exception $e) {
                Log::error('❌ Error al consultar solicitudes de compra: ' . $e->getMessage());
            }
        }

        // 🔥 SUMINISTROS (REQI Y OP)
        $debeTraerSuministros = $tipoDoc === 'ALL' || $tipoDoc === 'REQI' || $tipoDoc === 'OP';

        if ($debeTraerSuministros) {
            try {
                $query = SolicitudSuministro::with(['detalles.item.categoria', 'detalles.item.marca', 'detalles.bodega', 'usuario.departamento'])
                    ->where('estado', 'Despachado')
                    ->whereBetween('updated_at', [$fechaDesde, $fechaHasta]);

                // 🔥 FILTROS A NIVEL DE QUERY
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                //  FILTRAR POR TIPO DE DOCUMENTO
                if ($tipoDoc === 'OP') {
                    $query->whereNotNull('codigo_operacion')
                        ->where('codigo_operacion', '!=', '');
                } elseif ($tipoDoc === 'REQI') {
                    $query->where(function ($q) {
                        $q->whereNull('codigo_operacion')
                            ->orWhere('codigo_operacion', '=', '');
                    });
                }

                $suministros = $query->get();

                Log::info("🔍 REQI/OP encontradas ANTES de filtrar: {$suministros->count()}");

                foreach ($suministros as $suministro) {
                    $esOP = !empty($suministro->codigo_operacion);

                    foreach ($suministro->detalles as $detalle) {
                        // 🔥 FILTROS A NIVEL DE DETALLE (SIN BODEGA)
                        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                            if ($detalle->item_id != $request->item_id) {
                                continue;
                            }
                        }

                        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                            if ($detalle->item->categoria_id != $request->categoria_id) {
                                continue;
                            }
                        }

                        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                            if ($detalle->item->marca_id != $request->marca_id) {
                                continue;
                            }
                        }

                        $precioUnitario = $detalle->item->precio ?? 0;
                        $bodegaId = $detalle->bodega_id;
                        $bodegaNombre = $detalle->bodega->nombre ?? 'N/A';

                        Log::info("✅ Agregando " . ($esOP ? 'OP' : 'REQI') . ": {$suministro->codigo} - Item: {$detalle->item->nombre} - Bodega: {$bodegaNombre} (ID: {$bodegaId})");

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
                            'bodega_id' => $bodegaId,
                            'bodega' => $bodegaNombre,
                            'bodegas_involucradas' => [$bodegaId],
                            'departamento' => $suministro->usuario->departamento->nombre ?? 'N/A',
                            'usuario' => $suministro->usuario->name ?? 'N/A',
                            'observaciones' => $suministro->observacion_despacho ?? '',
                        ]);
                    }
                }

                Log::info("✅ REQI/OP agregadas DESPUÉS de filtrar: {$movimientos->whereIn('tipo_documento', ['REQI', 'OP'])->count()}");

            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar solicitudes de suministro: ' . $e->getMessage());
            }
        }

        // 🔥 TEMPORALES (TEMP)
        // Solo traer TEMP si no hay filtros específicos de item/categoría/marca
        $debeTraerTemporales = ($tipoDoc === 'ALL' || $tipoDoc === 'TEMP') &&
            (!$request->filled('item_id') || $request->item_id === '' || $request->item_id === 'ALL') &&
            (!$request->filled('categoria_id') || $request->categoria_id === '' || $request->categoria_id === 'ALL') &&
            (!$request->filled('marca_id') || $request->marca_id === '' || $request->marca_id === 'ALL');

        if ($debeTraerTemporales) {
            try {
                $query = SolicitudTemporal::with(['user.departamento', 'bodega'])
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta]);

                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('user', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                $temporales = $query->get();

                Log::info("🔍 TEMP encontradas: {$temporales->count()}");

                foreach ($temporales as $temporal) {
                    $bodegaId = $temporal->bodega_id;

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
                        'bodega_id' => $bodegaId,
                        'bodega' => $temporal->bodega->nombre ?? 'N/A',
                        'bodegas_involucradas' => [$bodegaId],
                        'departamento' => $temporal->user->departamento->nombre ?? 'N/A',
                        'usuario' => $temporal->user->name ?? 'N/A',
                        'observaciones' => $temporal->descripcion ?? '',
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar solicitudes temporales: ' . $e->getMessage());
            }
        }

        // 🔥 TRANSFERENCIAS (TRF)
        $debeTraerTransferencias = $tipoDoc === 'ALL' || $tipoDoc === 'TRF';

        if ($debeTraerTransferencias) {
            try {
                $query = Transferencia::with(['item.categoria', 'item.marca', 'bodegaOrigen', 'bodegaDestino', 'usuarioAuditoria.departamento'])
                    ->where('estado', true)
                    ->whereBetween('fecha_transferencia', [$fechaDesde, $fechaHasta]);

                // 🔥 FILTROS A NIVEL DE QUERY
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuarioAuditoria', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                $transferencias = $query->get();

                Log::info("🔍 TRF encontradas ANTES de filtrar: {$transferencias->count()}");

                foreach ($transferencias as $transf) {
                    // 🔥 FILTROS A NIVEL DE ITEM (SIN BODEGA)
                    if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                        if ($transf->item_id != $request->item_id) {
                            continue;
                        }
                    }

                    if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                        if ($transf->item->categoria_id != $request->categoria_id) {
                            continue;
                        }
                    }

                    if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                        if ($transf->item->marca_id != $request->marca_id) {
                            continue;
                        }
                    }

                    $tipoMov = ($transf->bodega_origen_id == $transf->bodega_destino_id)
                        ? 'TRANSFERENCIA_INTERNA'
                        : 'TRANSFERENCIA_BODEGA';

                    if ($request->filled('subtipo_transferencia') && $request->subtipo_transferencia !== 'ALL') {
                        if ($request->subtipo_transferencia !== $tipoMov) {
                            continue;
                        }
                    }

                    $precioUnitario = $transf->item->precio ?? 0;

                    Log::info("✅ Agregando TRF: {$transf->codigo_transferencia} - Item: {$transf->item->nombre} - Origen: {$transf->bodegaOrigen->nombre} (ID: {$transf->bodega_origen_id}) -> Destino: {$transf->bodegaDestino->nombre} (ID: {$transf->bodega_destino_id})");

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
                        'bodega_destino_id' => $transf->bodega_destino_id,
                        'bodegas_involucradas' => [
                            $transf->bodega_origen_id,
                            $transf->bodega_destino_id
                        ],
                        'departamento' => $transf->usuarioAuditoria->departamento->nombre ?? 'N/A',
                        'usuario' => $transf->usuarioAuditoria->name ?? 'Sistema',
                        'observaciones' => 'Transferencia completada',
                    ]);
                }

                Log::info("✅ TRF agregadas DESPUÉS de filtrar: {$movimientos->where('tipo_documento', 'TRF')->count()}");

            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar transferencias: ' . $e->getMessage());
            }
        }

        // 🔥 DEVOLUCIONES (DEV)
        $puedeVerDEV = auth()->user()->hasAnyRole(['BODEGA', 'SUPERVISOR']);
        if (!$puedeVerDEV) {
            if ($request->filled('tipo_documento') && $tipoDoc === 'DEV') {
                return $movimientos;
            }
        }

        $debeTraerDevoluciones = $puedeVerDEV && ($tipoDoc === 'ALL' || $tipoDoc === 'DEV');

        if ($debeTraerDevoluciones) {
            try {
                $query = Devolucion::with([
                    'usuario.departamento',
                    'detalles.item.categoria',
                    'detalles.item.marca',
                    'detalles.bodegaOrigen'
                ])
                    ->whereIn('estado', ['Procesado', 'No Procesado'])
                    ->whereBetween('updated_at', [$fechaDesde, $fechaHasta]);

                // 🔥 FILTROS A NIVEL DE QUERY
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                $devoluciones = $query->get();

                Log::info("🔍 DEV encontradas ANTES de filtrar: {$devoluciones->count()}");

                $zonaMerma = \App\Models\Ubicacion::where('bodega_id', 1)
                    ->where('tipo', 'ZONA')
                    ->where('nombre_principal', 'ZONA DE MERMA')
                    ->where('estado', 1)
                    ->first();

                foreach ($devoluciones as $devolucion) {
                    foreach ($devolucion->detalles as $detalle) {
                        // 🔥 FILTROS A NIVEL DE DETALLE (SIN BODEGA)
                        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                            if ($detalle->item_id != $request->item_id)
                                continue;
                        }

                        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                            if ($detalle->item->categoria_id != $request->categoria_id)
                                continue;
                        }

                        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                            if ($detalle->item->marca_id != $request->marca_id)
                                continue;
                        }

                        $precioUnitario = $detalle->item->precio ?? 0;

                        $bodegaId = 1;
                        $bodegaNombre = 'BODEGA MATRIZ';
                        $esZonaMerma = false;

                        if ($devolucion->estado === 'Procesado') {
                            $bodegaId = $detalle->bodega_origen_id;
                            $bodegaNombre = $detalle->bodegaOrigen->nombre ?? 'N/A';
                            $esZonaMerma = false;
                        } elseif ($devolucion->estado === 'No Procesado') {
                            $bodegaId = 1;
                            $bodegaNombre = 'BODEGA MATRIZ';
                            $esZonaMerma = ($zonaMerma !== null);
                        }

                        $stockActualReal = 0;
                        $stockAnteriorReal = 0;

                        if ($esZonaMerma && $zonaMerma) {
                            $inventarioZonaMerma = \App\Models\Inventario::where('item_id', $detalle->item_id)
                                ->where('bodega_id', 1)
                                ->where('ubicacion_id', $zonaMerma->id)
                                ->where('estado', 1)
                                ->first();

                            if ($inventarioZonaMerma) {
                                $stockActualReal = (int) ($inventarioZonaMerma->stock_devolucion ?? 0);
                                $stockAnteriorReal = max(0, $stockActualReal - $detalle->cantidad_devuelta);
                            }
                        } else {
                            $inventarioNormal = \App\Models\Inventario::where('item_id', $detalle->item_id)
                                ->where('bodega_id', $bodegaId)
                                ->where('estado', 1)
                                ->first();

                            if ($inventarioNormal) {
                                $stockActualReal = (int) $inventarioNormal->stock;
                                $stockAnteriorReal = max(0, $stockActualReal - $detalle->cantidad_devuelta);
                            }
                        }

                        Log::info("✅ Agregando DEV: {$devolucion->codigo} - Item: {$detalle->item->nombre} - Bodega: {$bodegaNombre} (ID: {$bodegaId})");

                        $movimientos->push([
                            'fecha_movimiento' => $devolucion->updated_at,
                            'tipo_documento' => 'DEV',
                            'numero_documento' => $devolucion->codigo,
                            'codigo_operacion' => null,
                            'tipo_movimiento' => 'ENTRADA',
                            'item_id' => $detalle->item_id,
                            'item_codigo' => $detalle->item->codigo,
                            'item_nombre' => $detalle->item->nombre,
                            'categoria' => $detalle->item->categoria->nombre ?? 'N/A',
                            'marca' => $detalle->item->marca->nombre ?? 'N/A',
                            'cantidad' => $detalle->cantidad_devuelta,
                            'precio_unitario' => $precioUnitario,
                            'subtotal' => 0,
                            'stock_anterior' => $stockAnteriorReal,
                            'stock_actual' => $stockActualReal,
                            'bodega_id' => $bodegaId,
                            'bodega' => $bodegaNombre,
                            'bodega_destino_id' => $esZonaMerma ? $zonaMerma->id : null,
                            'bodegas_involucradas' => [$bodegaId],
                            'es_zona_merma' => $esZonaMerma,
                            'departamento' => $devolucion->usuario->departamento->nombre ?? 'N/A',
                            'usuario' => $devolucion->usuario->name ?? 'N/A',
                            'observaciones' => $detalle->motivo ?? '',
                        ]);
                    }
                }

                Log::info("✅ DEV agregadas DESPUÉS de filtrar: {$movimientos->where('tipo_documento', 'DEV')->count()}");

            } catch (\Exception $e) {
                Log::error('❌ Error al consultar devoluciones: ' . $e->getMessage());
            }
        }

        Log::info("📊 Total movimientos recolectados FINAL: {$movimientos->count()}");

        return $movimientos->sortBy('fecha_movimiento')->values();
    }




    public function generarReporte(Request $request)
    {
        $request->validate([
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde',
            'formato' => 'required|in:pdf,excel'
        ]);

        $calculoRequest = clone $request;
        $calculoRequest->merge(['tipo_documento' => 'ALL']);

        $movimientosCalculo = $this->obtenerMovimientos($calculoRequest);

        // 🔥 APLICAR FILTRO DE BODEGA AQUÍ (ANTES de calcular stocks)
        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL' && $request->bodega_id !== '') {
            $bodegaFiltro = (int) $request->bodega_id;
            $movimientosCalculo = $movimientosCalculo->filter(function ($mov) use ($bodegaFiltro) {
                return in_array($bodegaFiltro, $mov['bodegas_involucradas'] ?? []);
            })->values();
        }

        $movimientosCalculados = $this->calcularStocksCronologicos($movimientosCalculo, $calculoRequest);

        // Filtrar solo para salida (PDF / Excel)
        if ($request->filled('tipo_documento') && $request->tipo_documento !== 'ALL') {
            $movimientosCalculados = $movimientosCalculados
                ->where('tipo_documento', $request->tipo_documento)
                ->values();
        }

        $movimientos = $movimientosCalculados;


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
                'OP' => 'Orden de Producción',
                'DEV' => 'Devoluciones',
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