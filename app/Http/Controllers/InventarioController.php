<?php

namespace App\Http\Controllers;

use App\Models\Inventario;
use App\Models\Bodega;
use App\Models\Ubicacion;
use App\Models\PerchaFila;
use App\Models\PerchaCajon;
use App\Models\Item;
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

        $inventarios = Inventario::with(['item', 'bodega', 'ubicacion', 'fila', 'cajon', 'subdivisionPercha'])
            ->when($bodegaId, function ($query) use ($bodegaId) {
                $query->where('bodega_id', $bodegaId);
            })
            ->where('estado', 1)
            ->whereNotNull('ubicacion_id')
            ->orderBy('created_at', 'desc')
            ->get();

        // Resúmenes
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
        ], [
            'item_id.required' => 'Debe seleccionar un item',
            'bodega_id.required' => 'Debe seleccionar una bodega',
            'ubicacion_id.required' => 'Debe seleccionar una ubicación',
        ]);

        try {
            $ubicacion = Ubicacion::find($request->ubicacion_id);

            if (!$ubicacion) {
                return redirect()->back()->with('error', 'La ubicación seleccionada no existe.');
            }

            $item = Item::findOrFail($request->item_id);
            $cantidad = $item->cantidad;

            //  VALIDACIÓN 1: Verificar si el item ya tiene una ubicación asignada
            $inventarioExistente = Inventario::with(['bodega', 'ubicacion', 'fila', 'cajon', 'subdivisionPercha'])
                ->where('item_id', $request->item_id)
                ->where('estado', 1)
                ->whereNotNull('ubicacion_id')
                ->first();

            if ($inventarioExistente) {
                $ubicacionActual = $inventarioExistente->bodega->nombre ?? 'Bodega no disponible';

                if ($inventarioExistente->ubicacion) {
                    $ubicacionActual .= ' > ' . $inventarioExistente->ubicacion->nombre_principal;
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

                $mensaje = 'Este item ya está asignado a: ' . $ubicacionActual;
                return redirect()->back()->with('error', $mensaje);
            }

            DB::beginTransaction();

            $subdivisionPerchaId = $request->filled('subdivision_percha_id') ? $request->subdivision_percha_id : null;
            $filaId = $request->filled('fila_id') ? $request->fila_id : null;
            $cajonId = $request->filled('cajon_id') ? $request->cajon_id : null;
            $subdivision = $request->filled('subdivision') ? $request->subdivision : null;

            //  VALIDACIÓN 2: Verificar si la ubicación específica está ocupada por otro item
            $ubicacionOcupada = Inventario::with(['item'])
                ->where('bodega_id', $request->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where('item_id', '!=', $request->item_id) //  Importante: excluir el item actual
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

            if ($ubicacionOcupada) {
                DB::rollBack();

                $itemOcupante = $ubicacionOcupada->item;
                $mensaje = ' Esta ubicación ya está ocupada por el item: ' .
                    $itemOcupante->codigo . ' - ' . $itemOcupante->nombre;

                return redirect()->back()->with('error', $mensaje);
            }

            //  Si no está ocupada, proceder con la asignación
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
                $existente->increment('stock', $cantidad);
                $mensaje = 'Stock actualizado correctamente. Nuevo stock: ' . $existente->stock;
            } else {
                Inventario::create([
                    'item_id' => $request->item_id,
                    'bodega_id' => $request->bodega_id,
                    'ubicacion_id' => $request->ubicacion_id,
                    'subdivision_percha_id' => $subdivisionPerchaId,
                    'fila_id' => $filaId,
                    'cajon_id' => $cajonId,
                    'subdivision' => $subdivision,
                    'stock' => $cantidad,
                    'id_auditoria' => auth()->id(),
                    'estado' => true,
                ]);

                $mensaje = 'Item asignado correctamente a la ubicación';
            }

            DB::commit();
            return redirect()->back()->with('success', $mensaje);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al asignar inventario: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return redirect()->back()->with('error', 'Error al asignar el item: ' . $e->getMessage());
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
     *  SOLUCIÓN DEFINITIVA - Obtener TODAS las filas de una subdivisión
     * Muestra todas las filas del rango, tengan o no cajones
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

                    Log::info(" Usando fila_inicio/fila_fin: del {$filaInicio} al {$filaFin} (" . $filas->count() . " filas)");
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

                Log::info(" Calculado desde cajones: del {$minFila} al {$maxFila} (" . $filas->count() . " filas)");
                return response()->json($filas);
            }

            // ESTRATEGIA 3: Usar num_filas y calcular inicio basado en subdivisiones anteriores
            if (Schema::hasColumn('percha_filas', 'num_filas')) {
                $numFilas = $perchaFila->num_filas ?? 0;

                if ($numFilas > 0) {
                    // Calcular el inicio sumando las filas de subdivisiones anteriores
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

                    Log::info(" Calculado con num_filas: del {$inicio} al {$fin} (" . $filas->count() . " filas)");
                    return response()->json($filas);
                }
            }

            // ESTRATEGIA 4: Último recurso - generar 5 filas por defecto
            Log::warning("⚠️ No hay configuración. Generando 5 filas por defecto");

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

            Log::info("🔧 Generadas por defecto: del {$inicio} al {$fin}");
            return response()->json($filas);

        } catch (\Exception $e) {
            Log::error('❌ Error al obtener filas: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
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
            ->get();

        return response()->json($detalle);
    }

    public function consultarStock($item_id, $bodega_id)
    {
        $stock = Inventario::where('item_id', $item_id)
            ->where('bodega_id', $bodega_id)
            ->value('stock') ?? 0; 

        return response()->json(['stock' => $stock]);
    }
    /**
     * Reubicar un item del inventario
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
        ], [
            'bodega_id.required' => 'La bodega es obligatoria',
            'ubicacion_id.required' => 'Debe seleccionar una ubicación',
        ]);

        try {
            DB::beginTransaction();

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
                    'message' => '❌ No se permite cambiar de bodega. Solo puede reubicar dentro de la misma bodega.'
                ], 400);
            }

            // Validar que la ubicación nueva pertenezca a la misma bodega
            $ubicacionNueva = Ubicacion::find($request->ubicacion_id);
            if (!$ubicacionNueva || $ubicacionNueva->bodega_id != $inventario->bodega_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => '❌ La ubicación seleccionada no pertenece a la bodega actual.'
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
                    'message' => 'La nueva ubicación debe ser diferente a la actual.'
                ], 400);
            }

            // VALIDACIÓN NUEVA: Verificar si la ubicación destino está ocupada por otro item
            $subdivisionPerchaId = $request->filled('subdivision_percha_id') ? $request->subdivision_percha_id : null;
            $filaId = $request->filled('fila_id') ? $request->fila_id : null;
            $cajonId = $request->filled('cajon_id') ? $request->cajon_id : null;
            $subdivision = $request->filled('subdivision') ? $request->subdivision : null;

            $ubicacionOcupada = Inventario::with(['item'])
                ->where('bodega_id', $inventario->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where('id', '!=', $id) //  Excluir el inventario que se está reubicando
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

            if ($ubicacionOcupada) {
                DB::rollBack();

                $itemOcupante = $ubicacionOcupada->item;
                $mensaje = ' La ubicación destino ya está ocupada por el item: ' .
                    $itemOcupante->codigo . ' - ' . $itemOcupante->nombre;

                return response()->json([
                    'status' => 'error',
                    'message' => $mensaje
                ], 400);
            }

            // Si la ubicación no está ocupada, proceder con la reubicación
            $inventario->update([
                'bodega_id' => $inventario->bodega_id, //  MANTIENE LA MISMA BODEGA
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

                // Origen (bodega no cambia)
                'bodega_origen_id' => $ubicacionOrigen['bodega_origen_id'],
                'ubicacion_origen_id' => $ubicacionOrigen['ubicacion_origen_id'],
                'subdivision_percha_origen_id' => $ubicacionOrigen['subdivision_percha_origen_id'],
                'fila_origen_id' => $ubicacionOrigen['fila_origen_id'],
                'cajon_origen_id' => $ubicacionOrigen['cajon_origen_id'],
                'subdivision_origen' => $ubicacionOrigen['subdivision_origen'],

                // Destino (misma bodega)
                'bodega_destino_id' => $inventario->bodega_id, //  MISMA BODEGA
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

            Log::info('Item reubicado correctamente dentro de la misma bodega', [
                'inventario_id' => $inventario->id,
                'item' => $inventario->item->codigo,
                'bodega' => $inventario->bodega->nombre,
                'ubicacion_origen' => $ubicacionOrigen['ubicacion_origen_id'],
                'ubicacion_destino' => $request->ubicacion_id,
                'usuario' => auth()->user()->name,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Item reubicado correctamente dentro de ' . $inventario->bodega->nombre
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
     * Ver historial de movimientos de un item
     */
    public function historialMovimientos($itemId)
    {
        try {
            $item = Item::findOrFail($itemId);

            $movimientos = \App\Models\Movimiento::with([
                'usuario',
                'bodegaOrigen',
                'ubicacionOrigen',
                'subdivisionPerchaOrigen',
                'cajonOrigen',
                'ubicacionDestino',
                'subdivisionPerchaDestino',
                'cajonDestino'
            ])
                ->where('item_id', $itemId)
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return view('admin.inventarios.historial', compact('item', 'movimientos'));

        } catch (\Exception $e) {
            Log::error('Error al cargar historial: ' . $e->getMessage());
            return back()->with('error', 'No se pudo cargar el historial de movimientos');
        }
    }
    /**
     * Métodos heredados para compatibilidad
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
}