<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use Illuminate\Http\Request;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use App\Rules\CedulaEcuatoriana;

class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::all();
        return view('admin.usuarios.index', compact('usuarios'));

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = Role::whereNotIn('name', ['DOCENTE', 'REPRESENTANTE', 'ESTUDIANTE'])->get();
        $departamentos = Departamento::where('estado', 1)->get();
        return view('admin.usuarios.create', compact('roles', 'departamentos'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'ci' => ['required', 'unique:users', new CedulaEcuatoriana()],
            'name' => ['required', 'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/u'],
            'roles' => ['required', 'array', 'min:1'],
            'departamentos_id' => 'required|exists:departamentos,id',
            'roles.*' => ['string'],
            'email' => ['required', 'email'],
            'password' => 'required|confirmed',
        ], [
            'name.regex' => 'Solo debe contener letras.',
            'ci.digits' => 'La cédula debe tener 10 dígitos.',
            'email.email' => 'Debe ser un correo válido.',
            'roles.required' => 'Debe seleccionar al menos un rol.',
            'roles.min' => 'Debe seleccionar al menos un rol.',
        ]);

        $usuario = new User();
        $usuario->ci = $request->ci;
        $usuario->name = $request->name;
        $usuario->email = $request->email;
        $usuario->password = Hash::make($request->password);
        $usuario->estado = 1;
        $usuario->departamentos_id = $request->departamentos_id;
        $usuario->save();

        // Asignar múltiples roles
        $usuario->syncRoles($request->roles);


        return redirect()->route('admin.usuarios.index')
            ->with('mensaje', 'Usuario registrado correctamente')
            ->with('icono', 'success');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $roles = Role::whereNotIn('name', ['DOCENTE', 'REPRESENTANTE', 'ESTUDIANTE'])->get();
        $departamentos = Departamento::where('estado', 1)->get();
        $usuario = User::with('roles')->findOrFail($id);

        return view('admin.usuarios.edit', compact('usuario', 'roles', 'departamentos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => ['required', 'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/u'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => 'string|exists:roles,name',
            'departamentos_id' => 'required|exists:departamentos,id',
            'email' => 'required|email',
            'password' => 'nullable|confirmed',
        ], [
            'name.regex' => 'Solo debe contener letras.',
            'email.email' => 'Debe ser un correo válido.',
            'roles.required' => 'Debe seleccionar al menos un rol.',
            'roles.min' => 'Debe seleccionar al menos un rol.',
        ]);

        $usuario = User::findOrFail($id);

        $usuario->name = $request->name;
        $usuario->email = $request->email;
        $usuario->estado = $request->estado ?? 0;

        // Solo actualiza el password si se proporcionó
        if ($request->filled('password')) {
            $usuario->password = Hash::make($request->password);
        }
        $usuario->departamentos_id = $request->departamentos_id;

        $usuario->save();

        // Sincronizar roles
        $usuario->syncRoles($request->roles);

        return redirect()->route('admin.usuarios.index')
            ->with('mensaje', 'Usuario actualizado correctamente')
            ->with('icono', 'success');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $usuario = auth()->user();
        $usuario->password = Hash::make($request->password);
        $usuario->save();

        session()->forget('force_password_change');

        return redirect()->back()->with('status', '¡Contraseña actualizada correctamente!');
    }


}
