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
     * Guardar nueva transferencia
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

            // Crear transferencia
            $transferencia = Transferencia::create([
                'codigo_transferencia' => Transferencia::generarCodigo(),
                'usuario_solicitante_id' => Auth::id(),
                'item_id' => $request->item_id,
                'cantidad' => $request->cantidad,

                // Origen
                'bodega_origen_id' => $request->bodega_origen_id,
                'ubicacion_origen_id' => $request->ubicacion_origen_id,
                'subdivision_percha_origen_id' => $request->subdivision_percha_origen_id,
                'fila_origen_id' => $request->fila_origen_id,
                'cajon_origen_id' => $request->cajon_origen_id,
                'subdivision_origen' => $request->subdivision_origen,

                // Destino
                'bodega_destino_id' => $request->bodega_destino_id,
                'ubicacion_destino_id' => $request->ubicacion_destino_id,
                'subdivision_percha_destino_id' => $request->subdivision_percha_destino_id,
                'fila_destino_id' => $request->fila_destino_id,
                'cajon_destino_id' => $request->cajon_destino_id,
                'subdivision_destino' => $request->subdivision_destino,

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
     * Obtener stock disponible de un item en una ubicación
     */
    public function getStockDisponible(Request $request)
    {
        try {
            $inventario = Inventario::where('item_id', $request->item_id)
                ->where('bodega_id', $request->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where('estado', 1)
                ->first();

            if (!$inventario) {
                return response()->json([
                    'stock' => 0,
                    'message' => 'No hay inventario en esta ubicación'
                ], 200);
            }

            return response()->json([
                'stock' => $inventario->stock,
                'message' => "Stock disponible: {$inventario->stock}"
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'stock' => 0,
                'message' => 'Error al obtener el stock'
            ], 500);
        }
    }

    /**
     * Obtener ubicaciones con stock de un item en una bodega
     */
    /**
     * Obtener ubicaciones con stock de un item en una bodega
     */
    public function getUbicacionesConStock($itemId, $bodegaId)
    {
        try {
            \Log::info("🔍 API Transferencias - Buscando ubicaciones", [
                'item_id' => $itemId,
                'bodega_id' => $bodegaId
            ]);

            $ubicaciones = \App\Models\Inventario::with(['ubicacion', 'subdivisionPercha', 'cajon'])
                ->where('item_id', $itemId)
                ->where('bodega_id', $bodegaId)
                ->where('stock', '>', 0)
                ->where('estado', 1)
                ->get()
                ->map(function ($inv) {
                    $label = $inv->ubicacion->nombre_principal ?? 'Sin ubicación';

                    if ($inv->subdivisionPercha) {
                        $label .= ' > ' . $inv->subdivisionPercha->nombre;
                    }
                    if ($inv->fila_id) {
                        $label .= ' > Fila ' . $inv->fila_id;
                    }
                    if ($inv->cajon) {
                        $label .= ' > ' . $inv->cajon->nombre_cajon;
                    }

                    $label .= " (Stock: {$inv->stock})";

                    return [
                        'id' => $inv->ubicacion_id,
                        'label' => $label,
                        'stock' => $inv->stock,
                    ];
                });

            \Log::info("✅ Ubicaciones encontradas: " . $ubicaciones->count());

            return response()->json($ubicaciones);

        } catch (\Exception $e) {
            \Log::error('❌ Error al obtener ubicaciones: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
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