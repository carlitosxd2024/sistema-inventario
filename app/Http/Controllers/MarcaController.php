<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use Illuminate\Http\Request;

class MarcaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $marca = Marca::all();
        return view('admin.marcas.index', compact('marca'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.marcas.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:marcas,nombre',
            'estado' => 'required|boolean',




        ]);

        //validacion de los registros
        Marca::create(
            [

                'nombre' => $request->nombre,
                'estado' => $request->estado,
                'id_auditoria' => auth()->id() ?? 1, // opcional
            ]
        );

        return redirect()
            ->route('admin.marcas.index')
            ->with('mensaje', 'Marca creada correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show(Marca $marca)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Marca $marca)
    {
        return view('admin.marcas.edit', compact('marca'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Marca $marca)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:marcas,nombre,' . $marca->id,
            'estado' => 'required|boolean',

        ]);
        //validacion de los registros
        $marca->update(
            [

                'nombre' => $request->nombre,
                'estado' => $request->estado,
                'id_auditoria' => auth()->id() ?? 1, // opcional
            ]
        );

        return redirect()
            ->route('admin.marcas.index')
            ->with('mensaje', 'Marca actualizada correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Marca $marca)
    {
        //
    }
    public function cambiarEstado($id)
    {
        $marca = Marca::findOrFail($id);
        $marca->estado = !$marca->estado;
        $marca->id_auditoria = auth()->id() ?? 1; // Agregar esta línea
        $marca->save();

        $mensaje = $marca->estado
            ? 'Marca activada correctamente.'
            : 'Marca desactivada correctamente.';

        return redirect()
            ->route('admin.marcas.index')
            ->with('mensaje', $mensaje)
            ->with('icono', 'success');
    }
}
