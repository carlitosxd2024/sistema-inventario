<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\Solicitud;
use App\Http\Controllers\SolicitudAutorizacionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('adminlte::auth.login');
});

Auth::routes();

Route::get('/register', function () {
    abort(403, 'Registro no permitido');
})->name('register');

Route::middleware('auth')->group(function () {
    Route::get('/home', [App\Http\Controllers\AdminController::class, 'index'])->name('admin.index.home');
    Route::get('/admin', [App\Http\Controllers\AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/usuarios/change', [App\Http\Controllers\UsuarioController::class, 'updatePassword'])->name('admin.usuarios.updatePassword');
});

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

//Ruta para Departamentos
Route::middleware(['auth', 'can:Ver departamentos'])->group(function () {
    Route::get('/admin/departamentos', [App\Http\Controllers\DepartamentoController::class, 'index'])->name('admin.departamentos.index');
    Route::get('/admin/departamentos/create', [App\Http\Controllers\DepartamentoController::class, 'create'])->name('admin.departamentos.create');
    Route::post('/admin/departamentos/create', [App\Http\Controllers\DepartamentoController::class, 'store'])->name('admin.departamentos.store');
    Route::get('/admin/departamentos/{departamento}/edit', [App\Http\Controllers\DepartamentoController::class, 'edit'])->name('admin.departamentos.edit');
    Route::put('/admin/departamentos/{departamento}', [App\Http\Controllers\DepartamentoController::class, 'update'])->name('admin.departamentos.update');
});

//Ruta para Usuarios
Route::middleware(['auth', 'can:Ver usuarios'])->group(function () {
    Route::get('/admin/usuarios', [App\Http\Controllers\UsuarioController::class, 'index'])->name('admin.usuarios.index');
    Route::get('/admin/usuarios/create', [App\Http\Controllers\UsuarioController::class, 'create'])->name('admin.usuarios.create');
    Route::post('/admin/usuarios/create', [App\Http\Controllers\UsuarioController::class, 'store'])->name('admin.usuarios.store');
    Route::get('/admin/usuarios/{id}/edit', [App\Http\Controllers\UsuarioController::class, 'edit'])->name('admin.usuarios.edit');
    Route::put('/admin/usuarios/{id}', [App\Http\Controllers\UsuarioController::class, 'update'])->name('admin.usuarios.update');
});

//Ruta para Unidades de medida
Route::middleware(['auth', 'can:Ver unidades de medida'])->group(function () {
    Route::get('/admin/unidad_medida', [App\Http\Controllers\UnidadMedidaController::class, 'index'])->name('admin.unidad_medida.index');
    Route::get('/admin/unidad_medida/create', [App\Http\Controllers\UnidadMedidaController::class, 'create'])->name('admin.unidad_medida.create');
    Route::post('/admin/unidad_medida/create', [App\Http\Controllers\UnidadMedidaController::class, 'store'])->name('admin.unidad_medida.store');
    Route::get('/admin/unidad_medida/{unidad_medida}/edit', [App\Http\Controllers\UnidadMedidaController::class, 'edit'])->name('admin.unidad_medida.edit');
    Route::put('/admin/unidad_medida/{unidad_medida}', [App\Http\Controllers\UnidadMedidaController::class, 'update'])->name('admin.unidad_medida.update');
});

//Ruta para Categorias
Route::middleware(['auth', 'can:Ver categorias'])->group(function () {
    Route::get('/admin/categorias', [App\Http\Controllers\CategoriaController::class, 'index'])->name('admin.categorias.index');
    Route::get('/admin/categorias/create', [App\Http\Controllers\CategoriaController::class, 'create'])->name('admin.categorias.create');
    Route::post('/admin/categorias/create', [App\Http\Controllers\CategoriaController::class, 'store'])->name('admin.categorias.store');
    Route::get('/admin/categorias/{categoria}/edit', [App\Http\Controllers\CategoriaController::class, 'edit'])->name('admin.categorias.edit');
    Route::put('/admin/categorias/{categoria}', [App\Http\Controllers\CategoriaController::class, 'update'])->name('admin.categorias.update');
});

//Ruta para Marcas
Route::middleware(['auth', 'can:Ver marcas'])->group(function () {
    Route::get('/admin/marcas', [App\Http\Controllers\MarcaController::class, 'index'])->name('admin.marcas.index');
    Route::get('/admin/marcas/create', [App\Http\Controllers\MarcaController::class, 'create'])->name('admin.marcas.create');
    Route::post('/admin/marcas/create', [App\Http\Controllers\MarcaController::class, 'store'])->name('admin.marcas.store');
    Route::get('/admin/marcas/{marca}/edit', [App\Http\Controllers\MarcaController::class, 'edit'])->name('admin.marcas.edit');
    Route::put('/admin/marcas/{marca}', [App\Http\Controllers\MarcaController::class, 'update'])->name('admin.marcas.update');
});

//Ruta para items
Route::middleware(['auth', 'can:Ver items'])->group(function () {
    Route::get('/admin/Item', [App\Http\Controllers\ItemController::class, 'index'])->name('admin.Item.index');
    Route::get('/admin/Item/create', [App\Http\Controllers\ItemController::class, 'create'])->name('admin.Item.create');
    Route::post('/admin/Item/create', [App\Http\Controllers\ItemController::class, 'store'])->name('admin.Item.store');
    Route::get('/admin/Item/{item}/edit', [App\Http\Controllers\ItemController::class, 'edit'])->name('admin.Item.edit');
    Route::put('/admin/Item/{item}', [App\Http\Controllers\ItemController::class, 'update'])->name('admin.Item.update');
    Route::post('admin/item/{item}/solicitar-autorizacion', [App\Http\Controllers\ItemController::class, 'solicitarAutorizacion'])->name('admin.Item.solicitar.autorizacion');

    // Importación de items
    Route::get('/admin/Item/importar', [App\Http\Controllers\ImportarItemsController::class, 'index'])->name('admin.Item.importar');
    Route::post('/admin/Item/importar/store', [App\Http\Controllers\ImportarItemsController::class, 'store'])->name('admin.Item.importar.store');
});

//Ruta para Bodegas
Route::middleware(['auth', 'can:Ver bodegas'])->group(function () {
    Route::get('/admin/bodegas', [App\Http\Controllers\BodegaController::class, 'index'])->name('admin.bodegas.index');
    Route::get('/admin/bodegas/create', [App\Http\Controllers\BodegaController::class, 'create'])->name('admin.bodegas.create');
    Route::post('/admin/bodegas/create', [App\Http\Controllers\BodegaController::class, 'store'])->name('admin.bodegas.store');
    Route::get('/admin/bodegas/{id}/edit', [App\Http\Controllers\BodegaController::class, 'edit'])->name('admin.bodegas.edit');
    Route::put('/admin/bodegas/{id}', [App\Http\Controllers\BodegaController::class, 'update'])->name('admin.bodegas.update');

    Route::get('bodegas/bodegas/{id}/ubicaciones', [App\Http\Controllers\BodegaController::class, 'ubicaciones'])->name('admin.bodegas.ubicaciones');
    Route::post('/admin/bodegas/ubicaciones_store', [App\Http\Controllers\BodegaController::class, 'ubicaciones_store'])->name('admin.bodegas.ubicaciones_store');
    Route::put('/admin/bodegas/{id}/ubicaciones_update', [App\Http\Controllers\BodegaController::class, 'ubicaciones_update'])->name('admin.bodegas.ubicaciones_update');
    Route::post('/admin/bodegas/ubicaciones_sub_store', [App\Http\Controllers\BodegaController::class, 'ubicaciones_sub_store'])->name('admin.bodegas.ubicaciones_sub_store');
    Route::get('/admin/bodegas/{ubicacion}/get_subdivisiones', [App\Http\Controllers\BodegaController::class, 'getSubdivisiones'])->name('admin.bodegas.get_subdivisiones');
    Route::put('/admin/percha_filas/{perchaFila}', [App\Http\Controllers\BodegaController::class, 'updateSubdivision'])->name('admin.percha_filas.update');
    Route::delete('/admin/percha_filas/{id}', [App\Http\Controllers\BodegaController::class, 'destroyPerchaFila'])->name('admin.percha_filas.destroy');

    Route::get('/admin/percha_cajones/por_sububicacion/{id}', [App\Http\Controllers\BodegaController::class, 'getCajonesBySububicacion'])->name('admin.percha_cajones.por_sububicacion');
    Route::post('/admin/bodegas/ubicaciones_subCajones_store', [App\Http\Controllers\BodegaController::class, 'subCajones_store'])->name('admin.bodegas.ubicaciones_subCajones_store');
    Route::put('/admin/percha_cajones/{id}', [App\Http\Controllers\BodegaController::class, 'updateCajon'])->name('admin.percha_cajones.update');
    Route::delete('/admin/percha_cajones/{id}', [App\Http\Controllers\BodegaController::class, 'destroyCajon'])->name('admin.percha_cajones.destroy');
});

//Ruta para Solicitudes Temporales
Route::middleware(['auth', 'can:Ver solicitud temporal'])->group(function () {
    Route::get('admin/solicitudes/temporal', [App\Http\Controllers\SolicitudTemporalController::class, 'create'])->name('admin.temporal.create');
    Route::post('admin/solicitudes/temporal/store', [App\Http\Controllers\SolicitudTemporalController::class, 'store'])->name('admin.temporal.store');
});

//Ruta para Solicitudes Compras
Route::middleware(['auth', 'can:Ver solicitud compras'])->group(function () {
    Route::get('admin/solicitudes/solicitud_compras', [App\Http\Controllers\SolicitudCompraController::class, 'create'])->name('admin.solicitud_compras.create');
    Route::post('admin/solicitudes/solicitud_compras/store', [App\Http\Controllers\SolicitudCompraController::class, 'store'])->name('admin.solicitud_compras.store');
});

//Ruta para Solicitudes Requerimientos Items
Route::middleware(['auth', 'can:Ver solicitud suministros'])->group(function () {
    Route::get('admin/solicitudes/suministros_create', [App\Http\Controllers\SolicitudSuministroController::class, 'create'])->name('admin.solicitudes.suministros_create');
    Route::post('admin/solicitudes/suministros_store', [App\Http\Controllers\SolicitudSuministroController::class, 'store'])->name('admin.solicitudes.suministros_store');
    Route::post('admin/solicitudes/suministros-despachar', [App\Http\Controllers\SolicitudSuministroController::class, 'despachar'])->name('admin.solicitudes.suministros_despachar');
});

//Ruta para Aprobacion Solicitudes Compras
Route::middleware(['auth', 'can:Ver Modulo Aprobaciones'])->group(function () {
    Route::get('admin/solicitudes/aprobacionItems', [App\Http\Controllers\SolicitudCompraController::class, 'aprobacionItems'])->name('admin.solicitudes.aprobacionItems');
    Route::patch('/admin/solicitud_compras/{id}/aprobar', [App\Http\Controllers\SolicitudCompraController::class, 'aprobar'])->name('admin.solicitud_compras.aprobar');
    Route::patch('/admin/solicitud_compras/{id}/rechazar', [App\Http\Controllers\SolicitudCompraController::class, 'rechazar'])->name('admin.solicitud_compras.rechazar');
    Route::get('/admin/solicitud_compras/{id}/historial', [App\Http\Controllers\SolicitudCompraController::class, 'verHistorial'])->name('admin.solicitud_compras.historial');
    Route::get('/admin/solicitud_compras/{id}/detalles', [App\Http\Controllers\SolicitudCompraController::class, 'getDetalles'])->name('admin.solicitud_compras.get_detalles');
    Route::delete('/admin/solicitud_compras/detalle/{id}', [App\Http\Controllers\SolicitudCompraController::class, 'destroyDetalle'])->name('admin.solicitud_compras.destroy_detalle');

    Route::get('admin/solicitudes/aprobacionSuministros', [App\Http\Controllers\SolicitudSuministroController::class, 'aprobacionSuministros'])->name('admin.solicitudes.aprobacionSuministros');
    Route::get('/admin/solicitudes/{id}/detalles', [App\Http\Controllers\SolicitudSuministroController::class, 'getDetalles'])->name('admin.solicitudes.get_detalles');
    Route::delete('/admin/solicitudes/detalle/{id}', [App\Http\Controllers\SolicitudSuministroController::class, 'destroyDetalle'])->name('admin.solicitudes.destroy_detalle');
    Route::patch('/admin/solicitud_suministro/{id}/aprobar', [App\Http\Controllers\SolicitudSuministroController::class, 'aprobar'])->name('admin.solicitud_suministro.aprobar');
});

//Ruta para Consultar Solicitudes
Route::middleware(['auth', 'can:Ver solicitudes'])->group(function () {
    Route::get('admin/solicitudes/index', [App\Http\Controllers\ConsultaSolicitudController::class, 'index'])->name('admin.solicitudes.index');
    Route::post('admin/solicitudes/consulta', [App\Http\Controllers\ConsultaSolicitudController::class, 'buscar'])->name('admin.solicitudes.consulta');
    Route::post('admin/solicitudes/procesar', [App\Http\Controllers\ConsultaSolicitudController::class, 'procesar'])->name('admin.solicitudes.procesar');
    // Rutas para Bodeguero - Recepción de Compras
    Route::patch('admin/solicitudes/{id}/recibir', [App\Http\Controllers\ConsultaSolicitudController::class, 'recibirCompra'])->name('admin.solicitudes.recibir');
    Route::get('admin/solicitudes/exportar-excel', [App\Http\Controllers\ConsultaSolicitudController::class, 'exportarExcel'])->name('admin.solicitudes.excel');
});

//Ruta para Compras Aprobadas
Route::middleware(['auth', 'can:Ver compras aprobadas'])->group(function () {
    Route::get('/admin/solicitudes/comprasAprobadas', [App\Http\Controllers\SolicitudCompraController::class, 'comprasAprobadas'])->name('admin.solicitudes.comprasAprobadas');
    Route::get('/admin/solicitudes/{id}/ver-pdf', [App\Http\Controllers\SolicitudCompraController::class, 'verPdf'])->name('admin.solicitudes.verPdf');
    Route::get('/admin/solicitudes/descargar-pdf/{solicitud}/{compania}', [App\Http\Controllers\SolicitudCompraController::class, 'generarPdfConCompania'])->name('admin.solicitudes.generarPdfConCompania');
    Route::post('/admin/solicitudes/guardar-cotizacion', [App\Http\Controllers\SolicitudCompraController::class, 'guardarCotizacion'])->name('admin.solicitudes.guardarCotizacion');
});

//Ruta para notificaciones
Route::get('/notifications/read', function () {
    auth()->user()->unreadNotifications->markAsRead();
    return back();
})->name('notifications.read');

Route::post('/notifications/seen', function () {
    session(['notifications_seen_at' => now()]);
    return response()->json(['ok' => true]);
})->middleware('auth')->name('notifications.seen');

//Ruta para notificaciones de autorizaciones
Route::get('admin/solicitudes/{solicitud}', [SolicitudAutorizacionController::class, 'ver'])->name('admin.solicitudes.ver')->middleware('auth');
Route::post('admin/solicitudes/{solicitud}/aprobar', [SolicitudAutorizacionController::class, 'aprobar'])->name('admin.solicitudes.aprobar')->middleware('auth');

//Ruta para Consultar Solicitudes
Route::middleware(['auth', 'can:Ver Descargas solicitudes'])->group(function () {
    Route::get('admin/descargas/index', [App\Http\Controllers\DescargaSolicitudController::class, 'index'])->name('admin.descargas.index');
    Route::get('admin/descargas/consultar', [App\Http\Controllers\DescargaSolicitudController::class, 'consultar'])->name('admin.descargas.consultar');
    Route::get('admin/descargas/pdf/{tipo}/{id}', [App\Http\Controllers\DescargaSolicitudController::class, 'generarPdf'])->name('admin.descargas.pdf');
});

//Ruta para Compañias
Route::middleware(['auth', 'can:Ver compañias'])->group(function () {
    Route::get('/admin/companias', [App\Http\Controllers\CompaniaController::class, 'index'])->name('admin.companias.index');
    Route::get('/admin/companias/create', [App\Http\Controllers\CompaniaController::class, 'create'])->name('admin.companias.create');
    Route::post('/admin/companias/create', [App\Http\Controllers\CompaniaController::class, 'store'])->name('admin.companias.store');
    Route::get('/admin/companias/{id}/edit', [App\Http\Controllers\CompaniaController::class, 'edit'])->name('admin.companias.edit');
    Route::put('/admin/companias/{id}', [App\Http\Controllers\CompaniaController::class, 'update'])->name('admin.companias.update');
});

//Ruta para Proveedores
Route::middleware(['auth', 'can:Ver proveedores'])->group(function () {
    Route::get('/admin/proveedores', [App\Http\Controllers\ProveedorController::class, 'index'])->name('admin.proveedores.index');
    Route::get('/admin/proveedores/create', [App\Http\Controllers\ProveedorController::class, 'create'])->name('admin.proveedores.create');
    Route::post('/admin/proveedores/create', [App\Http\Controllers\ProveedorController::class, 'store'])->name('admin.proveedores.store');
    Route::get('/admin/proveedores/{id}/edit', [App\Http\Controllers\ProveedorController::class, 'edit'])->name('admin.proveedores.edit');
    Route::put('/admin/proveedores/{id}', [App\Http\Controllers\ProveedorController::class, 'update'])->name('admin.proveedores.update');
});

//==========================================
// RUTAS DE INVENTARIO (COMPLETAS)
//==========================================
Route::middleware(['auth'])->group(function () {

    // ==============================
    // VISTA
    // ==============================
    Route::get(
        '/admin/inventarios/ubicacion',
        [App\Http\Controllers\InventarioController::class, 'ubicacion']
    )->name('admin.inventarios.ubicacion');
    // Dentro del grupo de rutas de inventarios
    Route::get('/inventarios/resumen', [App\Http\Controllers\InventarioController::class, 'resumen'])->name('admin.inventarios.resumen');
    Route::get('/inventarios/resumen/datos', [App\Http\Controllers\InventarioController::class, 'getResumenDatos'])->name('admin.inventarios.resumen.datos');

    // ==============================
    // API PARA SELECTS (CAMBIA URL)
    // ==============================
    Route::get(
        '/admin/inventarios/api/ubicaciones/{bodegaId}',
        [App\Http\Controllers\InventarioController::class, 'getUbicaciones']
    );
    Route::get(
        '/admin/inventarios/api/subdivisiones_por_fila/{ubicacionId}',
        [App\Http\Controllers\InventarioController::class, 'getSubdivisionesPorFila']
    );
    Route::get(
        '/admin/inventarios/api/filas/{ubicacionId}',
        [App\Http\Controllers\InventarioController::class, 'getFilas']
    );

    Route::get(
        '/admin/inventarios/api/cajones/{ubicacionId}/{filaNumero}',
        [App\Http\Controllers\InventarioController::class, 'getCajones']
    );
    Route::get(
        'admin/inventarios/api/filas_por_sub_percha/{perchaFilaId}',
        [App\Http\Controllers\InventarioController::class, 'getFilasPorSubPercha']
    );
    Route::get(
        'admin/inventarios/api/subdivisiones/{cajonId}',
        [App\Http\Controllers\InventarioController::class, 'getSubdivisiones']
    );
    Route::get(
        '/admin/inventarios/api/datos',
        [App\Http\Controllers\InventarioController::class, 'getDatos']
    )->name('admin.inventarios.api.datos');
    // REUBICACIÓN (NUEVA RUTA)
    Route::put(
        '/admin/inventarios/reubicar/{id}',
        [App\Http\Controllers\InventarioController::class, 'reubicar']
    )->name('admin.inventarios.reubicar');
    Route::get(
        '/admin/inventarios/{id}/data',
        [App\Http\Controllers\InventarioController::class, 'data']
    )->name('admin.inventarios.data');

    // En routes/web.php o en tu archivo de rutas de admin

    Route::get('admin/inventarios/api/item-bodega/{itemId}', [App\Http\Controllers\InventarioController::class, 'getItemBodega'])
        ->name('admin.inventarios.api.item-bodega');

    Route::get(
        '/admin/inventario/get_detalle/{id}',
        [App\Http\Controllers\InventarioController::class, 'getDetalleStock']
    )->name('admin.inventario.get_detalle');


    // ==============================
    // ACCIONES
    // ==============================
    Route::post(
        '/admin/inventarios/asignar',
        [App\Http\Controllers\InventarioController::class, 'asignar']
    )->name('admin.inventarios.asignar');

    Route::get(
        '/admin/inventarios/{inventario}',
        [App\Http\Controllers\InventarioController::class, 'show']
    )->name('admin.inventarios.show');

    Route::get('/admin/inventario/get_detalle/{id}', [App\Http\Controllers\InventarioController::class, 'getDetalleStock'])->name('admin.inventario.get_detalle');
    Route::get('/admin/inventario/consultar-stock/{item_id}/{bodega_id}', [App\Http\Controllers\InventarioController::class, 'consultarStock'])->name('admin.inventario.consultar_stock');

});

//==========================================
//  RUTAS API DE TRANSFERENCIAS
//==========================================
Route::middleware(['auth'])->prefix('admin/transferencias/api')->name('admin.transferencias.api.')->group(function () {

    //  Items de una bodega específica (NUEVA RUTA)
    Route::get(
        'items-bodega/{bodegaId}',
        [App\Http\Controllers\TransferenciaController::class, 'getItemsBodega']
    )->name('items_bodega');


    //  Ubicación actual del item (origen)
    Route::get(
        'ubicacion-actual-item/{itemId}',
        [App\Http\Controllers\TransferenciaController::class, 'getUbicacionActualItem']
    )->name('ubicacion_actual_item');


    Route::get(
        'ubicaciones-item-bodega/{item}/{bodega}',
        [App\Http\Controllers\TransferenciaController::class, 'getUbicacionesItemEnBodega']
    )->name('ubicaciones_item_bodega');

    Route::get(
        'item-destino-completo/{item}/{bodega}',
        [App\Http\Controllers\TransferenciaController::class, 'getItemDestinoCompleto']
    )->name('item_destino_completo');

    //  Ubicaciones de una bodega
    Route::get(
        'ubicaciones/{bodegaId}',
        [App\Http\Controllers\TransferenciaController::class, 'getUbicaciones']
    )->name('ubicaciones');

    //  Subdivisiones de percha (PerchaFila) de una ubicación
    Route::get(
        'subdivisiones/{ubicacionId}',
        [App\Http\Controllers\TransferenciaController::class, 'getSubdivisiones']
    )->name('subdivisiones');

    //  Filas de una subdivisión de percha
    Route::get(
        'filas/{subdivisionId}',
        [App\Http\Controllers\TransferenciaController::class, 'getFilas']
    )->name('filas');

    //  Cajones de una fila específica dentro de una subdivisión
    Route::get(
        'cajones/{subdivisionId}/{filaNumero}',
        [App\Http\Controllers\TransferenciaController::class, 'getCajones']
    )->name('cajones');

    //  Subdivisiones de cajón
    Route::get(
        'subdivisiones-cajon/{cajon}',
        [App\Http\Controllers\TransferenciaController::class, 'getSubdivisionesCajon']
    )->name('subdivisiones_cajon');
});

//==========================================
// RUTAS DE TRANSFERENCIAS PRINCIPALES
//==========================================
Route::middleware(['auth'])->prefix('admin/transferencias')->name('admin.transferencias.')->group(function () {

    // Listado
    Route::get('/', [App\Http\Controllers\TransferenciaController::class, 'index'])
        ->name('index');

    // Crear
    Route::get('create', [App\Http\Controllers\TransferenciaController::class, 'create'])
        ->name('create');

    Route::post('store', [App\Http\Controllers\TransferenciaController::class, 'store'])
        ->name('store');

    Route::get('{id}/pdf', [App\Http\Controllers\TransferenciaController::class, 'generarPDF'])
        ->name('pdf');

    // Acciones con ID específico
    Route::post('{id}/ejecutar', [App\Http\Controllers\TransferenciaController::class, 'ejecutar'])
        ->name('ejecutar');

    Route::post('{id}/cancelar', [App\Http\Controllers\TransferenciaController::class, 'cancelar'])
        ->name('cancelar');

    // Ver detalles (al final, ruta genérica)
    Route::get('{id}', [App\Http\Controllers\TransferenciaController::class, 'show'])
        ->name('show');


});
//==========================================
// RUTAS DE REPORTERÍA DE ITEMS
//==========================================
Route::middleware(['auth', 'can:Ver reporteria'])->prefix('admin/reportes/items')->name('admin.reportes.items.')->group(function () {
    // Vista principal
    Route::get('/', [App\Http\Controllers\ReporteItemController::class, 'index'])
        ->name('index');

    // Generar reporte
    Route::post('/generar', [App\Http\Controllers\ReporteItemController::class, 'generarReporte'])
        ->name('generar');

    // Vista previa AJAX
    Route::post('/vista-previa', [App\Http\Controllers\ReporteItemController::class, 'vistaPrevia'])
        ->name('vista_previa');

    // Registrar movimiento (método auxiliar)
    Route::post('/registrar-movimiento', [App\Http\Controllers\ReporteItemController::class, 'registrarMovimiento'])
        ->name('registrar_movimiento');
});

// Rutas de Devoluciones
Route::prefix('admin/devoluciones')->name('admin.devoluciones.')->group(function () {
    Route::get('/', [App\Http\Controllers\DevolucionController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\DevolucionController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\DevolucionController::class, 'store'])->name('store');
    Route::get('/{id}', [App\Http\Controllers\DevolucionController::class, 'show'])->name('show');
    Route::get('/{id}/pdf', [App\Http\Controllers\DevolucionController::class, 'generarPDF'])->name('pdf');
    // Obtener detalles de solicitud para AJAX
    Route::get('/solicitud/{id}/detalles', [App\Http\Controllers\DevolucionController::class, 'getDetallesSolicitud'])
        ->name('solicitud.detalles');

    // Rutas para bodegueros
    Route::middleware(['auth'])->group(function () {
        Route::get('/{id}/revisar', [App\Http\Controllers\DevolucionController::class, 'revisar'])->name('revisar');
        Route::get('/{id}/procesar', [App\Http\Controllers\DevolucionController::class, 'procesar'])->name('procesar');
        Route::get('/{id}/no-procesar', [App\Http\Controllers\DevolucionController::class, 'noProcesar'])->name('no-procesar');
    });


});