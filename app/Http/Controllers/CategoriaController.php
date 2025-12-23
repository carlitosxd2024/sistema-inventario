<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categoria = Categoria::all();
        return view('admin.categorias.index', compact('categoria'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre',
            'estado' => 'required|boolean',




        ]);

        //validacion de los registros
        Categoria::create(
            [

                'nombre' => $request->nombre,
                'estado' => $request->estado,
                'id_auditoria' => auth()->id() ?? 1, // opcional
            ]
        );

        return redirect()
            ->route('admin.categorias.index')
            ->with('mensaje', 'Categoria creada correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show(Categoria $categoria)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Categoria $categoria)
    {
        return view('admin.categorias.edit', compact('categoria'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Categoria $categoria)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre,' . $categoria->id,
            'estado' => 'required|boolean',

        ]);
        //validacion de los registros
        $categoria->update(
            [

                'nombre' => $request->nombre,
                'estado' => $request->estado,
                'id_auditoria' => auth()->id() ?? 1, // opcional
            ]
        );

        return redirect()
            ->route('admin.categorias.index')
            ->with('mensaje', 'Categoria actualizada correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Categoria $categoria)
    {
        //
    }

    public function cambiarEstado($id)
    {
        $categoria = Categoria::findOrFail($id);
        $categoria->estado = !$categoria->estado;
        $categoria->id_auditoria = auth()->id() ?? 1; // Agregar esta línea
        $categoria->save();

        $mensaje = $categoria->estado
            ? 'categoria activada correctamente.'
            : 'categoria desactivada correctamente.';

        return redirect()
            ->route('admin.categorias.index')
            ->with('mensaje', $mensaje)
            ->with('icono', 'success');
    }
}
