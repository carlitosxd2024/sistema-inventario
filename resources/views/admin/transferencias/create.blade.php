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
                {{-- Layout de 2 columnas: Origen | Destino --}}
                <div class="row">
                    {{-- COLUMNA IZQUIERDA: ORIGEN --}}
                    <div class="col-md-5">
                        <div class="card card-outline card-info h-100">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-map-marker-alt"></i> Origen</h3>
                            </div>
                            <div class="card-body">
                                {{-- Bodega Origen --}}
                                <div class="form-group">
                                    <label for="bodega_origen_id">Bodega <span class="text-danger">*</span></label>
                                    <select id="bodega_origen_id" name="bodega_origen_id" class="form-control" required>
                                        <option value="">Seleccione una bodega...</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Item a Transferir --}}
                                <div class="form-group">
                                    <label for="item_id">Item a Transferir <span class="text-danger">*</span></label>
                                    <select id="item_id" name="item_id" class="form-control select2" required disabled>
                                        <option value="">Seleccione bodega primero...</option>
                                    </select>
                                </div>

                                <div id="info_origen_cargando" class="text-center py-3" style="display: none;">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando ubicación...
                                </div>

                                <div id="info_origen_error" class="alert alert-danger" style="display: none;">
                                    <i class="fas fa-times-circle"></i> Sin ubicación asignada
                                </div>

                                <div id="campos_origen" style="display: none;">
                                    <div class="form-group">
                                        <label>Ubicación <span class="text-danger">*</span></label>
                                        <input type="text" id="ubicacion_origen_nombre" class="form-control" readonly>
                                        <input type="hidden" id="ubicacion_origen_id" name="ubicacion_origen_id">
                                    </div>

                                    <div class="form-group">
                                        <label>Subdivisión de Percha</label>
                                        <input type="text" id="subdivision_percha_origen_nombre" class="form-control"
                                            readonly>
                                        <input type="hidden" id="subdivision_percha_origen_id"
                                            name="subdivision_percha_origen_id">
                                    </div>

                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Fila</label>
                                                <input type="text" id="fila_origen_nombre" class="form-control" readonly>
                                                <input type="hidden" id="fila_origen_id" name="fila_origen_id">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>Cajón</label>
                                                <input type="text" id="cajon_origen_nombre" class="form-control"
                                                    readonly>
                                                <input type="hidden" id="cajon_origen_id" name="cajon_origen_id">
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label>Subdivisión de Cajón</label>
                                            <input type="text" id="subdivision_origen_nombre" class="form-control"
                                                readonly>
                                            <input type="hidden" id="subdivision_origen" name="subdivision_origen">
                                        </div>
                                    </div>

                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-box"></i>
                                        <strong>Stock:</strong> <span id="stock_disponible"
                                            class="font-weight-bold">0</span> unidades
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA CENTRAL: CANTIDAD --}}
                    <div class="col-md-2 d-flex align-items-center justify-content-center">
                        <div class="text-center w-100">
                            <i class="fas fa-arrow-right fa-3x text-primary mb-3"></i>
                            <div class="form-group">
                                <label for="cantidad">Cantidad <span class="text-danger">*</span></label>
                                <input type="number" id="cantidad" name="cantidad" class="form-control text-center"
                                    min="1" required disabled>
                            </div>
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA: DESTINO --}}
                    <div class="col-md-5">
                        <div class="card card-outline card-success h-100">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-map-marked-alt"></i> Destino</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="bodega_destino_id">Bodega <span class="text-danger">*</span></label>
                                    <select id="bodega_destino_id" name="bodega_destino_id" class="form-control"
                                        required>
                                        <option value="">Seleccione bodega...</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="ubicacion_destino_id">Ubicación <span class="text-danger">*</span></label>
                                    <select id="ubicacion_destino_id" name="ubicacion_destino_id" class="form-control"
                                        required>
                                        <option value="">Seleccione bodega primero...</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="subdivision_percha_destino_id">Subdivisión de Percha</label>
                                    <select id="subdivision_percha_destino_id" name="subdivision_percha_destino_id"
                                        class="form-control">
                                        <option value="">Ninguna</option>
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="fila_destino_id">Fila</label>
                                            <select id="fila_destino_id" name="fila_destino_id" class="form-control">
                                                <option value="">Ninguna</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="cajon_destino_id">Cajón</label>
                                            <select id="cajon_destino_id" name="cajon_destino_id" class="form-control">
                                                <option value="">Ninguno</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="subdivision_destino">Subdivisión de Cajón</label>
                                    <select id="subdivision_destino" name="subdivision_destino" class="form-control">
                                        <option value="">Ninguna</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer con botones --}}
            <div class="card-footer text-center">
                <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit" disabled>
                    <i class="fas fa-exchange-alt"></i> Ejecutar Transferencia
                </button>
                <a href="{{ route('admin.transferencias.index') }}" class="btn btn-secondary btn-lg">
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
                    <p><strong>¿Desea eliminar el item sin stock?</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" id="btnEliminarItemAnterior">
                        <i class="fas fa-trash"></i> Eliminar y continuar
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
    <style>
        .h-100 {
            height: 100% !important;
        }

        #cantidad {
            border: 2px solid #007bff !important;
            font-weight: bold;
            font-size: 1.1rem;
        }

        #cantidad:focus {
            border-color: #0056b3 !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }

        .select2-results__option {
            display: flex;
            justify-content: space-between;
        }

        .item-stock {
            color: #28a745;
            font-weight: bold;
            margin-left: 10px;
        }
    </style>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        const URL_UBICACION_ACTUAL_ITEM =
            "{{ route('admin.transferencias.api.ubicacion_actual_item', ['itemId' => '___ID___']) }}";
    </script>
    <script>
        const URL_UBICACIONES_ITEM_BODEGA =
            "{{ url('admin/transferencias/api/ubicaciones-item-bodega') }}/___ITEM___/___BODEGA___";
    </script>

    <script>
        $(document).ready(function() {

            let inventarioReemplazadoId = null;

            $('.select2').select2({
                theme: 'classic',
                width: '100%',
                templateResult: formatItemWithStock,
                templateSelection: formatItemSelection
            });

            // Formatear opciones del select de items para mostrar stock
            function formatItemWithStock(item) {
                if (!item.id) {
                    return item.text;
                }

                const stock = $(item.element).data('stock');
                const unidad_medida = $(item.element).data('unidad_medida');
                if (stock !== undefined) {
                    return $(`
                        <div style="display: flex; justify-content: space-between; width: 100%;">
                            <span>${item.text}</span>
                        <span style="font-weight: bold;">${stock} (${unidad_medida})</span>
                        </div>
                    `);
                }

                return item.text;
            }

            function formatItemSelection(item) {
                return item.text;
            }

            // ===============================
            // BODEGA ORIGEN → CARGAR ITEMS
            // ===============================
            $('#bodega_origen_id').on('change', function() {
                const bodegaId = $(this).val();

                // Limpiar todo
                limpiarCamposOrigen();
                limpiarCamposDestino();
                $('#cantidad').val('').prop('disabled', true);
                $('#btnSubmit').prop('disabled', true);

                if (!bodegaId) {
                    $('#item_id').prop('disabled', true).html(
                        '<option value="">Seleccione bodega primero...</option>');
                    return;
                }

                // Cargar items de la bodega seleccionada
                $('#item_id').html('<option value="">Cargando items...</option>');

                $.get(`{{ url('admin/transferencias/api/items-bodega') }}/${bodegaId}`, function(data) {
                    let html = '<option value="">Seleccione un item...</option>';
                    data.forEach(item => {
                        html +=
                            `<option value="${item.id}" data-stock="${item.stock}" data-unidad_medida="${item.unidad_medida}">${item.codigo} - ${item.nombre}</option>`; //  Agregado data-unidad_medida y quitado el texto repetido
                    });
                    $('#item_id').html(html).prop('disabled', false);

                    // Reinicializar select2 para aplicar formato
                    $('#item_id').select2('destroy').select2({
                        theme: 'classic',
                        width: '100%',
                        templateResult: formatItemWithStock,
                        templateSelection: formatItemSelection
                    });
                }).fail(function() {
                    $('#item_id').html('<option value="">Error al cargar items</option>');
                });
            });

            // ===============================
            // ITEM → CARGAR UBICACIÓN ORIGEN
            // ===============================
            $('#item_id').on('change', function() {
                const itemId = $(this).val();
                const bodegaOrigenId = $('#bodega_origen_id').val();

                limpiarCamposOrigen();
                limpiarCamposDestino();
                $('#cantidad').val('').prop('disabled', true);
                $('#btnSubmit').prop('disabled', true);

                if (!itemId) {
                    return;
                }

                if (!bodegaOrigenId) {
                    Swal.fire('Error', 'Debe seleccionar primero la bodega de origen', 'error');
                    return;
                }

                $('#info_origen_error').hide();
                $('#info_origen_cargando').show();

                const url = URL_UBICACION_ACTUAL_ITEM.replace('___ID___', itemId);

                $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        bodega_id: bodegaOrigenId
                    },
                    success: function(response) {
                        const data = response.data ?? response;

                        if (!data || !data.bodega_origen_id) {
                            $('#info_origen_cargando').hide();
                            $('#info_origen_error').show();
                            return;
                        }

                        $('#ubicacion_origen_id').val(data.ubicacion_origen_id);
                        $('#ubicacion_origen_nombre').val(
                            `${data.ubicacion_tipo} - ${data.ubicacion_nombre}`);

                        $('#subdivision_percha_origen_id').val(data
                            .subdivision_percha_origen_id ?? '');
                        $('#subdivision_percha_origen_nombre').val(data
                            .subdivision_percha_nombre ?? 'Ninguna');

                        $('#fila_origen_id').val(data.fila_origen_id ?? '');
                        $('#fila_origen_nombre').val(data.fila_origen_id ?
                            `Fila ${data.fila_origen_id}` : 'Ninguna');

                        $('#cajon_origen_id').val(data.cajon_origen_id ?? '');
                        $('#cajon_origen_nombre').val(data.cajon_nombre ?? 'Ninguno');

                        $('#subdivision_origen').val(data.subdivision_origen ?? '');
                        $('#subdivision_origen_nombre').val(data.subdivision_origen ?
                            `Subdivisión ${data.subdivision_origen}` : 'Ninguna');

                        $('#stock_disponible').text(data.stock);

                        // ✅ CAMBIO: Quitar el atributo max para permitir cualquier cantidad
                        $('#cantidad').prop('disabled', false);

                        $('#info_origen_cargando').hide();
                        $('#campos_origen').show();
                        $('#btnSubmit').prop('disabled', false);
                    },
                    error: function(xhr) {
                        console.error(xhr);
                        $('#info_origen_cargando').hide();
                        $('#info_origen_error').show();

                        const errorMsg = xhr.responseJSON?.message ||
                            'Error al cargar la ubicación';
                        Swal.fire('Error', errorMsg, 'error');
                    }
                });
            });

            // ===============================
            // DESTINO
            // ===============================
            // ===============================
            // VALIDACIÓN: BODEGA DESTINO ≠ BODEGA ORIGEN + BLOQUEO DE UBICACIONES
            // ===============================
            // ===============================
            // VALIDACIÓN: BODEGA DESTINO ≠ BODEGA ORIGEN + BLOQUEO DE UBICACIONES
            // ===============================
            $('#bodega_destino_id').on('change', function() {
                const bodegaDestinoId = $(this).val();
                const bodegaOrigenId = $('#bodega_origen_id').val();
                const itemId = $('#item_id').val();

                //  VALIDACIÓN: No permitir misma bodega
                if (bodegaDestinoId && bodegaOrigenId && bodegaDestinoId === bodegaOrigenId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Seleccione otra bodega',
                        text: 'La bodega de destino no puede ser la misma que la de origen'
                    });
                    $(this).val(''); // Limpiar selección
                    limpiarCamposDestino();
                    return;
                }

                if (!bodegaDestinoId || !itemId) return;

                const url =
                    `{{ url('admin/transferencias/api/item-destino-completo') }}/${itemId}/${bodegaDestinoId}`;

                $.get(url, function(data) {
                    //  SI EL ITEM YA EXISTE EN BODEGA DESTINO
                    if (data.existe) {
                        //  Cargar ubicación actual del item en destino (BLOQUEADA con pointer-events)
                        $('#ubicacion_destino_id').html(`
                <option value="${data.ubicacion.id}">
                    ${data.ubicacion.label} (Stock actual: ${data.stock})
                </option>
            `).val(data.ubicacion.id).css('pointer-events', 'none').css('background-color', '#e9ecef');

                        // Cargar subdivisión percha (BLOQUEADA)
                        if (data.subdivision_percha.id) {
                            $('#subdivision_percha_destino_id').html(`
                    <option value="${data.subdivision_percha.id}">
                        ${data.subdivision_percha.nombre}
                    </option>
                `).val(data.subdivision_percha.id).css('pointer-events', 'none').css('background-color', '#e9ecef');
                        } else {
                            $('#subdivision_percha_destino_id').html(
                                    '<option value="">Ninguna</option>')
                                .css('pointer-events', 'none').css('background-color', '#e9ecef');
                        }

                        // Cargar fila (BLOQUEADA)
                        if (data.fila) {
                            $('#fila_destino_id').html(`
                    <option value="${data.fila}">
                        Fila ${data.fila}
                    </option>
                `).val(data.fila).css('pointer-events', 'none').css('background-color', '#e9ecef');
                        } else {
                            $('#fila_destino_id').html('<option value="">Ninguna</option>')
                                .css('pointer-events', 'none').css('background-color', '#e9ecef');
                        }

                        // Cargar cajón (BLOQUEADO)
                        if (data.cajon.id) {
                            $('#cajon_destino_id').html(`
                    <option value="${data.cajon.id}">
                        ${data.cajon.nombre}
                    </option>
                `).val(data.cajon.id).css('pointer-events', 'none').css('background-color', '#e9ecef');
                        } else {
                            $('#cajon_destino_id').html('<option value="">Ninguno</option>')
                                .css('pointer-events', 'none').css('background-color', '#e9ecef');
                        }

                        // Cargar subdivisión cajón (BLOQUEADA)
                        if (data.subdivision_cajon) {
                            $('#subdivision_destino').html(`
                    <option value="${data.subdivision_cajon}">
                        ${data.subdivision_cajon}
                    </option>
                `).val(data.subdivision_cajon).css('pointer-events', 'none').css('background-color', '#e9ecef');
                        } else {
                            $('#subdivision_destino').html('<option value="">Ninguna</option>')
                                .css('pointer-events', 'none').css('background-color', '#e9ecef');
                        }

                        Swal.fire({
                            icon: 'info',
                            title: 'Item ya existe en destino',
                            html: `
                    <p>Se agregará a la ubicación actual del item:</p>
                    <div class="alert alert-info mt-2">
                        📍 ${data.ubicacion.label}<br>
                        📦 Stock actual: ${data.stock}
                    </div>
                    <p class="text-muted">No se puede cambiar la ubicación destino.</p>
                `,
                            showCancelButton: true,
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Continuar',
                            cancelButtonText: 'Volver'
                        });

                    } else {
                        // 🟢 Flujo normal si NO existe - habilitar campos
                        $('#ubicacion_destino_id').css('pointer-events', 'auto').css(
                            'background-color', '');
                        $('#subdivision_percha_destino_id').css('pointer-events', 'auto').css(
                            'background-color', '');
                        $('#fila_destino_id').css('pointer-events', 'auto').css('background-color',
                            '');
                        $('#cajon_destino_id').css('pointer-events', 'auto').css('background-color',
                            '');
                        $('#subdivision_destino').css('pointer-events', 'auto').css(
                            'background-color', '');

                        cargarUbicacionesDestino(bodegaDestinoId);
                    }
                });
            });

            // Función auxiliar para cargar ubicaciones cuando el item NO existe en destino
            function cargarUbicacionesDestino(bodegaId) {
                $.get(`{{ url('admin/transferencias/api/ubicaciones') }}/${bodegaId}`, function(data) {
                    let html = '<option value="">Seleccione una ubicación...</option>';
                    data.forEach(u => {
                        html += `<option value="${u.id}">${u.label}</option>`;
                    });
                    $('#ubicacion_destino_id').html(html);
                });
            }
            $('#ubicacion_destino_id').on('change', function() {
                const ubicacionId = $(this).val();
                limpiarSubdivisionesDestino();

                if (!ubicacionId) return;

                $.get(`{{ url('admin/transferencias/api/subdivisiones') }}/${ubicacionId}`, function(
                    data) {
                    let html = '<option value="">Ninguna</option>';
                    data.forEach(s => {
                        html += `<option value="${s.id}">${s.nombre}</option>`;
                    });
                    $('#subdivision_percha_destino_id').html(html);
                });
            });

            $('#subdivision_percha_destino_id').on('change', function() {
                const subdivisionId = $(this).val();

                $('#fila_destino_id').html('<option value="">Ninguna</option>');
                $('#cajon_destino_id').html('<option value="">Ninguno</option>');

                if (!subdivisionId) return;

                $.get(`{{ url('admin/transferencias/api/filas') }}/${subdivisionId}`, function(data) {
                    let html = '<option value="">Ninguna</option>';
                    data.forEach(f => {
                        html += `<option value="${f.id}">Fila ${f.id}</option>`;
                    });
                    $('#fila_destino_id').html(html);
                });
            });

            $('#fila_destino_id').on('change', function() {
                const filaId = $(this).val();
                const subdivisionId = $('#subdivision_percha_destino_id').val();

                $('#cajon_destino_id').html('<option value="">Ninguno</option>');

                if (!filaId || !subdivisionId) return;

                $.get(`{{ url('admin/transferencias/api/cajones') }}/${subdivisionId}/${filaId}`, function(
                    data) {
                    let html = '<option value="">Ninguno</option>';
                    data.forEach(c => {
                        html += `<option value="${c.id}">${c.nombre_cajon}</option>`;
                    });
                    $('#cajon_destino_id').html(html);
                });
            });

            $('#cajon_destino_id').on('change', function() {
                const cajonId = $(this).val();

                $('#subdivision_destino').html('<option value="">Ninguna</option>');

                if (!cajonId) return;

                $.get(
                    `{{ url('admin/transferencias/api/subdivisiones-cajon') }}/${cajonId}`,
                    function(data) {
                        let html = '<option value="">Ninguna</option>';
                        data.forEach(s => {
                            html += `<option value="${s.nombre}">${s.nombre}</option>`;
                        });
                        $('#subdivision_destino').html(html);
                    }
                );
            });

            // ===============================
            // FORMULARIO
            // ===============================
            $('#formTransferencia').on('submit', function(e) {
                e.preventDefault();

                // Datos seleccionados
                const itemText = $('#item_id option:selected').text();
                const cantidad = $('#cantidad').val();
                const unidad = $('#item_id option:selected').data('unidad_medida') ?? 'unidades';

                const bodegaOrigen = $('#bodega_origen_id option:selected').text();
                const bodegaDestino = $('#bodega_destino_id option:selected').text();

                const htmlResumen = `
        <div style="text-align:left">
            <p><strong>Item:</strong> ${itemText}</p>
            <p><strong>Cantidad:</strong> ${cantidad} ${unidad}</p>
            <p><strong>Desde:</strong> ${bodegaOrigen}</p>
            <p><strong>Hacia:</strong> ${bodegaDestino}</p>
        </div>
    `;

                Swal.fire({
                    title: '¿Confirmar transferencia?',
                    html: htmlResumen,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sí, ejecutar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        ejecutarTransferencia();
                    }
                });
            });

            function ejecutarTransferencia() {
                const formData = $('#formTransferencia').serialize();

                $.post("{{ route('admin.transferencias.store') }}", formData)
                    .done(function(resp) {
                        // Si el backend retorna un PDF en base64, lo descargamos
                        if (resp.pdf_base64 && resp.filename) {
                            // Convertir base64 a blob
                            const byteCharacters = atob(resp.pdf_base64);
                            const byteNumbers = new Array(byteCharacters.length);
                            for (let i = 0; i < byteCharacters.length; i++) {
                                byteNumbers[i] = byteCharacters.charCodeAt(i);
                            }
                            const byteArray = new Uint8Array(byteNumbers);
                            const blob = new Blob([byteArray], {
                                type: 'application/pdf'
                            });

                            // Crear enlace de descarga
                            const link = document.createElement('a');
                            link.href = window.URL.createObjectURL(blob);
                            link.download = resp.filename;
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);

                            // Mostrar mensaje de éxito
                            Swal.fire({
                                icon: 'success',
                                title: '¡Éxito!',
                                text: resp.message,
                                showConfirmButton: false,
                                timer: 2000
                            }).then(() => {
                                window.location.href = "{{ route('admin.transferencias.index') }}";
                            });
                        } else {
                            // Si no hay PDF, solo mostramos el mensaje
                            Swal.fire('Éxito', resp.message, 'success')
                                .then(() => window.location.href =
                                    "{{ route('admin.transferencias.index') }}");
                        }
                    })
                    .fail(function(xhr) {
                        if (xhr.status === 409) {
                            inventarioReemplazadoId = xhr.responseJSON.inventario_reemplazado_id;
                            $('#item_ocupante_info').text(
                                `${xhr.responseJSON.item.codigo} - ${xhr.responseJSON.item.nombre}`);
                            $('#modalItemSinStock').modal('show');
                            return;
                        }

                        const errorMsg = xhr.responseJSON?.message || 'No se pudo crear la transferencia';
                        Swal.fire('Error', errorMsg, 'error');
                    });
            }


            $('#btnEliminarItemAnterior').on('click', function() {
                if (!inventarioReemplazadoId) return;

                const formData = $('#formTransferencia').serialize() +
                    `&accion_item_anterior=eliminar&inventario_reemplazado_id=${inventarioReemplazadoId}`;

                $.post("{{ route('admin.transferencias.store') }}", formData)
                    .done(function(resp) {
                        $('#modalItemSinStock').modal('hide');

                        // Descargar PDF si existe
                        if (resp.pdf_base64 && resp.filename) {
                            const byteCharacters = atob(resp.pdf_base64);
                            const byteNumbers = new Array(byteCharacters.length);
                            for (let i = 0; i < byteCharacters.length; i++) {
                                byteNumbers[i] = byteCharacters.charCodeAt(i);
                            }
                            const byteArray = new Uint8Array(byteNumbers);
                            const blob = new Blob([byteArray], {
                                type: 'application/pdf'
                            });

                            const link = document.createElement('a');
                            link.href = window.URL.createObjectURL(blob);
                            link.download = resp.filename;
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);
                        }

                        Swal.fire({
                            icon: 'success',
                            title: '¡Éxito!',
                            text: resp.message,
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => {
                            window.location.href = "{{ route('admin.transferencias.index') }}";
                        });
                    })
                    .fail(function(xhr) {
                        $('#modalItemSinStock').modal('hide');
                        const errorMsg = xhr.responseJSON?.message ||
                            'Error al procesar la transferencia';
                        Swal.fire('Error', errorMsg, 'error');
                    });
            });

            // ===============================
            // MODAL: ELIMINAR ITEM SIN STOCK
            // ===============================
            $('#btnEliminarItemAnterior').on('click', function() {
                if (!inventarioReemplazadoId) return;

                const formData = $('#formTransferencia').serialize() +
                    `&accion_item_anterior=eliminar&inventario_reemplazado_id=${inventarioReemplazadoId}`;

                $.post("{{ route('admin.transferencias.store') }}", formData)
                    .done(function(resp) {
                        $('#modalItemSinStock').modal('hide');
                        Swal.fire('Éxito', resp.message, 'success')
                            .then(() => window.location.href =
                                "{{ route('admin.transferencias.index') }}");
                    })
                    .fail(function(xhr) {
                        $('#modalItemSinStock').modal('hide');
                        const errorMsg = xhr.responseJSON?.message ||
                            'Error al procesar la transferencia';
                        Swal.fire('Error', errorMsg, 'error');
                    });
            });

            // ===============================
            // FUNCIONES AUXILIARES
            // ===============================
            function limpiarCamposOrigen() {
                $('#campos_origen').hide();
                $('#stock_disponible').text('0');
            }

            function limpiarCamposDestino() {
                $('#bodega_destino_id').val('');
                $('#ubicacion_destino_id').html('<option value="">Seleccione bodega</option>');
                limpiarSubdivisionesDestino();
            }

            function limpiarSubdivisionesDestino() {
                $('#subdivision_percha_destino_id').html('<option value="">Ninguna</option>');
                $('#fila_destino_id').html('<option value="">Ninguna</option>');
                $('#cajon_destino_id').html('<option value="">Ninguno</option>');
                $('#subdivision_destino').html('<option value="">Ninguna</option>');
            }
        });
    </script>
@stop
