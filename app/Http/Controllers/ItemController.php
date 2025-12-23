<?php

namespace App\Http\Controllers;

use App\Models\Bodega;
use App\Models\Item;
use App\Models\Inventario; // AÑADIR ESTA LÍNEA
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Unidad_medida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Models\SolicitudAutorizacion;
use App\Models\User;
use App\Notifications\SolicitudAutorizacionNotification;
use Spatie\Permission\Models\Role;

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
        $unidad_medida = Unidad_medida::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $bodegas = Bodega::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        // Obtener categorías y marcas únicas de items existentes
        $categorias = Categoria::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $marcas = Marca::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        // Generar el próximo código de forma segura
        $proximoId = $this->generarProximoCodigo();

        return view('admin.Item.create', compact('unidad_medida', 'bodegas', 'proximoId', 'categorias', 'marcas'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validación mejorada con mensajes personalizados
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9\s\-\_áéíóúÁÉÍÓÚñÑ]+$/'],
            'categoria_id' => ['required', 'exists:categorias,id'],
            'modelo' => ['required', 'string', 'max:255'],
            'marca_id' => ['required', 'exists:marcas,id'],
            'serie' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9\-]+$/',
                Rule::unique('items', 'serie')
            ],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'precio' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'cantidad' => ['required', 'integer', 'min:0', 'max:999999'],
            'unidad_medida_id' => ['required', 'exists:unidad_medida,id'],
            'bodegas_id' => ['required', 'exists:bodegas,id'],
            'estado' => ['required', 'in:0,1'],
            'devolucion' => ['nullable', 'boolean'],
            'autorizaciones' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.regex' => 'El nombre contiene caracteres no permitidos.',
            'serie.required' => 'La serie es obligatoria.',
            'serie.unique' => 'Esta serie ya está registrada en el sistema. Por favor, ingrese una serie diferente.',
            'serie.regex' => 'La serie solo puede contener letras, números y guiones.',
            'precio.max' => 'El precio no puede exceder 9,999,999.99',
            'cantidad.max' => 'La cantidad no puede exceder 999,999 unidades.',
        ]);

        try {
            DB::beginTransaction();

            // Generar código de forma segura
            $proximoId = $this->generarProximoCodigo();

            // Sanitizar datos
            $data = [
                'codigo' => $proximoId,
                'nombre' => strip_tags(trim($validated['nombre'])),
                'categoria_id' => $validated['categoria_id'],
                'marca_id' => $validated['marca_id'],
                'modelo' => strip_tags(trim($validated['modelo'])),
                'serie' => strtoupper(strip_tags(trim($validated['serie']))),
                'descripcion' => strip_tags(trim($validated['descripcion'] ?? '')),
                'precio' => round($validated['precio'], 2),
                'cantidad' => (int) $validated['cantidad'],
                'unidad_medida_id' => (int) $validated['unidad_medida_id'],
                'bodegas_id' => (int) $validated['bodegas_id'],
                'estado' => (int) $validated['estado'],
                'devolucion' => isset($validated['devolucion']) && $validated['devolucion'] ? 1 : 0,
                'autorizaciones' => isset($validated['autorizaciones']) && $validated['autorizaciones'] ? 1 : 0,
                'id_auditoria' => Auth::id(),
            ];

            $item = Item::create($data);

            // ========== GUARDAR EN INVENTARIOS AUTOMÁTICAMENTE ==========
            Inventario::create([
                'bodega_id' => $validated['bodegas_id'],
                'item_id' => $item->id,
                'id_auditoria' => Auth::id(),
                'estado' => (int) $validated['estado']
            ]);
            // ==========================================================

            DB::commit();

            // Log de auditoría
            Log::info('Item creado', [
                'user_id' => Auth::id(),
                'item_id' => $item->id,
                'codigo' => $item->codigo,
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->route('admin.Item.index')
                ->with('mensaje', 'Item registrado correctamente')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear item', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('mensaje', 'Error al registrar el item. Por favor, intente nuevamente.')
                ->with('icono', 'error');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Item $item)
    {
        $item->load(['unidadMedida', 'bodega', 'auditoriaUsuario']);
        return view('admin.Item.show', compact('item'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Item $item)
    {
        $pendiente = SolicitudAutorizacion::where('item_id', $item->id)
            ->where('estado', 'PENDIENTE')
            ->exists();

        $unidad_medida = Unidad_medida::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $bodegas = Bodega::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        // Obtener categorías y marcas únicas de items existentes
        $categorias = Categoria::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $marcas = Marca::where('estado', 1)
            ->orderBy('nombre')
            ->get();

        $autorizado = SolicitudAutorizacion::where('item_id', $item->id)
            ->where('estado', 'APROBADO')
            ->exists();

        return view('admin.Item.edit', compact('item', 'unidad_medida', 'bodegas', 'autorizado', 'categorias', 'marcas','pendiente'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Item $item)
    {
        // Validación mejorada
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9\s\-\_áéíóúÁÉÍÓÚñÑ]+$/'],
            'categoria_id' => ['required', 'exists:categorias,id'],
            'modelo' => ['required', 'string', 'max:255'],
            'marca_id' => ['required', 'exists:marcas,id'],
            'serie' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9\-]+$/',
                Rule::unique('items', 'serie')->ignore($item->id)
            ],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'cantidad' => ['required', 'integer', 'min:0', 'max:999999'],
            'unidad_medida_id' => ['required', 'exists:unidad_medida,id'],
            'estado' => ['required', 'in:0,1'],
            'devolucion' => ['nullable', 'boolean'],
            'autorizaciones' => ['nullable', 'boolean'],
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.regex' => 'El nombre contiene caracteres no permitidos.',
            'serie.required' => 'La serie es obligatoria.',
            'serie.unique' => 'Esta serie ya está registrada en el sistema. Por favor, ingrese una serie diferente.',
            'serie.regex' => 'La serie solo puede contener letras, números y guiones.',
        ]);

        try {
            DB::beginTransaction();

            // Sanitizar datos
            $data = [
                'nombre' => strip_tags(trim($validated['nombre'])),
                'categoria_id' => $validated['categoria_id'],
                'marca_id' => $validated['marca_id'],
                'modelo' => strip_tags(trim($validated['modelo'])),
                'serie' => strtoupper(strip_tags(trim($validated['serie']))),
                'descripcion' => strip_tags(trim($validated['descripcion'] ?? '')),
                'cantidad' => (int) $validated['cantidad'],
                'estado' => (int) $validated['estado'],
                'devolucion' => isset($validated['devolucion']) && $validated['devolucion'] ? 1 : 0,
                'autorizaciones' => isset($validated['autorizaciones']) && $validated['autorizaciones'] ? 1 : 0,
                'id_auditoria' => Auth::id(),
            ];

            $item->update($data);

            // ========== ACTUALIZAR EN INVENTARIOS ==========
            $inventario = Inventario::where('item_id', $item->id)->first();
            
            if ($inventario) {
                // Si existe, actualizar
                $inventario->update([
                    'estado' => (int) $validated['estado'],
                    'id_auditoria' => Auth::id()
                ]);
            } else {
                // Si no existe, crear uno nuevo
                Inventario::create([
                    'bodega_id' => $item->bodegas_id,
                    'item_id' => $item->id,
                    'id_auditoria' => Auth::id(),
                    'estado' => (int) $validated['estado']
                ]);
            }
            // ===============================================

            SolicitudAutorizacion::where('item_id', $item->id)
                ->where('estado', 'APROBADO')
                ->delete();

            DB::commit();

            // Log de auditoría
            Log::info('Item actualizado', [
                'user_id' => Auth::id(),
                'item_id' => $item->id,
                'codigo' => $item->codigo,
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->route('admin.Item.index')
                ->with('mensaje', 'Item actualizado correctamente')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al actualizar item', [
                'user_id' => Auth::id(),
                'item_id' => $item->id,
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('mensaje', 'Error al actualizar el item. Por favor, intente nuevamente.')
                ->with('icono', 'error');
        }
    }

    public function solicitarAutorizacion(Request $request, Item $item)
    {
        $request->validate([
            'observacion' => 'required|string|min:5',
        ]);

        // BLOQUEO: si ya existe una solicitud pendiente para este item
        $existePendiente = SolicitudAutorizacion::where('item_id', $item->id)
            ->where('estado', 'PENDIENTE')
            ->exists();

        if ($existePendiente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una solicitud de autorización pendiente para este item.'
            ], 422);
        }
        $solicitud = SolicitudAutorizacion::create([
            'item_id' => $item->id,
            'user_id' => Auth::id(),
            'observacion' => $request->observacion,
            'estado' => 'PENDIENTE',
        ]);

        $gerentes = User::role('SUPERVISOR')->get();

        foreach ($gerentes as $gerente) {
            $gerente->notify(new SolicitudAutorizacionNotification($solicitud));
        }

        return response()->json([
            'success' => true,
            'message' => 'Solicitud enviada correctamente'
        ]);
    }

    public function destroy(Item $item)
    {
        try {
            DB::beginTransaction();

            // ========== ELIMINAR DE INVENTARIOS ==========
            Inventario::where('item_id', $item->id)->delete();
            // =============================================

            $item->delete();

            DB::commit();

            return redirect()
                ->route('admin.Item.index')
                ->with('mensaje', 'Item eliminado correctamente')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al eliminar item', [
                'item_id' => $item->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('mensaje', 'Error al eliminar el item.')
                ->with('icono', 'error');
        }
    }

    /**
     * Cambiar el estado del item (activo/inactivo)
     */
    public function cambiarEstado($id)
    {
        try {
            DB::beginTransaction();

            $item = Item::findOrFail($id);
            $estadoAnterior = $item->estado;
            $item->estado = !$item->estado;
            $item->id_auditoria = Auth::id();
            $item->save();

            // ========== ACTUALIZAR ESTADO EN INVENTARIOS ==========
            Inventario::where('item_id', $item->id)->update([
                'estado' => $item->estado,
                'id_auditoria' => Auth::id()
            ]);
            // =====================================================

            $mensaje = $item->estado
                ? 'Item activado correctamente.'
                : 'Item desactivado correctamente.';

            Log::info('Estado de item cambiado', [
                'user_id' => Auth::id(),
                'item_id' => $item->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $item->estado,
            ]);

            DB::commit();

            return redirect()
                ->route('admin.Item.index')
                ->with('mensaje', $mensaje)
                ->with('icono', 'success');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al cambiar estado de item', [
                'user_id' => Auth::id(),
                'item_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('mensaje', 'Error al cambiar el estado del item.')
                ->with('icono', 'error');
        }
    }

    /**
     * Genera el próximo código de forma segura con bloqueo de tabla
     */
    private function generarProximoCodigo(): string
    {
        // Lock para evitar race conditions
        $ultimoCodigo = DB::table('items')
            ->lockForUpdate()
            ->max('codigo');

        if ($ultimoCodigo) {
            $numeroSiguiente = intval($ultimoCodigo) + 1;
            return str_pad($numeroSiguiente, 4, '0', STR_PAD_LEFT);
        }

        return '0001';
    }
}