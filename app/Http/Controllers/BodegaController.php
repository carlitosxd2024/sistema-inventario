<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use Illuminate\Http\Request;

class BodegaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $bodegas = Bodega::all();
        return view('admin.bodegas.index', compact('bodegas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.bodegas.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validaciones
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'numero_perchas' => ['required', 'integer', 'min:0'],
            'numero_zonas' => ['required', 'integer', 'min:0'],
            'estado' => ['required', 'in:0,1'],
        ], [
            'nombre.required' => 'El nombre de la bodega es obligatorio.',
            'nombre.string' => 'El nombre debe ser texto.',
            'numero_perchas.required' => 'Debe ingresar el número de perchas.',
            'numero_perchas.integer' => 'El número de perchas debe ser un valor entero.',
            'numero_zonas.required' => 'Debe ingresar el número de zonas.',
            'numero_zonas.integer' => 'El número de zonas debe ser un valor entero.',
            'estado.required' => 'Debe seleccionar un estado.',
            'estado.in' => 'El estado debe ser Activo o Inactivo.',
        ]);

        // Guardado
        $bodega = new Bodega();
        $bodega->nombre = $request->nombre;
        $bodega->direccion = $request->direccion;
        $bodega->numero_perchas = $request->numero_perchas;
        $bodega->numero_zonas = $request->numero_zonas;
        $bodega->estado = $request->estado ?? 1; // por defecto Activo
        $bodega->save();

        return redirect()->route('admin.bodegas.index')
            ->with('mensaje', 'Bodega registrada correctamente')
            ->with('icono', 'success');
    }
    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $bodega = Bodega::find($id);
        return view('admin.bodegas.edit', compact('bodega'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $bodega = Bodega::find($id);

        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'numero_perchas' => ['required', 'integer', 'min:' . $bodega->numero_perchas],
            'numero_zonas' => ['required', 'integer', 'min:' . $bodega->numero_zonas],
            'estado' => ['required', 'in:0,1'],
        ], [
            'numero_perchas.min' => 'El número de perchas no puede ser menor al actual (' . $bodega->numero_perchas . ').',
            'numero_zonas.min' => 'El número de zonas no puede ser menor al actual (' . $bodega->numero_zonas . ').',
        ]);

        $bodega->update($request->all());

        return redirect()->route('admin.bodegas.index')
            ->with('mensaje', 'Bodega actualizada correctamente')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bodega $bodega)
    {
        //
    }
}
