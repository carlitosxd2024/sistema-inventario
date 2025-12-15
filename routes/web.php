<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('adminlte::auth.login');
});

Auth::routes();

Route::get('/register', function () {
    abort(403, 'Registro no permitido');
})->name('register');

Route::get('/home', [App\Http\Controllers\AdminController::class, 'index'])->name('admin.index.home')->middleware('auth');
Route::get('/admin', [App\Http\Controllers\AdminController::class, 'index'])->name('admin.index')->middleware('auth');
Route::post('/admin/usuarios/change', [App\Http\Controllers\UsuarioController::class, 'updatePassword'])->name('admin.usuarios.updatePassword')->middleware('auth');

//Ruta para Roles
Route::middleware(['auth', 'can:Ver roles'])->group(function () {
    Route::get('/admin/roles', [App\Http\Controllers\RoleController::class, 'index'])->name('admin.roles.index');
    Route::get('/admin/roles/create', [App\Http\Controllers\RoleController::class, 'create'])->name('admin.roles.create');
    Route::post('/admin/roles/create', [App\Http\Controllers\RoleController::class, 'store'])->name('admin.roles.store');
    Route::get('/admin/roles/{id}/edit', [App\Http\Controllers\RoleController::class, 'edit'])->name('admin.roles.edit');
    Route::put('/admin/roles/{id}', [App\Http\Controllers\RoleController::class, 'update'])->name('admin.roles.update');
    Route::get('/admin/roles/{id}/asignar', [App\Http\Controllers\RoleController::class, 'asignar'])->name('admin.roles.asignar');
    Route::put('/admin/roles/asignar/{id}', [App\Http\Controllers\RoleController::class, 'update_asignar'])->name('admin.roles.update_asignar');
});

//Ruta para Permisos
Route::middleware(['auth', 'can:Ver permisos'])->group(function () {
    Route::get('/admin/permisos', [App\Http\Controllers\PermisoController::class, 'index'])->name('admin.permisos.index');
    Route::get('/admin/permisos/create', [App\Http\Controllers\PermisoController::class, 'create'])->name('admin.permisos.create');
    Route::post('/admin/permisos/create', [App\Http\Controllers\PermisoController::class, 'store'])->name('admin.permisos.store');
});

//Ruta para Usuarios
Route::middleware(['auth', 'can:Ver usuarios'])->group(function () {
    Route::get('/admin/usuarios', [App\Http\Controllers\UsuarioController::class, 'index'])->name('admin.usuarios.index');
    Route::get('/admin/usuarios/create', [App\Http\Controllers\UsuarioController::class, 'create'])->name('admin.usuarios.create');
    Route::post('/admin/usuarios/create', [App\Http\Controllers\UsuarioController::class, 'store'])->name('admin.usuarios.store');
    Route::get('/admin/usuarios/{id}/edit', [App\Http\Controllers\UsuarioController::class, 'edit'])->name('admin.usuarios.edit');
    Route::put('/admin/usuarios/{id}', [App\Http\Controllers\UsuarioController::class, 'update'])->name('admin.usuarios.update');
});

//Ruta para Bodegas
Route::middleware(['auth', 'can:Ver bodegas'])->group(function () {
    Route::get('/admin/bodegas', [App\Http\Controllers\BodegaController::class, 'index'])->name('admin.bodegas.index');
    Route::get('/admin/bodegas/create', [App\Http\Controllers\BodegaController::class, 'create'])->name('admin.bodegas.create');
    Route::post('/admin/bodegas/create', [App\Http\Controllers\BodegaController::class, 'store'])->name('admin.bodegas.store');
    Route::get('/admin/bodegas/{id}/edit', [App\Http\Controllers\BodegaController::class, 'edit'])->name('admin.bodegas.edit');
    Route::put('/admin/bodegas/{id}', [App\Http\Controllers\BodegaController::class, 'update'])->name('admin.bodegas.update');
});
