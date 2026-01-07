<?php

namespace App\Http\Controllers;

use App\Models\Transferencia;
use App\Models\Bodega;
use App\Models\Item;
use App\Models\Inventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class TransferenciaController extends Controller
{
    /**
     * Mostrar listado de transferencias
     */
    public function index(Request $request)
    {
        $query = Transferencia::with([
            'usuarioSolicitante',
            'usuarioAutoriza',
            'item',
            'bodegaOrigen',
            'bodegaDestino',
            'ubicacionOrigen',
            'ubicacionDestino'
        ])->where('estado_activo', true);

        // Filtros
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('bodega_origen_id')) {
            $query->where('bodega_origen_id', $request->bodega_origen_id);
        }

        if ($request->filled('bodega_destino_id')) {
            $query->where('bodega_destino_id', $request->bodega_destino_id);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha_solicitud', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_solicitud', '<=', $request->fecha_hasta);
        }

        $transferencias = $query->orderBy('created_at', 'desc')->paginate(15);

        $bodegas = Bodega::where('estado', 1)->orderBy('nombre')->get();

        // Estadísticas
        $estadisticas = [
            'pendientes' => Transferencia::where('estado', 'pendiente')->where('estado_activo', true)->count(),
            'aprobadas' => Transferencia::where('estado', 'aprobada')->where('estado_activo', true)->count(),
            'completadas' => Transferencia::where('estado', 'completada')->where('estado_activo', true)->count(),
            'rechazadas' => Transferencia::where('estado', 'rechazada')->where('estado_activo', true)->count(),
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
     * 🆕 NUEVA FUNCIÓN: Obtener ubicación actual del item
     */
    public function getUbicacionActualItem($itemId)
    {
        try {
            Log::info("🔍 Buscando ubicación actual del item: {$itemId}");

            // Buscar el inventario activo del item (solo con stock > 0)
            $inventario = Inventario::with([
                'bodega',
                'ubicacion',
                'subdivisionPercha',
                'cajon'
            ])
                ->where('item_id', $itemId)
                ->where('stock', '>', 0)
                ->where('estado', 1)
                ->whereNotNull('ubicacion_id')
                ->first();

            if (!$inventario) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'El item no tiene una ubicación asignada o no tiene stock disponible'
                ], 404);
            }

            // Construir respuesta con toda la información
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

            Log::info("✅ Ubicación encontrada:", $ubicacionCompleta);

            return response()->json([
                'status' => 'success',
                'data' => $ubicacionCompleta
            ], 200);

        } catch (\Exception $e) {
            Log::error('❌ Error al obtener ubicación del item: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Error al obtener la ubicación del item'
            ], 500);
        }
    }

    /**
     * Guardar nueva transferencia
     * MEJORADO: Validar items con/sin stock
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
            'observaciones' => 'nullable|string|max:500',
            'accion_item_anterior' => 'nullable|in:eliminar,reemplazar',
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

            // ===== PROCESAR DECISIÓN DEL MODAL (si viene) =====
            if ($request->filled('accion_item_anterior') && $request->filled('inventario_reemplazado_id')) {
                $accion = $request->accion_item_anterior;
                $inventarioReemplazadoId = $request->inventario_reemplazado_id;

                if ($accion === 'eliminar') {
                    Inventario::where('id', $inventarioReemplazadoId)->update(['estado' => 0]);
                    Log::info("🗑️ Item con stock 0 eliminado del inventario destino: ID {$inventarioReemplazadoId}");
                }
            }

            // Verificar stock disponible en origen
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

            if ($inventarioOrigen->stock < $request->cantidad) {
                return response()->json([
                    'status' => 'error',
                    'message' => "❌ Stock insuficiente. Disponible: {$inventarioOrigen->stock}, Solicitado: {$request->cantidad}"
                ], 400);
            }

            // Verificar que la ubicación destino pertenezca a la bodega destino
            $ubicacionDestino = \App\Models\Ubicacion::find($request->ubicacion_destino_id);
            if ($ubicacionDestino->bodega_id != $request->bodega_destino_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ La ubicación de destino no pertenece a la bodega seleccionada'
                ], 400);
            }

            $subdivisionPerchaDestinoId = $request->filled('subdivision_percha_destino_id') ? $request->subdivision_percha_destino_id : null;
            $filaDestinoId = $request->filled('fila_destino_id') ? $request->fila_destino_id : null;
            $cajonDestinoId = $request->filled('cajon_destino_id') ? $request->cajon_destino_id : null;
            $subdivisionDestino = $request->filled('subdivision_destino') ? $request->subdivision_destino : null;

            // ===== VALIDACIÓN: Verificar si hay un item en la ubicación destino =====
            $itemEnDestino = Inventario::with('item')
                ->where('bodega_id', $request->bodega_destino_id)
                ->where('ubicacion_id', $request->ubicacion_destino_id)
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

            if ($itemEnDestino) {
                // CASO 1: Ubicación destino ocupada por item con STOCK > 0
                if ($itemEnDestino->stock > 0) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => '❌ La ubicación destino está ocupada por el item: ' .
                            $itemEnDestino->item->codigo . ' - ' . $itemEnDestino->item->nombre .
                            ' (Stock: ' . $itemEnDestino->stock . ')'
                    ], 400);
                }

                // CASO 2: Ubicación destino ocupada por item con STOCK 0
                if ($itemEnDestino->stock <= 0) {
                    // Si no viene decisión del usuario, solicitar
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
                'usuario_solicitante_id' => Auth::id(),
                'item_id' => $request->item_id,
                'cantidad' => $request->cantidad,

                // Origen
                'bodega_origen_id' => $request->bodega_origen_id,
                'ubicacion_origen_id' => $request->ubicacion_origen_id,
                'subdivision_percha_origen_id' => $inventarioOrigen->subdivision_percha_id,
                'fila_origen_id' => $inventarioOrigen->fila_id,
                'cajon_origen_id' => $inventarioOrigen->cajon_id,
                'subdivision_origen' => $inventarioOrigen->subdivision,

                // Destino
                'bodega_destino_id' => $request->bodega_destino_id,
                'ubicacion_destino_id' => $request->ubicacion_destino_id,
                'subdivision_percha_destino_id' => $subdivisionPerchaDestinoId,
                'fila_destino_id' => $filaDestinoId,
                'cajon_destino_id' => $cajonDestinoId,
                'subdivision_destino' => $subdivisionDestino,

                'observaciones' => $request->observaciones,
                'estado' => 'pendiente',
                'fecha_solicitud' => now(),
            ]);

            DB::commit();

            Log::info('✅ Transferencia creada exitosamente', [
                'codigo' => $transferencia->codigo_transferencia,
                'usuario' => Auth::user()->name,
                'item' => $transferencia->item->codigo,
                'cantidad' => $transferencia->cantidad,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "✅ Transferencia {$transferencia->codigo_transferencia} creada exitosamente"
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
            'usuarioSolicitante',
            'usuarioAutoriza',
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
     * Aprobar transferencia
     */
    public function aprobar(Request $request, $id)
    {
        $request->validate([
            'observaciones' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $transferencia = Transferencia::findOrFail($id);

            if ($transferencia->estado != 'pendiente') {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Solo se pueden aprobar transferencias pendientes'
                ], 400);
            }

            $transferencia->aprobar(Auth::id(), $request->observaciones);

            DB::commit();

            Log::info('✅ Transferencia aprobada', [
                'codigo' => $transferencia->codigo_transferencia,
                'aprobado_por' => Auth::user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "✅ Transferencia {$transferencia->codigo_transferencia} aprobada exitosamente"
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error al aprobar transferencia: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => '❌ Error al aprobar la transferencia: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rechazar transferencia
     */
    public function rechazar(Request $request, $id)
    {
        $request->validate([
            'motivo_rechazo' => 'required|string|max:500',
        ], [
            'motivo_rechazo.required' => 'Debe indicar el motivo del rechazo',
        ]);

        try {
            DB::beginTransaction();

            $transferencia = Transferencia::findOrFail($id);

            if ($transferencia->estado != 'pendiente') {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Solo se pueden rechazar transferencias pendientes'
                ], 400);
            }

            $transferencia->rechazar(Auth::id(), $request->motivo_rechazo);

            DB::commit();

            Log::info('🚫 Transferencia rechazada', [
                'codigo' => $transferencia->codigo_transferencia,
                'rechazado_por' => Auth::user()->name,
                'motivo' => $request->motivo_rechazo,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "✅ Transferencia {$transferencia->codigo_transferencia} rechazada"
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error al rechazar transferencia: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => '❌ Error al rechazar la transferencia: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Completar transferencia (ejecutar movimiento físico)
     */
    public function completar($id)
    {
        try {
            DB::beginTransaction();

            $transferencia = Transferencia::findOrFail($id);

            if ($transferencia->estado != 'aprobada') {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Solo se pueden completar transferencias aprobadas'
                ], 400);
            }

            $transferencia->completar();

            DB::commit();

            Log::info('✅ Transferencia completada', [
                'codigo' => $transferencia->codigo_transferencia,
                'completado_por' => Auth::user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "✅ Transferencia {$transferencia->codigo_transferencia} completada exitosamente"
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error al completar transferencia: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => '❌ Error al completar la transferencia: ' . $e->getMessage()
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

            if (!in_array($transferencia->estado, ['pendiente', 'aprobada'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Solo se pueden cancelar transferencias pendientes o aprobadas'
                ], 400);
            }

            $transferencia->update([
                'estado' => 'cancelada',
                'estado_activo' => false,
            ]);

            DB::commit();

            Log::info('🚫 Transferencia cancelada', [
                'codigo' => $transferencia->codigo_transferencia,
                'cancelado_por' => Auth::user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "✅ Transferencia {$transferencia->codigo_transferencia} cancelada"
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error al cancelar transferencia: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => '❌ Error al cancelar la transferencia: ' . $e->getMessage()
            ], 500);
        }
    }
}