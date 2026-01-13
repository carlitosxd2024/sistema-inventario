<?php

namespace App\Http\Controllers;

use App\Models\Transferencia;
use App\Models\Bodega;
use App\Models\Item;
use App\Models\Inventario;
use App\Models\Ubicacion;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\PerchaCajon;



class TransferenciaController extends Controller
{
    /**
     * Mostrar listado de transferencias
     */
    public function index(Request $request)
    {
        $query = Transferencia::with([
            'usuarioAuditoria',
            'item',
            'bodegaOrigen',
            'bodegaDestino',
            'ubicacionOrigen',
            'ubicacionDestino'
        ]);

        // Filtros
        if ($request->filled('estado')) {
            if ($request->estado === 'sin_ejecutar') {
                $query->whereNull('estado');
            } elseif ($request->estado === 'completada') {
                $query->where('estado', true);
            } elseif ($request->estado === 'cancelada') {
                $query->where('estado', false);
            }
        }

        if ($request->filled('bodega_origen_id')) {
            $query->where('bodega_origen_id', $request->bodega_origen_id);
        }

        if ($request->filled('bodega_destino_id')) {
            $query->where('bodega_destino_id', $request->bodega_destino_id);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha_transferencia', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_transferencia', '<=', $request->fecha_hasta);
        }

        $transferencias = $query->orderBy('created_at', 'desc')->paginate(15);
        $bodegas = Bodega::where('estado', 1)->orderBy('nombre')->get();

        // Estadísticas
        $estadisticas = [
            'sin_ejecutar' => Transferencia::whereNull('estado')->count(),
            'completadas' => Transferencia::where('estado', true)->count(),
            'canceladas' => Transferencia::where('estado', false)->count(),
            'total' => Transferencia::count(),
        ];

        return view('admin.transferencias.index', compact('transferencias', 'bodegas', 'estadisticas'));
    }

    /**
     * Mostrar formulario de creación
     */
    public function create()
    {
        $bodegas = Bodega::where('estado', 1)->orderBy('nombre')->get();
        $items = Item::where('estado', 1)->orderBy('codigo')->get();

        return view('admin.transferencias.create', compact('bodegas', 'items'));
    }


    /**
     * Obtener ubicación actual del item EN UNA BODEGA ESPECÍFICA
     */
    public function getUbicacionActualItem($itemId, Request $request)
    {
        try {
            $bodegaId = $request->query('bodega_id');

            if (!$bodegaId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Debe especificar la bodega de origen'
                ], 400);
            }

            Log::info("🔍 Buscando ubicación del item: {$itemId} en bodega: {$bodegaId}");

            $inventario = Inventario::with([
                'bodega',
                'ubicacion',
                'subdivisionPercha',
                'cajon'
            ])
                ->where('item_id', $itemId)
                ->where('bodega_id', $bodegaId)  //  FILTRAR POR BODEGA
                ->where('estado', 1)
                ->whereNotNull('ubicacion_id')
                ->first();

            if (!$inventario) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'El item no tiene una ubicación asignada en esta bodega o no tiene stock disponible'
                ], 404);
            }

            $ubicacionCompleta = [
                'bodega_origen_id' => $inventario->bodega_id,
                'bodega_nombre' => $inventario->bodega->nombre,
                'ubicacion_origen_id' => $inventario->ubicacion_id,
                'ubicacion_tipo' => $inventario->ubicacion->tipo,
                'ubicacion_nombre' => $inventario->ubicacion->nombre_principal,
                'subdivision_percha_origen_id' => $inventario->subdivision_percha_id,
                'subdivision_percha_nombre' => $inventario->subdivisionPercha ? $inventario->subdivisionPercha->nombre : null,
                'fila_origen_id' => $inventario->fila_id,
                'cajon_origen_id' => $inventario->cajon_id,
                'cajon_nombre' => $inventario->cajon ? $inventario->cajon->nombre_cajon : null,
                'subdivision_origen' => $inventario->subdivision,
                'stock' => $inventario->stock,
            ];

            Log::info(" Ubicación encontrada:", $ubicacionCompleta);

            return response()->json([
                'status' => 'success',
                'data' => $ubicacionCompleta
            ], 200);

        } catch (\Exception $e) {
            Log::error(' Error al obtener ubicación del item: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Error al obtener la ubicación del item'
            ], 500);
        }
    }

    /**
     * Obtener ubicaciones de una bodega
     */
    public function getUbicaciones($bodegaId)
    {
        try {
            $ubicaciones = Ubicacion::where('bodega_id', $bodegaId)
                ->where('estado', 1)
                ->orderBy('tipo')
                ->orderBy('nombre_principal')
                ->get()
                ->map(function ($u) {
                    return [
                        'id' => $u->id,
                        'label' => $u->tipo . ' - ' . $u->nombre_principal
                    ];
                });

            return response()->json($ubicaciones);
        } catch (\Exception $e) {
            Log::error('Error al obtener ubicaciones: ' . $e->getMessage());
            return response()->json([]);
        }
    }
    public function getSubdivisionesCajon($cajonId)
    {
        $cajon = PerchaCajon::find($cajonId);

        if (!$cajon || empty($cajon->nombres_subdivisiones)) {
            return response()->json([]);
        }

        $data = collect($cajon->nombres_subdivisiones)->map(function ($nombre, $index) {
            return [
                'id' => $index + 1,
                'nombre' => $nombre,
            ];
        });

        return response()->json($data);
    }

    /**
     * Obtener subdivisiones de percha de una ubicación
     */
    public function getSubdivisiones($ubicacionId)
    {
        try {
            $subdivisiones = DB::table('percha_filas')
                ->where('ubicacion_id', $ubicacionId)
                ->where('estado', 1)
                ->orderBy('nombre')
                ->get(['id', 'nombre']);

            return response()->json($subdivisiones);
        } catch (\Exception $e) {
            Log::error('Error al obtener subdivisiones: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    /**
     * Obtener filas de una subdivisión de percha
     */
    public function getFilas($subdivisionId)
    {
        try {
            $subdivision = DB::table('percha_filas')
                ->where('id', $subdivisionId)
                ->first(['fila_inicio', 'fila_fin']);

            if (!$subdivision) {
                return response()->json([]);
            }

            $filas = [];
            for ($i = $subdivision->fila_inicio; $i <= $subdivision->fila_fin; $i++) {
                $filas[] = ['id' => $i];
            }

            return response()->json($filas);
        } catch (\Exception $e) {
            Log::error('Error al obtener filas: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    /**
     * Obtener cajones de una fila específica
     */
    public function getCajones($subdivisionId, $filaNumero)
    {
        try {
            $cajones = DB::table('percha_cajons')
                ->where('percha_fila_id', $subdivisionId)
                ->where('fila_numero', $filaNumero)
                ->where('estado', 1)
                ->orderBy('nombre_cajon')
                ->get(['id', 'nombre_cajon']);

            return response()->json($cajones);
        } catch (\Exception $e) {
            Log::error('Error al obtener cajones: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    /**
     * Guardar nueva transferencia y ejecutarla inmediatamente
     */
    /**
     * Guardar nueva transferencia y ejecutarla inmediatamente
     */
    /**
     * Guardar nueva transferencia y ejecutarla inmediatamente
     */
    public function store(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'cantidad' => 'required|integer|min:1',
            'bodega_origen_id' => 'required|exists:bodegas,id',
            'ubicacion_origen_id' => 'required|exists:ubicacions,id',
            'bodega_destino_id' => 'required|exists:bodegas,id|different:bodega_origen_id',
            'ubicacion_destino_id' => 'required|exists:ubicacions,id',
            'accion_item_anterior' => 'nullable|in:eliminar',
            'inventario_reemplazado_id' => 'nullable|exists:inventarios,id',
        ], [
            'item_id.required' => 'Debe seleccionar un item',
            'cantidad.required' => 'La cantidad es obligatoria',
            'cantidad.min' => 'La cantidad debe ser mayor a 0',
            'bodega_origen_id.required' => 'Debe seleccionar una bodega de origen',
            'bodega_destino_id.required' => 'Debe seleccionar una bodega de destino',
            'bodega_destino_id.different' => 'La bodega de destino debe ser diferente a la de origen',
            'ubicacion_origen_id.required' => 'Debe seleccionar una ubicación de origen',
            'ubicacion_destino_id.required' => 'Debe seleccionar una ubicación de destino',
        ]);

        try {
            DB::beginTransaction();

            // Procesar decisión del modal (si viene)
            if ($request->filled('accion_item_anterior') && $request->filled('inventario_reemplazado_id')) {
                if ($request->accion_item_anterior === 'eliminar') {
                    Inventario::where('id', $request->inventario_reemplazado_id)->update(['estado' => 0]);
                    Log::info("🗑️ Item con stock 0 eliminado del inventario destino: ID {$request->inventario_reemplazado_id}");
                }
            }

            // Verificar que existe inventario en origen
            $inventarioOrigen = Inventario::where('item_id', $request->item_id)
                ->where('bodega_id', $request->bodega_origen_id)
                ->where('ubicacion_id', $request->ubicacion_origen_id)
                ->where('estado', 1)
                ->first();

            if (!$inventarioOrigen) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ No existe inventario en la ubicación de origen seleccionada'
                ], 400);
            }

            // ✅ VALIDAR: La cantidad NO puede exceder el stock disponible
            if ($request->cantidad > $inventarioOrigen->stock) {
                return response()->json([
                    'status' => 'error',
                    'message' => "❌ Stock insuficiente. Disponible: {$inventarioOrigen->stock} unidades"
                ], 400);
            }

            Log::info("📦 Transferencia solicitada", [
                'item_id' => $request->item_id,
                'cantidad_solicitada' => $request->cantidad,
                'stock_actual_origen' => $inventarioOrigen->stock,
                'stock_resultante' => $inventarioOrigen->stock - $request->cantidad
            ]);

            // Verificar que la ubicación destino pertenezca a la bodega destino
            $ubicacionDestino = Ubicacion::find($request->ubicacion_destino_id);
            if ($ubicacionDestino->bodega_id != $request->bodega_destino_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ La ubicación de destino no pertenece a la bodega seleccionada'
                ], 400);
            }
            $MultiplesItems = strtoupper($ubicacionDestino->tipo) === 'ZONA';
            $subdivisionPerchaDestinoId = $request->filled('subdivision_percha_destino_id') ? $request->subdivision_percha_destino_id : null;
            $filaDestinoId = $request->filled('fila_destino_id') ? $request->fila_destino_id : null;
            $cajonDestinoId = $request->filled('cajon_destino_id') ? $request->cajon_destino_id : null;
            $subdivisionDestino = $request->filled('subdivision_destino') ? $request->subdivision_destino : null;

            // Verificar si hay un item en la ubicación destino
            $itemEnDestino = Inventario::with('item')
                ->where('bodega_id', $request->bodega_destino_id)
                ->where('ubicacion_id', $request->ubicacion_destino_id)
                ->where('item_id', '!=', $request->item_id)
                ->where('estado', 1)
                ->where(function ($query) use ($subdivisionPerchaDestinoId) {
                    if ($subdivisionPerchaDestinoId) {
                        $query->where('subdivision_percha_id', $subdivisionPerchaDestinoId);
                    } else {
                        $query->whereNull('subdivision_percha_id');
                    }
                })
                ->where(function ($query) use ($filaDestinoId) {
                    if ($filaDestinoId) {
                        $query->where('fila_id', $filaDestinoId);
                    } else {
                        $query->whereNull('fila_id');
                    }
                })
                ->where(function ($query) use ($cajonDestinoId) {
                    if ($cajonDestinoId) {
                        $query->where('cajon_id', $cajonDestinoId);
                    } else {
                        $query->whereNull('cajon_id');
                    }
                })
                ->where(function ($query) use ($subdivisionDestino) {
                    if ($subdivisionDestino) {
                        $query->where('subdivision', $subdivisionDestino);
                    } else {
                        $query->whereNull('subdivision');
                    }
                })
                ->first();

            if (!$MultiplesItems && $itemEnDestino) {
                if ($itemEnDestino->stock > 0) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => '❌ La ubicación destino está ocupada por el item: ' .
                            $itemEnDestino->item->codigo . ' - ' . $itemEnDestino->item->nombre .
                            ' (Stock: ' . $itemEnDestino->stock . ')'
                    ], 400);
                }

                if ($itemEnDestino->stock <= 0) {
                    if (!$request->filled('accion_item_anterior')) {
                        DB::rollBack();
                        return response()->json([
                            'status' => 'decision_required',
                            'tipo' => 'transferencia',
                            'inventario_reemplazado_id' => $itemEnDestino->id,
                            'item' => [
                                'codigo' => $itemEnDestino->item->codigo,
                                'nombre' => $itemEnDestino->item->nombre,
                            ],
                            'mensaje' => 'La ubicación destino contiene un item sin stock. ¿Desea eliminarlo?'
                        ], 409);
                    }
                }
            }

            // Crear transferencia
            $transferencia = Transferencia::create([
                'codigo_transferencia' => Transferencia::generarCodigo(),
                'id_auditoria' => Auth::id(),
                'item_id' => $request->item_id,
                'cantidad' => $request->cantidad,
                'bodega_origen_id' => $request->bodega_origen_id,
                'ubicacion_origen_id' => $request->ubicacion_origen_id,
                'subdivision_percha_origen_id' => $inventarioOrigen->subdivision_percha_id,
                'fila_origen_id' => $inventarioOrigen->fila_id,
                'cajon_origen_id' => $inventarioOrigen->cajon_id,
                'subdivision_origen' => $inventarioOrigen->subdivision,
                'bodega_destino_id' => $request->bodega_destino_id,
                'ubicacion_destino_id' => $request->ubicacion_destino_id,
                'subdivision_percha_destino_id' => $subdivisionPerchaDestinoId,
                'fila_destino_id' => $filaDestinoId,
                'cajon_destino_id' => $cajonDestinoId,
                'subdivision_destino' => $subdivisionDestino,
                'fecha_transferencia' => now(),
                'estado' => null,
            ]);

            $transferencia->ejecutar();
            DB::commit();

            Log::info('✅ Transferencia creada y ejecutada exitosamente', [
                'codigo' => $transferencia->codigo_transferencia,
                'usuario' => Auth::user()->name,
                'item' => $transferencia->item->codigo,
                'cantidad' => $transferencia->cantidad,
            ]);

            // GENERAR PDF DE LA TRANSFERENCIA
            $transferencia->load([
                'usuarioAuditoria',
                'item.unidadMedida',
                'bodegaOrigen',
                'bodegaDestino',
                'ubicacionOrigen',
                'ubicacionDestino',
                'subdivisionPerchaOrigen',
                'subdivisionPerchaDestino',
                'cajonOrigen',
                'cajonDestino'
            ]);

            $data = [
                'transferencia' => $transferencia,
                'fechaHoy' => date('d/m/Y')
            ];

            $pdf = Pdf::loadView('admin.transferencias.pdf', $data)
                ->setPaper('a4', 'portrait');

            return response()->json([
                'status' => 'success',
                'message' => "✅ Transferencia {$transferencia->codigo_transferencia} ejecutada exitosamente",
                'pdf_base64' => base64_encode($pdf->output()),
                'filename' => $transferencia->codigo_transferencia . '.pdf'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error al crear transferencia: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'status' => 'error',
                'message' => '❌ Error al crear la transferencia: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ver detalles de una transferencia
     */
    public function show($id)
    {
        $transferencia = Transferencia::with([
            'usuarioAuditoria',
            'item',
            'bodegaOrigen',
            'bodegaDestino',
            'ubicacionOrigen',
            'ubicacionDestino',
            'subdivisionPerchaOrigen',
            'subdivisionPerchaDestino',
            'cajonOrigen',
            'cajonDestino'
        ])->findOrFail($id);

        return view('admin.transferencias.show', compact('transferencia'));
    }

    /**
     * Ejecutar transferencia manualmente
     */
    public function ejecutar($id)
    {
        try {
            DB::beginTransaction();

            $transferencia = Transferencia::findOrFail($id);

            if (!is_null($transferencia->estado)) {
                return response()->json([
                    'status' => 'error',
                    'message' => ' Esta transferencia ya fue ejecutada o cancelada'
                ], 400);
            }

            $transferencia->ejecutar();
            DB::commit();

            Log::info(' Transferencia ejecutada', [
                'codigo' => $transferencia->codigo_transferencia,
                'ejecutado_por' => Auth::user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => " Transferencia {$transferencia->codigo_transferencia} ejecutada exitosamente"
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(' Error al ejecutar transferencia: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => ' Error al ejecutar la transferencia: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancelar transferencia
     */
    public function cancelar($id)
    {
        try {
            DB::beginTransaction();

            $transferencia = Transferencia::findOrFail($id);

            if (!is_null($transferencia->estado)) {
                return response()->json([
                    'status' => 'error',
                    'message' => ' Solo se pueden cancelar transferencias sin ejecutar'
                ], 400);
            }

            $transferencia->update(['estado' => false]);
            DB::commit();

            Log::info(' Transferencia cancelada', [
                'codigo' => $transferencia->codigo_transferencia,
                'cancelado_por' => Auth::user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => " Transferencia {$transferencia->codigo_transferencia} cancelada"
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error(' Error al cancelar transferencia: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => ' Error al cancelar la transferencia: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Obtener items con stock de una bodega
     */
    public function getItemsBodega($bodegaId)
    {
        try {
            $items = DB::table('inventarios')
                ->join('items', 'inventarios.item_id', '=', 'items.id')
                ->join('unidad_medida', 'items.unidad_medida_id', '=', 'unidad_medida.id')
                ->where('inventarios.bodega_id', $bodegaId)
                ->where('inventarios.stock', '>', 0)
                ->where('inventarios.estado', 1)
                ->where('items.estado', 1)
                ->where('unidad_medida.estado', 1)
                ->select(
                    'items.id',
                    'items.codigo',
                    'items.nombre',
                    'unidad_medida.nombre as unidad_medida',
                    DB::raw('SUM(inventarios.stock) as stock')
                )
                ->groupBy(
                    'items.id',
                    'items.codigo',
                    'items.nombre',
                    'unidad_medida.nombre'
                )
                ->orderBy('items.codigo')
                ->get();

            return response()->json($items);

        } catch (\Exception $e) {
            Log::error('Error al obtener items por bodega: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    public function getUbicacionesItemEnBodega($itemId, $bodegaId)
    {
        $inventarios = Inventario::with('ubicacion')
            ->where('item_id', $itemId)
            ->where('bodega_id', $bodegaId)
            ->where('estado', 1)
            ->get();

        return response()->json(
            $inventarios->map(function ($inv) {
                return [
                    'ubicacion_id' => $inv->ubicacion_id,
                    'label' => $inv->ubicacion->tipo . ' - ' . $inv->ubicacion->nombre_principal,
                    'stock' => $inv->stock
                ];
            })
        );
    }
    public function getItemDestinoCompleto($itemId, $bodegaId)
    {
        $inventario = Inventario::with([
            'ubicacion',
            'subdivisionPercha',
            'cajon'
        ])
            ->where('item_id', $itemId)
            ->where('bodega_id', $bodegaId)
            ->where('estado', 1)
            ->first();

        if (!$inventario) {
            return response()->json([]);
        }

        return response()->json([
            'existe' => true,
            'inventario_id' => $inventario->id,
            'stock' => $inventario->stock,

            'ubicacion' => [
                'id' => $inventario->ubicacion_id,
                'label' => $inventario->ubicacion->tipo . ' - ' . $inventario->ubicacion->nombre_principal
            ],

            'subdivision_percha' => [
                'id' => $inventario->subdivision_percha_id,
                'nombre' => optional($inventario->subdivisionPercha)->nombre
            ],

            'fila' => $inventario->fila_id,

            'cajon' => [
                'id' => $inventario->cajon_id,
                'nombre' => optional($inventario->cajon)->nombre_cajon
            ],

            'subdivision_cajon' => $inventario->subdivision
        ]);
    }
    /**
     * Generar PDF de una transferencia
     */
    public function generarPDF($id)
    {
        try {
            $transferencia = Transferencia::with([
                'usuarioAuditoria',
                'item.unidadMedida',
                'bodegaOrigen',
                'bodegaDestino',
                'ubicacionOrigen',
                'ubicacionDestino',
                'subdivisionPerchaOrigen',
                'subdivisionPerchaDestino',
                'cajonOrigen',
                'cajonDestino'
            ])->findOrFail($id);

            // Solo permitir generar PDF si la transferencia está completada
            if ($transferencia->estado !== true) {
                return redirect()->route('admin.transferencias.index')
                    ->with('error', 'Solo se puede generar PDF de transferencias completadas');
            }

            $data = [
                'transferencia' => $transferencia,
                'fechaHoy' => date('d/m/Y')
            ];

            $pdf = Pdf::loadView('admin.transferencias.pdf', $data)
                ->setPaper('a4', 'portrait');

            return $pdf->stream($transferencia->codigo_transferencia . '.pdf');

        } catch (\Exception $e) {
            Log::error('Error al generar PDF de transferencia: ' . $e->getMessage());
            return redirect()->route('admin.transferencias.index')
                ->with('error', 'Error al generar el PDF');
        }
    }
}