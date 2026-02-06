<?php

namespace App\Http\Controllers;

use App\Models\Inventario;
use App\Models\Bodega;
use App\Models\Ubicacion;
use App\Models\PerchaFila;
use App\Models\PerchaCajon;
use App\Models\Item;
use App\Models\Categoria;
use App\Models\Marca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class InventarioController extends Controller
{
    /**
     * Mostrar listado de inventario con filtros y resumen
     */



    public function ubicacion(Request $request)
    {
        $bodegas = Bodega::where('estado', 1)->orderBy('nombre')->get();
        $bodegaId = $request->get('bodega_id');
        $inventarios = collect([]);

        $inventarios = Inventario::with(['item', 'bodega', 'ubicacion', 'fila', 'cajon', 'subdivisionPercha'])
            ->when($bodegaId, function ($query) use ($bodegaId) {
                $query->where('bodega_id', $bodegaId);
            })
            ->where('estado', 1)
            ->whereNotNull('ubicacion_id')
            ->orderBy('created_at', 'desc')
            ->get();

        //  Resúmenes usando stock (NO stock_total, para no contar devoluciones)
        $totalItems = $inventarios->count();
        $disponibles = $inventarios->where('stock', '>', 10)->count();
        $stockBajo = $inventarios->whereBetween('stock', [1, 10])->count();
        $sinStock = $inventarios->where('stock', '<=', 0)->count();

        return view('admin.inventarios.ubicacion', compact(
            'bodegas',
            'inventarios',
            'bodegaId',
            'totalItems',
            'disponibles',
            'stockBajo',
            'sinStock'
        ));
    }
    /**
     * Guardar asignación de inventario
     * MEJORADO: Lógica correcta para manejar items con/sin stock
     */
    /**
     * Guardar asignación de inventario
     * MEJORADO: Lógica correcta para manejar items con/sin stock
     */
    public function asignar(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'bodega_id' => 'required|exists:bodegas,id',
            'ubicacion_id' => 'required|exists:ubicacions,id',
            'subdivision_percha_id' => 'nullable|exists:percha_filas,id',
            'fila_id' => 'nullable',
            'cajon_id' => 'nullable|exists:percha_cajons,id',
            'subdivision' => 'nullable|string|max:50',
            'accion_item_anterior' => 'nullable|in:reubicar,eliminar',
            'inventario_reemplazado_id' => 'nullable|exists:inventarios,id',
        ], [
            'item_id.required' => 'Debe seleccionar un item',
            'bodega_id.required' => 'Debe seleccionar una bodega',
            'ubicacion_id.required' => 'Debe seleccionar una ubicación',
        ]);

        try {
            $ubicacion = Ubicacion::find($request->ubicacion_id);

            if (!$ubicacion) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'La ubicación seleccionada no existe.'
                    ], 404);
                }
                return redirect()->back()->with('error', 'La ubicación seleccionada no existe.');
            }
            $MultiplesItems = strtoupper($ubicacion->tipo) === 'ZONA';
            $item = Item::findOrFail($request->item_id);
            $stockItemAsignar = (int) $item->cantidad;

            // BLOQUEO DURO DE STOCK NEGATIVO
            if ($stockItemAsignar < 0) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'El item tiene stock negativo. Revise movimientos o devoluciones.'
                ], 400);
            }
            // VALIDACIÓN 1: Verificar si el item ya tiene una ubicación asignada (con stock > 0)
            $inventarioExistente = Inventario::with(['bodega', 'ubicacion', 'fila', 'cajon', 'subdivisionPercha'])
                ->where('item_id', $request->item_id)
                ->where('estado', 1)
                ->where('stock', '>', 0)
                ->whereNotNull('ubicacion_id')
                ->first();

            if ($inventarioExistente) {
                $ubicacionActual = $inventarioExistente->bodega->nombre ?? 'Bodega no disponible';

                if ($inventarioExistente->ubicacion) {
                    $ubicacionActual .= ' > ' . $inventarioExistente->ubicacion->tipo . '-' . $inventarioExistente->ubicacion->nombre_principal;
                }
                if ($inventarioExistente->subdivisionPercha) {
                    $ubicacionActual .= ' > ' . $inventarioExistente->subdivisionPercha->nombre;
                }
                if ($inventarioExistente->fila) {
                    $ubicacionActual .= ' > Fila ' . $inventarioExistente->fila_id;
                }
                if ($inventarioExistente->cajon) {
                    $ubicacionActual .= ' > Cajón: ' . $inventarioExistente->cajon->nombre_cajon;
                }

                $mensaje = ' Este item ya está asignado a: ' . $ubicacionActual;

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $mensaje
                    ], 400);
                }

                return redirect()->back()->with('error', $mensaje);
            }

            DB::beginTransaction();

            $subdivisionPerchaId = $request->filled('subdivision_percha_id') ? $request->subdivision_percha_id : null;
            $filaId = $request->filled('fila_id') ? $request->fila_id : null;
            $cajonId = $request->filled('cajon_id') ? $request->cajon_id : null;
            $subdivision = $request->filled('subdivision') ? $request->subdivision : null;

            // VALIDACIÓN 2: Verificar si hay un item en la ubicación destino
            $itemEnUbicacion = Inventario::with('item')
                ->where('bodega_id', $request->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where('item_id', '!=', $request->item_id)
                ->where('estado', 1)
                ->where(function ($query) use ($subdivisionPerchaId) {
                    if ($subdivisionPerchaId) {
                        $query->where('subdivision_percha_id', $subdivisionPerchaId);
                    } else {
                        $query->whereNull('subdivision_percha_id');
                    }
                })
                ->where(function ($query) use ($filaId) {
                    if ($filaId) {
                        $query->where('fila_id', $filaId);
                    } else {
                        $query->whereNull('fila_id');
                    }
                })
                ->where(function ($query) use ($cajonId) {
                    if ($cajonId) {
                        $query->where('cajon_id', $cajonId);
                    } else {
                        $query->whereNull('cajon_id');
                    }
                })
                ->where(function ($query) use ($subdivision) {
                    if ($subdivision) {
                        $query->where('subdivision', $subdivision);
                    } else {
                        $query->whereNull('subdivision');
                    }
                })
                ->first();

            if (!$MultiplesItems && $itemEnUbicacion) {
                $stockItemEnUbicacion = $itemEnUbicacion->stock;

                // ===== MATRIZ DE DECISIÓN =====
                // Item con STOCK > 0 → Ubicación con item STOCK > 0
                if ($stockItemAsignar > 0 && $stockItemEnUbicacion > 0) {
                    DB::rollBack();
                    $itemOcupante = $itemEnUbicacion->item;
                    $mensaje = ' Esta ubicación ya está ocupada por el item: ' .
                        $itemOcupante->codigo . ' - ' . $itemOcupante->nombre .
                        ' (Stock: ' . $stockItemEnUbicacion . ')';

                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $mensaje
                        ], 400);
                    }

                    return redirect()->back()->with('error', $mensaje);
                }

                // Item con STOCK 0 → Ubicación con item STOCK > 0
                if ($stockItemAsignar <= 0 && $stockItemEnUbicacion > 0) {
                    DB::rollBack();
                    $itemOcupante = $itemEnUbicacion->item;
                    $mensaje = ' No se puede asignar un item sin stock a una ubicación ocupada. ' .
                        'La ubicación está ocupada por: ' . $itemOcupante->codigo . ' - ' . $itemOcupante->nombre .
                        ' (Stock: ' . $stockItemEnUbicacion . ')';

                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $mensaje
                        ], 400);
                    }

                    return redirect()->back()->with('error', $mensaje);
                }

                // Item con STOCK > 0 → Ubicación con item STOCK 0
                // Item con STOCK 0 → Ubicación con item STOCK 0
                if ($stockItemEnUbicacion <= 0) {
                    // Si ya viene con una decisión del modal
                    if ($request->filled('accion_item_anterior') && $request->filled('inventario_reemplazado_id')) {
                        $accion = $request->accion_item_anterior;
                        $inventarioReemplazadoId = $request->inventario_reemplazado_id;

                        if ($accion === 'eliminar') {
                            // Marcar como inactivo el item con stock 0
                            Inventario::where('id', $inventarioReemplazadoId)->update(['estado' => 0]);
                            Log::info("🗑️ Item con stock 0 eliminado del inventario: ID {$inventarioReemplazadoId}");
                        } elseif ($accion === 'reubicar') {
                            DB::rollBack();

                            return response()->json([
                                'status' => 'reubicar',
                                'inventario_id' => $inventarioReemplazadoId
                            ], 200);
                        }
                    } else {
                        // Primera vez: Solicitar decisión al usuario
                        DB::rollBack();
                        return response()->json([
                            'status' => 'decision_required',
                            'tipo' => 'asignacion',
                            'inventario_reemplazado_id' => $itemEnUbicacion->id,
                            'item' => [
                                'codigo' => $itemEnUbicacion->item->codigo,
                                'nombre' => $itemEnUbicacion->item->nombre,
                            ],
                            'mensaje' => 'La ubicación contiene un item sin stock. ¿Qué desea hacer?'
                        ], 409);
                    }
                }
            }
            //  INVENTARIO BASE (item creado sin ubicación)
            $inventarioBase = Inventario::where('item_id', $request->item_id)
                ->where('bodega_id', $request->bodega_id)
                ->where('estado', 1)
                ->whereNull('ubicacion_id')
                ->first();

            // LÓGICA DE ASIGNACIÓN
            // Si existe un registro del mismo item en la misma ubicación exacta, actualizar
            $existente = Inventario::where('item_id', $request->item_id)
                ->where('bodega_id', $request->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where(function ($query) use ($subdivisionPerchaId) {
                    if ($subdivisionPerchaId) {
                        $query->where('subdivision_percha_id', $subdivisionPerchaId);
                    } else {
                        $query->whereNull('subdivision_percha_id');
                    }
                })
                ->where(function ($query) use ($filaId) {
                    if ($filaId) {
                        $query->where('fila_id', $filaId);
                    } else {
                        $query->whereNull('fila_id');
                    }
                })
                ->where(function ($query) use ($cajonId) {
                    if ($cajonId) {
                        $query->where('cajon_id', $cajonId);
                    } else {
                        $query->whereNull('cajon_id');
                    }
                })
                ->where(function ($query) use ($subdivision) {
                    if ($subdivision) {
                        $query->where('subdivision', $subdivision);
                    } else {
                        $query->whereNull('subdivision');
                    }
                })
                ->where('estado', 1)
                ->first();

            if ($existente) {

                $nuevoStock = $existente->stock + $stockItemAsignar;

                if ($nuevoStock < 0) {
                    DB::rollBack();
                    throw new \Exception('Operación inválida: el stock no puede ser negativo.');
                }

                $existente->update([
                    'stock' => $nuevoStock,
                    'id_auditoria' => auth()->id(),
                ]);

                $mensaje = 'Stock actualizado correctamente. Nuevo stock: ' . $nuevoStock;

            } elseif ($inventarioBase) {
                if ($stockItemAsignar < 0) {
                    DB::rollBack();
                    throw new \Exception('No se puede asignar inventario base con stock negativo.');
                }
                // 2️⃣ EXISTE INVENTARIO BASE → SOLO ACTUALIZAR (NO CREAR)
                $inventarioBase->update([
                    'ubicacion_id' => $request->ubicacion_id,
                    'subdivision_percha_id' => $subdivisionPerchaId,
                    'fila_id' => $filaId,
                    'cajon_id' => $cajonId,
                    'subdivision' => $subdivision,
                    'stock' => $stockItemAsignar,
                    'id_auditoria' => auth()->id(),
                ]);

                $mensaje = 'Item asignado correctamente a la ubicación';

            } else {

                // 3️⃣ CASO EXTREMO (no debería pasar)
                Inventario::create([
                    'item_id' => $request->item_id,
                    'bodega_id' => $request->bodega_id,
                    'ubicacion_id' => $request->ubicacion_id,
                    'subdivision_percha_id' => $subdivisionPerchaId,
                    'fila_id' => $filaId,
                    'cajon_id' => $cajonId,
                    'subdivision' => $subdivision,
                    'stock' => $stockItemAsignar,
                    'id_auditoria' => auth()->id(),
                    'estado' => 1,
                ]);

                $mensaje = 'Item asignado correctamente';
            }

            DB::commit();

            // Verificar si es una petición AJAX
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => $mensaje
                ], 200);
            }

            return redirect()->back()->with('success', $mensaje);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al asignar inventario: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            // Verificar si es una petición AJAX
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ Error al asignar el item: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', '❌ Error al asignar el item: ' . $e->getMessage());
        }
    }

    /**
     * Reubicar un item del inventario
     *  MEJORADO: Ignora items con stock 0 en validaciones
     */
    public function reubicar(Request $request, $id)
    {
        $request->validate([
            'bodega_id' => 'required|exists:bodegas,id',
            'ubicacion_id' => 'required|exists:ubicacions,id',
            'subdivision_percha_id' => 'nullable|exists:percha_filas,id',
            'fila_id' => 'nullable',
            'cajon_id' => 'nullable|exists:percha_cajons,id',
            'subdivision' => 'nullable|string|max:50',
            'observaciones' => 'nullable|string|max:500',
            'accion_item_anterior' => 'nullable|in:eliminar,reubicar,reemplazar',
            'inventario_reemplazado_id' => 'nullable|exists:inventarios,id'
        ], [
            'bodega_id.required' => 'La bodega es obligatoria',
            'ubicacion_id.required' => 'Debe seleccionar una ubicación',
        ]);

        try {
            DB::beginTransaction();
            // === PROCESAR DECISIÓN DEL MODAL (REUBICAR) ===
            if (
                $request->filled('accion_item_anterior') &&
                $request->filled('inventario_reemplazado_id')
            ) {

                // PROCESAR ITEM CON STOCK 0 (REEMPLAZO)
                if ($request->accion_item_anterior === 'reemplazar') {

                    Inventario::where('id', $request->inventario_reemplazado_id)
                        ->update(['estado' => 0]);


                }


                // REUBICAR ITEM CON STOCK 0
                if ($request->accion_item_anterior === 'reubicar') {

                    DB::commit();

                    return response()->json([
                        'status' => 'reubicar',
                        'inventario_id' => $request->inventario_reemplazado_id
                    ], 200);
                }
            }

            $inventario = Inventario::with([
                'bodega',
                'ubicacion',
                'fila',
                'cajon',
                'item'
            ])->findOrFail($id);



            //  VALIDACIÓN CRÍTICA: Verificar que la bodega no cambie
            if ($inventario->bodega_id != $request->bodega_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => ' No se permite cambiar de bodega. Solo puede reubicar dentro de la misma bodega.'
                ], 400);
            }

            // Validar que la ubicación nueva pertenezca a la misma bodega
            $ubicacionNueva = Ubicacion::find($request->ubicacion_id);
            $MultiplesItems = strtoupper($ubicacionNueva->tipo) === 'ZONA';

            if (!$ubicacionNueva || $ubicacionNueva->bodega_id != $inventario->bodega_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => ' La ubicación seleccionada no pertenece a la bodega actual.'
                ], 400);
            }

            // Guardar ubicación origen
            $ubicacionOrigen = [
                'bodega_origen_id' => $inventario->bodega_id,
                'ubicacion_origen_id' => $inventario->ubicacion_id,
                'subdivision_percha_origen_id' => $inventario->subdivision_percha_id,
                'fila_origen_id' => $inventario->fila_id,
                'cajon_origen_id' => $inventario->cajon_id,
                'subdivision_origen' => $inventario->subdivision,
            ];

            // Validar que la nueva ubicación sea diferente
            $mismaUbicacion = (
                $inventario->ubicacion_id == $request->ubicacion_id &&
                $inventario->subdivision_percha_id == $request->subdivision_percha_id &&
                $inventario->fila_id == $request->fila_id &&
                $inventario->cajon_id == $request->cajon_id &&
                $inventario->subdivision == $request->subdivision
            );

            if ($mismaUbicacion) {
                return response()->json([
                    'status' => 'error',
                    'message' => ' La nueva ubicación debe ser diferente a la actual.'
                ], 400);
            }

            $subdivisionPerchaId = $request->filled('subdivision_percha_id') ? $request->subdivision_percha_id : null;
            $filaId = $request->filled('fila_id') ? $request->fila_id : null;
            $cajonId = $request->filled('cajon_id') ? $request->cajon_id : null;
            $subdivision = $request->filled('subdivision') ? $request->subdivision : null;

            //  VALIDACIÓN MEJORADA: Verificar si la ubicación destino está ocupada (solo items con stock > 0)
            // BUSCAR CUALQUIER ITEM EN LA UBICACIÓN DESTINO
            $itemEnDestino = Inventario::with('item')
                ->where('bodega_id', $inventario->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where('id', '!=', $id)
                ->where(function ($query) use ($subdivisionPerchaId) {
                    $subdivisionPerchaId
                        ? $query->where('subdivision_percha_id', $subdivisionPerchaId)
                        : $query->whereNull('subdivision_percha_id');
                })
                ->where(function ($query) use ($filaId) {
                    $filaId !== null
                        ? $query->where('fila_id', $filaId)
                        : $query->whereNull('fila_id');
                })
                ->where(function ($query) use ($cajonId) {
                    $cajonId
                        ? $query->where('cajon_id', $cajonId)
                        : $query->whereNull('cajon_id');
                })
                ->where(function ($query) use ($subdivision) {
                    $subdivision
                        ? $query->where('subdivision', $subdivision)
                        : $query->whereNull('subdivision');
                })
                ->where('estado', 1)
                ->first();

            if (!$MultiplesItems && $itemEnDestino) {

                // CASO 1: ITEM CON STOCK > 0 → BLOQUEAR
                if ($itemEnDestino->stock > 0) {
                    DB::rollBack();

                    return response()->json([
                        'status' => 'error',
                        'message' => 'La ubicación destino está ocupada por el item ' .
                            $itemEnDestino->item->codigo . ' - ' .
                            $itemEnDestino->item->nombre .
                            ' (Stock: ' . $itemEnDestino->stock . ')'
                    ], 400);
                }

                // CASO 2: ITEM CON STOCK = 0 → DECISIÓN
                if ($itemEnDestino->stock <= 0) {
                    DB::rollBack();

                    return response()->json([
                        'status' => 'decision_required',
                        'tipo' => 'reubicacion',
                        'inventario_reemplazado_id' => $itemEnDestino->id,
                        'item' => [
                            'codigo' => $itemEnDestino->item->codigo,
                            'nombre' => $itemEnDestino->item->nombre,
                        ],
                        'mensaje' => 'La ubicación contiene un item sin stock. ¿Qué desea hacer?'
                    ], 409);
                }
            }


            //  MEJORA: Marcar como inactivos los registros del mismo item con stock 0 en otras ubicaciones
            Inventario::where('item_id', $inventario->item_id)
                ->where('id', '!=', $id)
                ->where('stock', '<=', 0)
                ->where('estado', 1)
                ->update(['estado' => 0]);

            // Actualizar la ubicación del inventario
            $inventario->update([
                'bodega_id' => $inventario->bodega_id,
                'ubicacion_id' => $request->ubicacion_id,
                'subdivision_percha_id' => $subdivisionPerchaId,
                'fila_id' => $filaId,
                'cajon_id' => $cajonId,
                'subdivision' => $subdivision,
                'id_auditoria' => auth()->id(),
            ]);

            // Registrar el movimiento
            \App\Models\Movimiento::create([
                'inventario_id' => $inventario->id,
                'item_id' => $inventario->item_id,
                'usuario_id' => auth()->id(),

                // Origen
                'bodega_origen_id' => $ubicacionOrigen['bodega_origen_id'],
                'ubicacion_origen_id' => $ubicacionOrigen['ubicacion_origen_id'],
                'subdivision_percha_origen_id' => $ubicacionOrigen['subdivision_percha_origen_id'],
                'fila_origen_id' => $ubicacionOrigen['fila_origen_id'],
                'cajon_origen_id' => $ubicacionOrigen['cajon_origen_id'],
                'subdivision_origen' => $ubicacionOrigen['subdivision_origen'],

                // Destino
                'bodega_destino_id' => $inventario->bodega_id,
                'ubicacion_destino_id' => $request->ubicacion_id,
                'subdivision_percha_destino_id' => $subdivisionPerchaId,
                'fila_destino_id' => $filaId,
                'cajon_destino_id' => $cajonId,
                'subdivision_destino' => $subdivision,

                'cantidad' => $inventario->stock,
                'observaciones' => $request->observaciones,
                'tipo_movimiento' => 'reubicacion',
            ]);

            DB::commit();

            Log::info(' Item reubicado correctamente', [
                'inventario_id' => $inventario->id,
                'item' => $inventario->item->codigo,
                'bodega' => $inventario->bodega->nombre,
                'ubicacion_origen' => $ubicacionOrigen['ubicacion_origen_id'],
                'ubicacion_destino' => $request->ubicacion_id,
                'stock' => $inventario->stock,
                'usuario' => auth()->user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => ' Item reubicado correctamente dentro de ' . $inventario->bodega->nombre
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error al reubicar item: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'status' => 'error',
                'message' => '❌ Error al reubicar el item: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mostrar detalles de un inventario
     */
    public function show($id)
    {
        try {
            $inventario = Inventario::with(['item', 'bodega', 'ubicacion', 'fila', 'cajon', 'auditor'])
                ->findOrFail($id);

            return view('admin.inventarios.show', compact('inventario'));
        } catch (\Exception $e) {
            Log::error('Error al mostrar inventario: ' . $e->getMessage());
            return back()->with('error', 'No se pudo cargar el inventario');
        }
    }

    /**
     * Obtener ubicaciones de una bodega
     */
    public function getUbicaciones($bodegaId)
    {
        try {
            Log::info("Buscando ubicaciones para bodega_id: {$bodegaId}");

            $bodega = Bodega::find($bodegaId);
            if (!$bodega) {
                return response()->json([], 404);
            }

            $ubicaciones = Ubicacion::where('bodega_id', $bodegaId)
                ->where('estado', 1)
                ->orderBy('nombre_principal')
                ->get()
                ->map(function ($u) {
                    return [
                        'id' => $u->id,
                        'label' => "{$u->tipo} - {$u->nombre_principal}",
                    ];
                });

            return response()->json($ubicaciones);

        } catch (\Exception $e) {
            Log::error('Error al obtener ubicaciones: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Obtener subdivisiones de percha (percha_filas)
     */
    public function getSubdivisionesPorFila($ubicacionId)
    {
        try {
            Log::info("Buscando subdivisiones (percha_filas) para ubicacion_id: {$ubicacionId}");

            $filas = PerchaFila::where('ubicacion_id', $ubicacionId)
                ->where('estado', 1)
                ->orderBy('nombre')
                ->get();

            $response = $filas->map(function ($fila) {
                return [
                    'id' => $fila->id,
                    'nombre' => $fila->nombre
                ];
            });

            return response()->json($response);

        } catch (\Exception $e) {
            Log::error('Error al obtener subdivisiones por fila: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Obtener TODAS las filas de una subdivisión
     */
    public function getFilasPorSubPercha($perchaFilaId)
    {
        try {
            Log::info("🔍 Obteniendo TODAS las filas para percha_fila_id: {$perchaFilaId}");

            $perchaFila = PerchaFila::find($perchaFilaId);

            if (!$perchaFila) {
                Log::error("❌ No se encontró percha_fila con id: {$perchaFilaId}");
                return response()->json([]);
            }

            $filaInicio = null;
            $filaFin = null;

            // ESTRATEGIA 1: Usar campos fila_inicio y fila_fin si existen
            if (
                Schema::hasColumn('percha_filas', 'fila_inicio') &&
                Schema::hasColumn('percha_filas', 'fila_fin')
            ) {
                $filaInicio = $perchaFila->fila_inicio;
                $filaFin = $perchaFila->fila_fin;

                if ($filaInicio && $filaFin && $filaInicio <= $filaFin) {
                    $filas = collect(range($filaInicio, $filaFin))->map(function ($numero) {
                        return [
                            'id' => $numero,
                            'nombre' => 'Fila ' . $numero
                        ];
                    });

                    Log::info(" Usando fila_inicio/fila_fin: del {$filaInicio} al {$filaFin}");
                    return response()->json($filas);
                }
            }

            // ESTRATEGIA 2: Calcular rango basado en percha_cajons
            $minFila = PerchaCajon::where('percha_fila_id', $perchaFilaId)
                ->where('estado', 1)
                ->min('fila_numero');

            $maxFila = PerchaCajon::where('percha_fila_id', $perchaFilaId)
                ->where('estado', 1)
                ->max('fila_numero');

            if ($minFila && $maxFila) {
                $filas = collect(range($minFila, $maxFila))->map(function ($numero) {
                    return [
                        'id' => $numero,
                        'nombre' => 'Fila ' . $numero
                    ];
                });

                Log::info(" Calculado desde cajones: del {$minFila} al {$maxFila}");
                return response()->json($filas);
            }

            // ESTRATEGIA 3: Usar num_filas
            if (Schema::hasColumn('percha_filas', 'num_filas')) {
                $numFilas = $perchaFila->num_filas ?? 0;

                if ($numFilas > 0) {
                    $subdivisionesAnteriores = PerchaFila::where('ubicacion_id', $perchaFila->ubicacion_id)
                        ->where('id', '<', $perchaFilaId)
                        ->where('estado', 1)
                        ->orderBy('id')
                        ->get();

                    $inicio = 1;
                    foreach ($subdivisionesAnteriores as $anterior) {
                        $numFilasAnterior = $anterior->num_filas ?? 0;
                        $inicio += $numFilasAnterior;
                    }

                    $fin = $inicio + $numFilas - 1;

                    $filas = collect(range($inicio, $fin))->map(function ($numero) {
                        return [
                            'id' => $numero,
                            'nombre' => 'Fila ' . $numero
                        ];
                    });

                    Log::info(" Calculado con num_filas: del {$inicio} al {$fin}");
                    return response()->json($filas);
                }
            }

            // ESTRATEGIA 4: Generar 5 filas por defecto
            Log::warning("⚠️ Generando 5 filas por defecto");

            $subdivisionesAnteriores = PerchaFila::where('ubicacion_id', $perchaFila->ubicacion_id)
                ->where('id', '<', $perchaFilaId)
                ->where('estado', 1)
                ->count();

            $inicio = ($subdivisionesAnteriores * 5) + 1;
            $fin = $inicio + 4;

            $filas = collect(range($inicio, $fin))->map(function ($numero) {
                return [
                    'id' => $numero,
                    'nombre' => 'Fila ' . $numero
                ];
            });

            return response()->json($filas);

        } catch (\Exception $e) {
            Log::error('❌ Error al obtener filas: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Obtener cajones de una fila específica
     */
    public function getCajones($ubicacionId, $filaNumero)
    {
        try {
            Log::info("Buscando cajones | ubicacion_id: {$ubicacionId} | fila_numero: {$filaNumero}");

            $cajones = PerchaCajon::join(
                'percha_filas',
                'percha_cajons.percha_fila_id',
                '=',
                'percha_filas.id'
            )
                ->where('percha_filas.ubicacion_id', $ubicacionId)
                ->where('percha_cajons.fila_numero', $filaNumero)
                ->where('percha_cajons.estado', 1)
                ->where('percha_filas.estado', 1)
                ->select(
                    'percha_cajons.id',
                    'percha_cajons.nombre_cajon'
                )
                ->orderBy('percha_cajons.nombre_cajon')
                ->get();

            return response()->json(
                $cajones->map(function ($cajon) {
                    return [
                        'id' => $cajon->id,
                        'nombre' => $cajon->nombre_cajon
                    ];
                })
            );

        } catch (\Exception $e) {
            Log::error('Error al obtener cajones: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Obtener subdivisiones de un cajón
     */
    public function getSubdivisiones($cajonId)
    {
        try {
            Log::info("Buscando subdivisiones para cajon_id: {$cajonId}");

            $cajon = PerchaCajon::find($cajonId);

            if (!$cajon || empty($cajon->nombres_subdivisiones)) {
                return response()->json([]);
            }

            $subdivisiones = $cajon->nombres_subdivisiones;

            $response = collect($subdivisiones)->map(function ($sub) {
                return [
                    'id' => $sub,
                    'nombre' => 'Subdivisión ' . $sub
                ];
            });

            return response()->json($response);

        } catch (\Exception $e) {
            Log::error('Error al obtener subdivisiones: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    /**
     * Obtener detalle de stock por item
     */
    public function getDetalleStock($id)
    {
        $detalle = Inventario::with(['bodega', 'ubicacion', 'fila'])
            ->where('item_id', $id)
            ->where('stock', '>', 0) //  Solo mostrar ubicaciones con stock
            ->get();

        return response()->json($detalle);
    }

    /**
     * Ver historial de movimientos de un item
     */
    /**
     * Obtener la bodega de un item
     */
    public function getItemBodega($itemId)
    {
        try {
            // Buscar el item
            $item = \App\Models\Item::findOrFail($itemId);

            // Obtener el inventario más reciente del item para determinar su bodega
            $inventario = \App\Models\Inventario::where('item_id', $itemId)
                ->with('bodega')
                ->latest()
                ->first();

            if ($inventario && $inventario->bodega) {
                return response()->json([
                    'bodega_id' => $inventario->bodega_id,
                    'bodega_nombre' => $inventario->bodega->nombre
                ]);
            }

            // Si el item no tiene inventario, buscar si tiene bodega por defecto
            // (ajusta esto según tu lógica de negocio)
            if (isset($item->bodega_id)) {
                return response()->json([
                    'bodega_id' => $item->bodega_id,
                    'bodega_nombre' => $item->bodega->nombre ?? 'Sin nombre'
                ]);
            }

            return response()->json([
                'bodega_id' => null,
                'bodega_nombre' => null
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener bodega del item',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener filas (método heredado para compatibilidad)
     */
    public function getFilas($ubicacionId)
    {
        try {
            Log::info("Buscando filas desde percha_cajons para ubicacion_id: {$ubicacionId}");

            $filas = PerchaCajon::join(
                'percha_filas',
                'percha_cajons.percha_fila_id',
                '=',
                'percha_filas.id'
            )
                ->where('percha_filas.ubicacion_id', $ubicacionId)
                ->where('percha_cajons.estado', 1)
                ->select('percha_cajons.fila_numero')
                ->distinct()
                ->orderBy('percha_cajons.fila_numero')
                ->get();

            return response()->json(
                $filas->map(function ($fila) {
                    return [
                        'id' => $fila->fila_numero,
                        'nombre' => 'Fila ' . $fila->fila_numero
                    ];
                })
            );

        } catch (\Exception $e) {
            Log::error('Error al obtener filas: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }


    public function data($id)
    {
        $inventario = Inventario::with([
            'item',
            'bodega',
            'ubicacion',
            'fila',
            'cajon'
        ])->findOrFail($id);

        return response()->json($inventario);
    }

    public function consultarStock($item_id, $bodega_id)
    {
        $stock = Inventario::where('item_id', $item_id)
            ->where('bodega_id', $bodega_id)
            ->where('estado', 1)
            ->sum('stock');

        return response()->json([
            'stock' => max(0, $stock)
        ]);
    }

    /**
     * API para obtener datos del inventario (DataTable AJAX)
     * Retorna JSON con datos actualizados en tiempo real
     */
    /**
     * API para obtener datos del inventario (DataTable AJAX)
     * Retorna JSON con datos actualizados en tiempo real
     */
    /**
     * API para obtener datos del inventario (DataTable AJAX)
     *  SIMPLIFICADO: Solo retorna stock y stock_devolucion (NO stock_total)
     */
    public function getDatos(Request $request)
    {
        try {
            $bodegaId = $request->get('bodega_id');

            if (!$bodegaId || $bodegaId === '' || $bodegaId === null) {
                return response()->json([
                    'data' => [],
                    'resumen' => [
                        'totalItems' => 0,
                        'disponibles' => 0,
                        'stockBajo' => 0,
                        'sinStock' => 0
                    ],
                    'timestamp' => now()->toDateTimeString()
                ]);
            }

            $query = Inventario::with([
                'item:id,codigo,nombre',
                'bodega:id,nombre',
                'ubicacion:id,tipo,nombre_principal',
                'fila',
                'cajon:id,nombre_cajon',
                'subdivisionPercha:id,nombre'
            ])
                ->where('estado', 1)
                ->where('stock', '>=', 0)
                ->whereNotNull('ubicacion_id');

            if ($bodegaId !== 'todas') {
                $query->where('bodega_id', $bodegaId);
            }

            $inventarios = $query->orderBy('created_at', 'desc')->get();

            $data = $inventarios->map(function ($inv) {
                // 🎯 LÓGICA CLAVE: Determinar qué stock mostrar
                $esZonaMerma = (
                    strtoupper($inv->ubicacion->tipo ?? '') === 'ZONA' &&
                    strtoupper($inv->ubicacion->nombre_principal ?? '') === 'ZONA DE MERMA'
                );

                // Si es Zona de Merma, usar stock_devolucion, sino usar stock normal
                $stockAMostrar = $esZonaMerma ? ($inv->stock_devolucion ?? 0) : $inv->stock;

                return [
                    'id' => $inv->id,
                    'item_codigo' => $inv->item->codigo ?? '-',
                    'item_nombre' => $inv->item->nombre ?? '-',
                    'bodega_id' => $inv->bodega_id,
                    'bodega_nombre' => $inv->bodega->nombre ?? '-',
                    'ubicacion_id' => $inv->ubicacion_id,
                    'ubicacion_tipo' => $inv->ubicacion->tipo ?? null,
                    'ubicacion_nombre' => $inv->ubicacion->nombre_principal ?? null,
                    'subdivision_percha_id' => $inv->subdivision_percha_id,
                    'subdivision_percha_nombre' => $inv->subdivisionPercha->nombre ?? '-',
                    'fila_id' => $inv->fila_id,
                    'cajon_id' => $inv->cajon_id,
                    'cajon_nombre' => $inv->cajon->nombre_cajon ?? null,
                    'subdivision' => $inv->subdivision,
                    'stock' => $stockAMostrar, // 🎯 Stock correcto según ubicación
                    'es_zona_merma' => $esZonaMerma, // 🎯 Flag para el frontend
                ];
            });

            // Resúmenes basados en stock normal (sin contar devoluciones)
            $resumen = [
                'totalItems' => $inventarios->count(),
                'disponibles' => $inventarios->where('stock', '>', 10)->count(),
                'stockBajo' => $inventarios->whereBetween('stock', [1, 10])->count(),
                'sinStock' => $inventarios->where('stock', '<=', 0)->count(),
            ];

            return response()->json([
                'data' => $data,
                'resumen' => $resumen,
                'timestamp' => now()->toDateTimeString()
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error en API getDatos: ' . $e->getMessage());

            return response()->json([
                'data' => [],
                'resumen' => [
                    'totalItems' => 0,
                    'disponibles' => 0,
                    'stockBajo' => 0,
                    'sinStock' => 0
                ],
                'error' => 'Error al cargar datos'
            ], 500);
        }
    }
    public function get_detalle($id)
    {
        try {
            Log::info('🔍 Consultando inventario para item_id: ' . $id);

            $inventarios = Inventario::with(['bodega', 'ubicacion'])
                ->where('item_id', $id)
                ->where('estado', 1)
                // ✅ EXCLUIR stock en 0 o negativo
                ->where('stock', '>', 0)
                // ✅ EXCLUIR registros sin bodega asignada
                ->whereHas('bodega')
                // ✅ EXCLUIR registros en ZONA DE MERMA
                ->where(function ($query) {
                    $query->whereDoesntHave('ubicacion', function ($ubicacionQuery) {
                        $ubicacionQuery->where('tipo', 'ZONA')
                            ->where('nombre_principal', 'ZONA DE MERMA');
                    })
                        ->orWhereNull('ubicacion_id');
                })
                ->get();

            Log::info('✅ Registros encontrados: ' . $inventarios->count());

            foreach ($inventarios as $inv) {
                Log::info('📦 Bodega: ' . ($inv->bodega->nombre ?? 'NULL') .
                    ' | Stock: ' . $inv->stock .
                    ' | Ubicación: ' . ($inv->ubicacion->nombre_principal ?? 'Sin ubicación'));
            }

            return response()->json($inventarios);

        } catch (\Exception $e) {
            Log::error('❌ Error en get_detalle inventario', [
                'item_id' => $id,
                'error' => $e->getMessage(),
                'linea' => $e->getLine(),
                'archivo' => $e->getFile()
            ]);

            return response()->json([
                'error' => 'Error al consultar el inventario'
            ], 500);
        }
    }

    /**
     * Vista de resumen general de inventario
     */
    public function resumen()
    {
        $bodegas = Bodega::where('estado', 1)->orderBy('nombre')->get();


        $categorias = Categoria::where('estado', 1)
            ->orderBy('nombre')
            ->get();


        $marcas = Marca::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        return view('admin.inventarios.resumen', compact('bodegas', 'categorias', 'marcas'));
    }

    /**
     * API para obtener datos del resumen
     */
    // En InventarioController.php, método getResumenDatos()

    public function getResumenDatos(Request $request)
    {
        try {
            if (!$request->filled('item_id')) {
                return response()->json([
                    'data' => [],
                    'message' => 'Debe seleccionar un producto o TODOS',
                    'timestamp' => now()->toDateTimeString()
                ], 400);
            }

            $query = DB::table('inventarios as inv')
                ->join('items as i', 'inv.item_id', '=', 'i.id')
                ->join('bodegas as b', 'inv.bodega_id', '=', 'b.id')
                ->leftJoin('categorias as c', 'i.categoria_id', '=', 'c.id')
                ->leftJoin('marcas as m', 'i.marca_id', '=', 'm.id')
                ->where('inv.estado', 1)
                ->where(function ($q) {
                    $q->where('inv.stock', '>=', 0)
                        ->orWhere('inv.stock_devolucion', '>=', 0);
                })
                ->whereNotNull('inv.bodega_id');

            if ($request->item_id !== 'ALL') {
                $query->where('inv.item_id', $request->item_id);
            }

            if ($request->filled('bodega_id') && $request->bodega_id !== '') {
                $query->where('inv.bodega_id', $request->bodega_id);
            }

            if ($request->filled('categoria_id') && $request->categoria_id !== '') {
                $query->where('i.categoria_id', $request->categoria_id);
            }

            if ($request->filled('marca_id') && $request->marca_id !== '') {
                $query->where('i.marca_id', $request->marca_id);
            }
            if ($request->filled('estado_stock') && $request->estado_stock !== '') {
                switch ($request->estado_stock) {
                    case 'ALTO':
                        $query->havingRaw('(COALESCE(SUM(inv.stock), 0) + COALESCE(SUM(inv.stock_devolucion), 0)) > 10');
                        break;
                    case 'MEDIO':
                        $query->havingRaw('(COALESCE(SUM(inv.stock), 0) + COALESCE(SUM(inv.stock_devolucion), 0)) BETWEEN 6 AND 10');
                        break;
                    case 'BAJO':
                        $query->havingRaw('(COALESCE(SUM(inv.stock), 0) + COALESCE(SUM(inv.stock_devolucion), 0)) BETWEEN 1 AND 5');
                        break;
                    case 'CERO':
                        $query->havingRaw('(COALESCE(SUM(inv.stock), 0) + COALESCE(SUM(inv.stock_devolucion), 0)) = 0');
                        break;
                }
            }

            $resumen = $query->select(
                'i.id as item_id',
                'i.codigo',
                'i.nombre',
                'c.nombre as categoria',
                'm.nombre as marca',
                'b.id as bodega_id',
                'b.nombre as bodega_nombre',
                'b.direccion as bodega_direccion',
                // 🔥 CORRECCIÓN: Asegurar que suma correctamente
                DB::raw('COALESCE(SUM(inv.stock), 0) as stock'),
                DB::raw('COALESCE(SUM(inv.stock_devolucion), 0) as stock_devolucion'),
                DB::raw('COALESCE(SUM(inv.stock), 0) + COALESCE(SUM(inv.stock_devolucion), 0) as stock_total')
            )
                ->groupBy('i.id', 'i.codigo', 'i.nombre', 'c.nombre', 'm.nombre', 'b.id', 'b.nombre', 'b.direccion')
                ->orderBy('i.codigo', 'asc')
                ->orderBy('stock_total', 'desc')
                ->get();

            if ($resumen->isEmpty()) {
                return response()->json([
                    'data' => [],
                    'message' => 'No se encontró stock para los filtros seleccionados',
                    'timestamp' => now()->toDateTimeString()
                ]);
            }

            $userRole = auth()->user()->getRoleNames();
            $mostrarStockCompleto = auth()->user()->hasAnyRole([
                'BODEGA',
                'SUPERVISOR'
            ]);

            $totalStock = $mostrarStockCompleto
                ? $resumen->sum('stock_total')
                : $resumen->sum('stock');

            $totalBodegas = ($request->item_id === 'ALL')
                ? $resumen->unique('bodega_id')->count()
                : $resumen->count();

            Log::info('🔍 Datos de resumen calculados', [
                'user_id' => auth()->id(),
                'roles' => $userRole,
                'mostrar_stock_completo' => $mostrarStockCompleto,
                'total_stock' => $totalStock,
                'primer_registro' => $resumen->first()
            ]);

            return response()->json([
                'data' => $resumen,
                'total_stock' => $totalStock,
                'total_bodegas' => $totalBodegas,
                'user_roles' => $userRole,
                'mostrar_stock_completo' => $mostrarStockCompleto,
                'timestamp' => now()->toDateTimeString()
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error en getResumenDatos: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'data' => [],
                'error' => 'Error al cargar resumen: ' . $e->getMessage()
            ], 500);
        }
    }
}