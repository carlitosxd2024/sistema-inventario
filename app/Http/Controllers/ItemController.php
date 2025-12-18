<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Item;
use App\Models\Unidad_medida;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $items = Item::all();
        return view('admin.Item.index', compact('items'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $unidades_medida = Unidad_medida::where('estado', 1)->get();
        $bodegas = Bodega::where('estado', 1)->get();
        $proximoId = Item::max('id') + 1;
        return view('admin.Item.create', compact('unidades_medida', 'bodegas','proximoId'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validación de los campos
        $request->validate([
            'codigo' => 'required|string|max:50|unique:items,codigo',
            'nombre' => 'required|string|max:255',
            'categoria' => 'required|string|max:255',
            'modelo' => 'required|string|max:255',
            'marca' => 'required|string|max:255',
            'proveedor' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'precio' => 'required|numeric|min:0',
            'cantidad' => 'required|integer|min:0',
            'unidad_medida_id' => 'nullable|exists:unidad_medida,id',
            'bodega_id' => 'nullable|exists:bodegas,id',
            'estado' => 'nullable|boolean',
        ]);

        // Creación del registro
        Item::create([
            'codigo' => $request->codigo,
            'nombre' => $request->nombre,
            'categoria' => $request->categoria,
            'modelo' => $request->modelo,
            'marca' => $request->marca,
            'proveedor' => $request->proveedor,
            'descripcion' => $request->descripcion,
            'precio' => $request->precio,
            'cantidad' => $request->cantidad,
            'unidad_medida_id' => $request->unidad_medida_id,
            'bodega_id' => $request->bodega_id,
            'estado' => $request->has('estado') ? 1 : 0,
        ]);

        return redirect()
            ->route('admin.Item.index')
            ->with('success', 'Item creado correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Item $item)
    {
        return view('admin.Item.show', compact('item'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Item $item)
    {
        $unidades_medida = Unidad_medida::where('estado', 1)->get();
        return view('admin.Item.edit', compact('item', 'unidades_medida', 'bodegas'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Item $item)
    {
        // Validación de los campos
        $request->validate([
            'codigo' => 'required|string|max:50|unique:items,codigo,' . $item->id,
            'nombre' => 'required|string|max:255',
            'categoria' => 'required|string|max:255',
            'modelo' => 'required|string|max:255',
            'marca' => 'required|string|max:255',
            'proveedor' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'precio' => 'required|numeric|min:0',
            'cantidad' => 'required|integer|min:0',
            'unidad_medida_id' => 'nullable|exists:unidad_medida,id',
            'bodega_id' => 'nullable|exists:bodegas,id',
            'estado' => 'nullable|boolean',
        ]);

        // Actualización del registro
        $item->update([
            'codigo' => $request->codigo,
            'nombre' => $request->nombre,
            'categoria' => $request->categoria,
            'modelo' => $request->modelo,
            'marca' => $request->marca,
            'proveedor' => $request->proveedor,
            'descripcion' => $request->descripcion,
            'precio' => $request->precio,
            'cantidad' => $request->cantidad,
            'unidad_medida_id' => $request->unidad_medida_id,
            'bodega_id' => $request->bodega_id,
            'estado' => $request->has('estado') ? 1 : 0,
        ]);

        return redirect()
            ->route('items.index')
            ->with('success', 'Item actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Item $item)
    {

    }

    /**
     * Cambiar el estado del item (activo/inactivo)
     */
    public function cambiarEstado($id)
    {
        $item = Item::findOrFail($id);
        $item->estado = !$item->estado;
        $item->save();

        $mensaje = $item->estado
            ? 'Item activado correctamente.'
            : 'Item desactivado correctamente.';

        return redirect()
            ->route('items.index')
            ->with('success', $mensaje);
    }
}