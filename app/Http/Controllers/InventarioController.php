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

class InventarioController extends Controller
{
    /**
     * Mostrar listado de inventario con filtros y resumen
     */
    public function ubicacion(Request $request)
    {
        $bodegas = Bodega::where('estado', 1)->orderBy('nombre')->get();

        $bodegaId = $request->get('bodega_id');

        $inventarios = Inventario::with(['item', 'bodega', 'ubicacion', 'fila', 'cajon'])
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
        // VALIDACIÓN FLEXIBLE: Solo bodega y ubicación son obligatorios
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'bodega_id' => 'required|exists:bodegas,id',
            'ubicacion_id' => 'required|exists:ubicacions,id',
            'fila_id' => 'nullable|exists:percha_filas,id',
            'cajon_id' => 'nullable|exists:percha_cajons,id',
            'subdivision' => 'nullable|string|max:50',
        ], [
            'item_id.required' => 'Debe seleccionar un item',
            'bodega_id.required' => 'Debe seleccionar una bodega',
            'ubicacion_id.required' => 'Debe seleccionar una ubicación',
        ]);

        try {
            // Verificar que la ubicación existe
            $ubicacion = Ubicacion::find($request->ubicacion_id);

            if (!$ubicacion) {
                return redirect()->back()->with('error', 'La ubicación seleccionada no existe.');
            }

            $item = Item::findOrFail($request->item_id);
            $cantidad = $item->cantidad;

            // Verificar si el item ya está asignado CON ubicación específica
            $inventarioExistente = Inventario::with(['bodega', 'ubicacion', 'fila', 'cajon'])
                ->where('item_id', $request->item_id)
                ->where('estado', 1)
                ->whereNotNull('ubicacion_id') // SOLO si tiene ubicación asignada
                ->first();

            if ($inventarioExistente) {
                // Construir mensaje de ubicación actual
                $ubicacionActual = $inventarioExistente->bodega->nombre ?? 'Bodega no disponible';

                // Agregar ubicación si existe
                if ($inventarioExistente->ubicacion) {
                    $ubicacionActual .= ' > ' . $inventarioExistente->ubicacion->tipo . '-' . $inventarioExistente->ubicacion->nombre_principal;
                }

                // Agregar fila si existe
                if ($inventarioExistente->fila) {
                    $ubicacionActual .= ' > Fila: ' . $inventarioExistente->fila->nombre;
                }

                // Agregar cajón si existe
                if ($inventarioExistente->cajon) {
                    $ubicacionActual .= ' > Cajón: ' . $inventarioExistente->cajon->nombre_cajon;
                }

                // Agregar subdivisión si existe
                if ($inventarioExistente->subdivision) {
                    $ubicacionActual .= ' > Subdivisión: ' . $inventarioExistente->subdivision;
                }

                $mensaje = 'Este item ya está asignado a: ' . $ubicacionActual;
                return redirect()->back()->with('error', $mensaje);
            }

            DB::beginTransaction();

            // Preparar valores para fila_id y cajon_id (null si no se seleccionaron)
            $filaId = $request->filled('fila_id') ? $request->fila_id : null;
            $cajonId = $request->filled('cajon_id') ? $request->cajon_id : null;
            $subdivision = $request->filled('subdivision') ? $request->subdivision : null;

            // Verificar si ya existe inventario en esa ubicación exacta
            $existente = Inventario::where('item_id', $request->item_id)
                ->where('bodega_id', $request->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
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
                // Si existe, incrementar el stock
                $existente->increment('stock', $cantidad);
                $mensaje = 'Stock actualizado correctamente. Nuevo stock: ' . $existente->stock;
            } else {
                // Si no existe, crear nuevo registro
                Inventario::create([
                    'item_id' => $request->item_id,
                    'bodega_id' => $request->bodega_id,
                    'ubicacion_id' => $request->ubicacion_id,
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
     * Obtener ubicaciones de una bodega (API JSON)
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
     * Obtener filas de una ubicación (API JSON)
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

    /**
     * Obtener cajones de una fila (API JSON)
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
                ->where('percha_filas.ubicacion_id', $ubicacionId) // 🔥 FILTRO CLAVE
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
     * Obtener subdivisiones de un cajón (API JSON)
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

    public function getDetalleStock($id)
    {
        $detalle = Inventario::with(['bodega', 'ubicacion', 'fila'])
            ->where('item_id', $id)
            ->get();

        return response()->json($detalle);
    }



}