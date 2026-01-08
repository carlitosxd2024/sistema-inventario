<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Inventario;
use App\Models\PerchaCajon;
use App\Models\PerchaFila;
use App\Models\Ubicacion;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use App\Rules\UniqueBodegaCombination;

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
            'nombre' => ['required', 'string', 'max:255', new UniqueBodegaCombination],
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
        $bodega->id_auditoria = auth()->id();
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
            'nombre' => ['required', 'string', 'max:255', new UniqueBodegaCombination($bodega->id)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'numero_perchas' => ['required', 'integer', 'min:' . $bodega->numero_perchas],
            'numero_zonas' => ['required', 'integer', 'min:' . $bodega->numero_zonas],
            'estado' => ['required', 'in:0,1'],
        ], [
            'numero_perchas.min' => 'El número de perchas no puede ser menor al actual (' . $bodega->numero_perchas . ').',
            'numero_zonas.min' => 'El número de zonas no puede ser menor al actual (' . $bodega->numero_zonas . ').',
        ]);

        $data = $request->all();

        if ($bodega->nombre == 'BODEGA MATRIZ') {
            $data['nombre'] = $bodega->nombre;
        }

        $data['id_auditoria'] = auth()->id();

        $bodega->update($data);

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
            'nombre_principal' => [
                'required',
                'string',
                'max:100',
                //REGLA CLAVE DE UNICIDAD COMPUESTA (STORE) ---
                Rule::unique('ubicacions')->where(function ($query) use ($request) {
                    // Condición 1: Dentro de la bodega seleccionada
                    return $query->where('bodega_id', $request->bodega_id)
                        // Condición 2: Para el mismo tipo ('percha' o 'zona')
                        ->where('tipo', $request->tipo);
                }),
            ],
            'descripcion' => 'nullable|string|max:255',
            // La capacidad máxima es condicional: debe ser requerida y > 0 solo si el tipo es 'percha'
            'capacidad_maxima' => [
                'nullable',
                'integer',
                'min:0',
                Rule::requiredIf($request->input('tipo') === 'percha'),
                Rule::when($request->input('tipo') === 'percha', ['min:1']), // Si es percha, debe ser al menos 1
            ],
        ], [
            'nombre_principal.required' => 'El nombre de la ubicación es obligatorio.',
            // Mensaje específico para el error de unicidad compuesta:
            'nombre_principal.unique' => 'Ya existe una Percha o Zona con este nombre para la bodega seleccionada.',
            'capacidad_maxima.required_if' => 'La capacidad máxima (N° de Filas) es obligatoria para las perchas.',
            'capacidad_maxima.min' => 'El número de filas debe ser al menos :min.',
        ]);

        if ($validated['tipo'] === 'zona') {
            $validated['capacidad_maxima'] = 0;
        }

        $validated['id_auditoria'] = auth()->id();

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
        $ubicacion = Ubicacion::findOrFail($id);

        $rules = [
            'nombre_principal' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ubicacions')->where(function ($query) use ($request, $ubicacion) {
                    // Condición 1: Dentro de la misma bodega (el ID no cambia en el update)
                    return $query->where('bodega_id', $ubicacion->bodega_id)
                        // Condición 2: Para el mismo tipo (el tipo tampoco cambia en tu lógica actual)
                        ->where('tipo', $ubicacion->tipo);
                })->ignore($id), // <--- ESTO ES CLAVE: Ignorar la ubicación que estamos editando
            ],
            'descripcion' => 'nullable|string|max:500',
            'tipo' => 'required|in:percha,zona', // Se envía como hidden
            'capacidad_maxima' => 'nullable|integer|min:0',
        ];

        $messages = [
            'nombre_principal.unique' => 'Ya existe una ubicación con este nombre y tipo asignada a esta bodega.',
        ];

        if ($request->input('tipo') === 'percha') {
            // La capacidad máxima es obligatoria y debe ser al menos 1 para Perchas
            $rules['capacidad_maxima'] = 'required|integer|min:1';
        } else {
            // Si es zona, la capacidad debe ser 0 para la base de datos
            $request->merge(['capacidad_maxima' => 0]);
        }

        $request->validate($rules, $messages);

        try {

            $ubicacion->nombre_principal = $request->input('nombre_principal');
            $ubicacion->descripcion = $request->input('descripcion');

            $ubicacion->id_auditoria = auth()->id();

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

    public function ubicaciones_sub_store(Request $request)
    {
        $request->validate([
            'ubicacion_id' => 'required|exists:ubicacions,id',
            'nombre' => 'required|string|max:100|unique:percha_filas,nombre,NULL,id,ubicacion_id,' . $request->ubicacion_id, // Nombre único por percha padre
            'descripcion' => 'nullable|string|max:500',
            'fila_inicio' => 'required|integer|min:1',
            'fila_fin' => 'required|integer|gte:fila_inicio',
        ]);

        $padre = Ubicacion::findOrFail($request->ubicacion_id);

        if ($request->fila_fin > $padre->capacidad_maxima) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El rango de filas excede la capacidad máxima de la Percha Padre (' . $padre->capacidad_maxima . ').');
        }

        // Busca si existe alguna sub-ubicación que se cruce con el nuevo rango.
        $existe_superposicion = PerchaFila::where('ubicacion_id', $padre->id)
            ->where(function ($query) use ($request) {
                // Caso A: La nueva ubicación envuelve a una existente: (Inicio Nuevo <= Inicio Existente) AND (Fin Nuevo >= Fin Existente)
                $query->where('fila_inicio', '>=', $request->fila_inicio)
                    ->where('fila_inicio', '<=', $request->fila_fin);
                // Caso B: Una existente envuelve a la nueva: (Inicio Existente < Inicio Nuevo) AND (Fin Existente > Fin Nuevo)
                $query->orWhere(function ($query) use ($request) {
                    $query->where('fila_inicio', '<=', $request->fila_inicio)
                        ->where('fila_fin', '>=', $request->fila_fin);
                });
                // Caso C: El rango nuevo se cruza por la izquierda o derecha
                $query->orWhere(function ($query) use ($request) {
                    $query->where('fila_inicio', '<=', $request->fila_fin)
                        ->where('fila_fin', '>=', $request->fila_inicio);
                });
            })
            ->exists();

        if ($existe_superposicion) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'El rango de filas seleccionado se superpone o cruza con una sub-ubicación ya registrada.');
        }

        $percha_fila = PerchaFila::create([
            'ubicacion_id' => $padre->id,
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'fila_inicio' => $request->fila_inicio,
            'fila_fin' => $request->fila_fin,
            'id_auditoria' => auth()->id(),
        ]);

        return redirect()->route('admin.bodegas.ubicaciones', ['id' => $padre->bodega_id])
            ->with('success', 'Sub-ubicación (' . $percha_fila->nombre . ') creada con éxito. Ahora puedes inventariar ítems en sus filas.');
    }

    public function getSubdivisiones(Ubicacion $ubicacion)
    {
        if ($ubicacion->tipo !== 'percha') {
            return response()->json(['error' => 'La ubicación no es una percha configurable.'], 400);
        }

        $subdivisiones = PerchaFila::where('ubicacion_id', $ubicacion->id)
            ->withCount('cajones')
            ->orderBy('fila_inicio')
            ->get(['id', 'nombre', 'descripcion', 'fila_inicio', 'fila_fin']);

        $colores = ['bg-info', 'bg-warning', 'bg-success', 'bg-primary'];

        $subdivisionesMapeadas = $subdivisiones->map(function ($sub, $index) use ($colores) {
            $sub->color = $colores[$index % count($colores)];

            //  Verificar si la subdivisión percha tiene items
            $sub->tiene_items = Inventario::where('subdivision_percha_id', $sub->id)
                ->where('estado', 1)
                ->exists();

            return $sub;
        });

        return response()->json([
            'subdivisiones' => $subdivisionesMapeadas,
            'capacidad_maxima' => $ubicacion->capacidad_maxima
        ]);
    }

    public function updateSubdivision(Request $request, PerchaFila $perchaFila)
    {
        $request->validate([
            'nombre_edit' => 'required|string|max:100|unique:percha_filas,nombre,' . $perchaFila->id . ',id,ubicacion_id,' . $perchaFila->ubicacion_id,
            'descripcion_edit' => 'nullable|string|max:500',
        ], [
            'nombre_edit.unique' => 'El nombre de la sub-ubicación ya existe en esta percha.',
            'nombre_edit.required' => 'El nombre de la sub-ubicación es obligatorio.'
        ]);

        $perchaFila->nombre = $request->input('nombre_edit');
        $perchaFila->descripcion = $request->input('descripcion_edit');
        $perchaFila->id_auditoria = auth()->id();
        $perchaFila->save();

        return redirect()->route('admin.bodegas.ubicaciones', ['id' => $perchaFila->percha->bodega_id])
            ->with('success', 'Sub-ubicación "' . $perchaFila->nombre . '" actualizada correctamente.');
    }

    public function destroyPerchaFila($id)
    {
        try {
            $perchaFila = PerchaFila::findOrFail($id);

            if ($perchaFila->cajones()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar: Esta sub-ubicación ya tiene cajones configurados.'
                ], 422);
            }

            $perchaFila->delete();

            return response()->json([
                'success' => true,
                'message' => 'Sub-ubicación eliminada correctamente.'
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getCajonesBySububicacion($id)
    {
        $cajones = PerchaCajon::where('percha_fila_id', $id)
            ->get()
            ->map(function ($cajon) {
                //  Verificar si el cajón tiene items (en el cajón o en sus subdivisiones)
                $cajon->tiene_items = Inventario::where(function ($query) use ($cajon) {
                    $query->where('cajon_id', $cajon->id)
                        ->orWhere(function ($q) use ($cajon) {
                            $q->where('cajon_id', $cajon->id)
                                ->whereNotNull('subdivision');
                        });
                })
                    ->where('estado', 1)
                    ->exists();

                return $cajon;
            });

        return response()->json($cajones);
    }

    public function subCajones_store(Request $request)
    {
        try {
            $validated = $request->validate([
                'percha_fila_id' => 'required|exists:percha_filas,id',
                'fila_numero' => 'required|integer',
                'nombre_cajon' => 'required|string|max:100',
                'numero_subdivisiones' => 'required|integer|min:1|max:4',
                'nombres_sub' => 'nullable|array',
            ]);

            // Verificamos manualmente la unicidad
            $existe = PerchaCajon::where('percha_fila_id', $request->percha_fila_id)
                ->where('fila_numero', $request->fila_numero)
                ->where('nombre_cajon', $request->nombre_cajon)
                ->exists();

            if ($existe) {
                return response()->json(['success' => false, 'message' => 'Ya existe un cajón con ese nombre en esta fila.'], 422);
            }

            $nombresFinales = ($request->numero_subdivisiones > 1)
                ? ($request->nombres_sub ?? [])
                : [];

            $cajon = new PerchaCajon();
            $cajon->percha_fila_id = $request->percha_fila_id;
            $cajon->fila_numero = $request->fila_numero;
            $cajon->nombre_cajon = $request->nombre_cajon;
            $cajon->numero_subdivisiones = $request->numero_subdivisiones;
            $cajon->nombres_subdivisiones = $nombresFinales; // Guardamos el array procesado
            $cajon->id_auditoria = auth()->id();
            $cajon->save();

            return response()->json([
                'success' => true,
                'message' => 'Cajón registrado con éxito.',
                'cajon' => $cajon
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateCajon(Request $request, $id)
    {
        try {
            $cajon = PerchaCajon::findOrFail($id);

            $nombresSub = ($request->numero_subdivisiones > 1) ? $request->nombres_sub : [];

            $cajon->update([
                'nombre_cajon' => $request->nombre_cajon,
                'numero_subdivisiones' => $request->numero_subdivisiones,
                'nombres_subdivisiones' => $nombresSub,
                'auditoria_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cajón actualizado correctamente.',
                'cajon' => $cajon
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error en el servidor: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroyCajon($id)
    {
        try {
            $cajon = PerchaCajon::findOrFail($id);
            $cajon->delete();

            return response()->json([
                'success' => true,
                'message' => 'Cajón eliminado correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el cajón.'
            ], 500);
        }
    }
}
