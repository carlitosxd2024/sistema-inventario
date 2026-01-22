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

        $movimientos = $this->obtenerMovimientos($request);

        //  CALCULAR STOCKS CRONOLÓGICAMENTE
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

        $bodegaIds = collect($movimientosArray)
            ->pluck('bodega_id')
            ->filter()
            ->unique()
            ->values();

        //  OBTENER TODOS LOS STOCKS ACTUALES DE INVENTARIO
        // No solo de las combinaciones en movimientos, sino de TODAS las bodegas para los items filtrados
        $stocksRealesQuery = Inventario::where('estado', 1);

        // Si hay filtro de item específico, obtener stock de TODAS las bodegas para ese item
        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
            $stocksRealesQuery->where('item_id', $request->item_id);
        } else {
            // Si no hay filtro de item, usar los items que aparecen en movimientos
            $stocksRealesQuery->whereIn('item_id', $itemIds);
        }

        // Si hay filtro de bodega específica, solo obtener stock de esa bodega
        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
            $stocksRealesQuery->where('bodega_id', $request->bodega_id);
        }
        // Si no hay filtro de bodega, obtener stocks de TODAS las bodegas (no solo las que tienen movimientos)

        $stocksReales = $stocksRealesQuery
            ->get()
            ->mapWithKeys(function ($inv) {
                $key = "{$inv->item_id}_{$inv->bodega_id}";
                return [$key => (int) $inv->stock];
            })
            ->toArray();

        Log::info('📊 Stocks reales obtenidos:', $stocksReales);
        Log::info('📊 Total de combinaciones item-bodega con stock:', ['count' => count($stocksReales)]);

        $stocksPorItemBodega = $stocksReales;

        foreach ($movimientosArray as $index => $movimiento) {
            if (($movimiento['tipo_documento'] ?? '') === 'TEMP') {
                $movimientosArray[$index]['stock_anterior'] = null;
                $movimientosArray[$index]['stock_actual'] = null;
                $movimientosArray[$index]['subtotal'] = 0;
                continue;
            }

            $itemId = $movimiento['item_id'];
            $bodegaId = $movimiento['bodega_id'] ?? 1;

            //  PARA TRANSFERENCIAS: Si hay filtro de bodega, usar la bodega filtrada
            // Si no hay filtro, usar la bodega de origen del movimiento
            if ($movimiento['tipo_documento'] === 'TRF') {
                // Si hay filtro de bodega específica, calcular stock de ESA bodega
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $bodegaId = $request->bodega_id;
                }
                // Si no hay filtro, usar la bodega de origen del movimiento
            }

            $key = "{$itemId}_{$bodegaId}";

            if (!isset($stocksPorItemBodega[$key])) {
                //  INTENTAR OBTENER EL STOCK REAL SI NO ESTABA EN LA CONSULTA INICIAL
                $stockReal = Inventario::where('item_id', $itemId)
                    ->where('bodega_id', $bodegaId)
                    ->where('estado', 1)
                    ->value('stock');

                $stocksPorItemBodega[$key] = $stockReal ?? 0;

                Log::warning("⚠️ Item {$itemId} en bodega {$bodegaId} no encontrado en inventario inicial, consultando directamente: " . ($stockReal ?? 0));
            }

            $stockActual = $stocksPorItemBodega[$key];
            $cantidad = (int) $movimiento['cantidad'];

            //  CALCULAR STOCK ANTERIOR SEGÚN EL TIPO DE MOVIMIENTO Y LA BODEGA
            if ($movimiento['tipo_documento'] === 'TRF') {
                $bodegaOrigenId = $movimiento['bodega_id'];
                $bodegaDestinoId = $movimiento['bodega_destino_id'] ?? null;

                // Determinar si estamos viendo desde la bodega de origen o destino
                if ($bodegaId == $bodegaOrigenId) {
                    // Desde la bodega ORIGEN: era una SALIDA
                    $stockAnterior = $stockActual + $cantidad;
                } elseif ($bodegaId == $bodegaDestinoId) {
                    // Desde la bodega DESTINO: era una ENTRADA
                    $stockAnterior = max(0, $stockActual - $cantidad);
                } else {
                    $stockAnterior = $stockActual;
                }
            } else {
                switch ($movimiento['tipo_movimiento']) {
                    case 'ENTRADA':
                        $stockAnterior = max(0, $stockActual - $cantidad);
                        break;

                    case 'SALIDA':
                    case 'TRANSFERENCIA_INTERNA':
                        $stockAnterior = $stockActual + $cantidad;
                        break;

                    default:
                        $stockAnterior = $stockActual;
                        break;
                }
            }

            $stocksPorItemBodega[$key] = $stockAnterior;

            $movimientosArray[$index]['stock_anterior'] = $stockAnterior;
            $movimientosArray[$index]['stock_actual'] = $stockActual;

            $precioUnitario = $movimiento['precio_unitario'] ?? 0;
            $movimientosArray[$index]['subtotal'] =
                $movimiento['tipo_movimiento'] === 'ENTRADA'
                ? $precioUnitario * $cantidad
                : 0;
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

        //  REQC - SOLICITUDES DE COMPRA (ENTRADAS)
        $debeTraerCompras = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'REQC';

        if ($debeTraerCompras) {
            try {
                $query = SolicitudCompra::with(['detalles.item.categoria', 'detalles.item.marca', 'detalles.bodega', 'usuario.departamento'])
                    ->where('estado', 'Recibido')
                    ->whereBetween('created_at', [$fechaDesde, $fechaHasta]);

                //  FILTRO POR DEPARTAMENTO
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                //  FILTRO POR ITEM
                if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('item_id', $request->item_id);
                    });
                }

                //  FILTRO POR BODEGA
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('bodega_id', $request->bodega_id);
                    });
                }

                //  FILTRO POR CATEGORÍA
                if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                    $query->whereHas('detalles.item', function ($q) use ($request) {
                        $q->where('categoria_id', $request->categoria_id);
                    });
                }

                //  FILTRO POR MARCA
                if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                    $query->whereHas('detalles.item', function ($q) use ($request) {
                        $q->where('marca_id', $request->marca_id);
                    });
                }

                $compras = $query->get();

                foreach ($compras as $compra) {
                    foreach ($compra->detalles as $detalle) {
                        // ✅ VALIDAR QUE EL DETALLE CUMPLA CON LOS FILTROS INDIVIDUALES

                        // Filtro por item específico
                        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                            if ($detalle->item_id != $request->item_id) {
                                continue; // Saltar este detalle
                            }
                        }

                        // Filtro por bodega específica
                        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                            if ($detalle->bodega_id != $request->bodega_id) {
                                continue; // Saltar este detalle
                            }
                        }

                        // Filtro por categoría específica
                        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                            if ($detalle->item->categoria_id != $request->categoria_id) {
                                continue; // Saltar este detalle
                            }
                        }

                        // Filtro por marca específica
                        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                            if ($detalle->item->marca_id != $request->marca_id) {
                                continue; // Saltar este detalle
                            }
                        }

                        $departamento = 'N/A';
                        if ($compra->usuario && $compra->usuario->departamento) {
                            $departamento = $compra->usuario->departamento->nombre;
                        }

                        $precioUnitario = $detalle->item->precio ?? 0;
                        $bodegaId = $detalle->bodega_id ?? 1;
                        $bodegaNombre = $detalle->bodega->nombre ?? 'Bodega Matriz';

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
                            'bodega_id' => $bodegaId,
                            'bodega' => $bodegaNombre,
                            'departamento' => $departamento,
                            'usuario' => $compra->usuario->name ?? 'N/A',
                            'observaciones' => $compra->descripcion ?? '',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar solicitudes de compra: ' . $e->getMessage());
            }
        }

        //  REQI - SOLICITUDES DE SUMINISTRO (SALIDAS) y OP
        $debeTraerSuministros = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'REQI' ||
            $request->tipo_documento === 'OP';

        if ($debeTraerSuministros) {
            try {
                $query = SolicitudSuministro::with(['detalles.item.categoria', 'detalles.item.marca', 'detalles.bodega', 'usuario.departamento'])
                    ->where('estado', 'Despachado')
                    ->whereBetween('updated_at', [$fechaDesde, $fechaHasta]);

                //  FILTRO POR DEPARTAMENTO
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                //  FILTRO POR ITEM
                if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('item_id', $request->item_id);
                    });
                }

                //  FILTRO POR BODEGA
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('bodega_id', $request->bodega_id);
                    });
                }

                //  FILTRO POR CATEGORÍA
                if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                    $query->whereHas('detalles.item', function ($q) use ($request) {
                        $q->where('categoria_id', $request->categoria_id);
                    });
                }

                //  FILTRO POR MARCA
                if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                    $query->whereHas('detalles.item', function ($q) use ($request) {
                        $q->where('marca_id', $request->marca_id);
                    });
                }

                //  FILTRO POR TIPO DE DOCUMENTO (OP o REQI)
                if ($request->tipo_documento === 'OP') {
                    $query->whereNotNull('codigo_operacion')
                        ->where('codigo_operacion', '!=', '');
                } elseif ($request->tipo_documento === 'REQI') {
                    $codigosOP = SolicitudSuministro::where('estado', 'Despachado')
                        ->whereBetween('updated_at', [$fechaDesde, $fechaHasta])
                        ->whereNotNull('codigo_operacion')
                        ->where('codigo_operacion', '!=', '')
                        ->distinct()
                        ->pluck('codigo_operacion');

                    if ($codigosOP->isNotEmpty()) {
                        $query->where(function ($q) use ($codigosOP) {
                            $q->whereIn('codigo_operacion', $codigosOP)
                                ->orWhere(function ($subQ) {
                                    $subQ->whereNull('codigo_operacion')
                                        ->orWhere('codigo_operacion', '');
                                });
                        });
                    } else {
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
                        // ✅ VALIDAR QUE EL DETALLE CUMPLA CON LOS FILTROS INDIVIDUALES

                        // Filtro por item específico
                        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                            if ($detalle->item_id != $request->item_id) {
                                continue;
                            }
                        }

                        // Filtro por bodega específica
                        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                            if ($detalle->bodega_id != $request->bodega_id) {
                                continue;
                            }
                        }

                        // Filtro por categoría específica
                        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                            if ($detalle->item->categoria_id != $request->categoria_id) {
                                continue;
                            }
                        }

                        // Filtro por marca específica
                        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                            if ($detalle->item->marca_id != $request->marca_id) {
                                continue;
                            }
                        }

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
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar solicitudes de suministro: ' . $e->getMessage());
            }
        }

        //  TEMP - SOLICITUDES TEMPORALES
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

                //  FILTRO POR BODEGA
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $query->where('bodega_id', $request->bodega_id);
                }

                //  FILTRO POR DEPARTAMENTO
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

        //  TRF - TRANSFERENCIAS
        $debeTraerTransferencias = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'TRF';

        if ($debeTraerTransferencias) {
            try {
                $query = Transferencia::with(['item.categoria', 'item.marca', 'bodegaOrigen', 'bodegaDestino', 'usuarioAuditoria.departamento'])
                    ->where('estado', true)
                    ->whereBetween('fecha_transferencia', [$fechaDesde, $fechaHasta]);

                //  FILTRO POR ITEM
                if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                    $query->where('item_id', $request->item_id);
                }

                //  FILTRO POR BODEGA (buscar en origen O destino)
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $query->where(function ($q) use ($request) {
                        $q->where('bodega_origen_id', $request->bodega_id)
                            ->orWhere('bodega_destino_id', $request->bodega_id);
                    });
                }

                //  FILTRO POR CATEGORÍA
                if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                    $query->whereHas('item', function ($q) use ($request) {
                        $q->where('categoria_id', $request->categoria_id);
                    });
                }

                //  FILTRO POR MARCA
                if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                    $query->whereHas('item', function ($q) use ($request) {
                        $q->where('marca_id', $request->marca_id);
                    });
                }

                //  FILTRO POR DEPARTAMENTO
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuarioAuditoria', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                $transferencias = $query->get();

                foreach ($transferencias as $transf) {
                    $tipoMov = ($transf->bodega_origen_id == $transf->bodega_destino_id)
                        ? 'TRANSFERENCIA_INTERNA'
                        : 'TRANSFERENCIA_BODEGA';

                    //  FILTRO POR SUBTIPO DE TRANSFERENCIA
                    if ($request->filled('subtipo_transferencia') && $request->subtipo_transferencia !== 'ALL') {
                        if ($request->subtipo_transferencia !== $tipoMov) {
                            continue;
                        }
                    }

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
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar transferencias: ' . $e->getMessage());
            }
        }
        // Agregar este bloque DESPUÉS del bloque de Transferencias y ANTES del return final en obtenerMovimientos()

        // 📋 DEV - DEVOLUCIONES
        $debeTraerDevoluciones = !$request->filled('tipo_documento') ||
            $request->tipo_documento === 'ALL' ||
            $request->tipo_documento === 'DEV';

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

                // 🔍 FILTRO POR DEPARTAMENTO
                if ($request->filled('departamento_id') && $request->departamento_id !== 'ALL') {
                    $query->whereHas('usuario', function ($q) use ($request) {
                        $q->where('departamento_id', $request->departamento_id);
                    });
                }

                // 🔍 FILTRO POR ITEM
                if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('item_id', $request->item_id);
                    });
                }

                // 🔍 FILTRO POR BODEGA
                if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                    $query->whereHas('detalles', function ($q) use ($request) {
                        $q->where('bodega_origen_id', $request->bodega_id);
                    });
                }

                // 🔍 FILTRO POR CATEGORÍA
                if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                    $query->whereHas('detalles.item', function ($q) use ($request) {
                        $q->where('categoria_id', $request->categoria_id);
                    });
                }

                // 🔍 FILTRO POR MARCA
                if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                    $query->whereHas('detalles.item', function ($q) use ($request) {
                        $q->where('marca_id', $request->marca_id);
                    });
                }

                $devoluciones = $query->get();

                foreach ($devoluciones as $devolucion) {
                    foreach ($devolucion->detalles as $detalle) {
                        // ✅ VALIDAR QUE EL DETALLE CUMPLA CON LOS FILTROS INDIVIDUALES

                        // Filtro por item específico
                        if ($request->filled('item_id') && $request->item_id !== 'ALL') {
                            if ($detalle->item_id != $request->item_id) {
                                continue;
                            }
                        }

                        // Filtro por bodega específica
                        if ($request->filled('bodega_id') && $request->bodega_id !== 'ALL') {
                            if ($detalle->bodega_origen_id != $request->bodega_id) {
                                continue;
                            }
                        }

                        // Filtro por categoría específica
                        if ($request->filled('categoria_id') && $request->categoria_id !== 'ALL') {
                            if ($detalle->item->categoria_id != $request->categoria_id) {
                                continue;
                            }
                        }

                        // Filtro por marca específica
                        if ($request->filled('marca_id') && $request->marca_id !== 'ALL') {
                            if ($detalle->item->marca_id != $request->marca_id) {
                                continue;
                            }
                        }

                        $precioUnitario = $detalle->item->precio ?? 0;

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
                            'stock_anterior' => 0,
                            'stock_actual' => 0,
                            'bodega_id' => $detalle->bodega_origen_id,
                            'bodega' => $detalle->bodegaOrigen->nombre ?? 'N/A',
                            'departamento' => $devolucion->usuario->departamento->nombre ?? 'N/A',
                            'usuario' => $devolucion->usuario->name ?? 'N/A',
                            'observaciones' => $detalle->motivo ?? '',
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::warning('⚠️ Error al consultar devoluciones: ' . $e->getMessage());
            }
        }
        return $movimientos->sortBy('fecha_movimiento')->values();

    }





    public function generarReporte(Request $request)
    {
        $request->validate([
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde',
            'formato' => 'required|in:pdf,excel'
        ]);

        $movimientos = $this->obtenerMovimientos($request);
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