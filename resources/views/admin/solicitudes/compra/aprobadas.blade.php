@extends('adminlte::page')

@section('plugins.Select2', true)

@section('content_header')
    <h1><b>Listado de Compras Aprobadas</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Compras aprobadas</h3>
                </div>
                <div class="card-body table-responsive">
                    <table id="example1" class="table table-striped table-bordered table-hover table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>Nro</th>
                                <th>Código</th>
                                <th>Compañía</th>
                                <th>Solicitante</th>
                                <th>Departamento</th>
                                <th>Fecha Aprobación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($solicitudes_compra as $solicitud)
                                <tr
                                    style="{{ $solicitud->estado_impresion == 1 ? 'background-color: #d4edda !important;' : '' }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td><b>{{ $solicitud->codigo }}</b></td>
                                    <td>
                                        @if ($solicitud->compania)
                                            <span>
                                                {{ $solicitud->compania->nombre }}
                                            </span>
                                        @else
                                            <span class="badge badge-secondary">Sin asignar</span>
                                        @endif
                                    </td>
                                    <td>{{ $solicitud->usuario->name }}</td>
                                    <td>{{ $solicitud->usuario->departamento->nombre ?? 'N/A' }}</td>
                                    <td>{{ $solicitud->updated_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <div class="btn-group">

                                            @if ($solicitud->estado !== 'Recibido')
                                                <button type="button" class="btn btn-info btn-sm mr-1"
                                                    onclick="verDetalleSolicitud('{{ $solicitud->codigo }}', '{{ $solicitud->compania_id }}', '{{ $solicitud->usuario->name }}', '{{ $solicitud->usuario->departamento->nombre ?? 'N/A' }}', '{{ $solicitud->updated_at->format('d/m/Y H:i') }}', '{{ $solicitud->id }}', {{ $solicitud->detalles->load('item.marca') }}, {{ $solicitud->cotizaciones }})"
                                                    title="Editar Cotización">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-secondary btn-sm mr-1" disabled
                                                    title="Solicitud ya recibida en bodega">
                                                    <i class="fas fa-lock"></i>
                                                </button>
                                            @endif

                                            @if ($solicitud->cotizaciones->isNotEmpty())
                                                <a href="{{ route('admin.solicitudes.verPdf', $solicitud->id) }}"
                                                    class="btn btn-danger btn-sm" target="_blank"
                                                    onclick="setTimeout(function(){ location.reload(); }, 2000);"
                                                    title="Ver PDF Directo">
                                                    <i class="fas fa-file-pdf"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetalleSolicitud" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-shopping-cart"></i> Detalle de Orden de
                        Compra</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-hashtag text-primary"></i> Código:</strong> <span id="m_codigo"
                                    class="text-muted"></span></p>
                            <p><strong><i class="fas fa-user text-primary"></i> Solicitante:</strong> <span
                                    id="m_solicitante" class="text-muted"></span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="fas fa-building text-primary"></i> Departamento:</strong> <span
                                    id="m_departamento" class="text-muted"></span></p>
                            <p><strong><i class="fas fa-calendar-check text-primary"></i> Aprobado el:</strong> <span
                                    id="m_fecha" class="text-muted"></span></p>
                        </div>
                    </div>

                    <hr>

                    <div class="card card-outline card-secondary shadow-sm">
                        <div class="card-body bg-light">
                            <label for="compania_id"><i class="fas fa-file-signature"></i> Seleccione la Compañía para el
                                Reporte:</label>
                            <div class="input-group">
                                <select id="compania_id" class="form-control select2-compania">
                                    <option value="">-- Seleccionar Compañía Activa --</option>
                                    @foreach ($companias as $compania)
                                        <option value="{{ $compania->id }}">{{ $compania->nombre }}
                                            ({{ $compania->ruc }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-danger" id="btnDescargarPdf">
                                        <i class="fas fa-download"></i> Descargar Solicitud
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted">El PDF se generará con el logo y datos de la compañía
                                seleccionada.</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <h5 class="text-primary"><i class="fas fa-list"></i> Detalle de Ítems</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped" id="tabla_detalles_modal">
                                    <thead class="bg-dark text-white">
                                        <tr>
                                            <th style="width: 30%; text-align: center;">Producto</th>
                                            <th style="width: 10%; text-align: center;">Cant. Sol.</th>
                                            <th style="width: 30%; text-align: center;">Proveedor</th>
                                            <th style="width: 10%; text-align: center;">Cant. Compra</th>
                                            <th style="width: 10%; text-align: center;">P. Unitario</th>
                                            <th style="width: 10%; text-align: center;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody id="detalles_body">
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                    <button type="button" id="btnRegistrarCompra" class="btn btn-success" onclick="registrarCotizacion()">
                        <i class="fas fa-save"></i> Registrar Compra
                    </button>
                </div>
            </div>
        </div>
    </div>

@stop

@section('css')
    <style>
        .select2-container--bootstrap4 .select2-selection--single {
            height: calc(1.8125rem + 2px) !important;
        }

        #example1_wrapper .dt-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .select2-container--bootstrap4 .select2-search--dropdown .select2-search__field {
            margin: 5px 0;
        }

        .select2-container--bootstrap4 .select2-selection--single {
            height: calc(2.25rem + 2px) !important;
            border: 1px solid #ced4da !important;
        }

        /* Mover la X de 'allowClear' a la derecha */
        .select2-container--bootstrap4 .select2-selection--single .select2-selection__clear {
            float: right !important;
            margin-right: 10px !important;
            margin-left: 0 !important;
            position: relative !important;
        }

        /* Quitar el borde azul por defecto y usar el de AdminLTE */
        .select2-container--bootstrap4.select2-container--focus .select2-selection {
            border-color: #80bdff !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }

        .select2-results__options {
            max-height: 150px;
            /* Altura máxima antes de mostrar scroll */
            overflow-y: auto;
        }
    </style>
@stop

@section('js')
    <script>
        $(function() {
            $('#example1').DataTable({
                "ordering": false, // Desactiva el ordenamiento globalmente
                "pageLength": 10,
                "language": {
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Solicitudes Aprobadas",
                    "infoEmpty": "Mostrando 0 a 0 de 0 Solicitudes Aprobadas",
                    "infoFiltered": "(Filtrado de _MAX_ total Solicitudes Aprobadas)",
                    "lengthMenu": "Mostrar _MENU_ Solicitudes Aprobadas",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscador:",
                    "zeroRecords": "Sin resultados encontrados",
                    "paginate": {
                        "first": "Primero",
                        "last": "Ultimo",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                },
                "responsive": true,
                "lengthChange": true,
                "autoWidth": false,
                buttons: [{
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        extend: 'pdf',
                        className: 'btn btn-danger',
                        filename: 'ReporteSolicitudesCompraAprobada',
                        title: 'Listado de Solicitudes Aprobadas',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':not(:last-child)' // Excluye la última columna (Acción)
                        }
                    },
                    {
                        text: '<i class="fas fa-file-excel"></i> EXCEL',
                        extend: 'excel',
                        className: 'btn btn-success',
                        filename: 'ReporteSolicitudes AprobadasCompraAprobada',
                        title: 'Listado de Solicitudes',
                        exportOptions: {
                            columns: ':not(:last-child)' // Excluye la última columna (Acción)
                        }
                    }
                ]
            }).buttons().container().appendTo('#example1_wrapper .row:eq(0)');
            $('#example1 thead th, #example1 tbody td').css('text-align', 'center');
        });
    </script>

    <script>
        $(document).ready(function() {
            // Escucha cuando el modal se oculta (por la X, por el botón cerrar o click afuera)
            $('#modalDetalleSolicitud').on('hidden.bs.modal', function() {
                location.reload();
            });
        });

        let idSolicitudActual = null;
        const listaProveedores = @json($proveedores);

        function verDetalleSolicitud(codigo, companiaId, solicitante, departamento, fecha, id, detalles, cotizaciones) {
            idSolicitudActual = id;
            $('#m_codigo').text(codigo);
            $('#m_solicitante').text(solicitante);
            $('#m_departamento').text(departamento);
            $('#m_fecha').text(fecha);

            if (companiaId && companiaId !== '' && companiaId !== 'null') {
                $('#btnRegistrarCompra').show();
                $('#compania_id').val(companiaId).trigger('change');
            } else {
                $('#btnRegistrarCompra').hide();
                $('#compania_id').val('').trigger('change');
            }

            let htmlFilas = '';
            const proveedores = @json($proveedores);
            $('#detalles_body').empty();

            detalles.forEach(det => {
                let marcaNombre = (det.item.marca && det.item.marca.nombre) ? det.item.marca.nombre : 'S/M';
                let modeloNombre = det.item.modelo ? det.item.modelo : 'S/M';

                // BUSCAR SI ESTE ITEM YA TIENE COTIZACIÓN GUARDADA
                let cot = cotizaciones.find(c => c.item_id === det.item_id);

                // Si existe, usamos sus datos; si no, valores por defecto
                let proveedorIdGuardado = cot ? cot.proveedor_id : '';
                let cantCompra = cot ? cot.cantidad_comprada : det.cantidad; // Por defecto la cant. solicitada
                let precio = cot ? parseFloat(cot.precio_unitario).toFixed(2) : '';
                let total = cot ? parseFloat(cot.valor_total).toFixed(2) : '0.00';
                let disabled = (cot && cot.cantidad_comprada == 0) ? 'disabled' : '';

                let opcionesProv = '<option value="">-- Seleccionar --</option>';
                proveedores.forEach(p => {
                    let selected = (p.id == proveedorIdGuardado) ? 'selected' : '';
                    opcionesProv += `<option value="${p.id}" ${selected}>${p.nombre}</option>`;
                });

                htmlFilas += `
                    <tr class="fila-detalle" data-item-id="${det.item_id}">
                        <td style="vertical-align: middle;">
                            <b>${det.item.nombre}</b><br>
                            <small class="text-primary"><b>Marca:</b> ${marcaNombre} | <b>Mod:</b> ${modeloNombre}</small>
                        </td>
                        <td class="text-center" style="vertical-align: middle;"><b>${det.cantidad}</b></td>
                        <td>
                            <select class="form-control form-control-sm select2-prov" style="width: 100%" ${disabled}>
                                ${opcionesProv}
                            </select>
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm text-center input-cantidad" 
                                value="${cantCompra}" min="0" max="${det.cantidad}" oninput="controlarFila(this)">
                        </td>
                        <td>
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control input-precio" placeholder="0.00" 
                                    value="${precio}" ${disabled} oninput="calcularTotal(this)">
                            </div>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm input-total bg-light" readonly value="${total}">
                        </td>
                    </tr>
                `;
            });

            $('#detalles_body').html(htmlFilas);

            $('#modalDetalleSolicitud').modal('show');

            // Usamos un pequeño timeout para asegurar que el DOM del modal esté listo
            setTimeout(function() {
                $('.select2-prov').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $('#modalDetalleSolicitud'),
                    placeholder: "-- Seleccionar Proveedor --",
                    allowClear: true,
                    width: '100%',
                    minimumResultsForSearch: 5
                });
            }, 200);
        }

        // Función simple para calcular el total por fila
        function calcularTotal(input) {
            let fila = $(input).closest('tr');
            let cantidad = parseFloat(fila.find('.input-cantidad').val()) || 0;
            let precio = parseFloat($(input).val()) || 0;
            let total = (cantidad * precio).toFixed(2);
            fila.find('td:last-child input').val(total);
        }

        $('#btnDescargarPdf').on('click', function() {
            let companiaId = $('#compania_id').val();

            if (!companiaId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Debe seleccionar una compañía antes de descargar el PDF.'
                });
                return;
            }

            let url = "{{ route('admin.solicitudes.generarPdfConCompania', [':sol', ':com']) }}";
            url = url.replace(':sol', idSolicitudActual).replace(':com', companiaId);

            window.open(url, '_blank');

            setTimeout(function() {
                location.reload();
            }, 3000);
        });

        function controlarFila(input) {
            let fila = $(input).closest('tr');
            let cantidadIngresada = parseInt($(input).val()) || 0;

            let cantidadSolicitada = parseInt(fila.find('td:nth-child(2)').text());

            if (cantidadIngresada < 0) {
                $(input).val(0);
                Swal.fire({
                    icon: 'warning',
                    title: 'Cantidad no válida',
                    text: 'No puedes ingresar valores negativos.'
                });
                cantidadIngresada = 0;
            }

            if (cantidadIngresada > cantidadSolicitada) {
                $(input).val(cantidadSolicitada); // Restauramos al máximo permitido
                Swal.fire({
                    icon: 'error',
                    title: 'Límite excedido',
                    text: `La cantidad comprada (${cantidadIngresada}) no puede ser mayor a la solicitada (${cantidadSolicitada}).`
                });
                cantidadIngresada = cantidadSolicitada;
            }

            if (cantidadIngresada === 0) {
                fila.find('.select2-prov, .input-precio').prop('disabled', true);
                fila.find('.input-total').val('0.00');
            } else {
                fila.find('.select2-prov, .input-precio').prop('disabled', false);
                calcularTotal(fila.find('.input-precio'));
            }
        }

        function registrarCotizacion() {
            let errores = 0;
            let datosCotizacion = [];

            $('.fila-detalle').each(function() {
                let fila = $(this);
                let cantidad = parseInt(fila.find('.input-cantidad').val()) || 0;
                let provId = fila.find('.select2-prov').val();
                let precio = fila.find('.input-precio');
                let total = fila.find('.input-total').val();

                if (cantidad > 0) {
                    if (!provId) {
                        fila.find('.select2-container').css('border', '1px solid red');
                        errores++;
                    } else {
                        fila.find('.select2-container').css('border', 'none');
                    }

                    if (precio.val() <= 0 || precio.val() === "") {
                        precio.addClass('is-invalid');
                        errores++;
                    } else {
                        precio.removeClass('is-invalid');
                    }
                }

                datosCotizacion.push({
                    item_id: fila.data('item-id'),
                    proveedor_id: provId,
                    cantidad: cantidad,
                    precio: precio.val() || 0,
                    total: total || 0
                });
            });

            if (errores > 0) {
                Swal.fire({
                    icon: 'error',
                    title: 'Campos incompletos',
                    text: 'Por favor, revise las líneas con cantidad mayor a 0.'
                });
                return;
            }

            Swal.fire({
                title: '¿Registrar Cotización?',
                text: "Se guardará la trazabilidad de los ítems para esta solicitud.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, registrar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Mostrar Spinner de carga
                    Swal.fire({
                        title: 'Procesando...',
                        text: 'Guardando datos en el sistema',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: "{{ route('admin.solicitudes.guardarCotizacion') }}",
                        method: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            solicitud_id: idSolicitudActual,
                            detalles: datosCotizacion
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Registrado!',
                                text: response.message,
                                showConfirmButton: false,
                                timer: 2000
                            }).then(() => {
                                $('#modalDetalleSolicitud').modal('hide');
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de Servidor',
                                text: 'Hubo un problema al guardar los datos: ' + xhr
                                    .responseJSON.message
                            });
                        }
                    });
                }
            });
        }
    </script>
@stop
