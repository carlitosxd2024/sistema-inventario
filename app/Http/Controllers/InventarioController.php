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
            ->whereNotNull('ubicacion_id')   // CLAVE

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
            'fila_id' => 'nullable|exists:percha_filas,id',
            'cajon_id' => 'nullable|exists:percha_cajons,id',

        ], [
            'item_id.required' => 'Debe seleccionar un item',
            'bodega_id.required' => 'Debe seleccionar una bodega',
            'ubicacion_id.required' => 'Debe seleccionar una ubicación',
            'fila_id.required' => 'Debe seleccionar una fila',
            'cajon_id.required' => 'Debe seleccionar un cajón',
            'cantidad.required' => 'Debe ingresar una cantidad',
            'cantidad.min' => 'La cantidad debe ser mayor a 0',
        ]);
        $ubicacion = Ubicacion::findOrFail($request->ubicacion_id);

        // VALIDACIÓN CORRECTA
        $esZona = $ubicacion->tipo === 'Zona';
        try {
            $item = Item::findOrFail($request->item_id);
            $cantidad = $item->cantidad; //cantidad real del item

            $inventarioExistente = Inventario::with(['bodega', 'ubicacion', 'fila', 'cajon'])
                ->where('item_id', $request->item_id)
                ->where('estado', 1)
                ->first();

            if ($inventarioExistente) {

                $mensaje = 'Este item ya está asignado a la ubicación: ' .
                    $inventarioExistente->bodega->nombre . ' > ' .
                    $inventarioExistente->ubicacion->tipo . '-' . $inventarioExistente->ubicacion->nombre_principal . ' > ' .
                    'Fila:' . ($inventarioExistente->cajon->fila_numero ?? 'ninguna') . ' > ' .
                    ($inventarioExistente->cajon->nombre_cajon ?? 'ninguna') . ' > ' .
                    ($inventarioExistente->subdivision ?? 'ninguna');

                return redirect()->back()->with('error', $mensaje);
            }



            DB::beginTransaction();

            // Verificar si ya existe inventario en esa ubicación exacta
            $existente = Inventario::where('item_id', $request->item_id)
                ->where('bodega_id', $request->bodega_id)
                ->where('ubicacion_id', $request->ubicacion_id)
                ->where('fila_id', $request->fila_id)
                ->where('cajon_id', $request->cajon_id)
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
                    'fila_id' => $esZona ? null : $request->fila_id,
                    'cajon_id' => $esZona ? null : $request->cajon_id,
                    'subdivision' => $request->subdivision,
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
                        // TEXTO FINAL QUE SE VERÁ EN EL SELECT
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
    public function getCajones($filaId)
    {
        try {
            Log::info("Buscando cajones para fila_id: {$filaId}");

            // Verificar que la fila existe
            $fila = PerchaFila::find($filaId);
            if (!$fila) {
                Log::error("Fila no encontrada con ID: {$filaId}");
                return response()->json(['error' => 'Fila no encontrada'], 404);
            }

            // Obtener cajones
            $cajones = PerchaCajon::where('percha_fila_id', $filaId)
                ->where('estado', 1)
                ->select('id', 'nombre_cajon')
                ->orderBy('nombre_cajon')
                ->get();

            Log::info("Cajones encontrados: " . $cajones->count());

            // Formatear respuesta con el campo 'nombre' para el select
            $cajonesFormateados = $cajones->map(function ($cajon) {
                return [
                    'id' => $cajon->id,
                    'nombre' => $cajon->nombre_cajon,

                ];
            });

            return response()->json($cajonesFormateados);

        } catch (\Exception $e) {
            Log::error('Error al obtener cajones: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'error' => 'Error al cargar cajones',
                'message' => $e->getMessage()
            ], 500);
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

            // YA ES UN ARRAY (no json_decode)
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