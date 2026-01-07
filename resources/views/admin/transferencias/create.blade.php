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

                {{-- ORIGEN --}}
                <div class="card card-outline card-info">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-map-marker-alt"></i> Ubicación de Origen</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="bodega_origen_id">Bodega Origen <span class="text-danger">*</span></label>
                                    <select id="bodega_origen_id" name="bodega_origen_id" class="form-control" required>
                                        <option value="">Seleccione bodega...</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="ubicacion_origen_id">Ubicación Origen <span
                                            class="text-danger">*</span></label>
                                    <select id="ubicacion_origen_id" name="ubicacion_origen_id" class="form-control"
                                        required>
                                        <option value="">Seleccione primero una bodega...</option>
                                    </select>
                                    <small id="stock_origen" class="form-text text-muted"></small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="subdivision_percha_origen_id">Subdivisión de Percha</label>
                                    <select id="subdivision_percha_origen_id" name="subdivision_percha_origen_id"
                                        class="form-control">
                                        <option value="">Ninguna</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="fila_origen_id">Fila</label>
                                    <select id="fila_origen_id" name="fila_origen_id" class="form-control">
                                        <option value="">Ninguna</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="cajon_origen_id">Cajón</label>
                                    <select id="cajon_origen_id" name="cajon_origen_id" class="form-control">
                                        <option value="">Ninguno</option>
                                    </select>
                                </div>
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
                                required>
                            <small class="form-text text-muted">Stock disponible: <span id="stock_disponible"
                                    class="font-weight-bold">0</span></small>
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
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Crear Transferencia
                </button>
                <a href="{{ route('admin.transferencias.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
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

            // Inicializar Select2
            $('.select2').select2({
                theme: 'classic',
                width: '100%'
            });

            // ==============================================
            // ORIGEN: Cargar ubicaciones cuando cambia el item o bodega
            // ==============================================
            // ==============================================
            // ORIGEN: Cargar ubicaciones cuando cambia el item o bodega
            // ==============================================
            function cargarUbicacionesOrigen() {
                const itemId = $('#item_id').val();
                const bodegaId = $('#bodega_origen_id').val();

                console.log('🔍 Cargando ubicaciones origen:', {
                    itemId,
                    bodegaId
                });

                // Limpiar selects dependientes
                $('#ubicacion_origen_id').empty().append('<option value="">Seleccione ubicación...</option>');
                $('#subdivision_percha_origen_id').empty().append('<option value="">Ninguna</option>');
                $('#fila_origen_id').empty().append('<option value="">Ninguna</option>');
                $('#cajon_origen_id').empty().append('<option value="">Ninguno</option>');
                $('#stock_disponible').text('0');

                if (!itemId || !bodegaId) {
                    if (!bodegaId) {
                        $('#ubicacion_origen_id').empty().append(
                            '<option value="">Seleccione primero una bodega...</option>');
                    }
                    if (!itemId) {
                        $('#ubicacion_origen_id').empty().append(
                            '<option value="">Seleccione primero un item...</option>');
                    }
                    return;
                }

                // Mostrar loading
                $('#ubicacion_origen_id').empty().append('<option value="">Cargando ubicaciones...</option>');

                // Generar URL dinámica usando route() de Laravel
                const urlTemplate =
                    '{{ route('admin.transferencias.ubicaciones_con_stock', ['itemId' => ':itemId', 'bodegaId' => ':bodegaId']) }}';
                const finalUrl = urlTemplate.replace(':itemId', itemId).replace(':bodegaId', bodegaId);

                $.ajax({
                    url: finalUrl,
                    method: 'GET',
                    success: function(data) {
                        console.log('✅ Ubicaciones cargadas:', data);
                        const select = $('#ubicacion_origen_id');
                        select.empty().append('<option value="">Seleccione ubicación...</option>');

                        if (data.length === 0) {
                            select.append(
                                '<option value="" disabled>No hay stock en esta bodega</option>');
                            $('#stock_origen').html(
                                    '<i class="fas fa-exclamation-triangle"></i> Sin stock disponible')
                                .removeClass('text-success').addClass('text-danger');
                        } else {
                            data.forEach(ub => {
                                // Mostrar solo tipo - nombre en el select
                                const tipo = ub.tipo ?? 'Sin tipo';
                                const nombre = ub.nombre ?? 'Sin nombre';
                                const etiqueta = `${tipo} - ${nombre}`;
                                select.append(
                                    `<option value="${ub.id}" data-stock="${ub.stock}">${etiqueta}</option>`
                                );

                            });
                            $('#stock_origen').html(
                                    '<i class="fas fa-check-circle"></i> Ubicaciones con stock disponible'
                                )
                                .removeClass('text-danger').addClass('text-success');
                        }
                    },
                    error: function(xhr) {
                        console.error('❌ Error al cargar ubicaciones:', xhr);
                        const select = $('#ubicacion_origen_id');
                        select.empty().append('<option value="">Error al cargar ubicaciones</option>');
                        $('#stock_origen').html(
                                '<i class="fas fa-times-circle"></i> Error al cargar ubicaciones')
                            .removeClass('text-success').addClass('text-danger');
                    }
                });
            }


            // Ejecutar al cambiar item o bodega origen
            $('#item_id, #bodega_origen_id').change(function() {
                cargarUbicacionesOrigen();
            });

            // Actualizar stock disponible al cambiar ubicación origen
            $('#ubicacion_origen_id').change(function() {
                const selectedOption = $(this).find('option:selected');
                const stock = selectedOption.data('stock') || 0;
                $('#stock_disponible').text(stock);
                $('#cantidad').attr('max', stock);
                console.log('📊 Stock disponible:', stock);
            });

            // ==============================================
            // ORIGEN: Subdivisiones, filas y cajones
            // ==============================================
            $('#ubicacion_origen_id').change(function() {
                const ubicacionId = $(this).val();
                if (ubicacionId) {
                    cargarSubdivisionesPorFila(ubicacionId, 'subdivision_percha_origen_id');
                }
            });

            $('#subdivision_percha_origen_id').change(function() {
                const subdivisionId = $(this).val();
                if (subdivisionId) {
                    cargarFilasPorSubPercha(subdivisionId, 'fila_origen_id');
                }
            });

            $('#fila_origen_id').change(function() {
                const filaNumero = $(this).val();
                const ubicacionId = $('#ubicacion_origen_id').val();
                if (filaNumero && ubicacionId) {
                    cargarCajones(ubicacionId, filaNumero, 'cajon_origen_id');
                }
            });

            // ==============================================
            // DESTINO: Cargar ubicaciones
            // ==============================================
            $('#bodega_destino_id').change(function() {
                const bodegaId = $(this).val();

                console.log('🔍 Cargando ubicaciones destino:', {
                    bodegaId
                });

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
            function cargarSubdivisionesPorFila(ubicacionId, selectId) {
                console.log('🔍 Cargando subdivisiones:', {
                    ubicacionId,
                    selectId
                });
                $.ajax({
                    url: `/admin/inventarios/api/subdivisiones_por_fila/${ubicacionId}`,
                    method: 'GET',
                    success: function(data) {
                        console.log('✅ Subdivisiones cargadas:', data);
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
                console.log('🔍 Cargando filas:', {
                    subdivisionId,
                    selectId
                });
                $.ajax({
                    url: `/admin/inventarios/api/filas_por_sub_percha/${subdivisionId}`,
                    method: 'GET',
                    success: function(data) {
                        console.log('✅ Filas cargadas:', data);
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
                console.log('🔍 Cargando cajones:', {
                    ubicacionId,
                    filaNumero,
                    selectId
                });
                $.ajax({
                    url: `/admin/inventarios/api/cajones/${ubicacionId}/${filaNumero}`,
                    method: 'GET',
                    success: function(data) {
                        console.log('✅ Cajones cargados:', data);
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
            // ENVIAR FORMULARIO
            // ==============================================
            $('#formTransferencia').submit(function(e) {
                e.preventDefault();

                // Validar bodegas diferentes
                if ($('#bodega_origen_id').val() === $('#bodega_destino_id').val()) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'La bodega de destino debe ser diferente a la de origen'
                    });
                    return;
                }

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
