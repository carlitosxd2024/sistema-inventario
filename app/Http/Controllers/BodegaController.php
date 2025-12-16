<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Ubicacion;
use Illuminate\Validation\Rule;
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
    public function ubicaciones($id)
    {
        $bodega = Bodega::with('ubicaciones')->findOrFail($id);

        return view('admin.bodegas.ubicaciones', compact('bodega'));
    }

    public function ubicaciones_store(Request $request)
    {
        $validated = $request->validate([
            'bodega_id' => 'required|exists:bodegas,id',
            'tipo' => ['required', Rule::in(['percha', 'zona'])],
            'nombre_principal' => 'required|string|max:100',
            'descripcion' => 'nullable|string|max:255',
            // La capacidad máxima es condicional: debe ser requerida y > 0 solo si el tipo es 'percha'
            'capacidad_maxima' => [
                'nullable',
                'integer',
                'min:0',
                Rule::requiredIf($request->input('tipo') === 'percha'),
                Rule::when($request->input('tipo') === 'percha', ['min:1']), // Si es percha, debe ser al menos 1
            ],
        ]);

        if ($validated['tipo'] === 'zona') {
            $validated['capacidad_maxima'] = 0;
        }

        try {
            Ubicacion::create($validated);

            return redirect()->route('admin.bodegas.ubicaciones', $validated['bodega_id'])
                ->with('success', $validated['nombre_principal'] . ' se ha registrado como ' . ($validated['tipo'] === 'percha' ? 'Percha' : 'Zona') . ' exitosamente.');

        } catch (\Exception $e) {
            // Manejo de error
            return back()->withInput()
                ->with('error', 'Hubo un error al registrar la ubicación: ' . $e->getMessage());
        }
    }

    public function ubicaciones_update(Request $request, $id)
    {
        $rules = [
            'nombre_principal' => 'required|string|max:255',
            'descripcion' => 'nullable|string|max:500',
            'tipo' => 'required|in:percha,zona', // Se envía como hidden
            'capacidad_maxima' => 'nullable|integer|min:0',
        ];

        if ($request->input('tipo') === 'percha') {
            // La capacidad máxima es obligatoria y debe ser al menos 1 para Perchas
            $rules['capacidad_maxima'] = 'required|integer|min:1';
        } else {
            // Si es zona, la capacidad debe ser 0 para la base de datos
            $request->merge(['capacidad_maxima' => 0]);
        }

        $request->validate($rules);

        try {
            $ubicacion = Ubicacion::findOrFail($id);

            $ubicacion->nombre_principal = $request->input('nombre_principal');
            $ubicacion->descripcion = $request->input('descripcion');

            // Solo actualiza la capacidad si es percha
            if ($request->input('tipo') === 'percha') {
                $ubicacion->capacidad_maxima = $request->input('capacidad_maxima');
            } else {
                $ubicacion->capacidad_maxima = 0;
            }

            $ubicacion->save();

            return redirect()->route('admin.bodegas.ubicaciones', ['id' => $ubicacion->bodega_id])
                ->with('success', 'La ubicación "' . $ubicacion->nombre_principal . '" se ha actualizado con éxito.');

        } catch (\Exception $e) {
            // Manejo de errores
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error al actualizar la ubicación: ' . $e->getMessage());
        }
    }
}
