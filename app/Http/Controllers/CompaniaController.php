<?php

namespace App\Http\Controllers;

use App\Models\Compania;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CompaniaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $companias = Compania::all();
        return view('admin.companias.index', compact('companias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.companias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'ruc' => 'required|string|digits:13|unique:companias,ruc',
            'correo' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:500',
            'estado' => 'required|in:0,1',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2000',
        ]);

        // Manejo del Logo (Si existe)
        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $validated['auditoria_id'] = auth()->id();

        Compania::create($validated);

        return redirect()->route('admin.companias.index')
            ->with('mensaje', 'La compañía se registró correctamente.')
            ->with('icono', 'success');

    }

    /**
     * Display the specified resource.
     */
    public function show(Compania $compania)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $compania = Compania::find($id);
        return view('admin.companias.edit', compact('compania'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'correo' => 'nullable|email',
            'estado' => 'required',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2000',
        ]);

        $compania = Compania::find($id);

        $compania->nombre = $request->nombre;
        $compania->correo = $request->correo;
        $compania->estado = $request->estado;
        $compania->direccion = $request->direccion;

        $compania->auditoria_id = auth()->user()->id;

        if ($request->hasFile('logo')) {

            // Si ya existía un logo previo, lo eliminamos físicamente del disco
            if ($compania->logo && Storage::disk('public')->exists($compania->logo)) {
                Storage::disk('public')->delete($compania->logo);
            }

            // Guardamos el nuevo archivo
            $compania->logo = $request->file('logo')->store('logos', 'public');
            
        } elseif ($request->eliminar_logo == "1") {

            if ($compania->logo && Storage::disk('public')->exists($compania->logo)) {
                Storage::disk('public')->delete($compania->logo);
            }
            $compania->logo = null; // Volvemos el campo NULL en la BD

        }

        $compania->save();

        return redirect()->route('admin.companias.index')
            ->with('mensaje', 'Compañía actualizada correctamente')
            ->with('icono', 'success');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Compania $compania)
    {
        //
    }
}
