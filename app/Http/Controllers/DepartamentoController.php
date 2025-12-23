<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use Illuminate\Http\Request;

class DepartamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departamentos = Departamento::all();
        return view('admin.departamentos.index', compact('departamentos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Retornamos la vista para crear un departamento
        return view('admin.departamentos.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //  Validación de los campos
        $request->validate([
            'nombre' => 'required|string|max:255|unique:departamentos,nombre',
            'estado' => 'required|boolean',
        ]);

        //  Creación del registro
        Departamento::create([
            'nombre' => $request->nombre,
            'estado' => $request->estado,
            'id_auditoria' => auth()->id() ?? 1, // opcional
        ]);

        //  Redirección con mensaje de éxito
        return redirect()
            ->route('admin.departamentos.index')
            ->with('mensaje', 'Departamento creado correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Departamento $departamento)
    {
        // Pasamos el departamento a la vista edit
        return view('admin.departamentos.edit', compact('departamento'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Departamento $departamento)
    {
        //  Validación
        $request->validate([
            'nombre' => 'required|string|max:255|unique:departamentos,nombre,' . $departamento->id,
            'estado' => 'required|boolean',
        ]);

        //  Actualización
        $departamento->update([
            'nombre' => $request->nombre,
            'estado' => $request->estado,
            'id_auditoria' => auth()->id() ?? 1, // opcional
        ]);

        return redirect()
            ->route('admin.departamentos.index')
            ->with('mensaje', 'Departamento actualizado correctamente.')
            ->with('icono', 'success');
    }

    /**
     * Cambiar estado activo / inactivo
     */
    public function cambiarEstado($id)
    {
        $departamento = Departamento::findOrFail($id);
        $departamento->estado = !$departamento->estado;
        $departamento->id_auditoria = auth()->id() ?? 1; // Agregar esta línea
        $departamento->save();

        $mensaje = $departamento->estado
            ? 'Departamento activado correctamente.'
            : 'Departamento desactivado correctamente.';

        return redirect()
            ->route('admin.departamentos.index')
            ->with('mensaje', $mensaje)
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Departamento $departamento)
    {
        //
    }
}
