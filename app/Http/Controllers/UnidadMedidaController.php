<?php

namespace App\Http\Controllers;

use App\Models\Unidad_medida;
use Illuminate\Http\Request;

class UnidadMedidaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $unidad_medida = Unidad_medida::all();
        return view('admin.unidad_medida.index', compact('unidad_medida'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.unidad_medida.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //validacion de los campos

        $request->validate([
            'nombre' => 'required|string|max:255|unique:unidad_medida,nombre',
            'abreviatura' => 'required|string|max:255|unique:unidad_medida,abreviatura',
            'estado' => 'required|boolean',




        ]);

        //validacion de los registros
        Unidad_medida::create(
            [

                'nombre' => $request->nombre,
                'abreviatura' => $request->abreviatura,
                'estado' => $request->estado,
                'id_auditoria' => auth()->id() ?? 1, // opcional
            ]
        );

        return redirect()
            ->route('admin.unidad_medida.index')
            ->with('mensaje', ' Unidad de medida creada correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show(Unidad_medida $unidad_medida)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Unidad_medida $unidad_medida)
    {
        //Pasamos a la vista edit 
        return view('admin.unidad_medida.edit', compact('unidad_medida'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Unidad_medida $unidad_medida)
    {
        //
        //validacion de los campos

        $request->validate([
            'nombre' => 'required|string|max:255|unique:unidad_medida,nombre,' . $unidad_medida->id,
            'abreviatura' => 'required|string|max:255|unique:unidad_medida,abreviatura,' . $unidad_medida->id,
            'estado' => 'required|boolean',

        ]);
        //validacion de los registros
        $unidad_medida->update(
            [

                'nombre' => $request->nombre,
                'abreviatura' => $request->abreviatura,
                'estado' => $request->estado,
                'id_auditoria' => auth()->id() ?? 1, // opcional
            ]
        );

        return redirect()
            ->route('admin.unidad_medida.index')
            ->with('mensaje', ' Unidad de medida actualizada correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Unidad_medida $unidad_medida)
    {
        //
    }
    public function cambiarEstado($id)
    {
        $unidad_medida = Unidad_medida::findOrFail($id);
        $unidad_medida->estado = !$unidad_medida->estado;
        $unidad_medida->id_auditoria = auth()->id() ?? 1;
        $unidad_medida->save();

        $mensaje = $unidad_medida->estado
            ? 'Unidad de medida activada correctamente.'
            : 'Unidad de medida desactivada correctamente.';

        return redirect()
            ->route('admin.unidad_medida.index')
            ->with('mensaje', $mensaje)
            ->with('icono', 'success');
    }
}
