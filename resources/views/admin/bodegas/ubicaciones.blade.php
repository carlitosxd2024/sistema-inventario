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

                                                    <button class="btn btn-sm btn-block btn-outline-secondary mt-2"
                                                        disabled>
                                                        Configuración (Detalle de Filas)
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
                        Swal.DismissReason.esc) {
                        // Si el usuario cancela (o presiona Escape), solo cerramos el modal
                        modal.modal('hide');
                    }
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
                        Swal.DismissReason.esc) {
                    }
                });
            });
        });
    </script>
@stop
