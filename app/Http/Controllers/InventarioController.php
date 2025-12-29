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
            Log::info("Buscando filas para ubicacion_id: {$ubicacionId}");

            // Verificar que la ubicación existe
            $ubicacion = Ubicacion::find($ubicacionId);
            if (!$ubicacion) {
                Log::error("Ubicación no encontrada con ID: {$ubicacionId}");
                return response()->json(['error' => 'Ubicación no encontrada'], 404);
            }

            // Obtener filas
            $filas = PerchaFila::where('ubicacion_id', $ubicacionId)
                ->where('estado', 1)
                ->select('id', 'nombre', 'descripcion')
                ->orderBy('nombre')
                ->get();

            Log::info("Filas encontradas: " . $filas->count());

            return response()->json($filas);

        } catch (\Exception $e) {
            Log::error('Error al obtener filas: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'error' => 'Error al cargar filas',
                'message' => $e->getMessage()
            ], 500);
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
     * Agregar stock a un inventario
     */
    public function addStock(Request $request, $id)
    {
        $request->validate([
            'cantidad' => 'required|integer|min:1',
        ], [
            'cantidad.required' => 'Debe ingresar una cantidad',
            'cantidad.min' => 'La cantidad debe ser mayor a 0',
        ]);

        try {
            DB::beginTransaction();

            $inventario = Inventario::findOrFail($id);
            $stockAnterior = $inventario->stock;
            $inventario->increment('stock', $request->cantidad);

            Log::info("Stock agregado - ID: {$id}, Anterior: {$stockAnterior}, Agregado: {$request->cantidad}, Nuevo: {$inventario->stock}");

            DB::commit();
            return redirect()->back()->with('success', 'Stock agregado correctamente. Nuevo stock: ' . $inventario->stock);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al agregar stock: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al agregar stock');
        }
    }

    /**
     * Reducir stock de inventario
     */
    public function reduceStock(Request $request, $id)
    {
        $request->validate([
            'cantidad' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $inventario = Inventario::findOrFail($id);

            if ($inventario->stock < $request->cantidad) {
                return redirect()->back()->with('error', 'Stock insuficiente. Disponible: ' . $inventario->stock);
            }

            $stockAnterior = $inventario->stock;
            $inventario->decrement('stock', $request->cantidad);

            Log::info("Stock reducido - ID: {$id}, Anterior: {$stockAnterior}, Reducido: {$request->cantidad}, Nuevo: {$inventario->stock}");

            DB::commit();
            return redirect()->back()->with('success', 'Stock reducido correctamente. Stock actual: ' . $inventario->stock);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al reducir stock: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al reducir stock');
        }
    }

    public function getDetalleStock($id)
    {
        // Obtenemos todos los registros de inventario para ese item
        $detalle = Inventario::with(['bodega', 'ubicacion', 'fila'])
            ->where('item_id', $id)
            ->where('stock', '>', 0) // Solo donde hay existencia
            ->get();

        return response()->json($detalle);
    }
}