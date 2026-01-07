@extends('adminlte::page')

@section('title', 'Nueva Transferencia')

@section('content_header')
    <h1><i class="fas fa-exchange-alt"></i> Nueva Transferencia entre Bodegas</h1>
@stop

@section('content')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Formulario de Transferencia</h3>
        </div>

        <form id="formTransferencia">
            @csrf
            <div class="card-body">
                {{-- Selección de Item --}}
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="item_id">Item a Transferir <span class="text-danger">*</span></label>
                            <select id="item_id" name="item_id" class="form-control select2" required>
                                <option value="">Seleccione un item...</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">
                                        {{ $item->codigo }} - {{ $item->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- ORIGEN (Se carga automáticamente) --}}
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-map-marker-alt"></i> Ubicación de Origen (Actual del
                            Item)</h3>
                    </div>
                    <div class="card-body">
                        <div id="info_origen_cargando" class="text-center py-3" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i> Cargando ubicación actual del item...
                        </div>

                        <div id="info_origen_vacio" class="alert alert-warning" style="display: none;">
                            <i class="fas fa-exclamation-triangle"></i> Seleccione un item para ver su ubicación actual
                        </div>

                        <div id="info_origen_error" class="alert alert-danger" style="display: none;">
                            <i class="fas fa-times-circle"></i> El item seleccionado no tiene ubicación asignada o no tiene
                            stock disponible
                        </div>

                        <div id="campos_origen" style="display: none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="bodega_origen_id">Bodega Origen <span
                                                class="text-danger">*</span></label>
                                        <input type="text" id="bodega_origen_nombre" class="form-control" readonly>
                                        <input type="hidden" id="bodega_origen_id" name="bodega_origen_id">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="ubicacion_origen_id">Ubicación Origen <span
                                                class="text-danger">*</span></label>
                                        <input type="text" id="ubicacion_origen_nombre" class="form-control" readonly>
                                        <input type="hidden" id="ubicacion_origen_id" name="ubicacion_origen_id">
                                        <small id="stock_origen" class="form-text text-success"></small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Subdivisión de Percha</label>
                                        <input type="text" id="subdivision_percha_origen_nombre" class="form-control"
                                            readonly>
                                        <input type="hidden" id="subdivision_percha_origen_id"
                                            name="subdivision_percha_origen_id">
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Fila</label>
                                        <input type="text" id="fila_origen_nombre" class="form-control" readonly>
                                        <input type="hidden" id="fila_origen_id" name="fila_origen_id">
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Cajón</label>
                                        <input type="text" id="cajon_origen_nombre" class="form-control" readonly>
                                        <input type="hidden" id="cajon_origen_id" name="cajon_origen_id">
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Stock disponible:</strong> <span id="stock_disponible"
                                    class="font-weight-bold">0</span> unidades
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DESTINO --}}
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-map-marked-alt"></i> Ubicación de Destino</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="bodega_destino_id">Bodega Destino <span class="text-danger">*</span></label>
                                    <select id="bodega_destino_id" name="bodega_destino_id" class="form-control" required>
                                        <option value="">Seleccione bodega...</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ubicacion_destino_id">Ubicación Destino <span
                                            class="text-danger">*</span></label>
                                    <select id="ubicacion_destino_id" name="ubicacion_destino_id" class="form-control"
                                        required>
                                        <option value="">Seleccione primero una bodega...</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="subdivision_percha_destino_id">Subdivisión de Percha</label>
                                    <select id="subdivision_percha_destino_id" name="subdivision_percha_destino_id"
                                        class="form-control">
                                        <option value="">Ninguna</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="fila_destino_id">Fila</label>
                                    <select id="fila_destino_id" name="fila_destino_id" class="form-control">
                                        <option value="">Ninguna</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="cajon_destino_id">Cajón</label>
                                    <select id="cajon_destino_id" name="cajon_destino_id" class="form-control">
                                        <option value="">Ninguno</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Cantidad y Observaciones --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cantidad">Cantidad a Transferir <span class="text-danger">*</span></label>
                            <input type="number" id="cantidad" name="cantidad" class="form-control" min="1"
                                required disabled>
                            <small class="form-text text-muted">Seleccione primero un item para habilitar</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="observaciones">Observaciones</label>
                            <textarea id="observaciones" name="observaciones" class="form-control" rows="3"
                                placeholder="Motivo de la transferencia..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary" id="btnSubmit" disabled>
                    <i class="fas fa-save"></i> Crear Transferencia
                </button>
                <a href="{{ route('admin.transferencias.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>

    {{-- Modal de Confirmación: Item sin stock en ubicación destino --}}
    <div class="modal fade" id="modalItemSinStock" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle"></i> Ubicación Ocupada
                    </h5>
                </div>
                <div class="modal-body">
                    <p>La ubicación destino está ocupada por:</p>
                    <div class="alert alert-info">
                        <strong id="item_ocupante_info"></strong>
                    </div>
                    <p><strong>¿Qué desea hacer?</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" id="btnEliminarItemAnterior">
                        <i class="fas fa-trash"></i> Eliminar item sin stock
                    </button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            console.log('✅ Formulario de transferencia inicializado');

            let inventarioReemplazadoId = null;

            // Inicializar Select2
            $('.select2').select2({
                theme: 'classic',
                width: '100%'
            });

            // ==============================================
            // NUEVA FUNCIONALIDAD: Cargar ubicación automática al seleccionar item
            // ==============================================
            $('#item_id').change(function() {
                const itemId = $(this).val();

                console.log('🔍 Item seleccionado:', itemId);

                // Limpiar campos
                limpiarCamposOrigen();
                limpiarCamposDestino();
                $('#cantidad').val('').prop('disabled', true);
                $('#btnSubmit').prop('disabled', true);

                if (!itemId) {
                    $('#info_origen_vacio').show();
                    return;
                }

                // Mostrar loading
                $('#info_origen_vacio').hide();
                $('#info_origen_error').hide();
                $('#campos_origen').hide();
                $('#info_origen_cargando').show();

                // Cargar ubicación actual del item
                $.ajax({
                    url: `/admin/transferencias/api/ubicacion-actual-item/${itemId}`,
                    method: 'GET',
                    success: function(response) {
                        console.log('✅ Ubicación del item cargada:', response.data);

                        const data = response.data;

                        // Llenar campos de origen
                        $('#bodega_origen_id').val(data.bodega_origen_id);
                        $('#bodega_origen_nombre').val(data.bodega_nombre);
                        $('#ubicacion_origen_id').val(data.ubicacion_origen_id);
                        $('#ubicacion_origen_nombre').val(
                            `${data.ubicacion_tipo} - ${data.ubicacion_nombre}`);

                        // Subdivisión
                        if (data.subdivision_percha_origen_id) {
                            $('#subdivision_percha_origen_id').val(data
                                .subdivision_percha_origen_id);
                            $('#subdivision_percha_origen_nombre').val(data
                                .subdivision_percha_nombre);
                        } else {
                            $('#subdivision_percha_origen_nombre').val('Ninguna');
                        }

                        // Fila
                        if (data.fila_origen_id) {
                            $('#fila_origen_id').val(data.fila_origen_id);
                            $('#fila_origen_nombre').val(`Fila ${data.fila_origen_id}`);
                        } else {
                            $('#fila_origen_nombre').val('Ninguna');
                        }

                        // Cajón
                        if (data.cajon_origen_id) {
                            $('#cajon_origen_id').val(data.cajon_origen_id);
                            $('#cajon_origen_nombre').val(data.cajon_nombre);
                        } else {
                            $('#cajon_origen_nombre').val('Ninguno');
                        }

                        // Stock
                        $('#stock_disponible').text(data.stock);
                        $('#stock_origen').html(
                            `<i class="fas fa-check-circle"></i> Stock disponible: ${data.stock} unidades`
                        );
                        $('#cantidad').attr('max', data.stock).prop('disabled', false);

                        // Mostrar campos
                        $('#info_origen_cargando').hide();
                        $('#campos_origen').show();
                        $('#btnSubmit').prop('disabled', false);
                    },
                    error: function(xhr) {
                        console.error('❌ Error al cargar ubicación:', xhr);
                        $('#info_origen_cargando').hide();
                        $('#info_origen_error').show();
                    }
                });
            });

            // ==============================================
            // DESTINO: Cargar ubicaciones
            // ==============================================
            $('#bodega_destino_id').change(function() {
                const bodegaId = $(this).val();
                const bodegaOrigenId = $('#bodega_origen_id').val();

                console.log('🔍 Cargando ubicaciones destino:', {
                    bodegaId,
                    bodegaOrigenId
                });

                // Validar que no sea la misma bodega
                if (bodegaId === bodegaOrigenId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'La bodega de destino debe ser diferente a la de origen'
                    });
                    $(this).val('');
                    return;
                }

                // Limpiar selects dependientes
                $('#ubicacion_destino_id').empty().append(
                    '<option value="">Seleccione ubicación...</option>');
                $('#subdivision_percha_destino_id').empty().append('<option value="">Ninguna</option>');
                $('#fila_destino_id').empty().append('<option value="">Ninguna</option>');
                $('#cajon_destino_id').empty().append('<option value="">Ninguno</option>');

                if (!bodegaId) {
                    $('#ubicacion_destino_id').empty().append(
                        '<option value="">Seleccione primero una bodega...</option>');
                    return;
                }

                // Mostrar loading
                $('#ubicacion_destino_id').empty().append(
                    '<option value="">Cargando ubicaciones...</option>');

                $.ajax({
                    url: `/admin/inventarios/api/ubicaciones/${bodegaId}`,
                    method: 'GET',
                    success: function(data) {
                        console.log('✅ Ubicaciones destino cargadas:', data);
                        const select = $('#ubicacion_destino_id');
                        select.empty().append(
                            '<option value="">Seleccione ubicación...</option>');

                        if (data.length === 0) {
                            select.append(
                                '<option value="" disabled>No hay ubicaciones disponibles</option>'
                            );
                        } else {
                            data.forEach(ub => {
                                select.append(
                                    `<option value="${ub.id}">${ub.label}</option>`);
                            });
                        }
                    },
                    error: function(xhr) {
                        console.error('❌ Error al cargar ubicaciones:', xhr);
                        const select = $('#ubicacion_destino_id');
                        select.empty().append(
                            '<option value="">Error al cargar ubicaciones</option>');
                    }
                });
            });

            // ==============================================
            // DESTINO: Subdivisiones, filas y cajones
            // ==============================================
            $('#ubicacion_destino_id').change(function() {
                const ubicacionId = $(this).val();
                if (ubicacionId) {
                    cargarSubdivisionesPorFila(ubicacionId, 'subdivision_percha_destino_id');
                }
            });

            $('#subdivision_percha_destino_id').change(function() {
                const subdivisionId = $(this).val();
                if (subdivisionId) {
                    cargarFilasPorSubPercha(subdivisionId, 'fila_destino_id');
                }
            });

            $('#fila_destino_id').change(function() {
                const filaNumero = $(this).val();
                const ubicacionId = $('#ubicacion_destino_id').val();
                if (filaNumero && ubicacionId) {
                    cargarCajones(ubicacionId, filaNumero, 'cajon_destino_id');
                }
            });

            // ==============================================
            // FUNCIONES AUXILIARES
            // ==============================================
            function limpiarCamposOrigen() {
                $('#bodega_origen_id').val('');
                $('#bodega_origen_nombre').val('');
                $('#ubicacion_origen_id').val('');
                $('#ubicacion_origen_nombre').val('');
                $('#subdivision_percha_origen_id').val('');
                $('#subdivision_percha_origen_nombre').val('');
                $('#fila_origen_id').val('');
                $('#fila_origen_nombre').val('');
                $('#cajon_origen_id').val('');
                $('#cajon_origen_nombre').val('');
                $('#stock_disponible').text('0');
                $('#stock_origen').html('');
                $('#campos_origen').hide();
            }

            function limpiarCamposDestino() {
                $('#bodega_destino_id').val('');
                $('#ubicacion_destino_id').empty().append(
                    '<option value="">Seleccione primero una bodega...</option>');
                $('#subdivision_percha_destino_id').empty().append('<option value="">Ninguna</option>');
                $('#fila_destino_id').empty().append('<option value="">Ninguna</option>');
                $('#cajon_destino_id').empty().append('<option value="">Ninguno</option>');
            }

            function cargarSubdivisionesPorFila(ubicacionId, selectId) {
                $.ajax({
                    url: `/admin/inventarios/api/subdivisiones_por_fila/${ubicacionId}`,
                    method: 'GET',
                    success: function(data) {
                        const select = $(`#${selectId}`);
                        select.empty().append('<option value="">Ninguna</option>');
                        data.forEach(sub => {
                            select.append(`<option value="${sub.id}">${sub.nombre}</option>`);
                        });
                    },
                    error: function(xhr) {
                        console.error('❌ Error al cargar subdivisiones:', xhr);
                    }
                });
            }

            function cargarFilasPorSubPercha(subdivisionId, selectId) {
                $.ajax({
                    url: `/admin/inventarios/api/filas_por_sub_percha/${subdivisionId}`,
                    method: 'GET',
                    success: function(data) {
                        const select = $(`#${selectId}`);
                        select.empty().append('<option value="">Ninguna</option>');
                        data.forEach(fila => {
                            select.append(`<option value="${fila.id}">${fila.nombre}</option>`);
                        });
                    },
                    error: function(xhr) {
                        console.error('❌ Error al cargar filas:', xhr);
                    }
                });
            }

            function cargarCajones(ubicacionId, filaNumero, selectId) {
                $.ajax({
                    url: `/admin/inventarios/api/cajones/${ubicacionId}/${filaNumero}`,
                    method: 'GET',
                    success: function(data) {
                        const select = $(`#${selectId}`);
                        select.empty().append('<option value="">Ninguno</option>');
                        data.forEach(cajon => {
                            select.append(
                                `<option value="${cajon.id}">${cajon.nombre}</option>`);
                        });
                    },
                    error: function(xhr) {
                        console.error('❌ Error al cargar cajones:', xhr);
                    }
                });
            }

            // ==============================================
            // MODAL: Eliminar item sin stock
            // ==============================================
            $('#btnEliminarItemAnterior').click(function() {
                console.log('🗑️ Eliminando item sin stock y reintentando...');

                $('#modalItemSinStock').modal('hide');

                // Agregar campos ocultos para la decisión
                $('#formTransferencia').append(
                    `<input type="hidden" name="accion_item_anterior" value="eliminar">`
                );
                $('#formTransferencia').append(
                    `<input type="hidden" name="inventario_reemplazado_id" value="${inventarioReemplazadoId}">`
                );

                // Reenviar formulario
                $('#formTransferencia').submit();
            });

            // ==============================================
            // ENVIAR FORMULARIO
            // ==============================================
            $('#formTransferencia').submit(function(e) {
                e.preventDefault();

                // Validar cantidad
                const cantidad = parseInt($('#cantidad').val());
                const stockDisponible = parseInt($('#stock_disponible').text());
                if (cantidad > stockDisponible) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Stock Insuficiente',
                        text: `La cantidad no puede superar el stock disponible (${stockDisponible})`
                    });
                    return;
                }

                const formData = $(this).serialize();
                console.log('📤 Enviando formulario:', formData);

                $.ajax({
                    url: '{{ route('admin.transferencias.store') }}',
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        console.log('✅ Transferencia creada:', response);
                        Swal.fire({
                            icon: 'success',
                            title: 'Transferencia Creada',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => {
                            window.location.href =
                                '{{ route('admin.transferencias.index') }}';
                        });
                    },
                    error: function(xhr) {
                        console.error('❌ Error al crear transferencia:', xhr);

                        // Caso 1: Decisión requerida (item sin stock en destino)
                        if (xhr.status === 409 && xhr.responseJSON.status ===
                            'decision_required') {
                            inventarioReemplazadoId = xhr.responseJSON
                                .inventario_reemplazado_id;
                            const item = xhr.responseJSON.item;

                            $('#item_ocupante_info').text(
                                `${item.codigo} - ${item.nombre} (Sin stock)`
                            );
                            $('#modalItemSinStock').modal('show');
                            return;
                        }

                        // Caso 2: Error normal
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: xhr.responseJSON?.message ||
                                'Error al crear la transferencia'
                        });
                    }
                });
            });
        });
    </script>
@stop
