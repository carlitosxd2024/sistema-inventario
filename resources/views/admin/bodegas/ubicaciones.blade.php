@extends('adminlte::page')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>
            <b>Configuración de Ubicaciones para:</b> {{ $bodega->nombre }}
        </h1>
    </div>
    <hr>
@stop

@section('content')
    {{-- Manejo de Errores/Éxito --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <h5 class="alert-heading"><i class="icon fas fa-exclamation-triangle"></i> Error de Validación!</h5>
            <ul>
                {{-- Itera sobre todos los errores capturados por Laravel --}}
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span
                    aria-hidden="true">&times;</span></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    @php
                        $ubicaciones = $bodega->ubicaciones;
                        $perchasExistentes = $ubicaciones->where('tipo', 'percha')->count();
                        $zonasExistentes = $ubicaciones->where('tipo', 'zona')->count();
                    @endphp

                    <div class="d-flex align-items-center">
                        <h3 class="card-title m-0">Estructura de la Bodega</h3>
                        <div class="ml-3 d-inline-block">
                            <span class="badge badge-info p-2 mr-2">
                                <i class="fas fa-boxes mr-1"></i> Perchas: <b>{{ $perchasExistentes }}</b> de
                                {{ $bodega->numero_perchas }}
                            </span>
                            <span class="badge badge-success p-2">
                                <i class="fas fa-th-large mr-1"></i> Zonas: <b>{{ $zonasExistentes }}</b> de
                                {{ $bodega->numero_zonas }}
                            </span>
                        </div>
                    </div>

                    <div class="card-tools">
                        @php
                            $limitePerchasAlcanzado = $perchasExistentes >= $bodega->numero_perchas;
                            $limiteZonasAlcanzado = $zonasExistentes >= $bodega->numero_zonas;
                        @endphp

                        @if (!$limitePerchasAlcanzado || !$limiteZonasAlcanzado)
                            <button type="button" class="btn btn-primary" data-toggle="modal"
                                data-target="#modalCrearUbicacion">
                                <i class="fas fa-plus-circle"></i> Crear Ubicación
                            </button>
                        @else
                            <span class="badge badge-warning p-2">
                                <i class="fas fa-exclamation-triangle"></i> Capacidad Máxima de Bodega Alcanzada
                            </span>
                        @endif
                    </div>
                </div>

                <div class="card-body">

                    @if ($perchasExistentes > 0 || $zonasExistentes > 0)
                        <ul class="nav nav-tabs" id="ubicacionTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="perchas-tab" data-toggle="tab" href="#perchas-list"
                                    role="tab">
                                    <i class="fas fa-boxes"></i> Perchas
                                    <span class="badge badge-info">{{ $perchasExistentes }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="zonas-tab" data-toggle="tab" href="#zonas-list" role="tab">
                                    <i class="fas fa-th-large"></i> Zonas
                                    <span class="badge badge-info">{{ $zonasExistentes }}</span>
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content pt-3" id="ubicacionTabsContent">

                            <div class="tab-pane fade show active" id="perchas-list" role="tabpanel">
                                <h4>Perchas Registradas</h4>
                                <div class="row">
                                    @foreach ($ubicaciones->where('tipo', 'percha') as $percha)
                                        <div class="col-md-6 col-lg-3 col-xl-3 mb-4">
                                            <div class="card bg-white shadow-sm h-100">
                                                <div
                                                    class="card-header border-0 bg-gradient-info p-2 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title text-white m-0">
                                                        {{ $percha->nombre_principal }}
                                                        <small class="badge badge-light ml-2">Filas:
                                                            {{ $percha->capacidad_maxima }}</small>
                                                    </h5>
                                                    <button type="button"
                                                        class="btn btn-sm btn-light btn-circle btn-edit-ubicacion"
                                                        data-toggle="modal" data-target="#modalEditarUbicacion"
                                                        data-id="{{ $percha->id }}" data-tipo="percha"
                                                        data-nombre="{{ $percha->nombre_principal }}"
                                                        data-capacidad="{{ $percha->capacidad_maxima }}"
                                                        data-descripcion="{{ $percha->descripcion ?? '' }}"
                                                        title="Editar Percha">
                                                        <i class="fas fa-pen text-info"></i>
                                                    </button>
                                                </div>
                                                <div class="card-body p-3">
                                                    <p class="small">{{ $percha->descripcion ?? 'Sin descripción.' }}</p>

                                                    <button type="button"
                                                        class="btn btn-sm btn-block btn-outline-secondary mt-2 btn-configurar-percha"
                                                        data-toggle="modal" data-target="#modalConfiguracionPercha"
                                                        data-id="{{ $percha->id }}"
                                                        data-nombre="{{ $percha->nombre_principal }}"
                                                        data-capacidad="{{ $percha->capacidad_maxima }}">
                                                        <i class="fas fa-sitemap"></i> Configuración de Filas
                                                        ({{ $percha->capacidad_maxima }} Filas)
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="tab-pane fade" id="zonas-list" role="tabpanel">
                                <h4>Zonas Registradas</h4>
                                <div class="row">
                                    @foreach ($ubicaciones->where('tipo', 'zona') as $zona)
                                        <div class="col-md-6 col-lg-3 col-xl-3 mb-4">
                                            <div class="card bg-white shadow-sm h-100">
                                                <div
                                                    class="card-header border-0 bg-gradient-success p-2 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title text-white m-0">{{ $zona->nombre_principal }}
                                                    </h5>
                                                    <button type="button"
                                                        class="btn btn-sm btn-light btn-circle btn-edit-ubicacion"
                                                        data-toggle="modal" data-target="#modalEditarUbicacion"
                                                        data-id="{{ $zona->id }}" data-tipo="zona"
                                                        data-nombre="{{ $zona->nombre_principal }}" data-capacidad="0"
                                                        {{-- Las zonas siempre tienen capacidad 0/NULA --}}
                                                        data-descripcion="{{ $zona->descripcion ?? '' }}"
                                                        title="Editar Zona">
                                                        <i class="fas fa-pen text-success"></i>
                                                    </button>
                                                </div>
                                                <div class="card-body p-3">
                                                    <p class="small">{{ $zona->descripcion ?? 'Sin descripción.' }}</p>
                                                    <button class="btn btn-sm btn-block btn-outline-success mt-2" disabled>
                                                        Zona Simple
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <a href="{{ route('admin.bodegas.index') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Volver a Lista de Bodegas
                            </a>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <strong>¡Empecemos!</strong> Usa el botón "Crear Ubicación" para empezar a estructurar la
                            bodega.
                        </div>

                        <div class="mt-3">
                            <a href="{{ route('admin.bodegas.index') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Volver a Lista de Bodegas
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DE CREACIÓN DE UBICACIÓN --}}
    <div class="modal fade" id="modalCrearUbicacion" tabindex="-1" role="dialog" aria-hidden="true"
        data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                {{-- CAMBIO CLAVE: Se le da un ID al formulario para manejarlo con JS/SweetAlert2 --}}
                <form id="formCrearUbicacion" action="{{ route('admin.bodegas.ubicaciones_store') }}" method="post">
                    @csrf
                    <input type="hidden" name="bodega_id" value="{{ $bodega->id }}">
                    <div class="modal-header bg-primary">
                        <h5 class="modal-title">Crear Nueva Ubicación en {{ $bodega->nombre }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">

                        <div class="form-group">
                            <label for="tipo_ubicacion">Tipo de Ubicación <span class="text-danger">*</span></label>
                            <select name="tipo" id="tipo_ubicacion" class="form-control" required>
                                <option value="">-- Seleccionar --</option>
                                <option value="percha">Percha</option>
                                <option value="zona">Zona</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre_principal" required>
                        </div>

                        <div class="form-group" id="capacidad_container" style="display: none;">
                            <label>N° Total de Filas <span class="text-danger">*</span></label>
                            {{-- Se eliminó el 'value="0"' inicial para dejar que JS lo maneje. Min es 1 para Perchas. --}}
                            <input type="number" class="form-control" name="capacidad_maxima" min="1">
                        </div>

                        <div class="form-group">
                            <label>Descripción (Opcional)</label>
                            <textarea class="form-control" name="descripcion"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="btnGuardarUbicacion">Guardar
                            Ubicación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL DE EDICIÓN DE UBICACIÓN --}}
    <div class="modal fade" id="modalEditarUbicacion" tabindex="-1" role="dialog" aria-hidden="true"
        data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="formEditarUbicacion" action="#" method="post">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="ubicacion_id" id="edit_ubicacion_id">
                    <input type="hidden" name="tipo" id="edit_tipo"> {{-- Para pasar el tipo (percha/zona) --}}

                    <div class="modal-header bg-warning">
                        <h5 class="modal-title" id="edit_modal_title">Editar Ubicación</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">

                        <div class="form-group">
                            <label>Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre_principal"
                                id="edit_nombre_principal" required>
                        </div>

                        <div class="form-group" id="edit_capacidad_container">
                            <label>N° Total de Filas</label>
                            <input type="number" class="form-control" name="capacidad_maxima"
                                id="edit_capacidad_maxima" min="1">
                            <small class="form-text text-muted">Solo aplica para Perchas. Para Zonas, este campo es
                                ignorado.</small>
                        </div>

                        <div class="form-group">
                            <label>Descripción (Opcional)</label>
                            <textarea class="form-control" name="descripcion" id="edit_descripcion"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-warning" id="btnActualizarUbicacion">Guardar
                            Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL PRINCIPAL DE CONFIGURACIÓN DE PERCHA PADRE --}}
    <div class="modal fade" id="modalConfiguracionPercha" tabindex="-1" role="dialog" aria-hidden="true"
        data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-xl" role="document"> {{-- modal-xl para un diseño amplio --}}
            <div class="modal-content">
                <div class="modal-header bg-gradient-secondary">
                    <h5 class="modal-title" id="config_modal_title">Configuración Detallada de Filas</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        {{-- Columna Izquierda: Información del Padre y Creación --}}
                        <div class="col-md-4 border-right">
                            <h4 class="text-primary" id="config_percha_nombre">Percha Padre</h4>
                            <p class="text-muted mb-3">
                                Capacidad Total: <span id="config_percha_capacidad" class="font-weight-bold">0</span>
                                filas (1 a <span id="config_percha_max_fila">0</span>)
                            </p>

                            <div class="card card-outline card-success">
                                <div class="card-header">
                                    <h3 class="card-title">Crear Sub-ubicación (Bloque de Filas)</h3>
                                </div>
                                <form id="formCrearSububicacion"
                                    action="{{ route('admin.bodegas.ubicaciones_sub_store') }}" method="post">
                                    @csrf
                                    <input type="hidden" name="ubicacion_id" id="hija_ubicacion_padre_id">
                                    <input type="hidden" name="tipo" value="percha"> {{-- El tipo siempre será percha para las hijas --}}

                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Nombre <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="nombre"
                                                placeholder="Ej: P2.A" required>
                                        </div>

                                        <div class="form-group">
                                            <label>Descripción (Opcional)</label>
                                            <textarea class="form-control" name="descripcion" rows="2"></textarea>
                                        </div>

                                        <label>Asignar Rango de Filas <span class="text-danger">*</span></label>
                                        <div class="row">
                                            <div class="col-6">
                                                <input type="number" class="form-control" name="fila_inicio"
                                                    id="hija_fila_inicio" placeholder="Fila Inicio" min="1"
                                                    required>
                                            </div>
                                            <div class="col-6">
                                                <input type="number" class="form-control" name="fila_fin"
                                                    id="hija_fila_fin" placeholder="Fila Final" required>
                                            </div>
                                        </div>
                                        <small class="form-text text-success mt-2">Filas Disponibles: <span
                                                id="filas_disponibles_info" class="font-weight-bold">N/A</span></small>

                                    </div>
                                    <div class="card-footer">
                                        <button type="button" class="btn btn-success btn-block"
                                            id="btnGuardarSububicacion">
                                            <i class="fas fa-plus"></i> Guardar Sub-ubicación
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Columna Derecha: Visualización de Subdivisiones --}}
                        <div class="col-md-8">
                            <h6>Filas de la Percha Padre:</h6>
                            <div id="visualizacion_filas" class="mb-3">
                                {{-- Aquí se dibujarán bloques visuales de las filas --}}

                            </div>

                            <h6 class="mt-4">Sub-ubicaciones Registradas</h6>
                            <div id="sububicaciones_list_container">
                                {{-- Contenedor donde se cargarán las tarjetas de las sub-ubicaciones --}}
                                <div class="alert alert-info text-center">
                                    Use el botón de configuración para cargar las subdivisiones de esta percha.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL PARA EDITAR SUB-UBICACIÓN (Hija) --}}
    <div class="modal fade" id="modalEditarSububicacion" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                {{-- El action del formulario se establecerá dinámicamente con JS --}}
                <form id="formEditarSububicacion" method="post">
                    @csrf
                    @method('PUT')

                    <div class="modal-header bg-warning">
                        <h5 class="modal-title">Editar Sub-ubicación: <span id="edit_hija_nombre_actual"></span></h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            **Nota:** Las filas asignadas (<span id="edit_hija_filas"></span>) son **inmutables**. Para
                            reordenar, debe eliminar y crear.
                        </div>

                        <div class="form-group">
                            <label>Nombre de la Sub-ubicación <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre_edit" id="edit_hija_nombre"
                                required>
                        </div>

                        <div class="form-group">
                            <label>Descripción (Opcional)</label>
                            <textarea class="form-control" name="descripcion_edit" id="edit_hija_descripcion"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@stop

@section('js')
    <script>
        $(document).ready(function() {
            const form = $('#formCrearUbicacion');
            const modal = $('#modalCrearUbicacion'); // Referencia al modal
            const tipoSelect = $('#tipo_ubicacion');
            const capacidadContainer = $('#capacidad_container');
            const capacidadInput = capacidadContainer.find('input[name="capacidad_maxima"]');

            const maxPerchas = {{ $bodega->numero_perchas }};
            const existentesPerchas = {{ $perchasExistentes }};
            const maxZonas = {{ $bodega->numero_zonas }};
            const existentesZonas = {{ $zonasExistentes }};

            function chequearLimite(tipo) {
                if (tipo === 'percha' && existentesPerchas >= maxPerchas) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Límite Alcanzado',
                        text: `Ya has registrado el máximo de Perchas permitidas (${maxPerchas} de ${maxPerchas}) para esta bodega.`,
                        confirmButtonColor: '#dc3545',
                    });
                    tipoSelect.val(''); // Limpia la selección
                    tipoSelect.trigger('change');
                    return false;
                }
                if (tipo === 'zona' && existentesZonas >= maxZonas) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Límite Alcanzado',
                        text: `Ya has registrado el máximo de Zonas permitidas (${maxZonas} de ${maxZonas}) para esta bodega.`,
                        confirmButtonColor: '#dc3545',
                    });
                    tipoSelect.val(''); // Limpia la selección
                    tipoSelect.trigger('change');
                    return false;
                }
                return true;
            }

            tipoSelect.on('change', function() {
                const tipo = $(this).val();

                // Chequear el límite antes de continuar
                if (tipo && !chequearLimite(tipo)) {
                    // La función chequearLimite ya limpió la selección si el límite fue alcanzado.
                    return;
                }

                if (tipo === 'percha') {
                    capacidadContainer.show();
                    capacidadInput.attr('required', true);
                    capacidadInput.attr('min', 1);
                    if (capacidadInput.val() === '0' || capacidadInput.val() === '') {
                        capacidadInput.val(1);
                    }
                } else if (tipo === 'zona') {
                    capacidadContainer.hide();
                    capacidadInput.removeAttr('required');
                    capacidadInput.removeAttr('min');
                    capacidadInput.val(0);
                } else {
                    capacidadContainer.hide();
                    capacidadInput.removeAttr('required');
                    capacidadInput.removeAttr('min');
                    capacidadInput.val('');
                }
            }).trigger('change');

            // CONTROL DEL MODAL (Cierre manual al cancelar o en 'Escape' de SweetAlert)
            modal.on('hidden.bs.modal', function() {
                // Limpiar el formulario al cerrar si no fue cerrado por SweetAlert
                form[0].reset();
                tipoSelect.trigger('change');
            });

            $('#btnGuardarUbicacion').on('click', function(e) {
                e.preventDefault();

                // Validación nativa del formulario HTML5
                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }

                const tipoSeleccionado = tipoSelect.val();
                if (!chequearLimite(tipoSeleccionado)) {
                    return; // Revisa el límite justo antes de guardar, si el usuario cambió el valor manualmente.
                }

                Swal.fire({
                    title: '¿Confirmar Creación de Ubicación?',
                    text: `Se registrará una nueva ${tipoSelect.find('option:selected').text().toLowerCase()} (${$('input[name="nombre_principal"]').val()}) en la bodega.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#007bff',
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Sí, ¡Guardar!',
                    cancelButtonText: 'Cancelar',
                    // Controlar el 'Escape'
                    allowOutsideClick: false,
                    allowEscapeKey: true // Permitimos que SweetAlert maneje el escape
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    } else if (result.dismiss === Swal.DismissReason.cancel || result.dismiss ===
                        Swal.DismissReason.esc) {}
                });
            });

            $('.btn-edit-ubicacion').on('click', function() {
                const btn = $(this);
                const id = btn.data('id');
                const tipo = btn.data('tipo');
                const nombre = btn.data('nombre');
                const capacidad = btn.data('capacidad');
                const descripcion = btn.data('descripcion');

                const modalEdit = $('#modalEditarUbicacion');
                const formEdit = $('#formEditarUbicacion');

                // Establecer la URL de acción del formulario (USANDO LA NUEVA RUTA NOMBRADA)
                // Usamos la ruta nombrada: admin.ubicaciones.update
                const updateUrl = '{{ route('admin.bodegas.ubicaciones_update', ['id' => ':id']) }}';
                formEdit.attr('action', updateUrl.replace(':id', id));

                $('#edit_ubicacion_id').val(id);
                $('#edit_tipo').val(tipo);
                $('#edit_nombre_principal').val(nombre);
                $('#edit_descripcion').val(descripcion);

                // Control de visibilidad para la Capacidad (Filas)
                const capacidadContainerEdit = $('#edit_capacidad_container');
                const capacidadInputEdit = $('#edit_capacidad_maxima');

                if (tipo === 'percha') {
                    capacidadContainerEdit.show();
                    capacidadInputEdit.val(capacidad);
                    capacidadInputEdit.attr('required', true).attr('min', 1);
                    $('#edit_modal_title').text(`Editar Percha: ${nombre}`);
                } else {
                    // Es Zona
                    capacidadContainerEdit.hide();
                    capacidadInputEdit.removeAttr('required').removeAttr('min').val(0);
                    $('#edit_modal_title').text(`Editar Zona: ${nombre}`);
                }
            });

            $('#btnActualizarUbicacion').on('click', function(e) {
                e.preventDefault();

                const formEdit = $('#formEditarUbicacion');
                const modalEdit = $('#modalEditarUbicacion');

                // Validación nativa del formulario HTML5
                if (!formEdit[0].checkValidity()) {
                    formEdit[0].reportValidity();
                    return;
                }

                Swal.fire({
                    title: '¿Confirmar Actualización?',
                    text: `Se actualizará la ubicación: ${$('#edit_nombre_principal').val()}.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ffc107', // Botón amarillo de advertencia
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Sí, ¡Actualizar!',
                    cancelButtonText: 'Cancelar',
                    // CLAVE: Evita que el modal de *edición* se cierre si el usuario cancela en SweetAlert
                    allowOutsideClick: false,
                    allowEscapeKey: true // Permitimos que SweetAlert maneje el escape
                }).then((result) => {
                    if (result.isConfirmed) {
                        formEdit.submit();
                    } else if (result.dismiss === Swal.DismissReason.cancel || result.dismiss ===
                        Swal.DismissReason.esc) {}
                });
            });
        });

        $(document).ready(function() {
            // Referencias a elementos clave
            const modalConfig = $('#modalConfiguracionPercha');
            const formSububicacion = $('#formCrearSububicacion');

            // Cargar datos de la Percha Padre al abrir el modal
            $('.btn-configurar-percha').on('click', function() {
                const btn = $(this);
                const id = btn.data('id');
                const nombre = btn.data('nombre');
                const capacidad = btn.data('capacidad');

                // Mostrar la información del Padre
                $('#config_modal_title').text(`Configuración Detallada: ${nombre}`);
                $('#config_percha_nombre').text(nombre); // Nombre de la Percha Padre
                $('#config_percha_capacidad').text(capacidad); // Capacidad Total de Filas
                $('#config_percha_max_fila').text(capacidad); // Valor máximo para el rango (1 a X)

                // Establecer el ID del padre en el formulario de creación de hijos
                $('#hija_ubicacion_padre_id').val(id);

                // Ajustar límites de filas en los inputs de rango
                $('#hija_fila_inicio').attr('max', capacidad);
                $('#hija_fila_fin').attr('max', capacidad);

                // Resetear el formulario de creación de sub-ubicación (por si hubo errores anteriores)
                formSububicacion[0].reset();

                // Iniciar la carga de las sub-ubicaciones existentes (a través de AJAX)
                cargarSububicaciones(id, capacidad);
            });

            function cargarSububicaciones(ubicacionId, capacidadMaxima) {
                const container = $('#sububicaciones_list_container');
                container.html(
                    '<div class="alert alert-info text-center"><i class="fas fa-sync fa-spin"></i> Cargando subdivisiones...</div>'
                );

                const url_ajax = '{{ route('admin.bodegas.get_subdivisiones', ['ubicacion' => ':id']) }}'
                    .replace(':id', ubicacionId);

                $.ajax({
                    url: url_ajax,
                    method: 'GET',
                    success: function(response) {
                        const subdivisiones = response.subdivisiones;

                        // Mostrar las subdivisiones en tarjetas (Diseño Cool)
                        let html_list = '';
                        let filas_asignadas = [];

                        subdivisiones.forEach(sub => {
                            // Rellenar las filas asignadas para el cálculo de disponibilidad
                            for (let i = sub.fila_inicio; i <= sub.fila_fin; i++) {
                                filas_asignadas.push(i);
                            }

                            html_list += `
                                <div class="card shadow-sm mb-2 ${sub.color}">
                                    <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="m-0 text-white">${sub.nombre} <small class="badge badge-light">Filas ${sub.fila_inicio} - ${sub.fila_fin}</small></h6>
                                            <p class="small text-white-50 m-0">${sub.descripcion || 'Sin descripción.'}</p>
                                        </div>
                                        <div>
                                            <button type="button" class="btn btn-sm btn-light btn-edit-subdivision" title="Editar Sub-ubicación"
                                                data-toggle="modal"
                                                data-target="#modalEditarSububicacion"
                                                data-id="${sub.id}"
                                                data-nombre="${sub.nombre}"
                                                data-descripcion="${sub.descripcion || ''}"
                                                data-filas="${sub.fila_inicio} - ${sub.fila_fin}">
                                                <i class="fas fa-pen text-secondary"></i>
                                            </button>
                                            {{-- Aquí iría el botón de eliminación --}}
                                        </div>
                                    </div>
                                </div>
                            `;
                        });

                        // Calcular filas disponibles
                        let filas_disponibles = [];
                        for (let i = 1; i <= capacidadMaxima; i++) {
                            if (!filas_asignadas.includes(i)) {
                                filas_disponibles.push(i);
                            }
                        }

                        // Actualizar el contenedor de la lista y el info de filas disponibles
                        container.html(html_list.length > 0 ? html_list :
                            '<div class="alert alert-warning">Esta percha aún no tiene subdivisiones.</div>'
                        );
                        $('#filas_disponibles_info').text(filas_disponibles.length > 0 ?
                            filas_disponibles.join(', ') : 'Ninguna');

                        dibujarVisualizacionFilas(capacidadMaxima, subdivisiones);

                    },
                    error: function(xhr) {
                        container.html(
                            '<div class="alert alert-danger text-center">Error al cargar las subdivisiones.</div>'
                        );
                        console.error("Error AJAX:", xhr.responseText);
                    }
                });
            }

            function dibujarVisualizacionFilas(capacidad, subdivisiones) {
                const visualContainer = $('#visualizacion_filas');
                visualContainer.empty();

                // Contenedor principal con flexbox para que se vean horizontales
                let visual_html =
                    '<div class="d-flex flex-row justify-content-start flex-wrap align-items-center border border-secondary rounded p-2 bg-light">';

                for (let i = 1; i <= capacidad; i++) {
                    let color = 'bg-secondary';
                    let sub_nombre = 'Sin Asignar';

                    const sub = subdivisiones.find(s => i >= s.fila_inicio && i <= s.fila_fin);

                    if (sub) {
                        color = sub.color;
                        sub_nombre = sub.nombre;
                    }

                    // Dibujamos cada 'fila' como un bloque horizontal
                    visual_html += `
                        <div class="text-center m-1" style="width: 50px;">
                            <div class="${color} text-white p-2 rounded" 
                                style="height: 30px; line-height: 10px; font-size:12px; cursor: default; display:flex; justify-content:center; align-items:center;" 
                                title="${sub_nombre} (Fila ${i})">
                                F${i}
                            </div>
                            <small class="d-block mt-1">${i}</small>
                        </div>
                    `;
                }

                visual_html += '</div>';
                visualContainer.html(visual_html);
            }

            $('#btnGuardarSububicacion').on('click', function(e) {
                e.preventDefault();

                // Validación nativa del formulario HTML5
                if (!formSububicacion[0].checkValidity()) {
                    formSububicacion[0].reportValidity();
                    return;
                }

                const nombreSub = formSububicacion.find('input[name="nombre"]').val();
                const inicio = $('#hija_fila_inicio').val();
                const fin = $('#hija_fila_fin').val();

                // Si la validación pasa, mostramos la confirmación
                Swal.fire({
                    title: '¿Confirmar Creación de Sub-ubicación?',
                    text: `Se creará la subdivisión "${nombreSub}" y se le asignarán las filas de la ${inicio} a la ${fin}.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745', // Verde de éxito
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Sí, ¡Crear!',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false,
                    allowEscapeKey: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Si el usuario confirma, envía el formulario
                        formSububicacion.submit();
                        // Nota: El modal principal se cerrará tras el redirect de Laravel.
                    } else if (result.dismiss === Swal.DismissReason.cancel || result.dismiss ===
                        Swal.DismissReason.esc) {
                        // Si cancela, no cerramos el modal de configuración.
                    }
                });
            });

            // Lógica para manejar el cierre del modal secundario de creación (si cancela)
            $('#modalCrearSububicacion').on('hidden.bs.modal', function() {
                // Al cerrar el modal de creación, re-enfocamos el modal principal (si es necesario)
                modalConfig.modal('handleUpdate');
            });

            $(document).on('click', '.btn-edit-subdivision', function() {
                const btn = $(this);
                const id = btn.data('id');
                const nombre = btn.data('nombre');
                const descripcion = btn.data('descripcion');
                const filas = btn.data('filas');

                const formEdit = $('#formEditarSububicacion');

                const url_update = '{{ route('admin.percha_filas.update', ['perchaFila' => ':id']) }}'
                    .replace(':id', id);
                formEdit.attr('action', url_update);

                // Llenar los campos del modal
                $('#edit_hija_nombre_actual').text(nombre); // Mostrar nombre actual en el título
                $('#edit_hija_filas').text(filas); // Mostrar rango de filas
                $('#edit_hija_nombre').val(nombre);
                $('#edit_hija_descripcion').val(descripcion);
            });

            $('#formEditarSububicacion').on('submit', function(e) {
                e.preventDefault();
                const form = $(this);

                Swal.fire({
                    title: '¿Confirmar Actualización?',
                    text: "Se guardarán los cambios en el nombre y/o descripción de la sub-ubicación.",
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonColor: '#ffc107', // Amarillo de advertencia
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Sí, ¡Actualizar!',
                    cancelButtonText: 'Cancelar',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.off('submit').submit(); // Desactiva el manejador y envía el formulario
                    }
                });
            });
        });
    </script>
@stop
