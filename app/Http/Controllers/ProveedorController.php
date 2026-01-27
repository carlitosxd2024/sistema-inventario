<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $proveedores = Proveedor::orderBy('id', 'desc')->get();
        return view('admin.proveedores.index', compact('proveedores'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.proveedores.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'ruc' => 'required|numeric|digits:13|unique:proveedors,ruc',
            'email' => 'nullable|email|max:255',
            'telefono' => 'required|numeric|digits:10',
            'direccion' => 'nullable|string|max:500',
            'estado' => 'required|in:0,1',
        ], [
            // Mensajes personalizados opcionales
            'ruc.unique' => 'Este RUC ya se encuentra registrado en el sistema.',
            'ruc.digits' => 'El RUC debe tener exactamente 13 dígitos.',
            'telefono.digits' => 'El número de teléfono debe tener 10 dígitos.',
        ]);

        try {
            Proveedor::create([
                'nombre' => mb_strtoupper($request->nombre),
                'ruc' => $request->ruc,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'direccion' => $request->direccion,
                'estado' => $request->estado,
            ]);

            return redirect()->route('admin.proveedores.index')
                ->with('mensaje', 'El proveedor se registró correctamente')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput() // Mantiene los datos que el usuario escribió
                ->with('mensaje', 'Error al registrar el proveedor: ' . $e->getMessage())
                ->with('icono', 'error');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $proveedor = Proveedor::findOrFail($id);
        return view('admin.proveedores.edit', compact('proveedor'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefono' => 'required|numeric|digits:10',
            'direccion' => 'nullable|string|max:500',
            'estado' => 'required|in:0,1',
        ], [
            'telefono.digits' => 'El número de teléfono debe tener 10 dígitos.',
        ]);

        try {
            $proveedor = Proveedor::findOrFail($id);

            $proveedor->update([
                'nombre' => mb_strtoupper($request->nombre),
                'email' => $request->email,
                'telefono' => $request->telefono,
                'direccion' => $request->direccion,
                'estado' => $request->estado,
            ]);

            return redirect()->route('admin.proveedores.index')
                ->with('mensaje', 'El proveedor se actualizó correctamente')
                ->with('icono', 'success');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('mensaje', 'Error al actualizar el proveedor: ' . $e->getMessage())
                ->with('icono', 'error');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proveedor $proveedor)
    {
        //
    }
}
