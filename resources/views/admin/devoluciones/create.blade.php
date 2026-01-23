@extends('adminlte::page')

@section('title', 'Nueva Devolución')

@section('content_header')
    <h1><i class="fas fa-undo-alt"></i> Registrar Nueva Devolución</h1>
@stop

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Formulario de Devolución</h3>
        </div>
        <form id="formDevolucion">
            @csrf
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Número de Requerimiento (REQI) <span class="text-danger">*</span></label>
                            <select name="solicitud_suministro_id" id="solicitud_suministro_id" class="form-control select2"
                                required>
                                <option value="">-- Seleccione un REQI --</option>
                                @foreach ($solicitudes as $solicitud)
                                    <option value="{{ $solicitud->id }}">
                                        {{ $solicitud->codigo }} - {{ $solicitud->fecha_solicitud->format('d/m/Y') }}
                                        @if ($solicitud->codigo_operacion)
                                            (OP: {{ $solicitud->codigo_operacion }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Fecha de Devolución <span class="text-danger">*</span></label>
                            <input type="date" name="fecha_devolucion" class="form-control" value="{{ $fecha_hoy }}"
                                max="{{ $fecha_hoy }}" required>
                        </div>
                    </div>
                </div>


                <hr>
                <h5 class="mb-3"><i class="fas fa-box"></i> Ítems a Devolver</h5>

                <div id="itemsContainer">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Seleccione un REQI para cargar los ítems disponibles para devolución
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary" id="btnGuardar">
                    <i class="fas fa-save"></i> Registrar Devolución
                </button>
                <a href="{{ route('admin.devoluciones.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
@stop

@section('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .item-row {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 15px;
            background-color: #f8f9fa;
        }

        .item-row.selected {
            border-color: #007bff;
            background-color: #e7f3ff;
        }

        /* 🔥 SCROLL EN SELECT2 */
        .select2-container--bootstrap4 .select2-results__options {
            max-height: 300px !important;
            overflow-y: auto !important;
        }

        .select2-container--bootstrap4 .select2-selection {
            min-height: 38px !important;
        }
    </style>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            // Cargar items cuando se selecciona un REQI
            $('#solicitud_suministro_id').on('change', function() {
                const solicitudId = $(this).val();

                if (!solicitudId) {
                    $('#itemsContainer').html(`
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Seleccione un REQI para cargar los ítems disponibles
                </div>
            `);
                    return;
                }

                $('#itemsContainer').html(
                    '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i></div>');

                $.ajax({
                    url: "{{ route('admin.devoluciones.solicitud.detalles', ':id') }}"
                        .replace(':id', solicitudId),
                    type: 'GET',
                    success: function(response) {
                        if (response.success && response.detalles.length > 0) {
                            let html = '';
                            response.detalles.forEach((detalle, index) => {
                                html += generarItemRow(detalle, index);
                            });
                            $('#itemsContainer').html(html);
                        } else {
                            $('#itemsContainer').html(`
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    No se encontraron ítems en este requerimiento
                </div>
            `);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudieron cargar los ítems'
                        });
                        console.error(xhr.responseText);
                    }
                });

            });

            // Enviar formulario
            $('#formDevolucion').on('submit', function(e) {
                e.preventDefault();

                const itemsSeleccionados = $('.item-checkbox:checked').length;

                if (itemsSeleccionados === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Atención',
                        text: 'Debe seleccionar al menos un ítem para devolver'
                    });
                    return;
                }

                // Validar motivos
                let motivosValidos = true;
                $('.item-checkbox:checked').each(function() {
                    const index = $(this).data('index');
                    const motivo = $(`#motivo_${index}`).val().trim();
                    if (motivo.length < 10) {
                        motivosValidos = false;
                        return false;
                    }
                });

                if (!motivosValidos) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Atención',
                        text: 'El motivo debe tener al menos 10 caracteres para cada ítem'
                    });
                    return;
                }

                $('#btnGuardar').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Guardando...');

                const formData = new FormData(this);

                // Agregar solo items seleccionados
                $('.item-checkbox:checked').each(function() {
                    const index = $(this).data('index');
                    formData.append('items[]', $(this).val());
                    formData.append('cantidades_solicitadas[]', $(`#cantidad_solicitada_${index}`)
                        .val());
                    formData.append('cantidades_devueltas[]', $(`#cantidad_devuelta_${index}`)
                        .val());
                    formData.append('motivos[]', $(`#motivo_${index}`).val());
                    formData.append('bodegas_origen[]', $(`#bodega_origen_${index}`).val());
                });

                $.ajax({
                    url: '{{ route('admin.devoluciones.store') }}',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            // Descargar PDF automáticamente
                            const linkSource = 'data:application/pdf;base64,' + response
                                .pdf_base64;
                            const downloadLink = document.createElement('a');
                            downloadLink.href = linkSource;
                            downloadLink.download = response.filename;
                            downloadLink.click();

                            // Mostrar mensaje de éxito
                            Swal.fire({
                                icon: 'success',
                                title: '¡Éxito!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            });

                            // Redirigir al listado después de 1 segundo
                            setTimeout(() => {
                                window.location.href =
                                    '{{ route('admin.devoluciones.index') }}';
                            }, 1000);
                        }
                    },
                    error: function(xhr) {
                        $('#btnGuardar').prop('disabled', false).html(
                            '<i class="fas fa-save"></i> Registrar Devolución');

                        const response = xhr.responseJSON;
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Ocurrió un error al guardar'
                        });
                    }
                });
            });
        });

        function generarItemRow(detalle, index) {
            return `
        <div class="item-row">
            <div class="row">
                <div class="col-md-1">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input item-checkbox" 
                               id="check_${index}" value="${detalle.item_id}" data-index="${index}"
                               onchange="toggleItemRow(${index})">
                        <label class="custom-control-label" for="check_${index}"></label>
                    </div>
                </div>
                <div class="col-md-11">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>${detalle.item_nombre}</strong><br>
                            <small class="text-muted">
                                Código: ${detalle.item_codigo} | 
                                Marca: ${detalle.marca} |
                                Unidad: ${detalle.unidad}
                            </small><br>
                            <span class="badge badge-info">Bodega: ${detalle.bodega_nombre}</span>
                            <input type="hidden" id="bodega_origen_${index}" value="${detalle.bodega_id}">
                        </div>
                        <div class="col-md-3">
                            <label>Cantidad Solicitada</label>
                            <input type="number" class="form-control form-control-sm" 
                                   id="cantidad_solicitada_${index}" 
                                   value="${detalle.cantidad_solicitada}" readonly>
                        </div>
                        <div class="col-md-3">
                            <label>Cantidad a Devolver <span class="text-danger">*<span></label>
                            <input type="number" class="form-control form-control-sm" 
                                   id="cantidad_devuelta_${index}" 
                                   min="1" max="${detalle.cantidad_solicitada}" 
                                   value="${detalle.cantidad_solicitada}" disabled required>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-md-12">
                            <label>Motivo de la Devolución <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm" id="motivo_${index}" 
                                      rows="2" disabled required
                                      placeholder="Describa el motivo de la devolución (mínimo 10 caracteres)..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
        }

        function toggleItemRow(index) {
            const checked = $(`#check_${index}`).is(':checked');
            $(`#cantidad_devuelta_${index}`).prop('disabled', !checked);
            $(`#motivo_${index}`).prop('disabled', !checked);

            if (checked) {
                $(`#check_${index}`).closest('.item-row').addClass('selected');
            } else {
                $(`#check_${index}`).closest('.item-row').removeClass('selected');
            }
        }
    </script>
@stop
