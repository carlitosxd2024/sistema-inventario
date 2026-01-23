@extends('adminlte::page')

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

    <div class="modal fade" id="modalDetalleSolicitud" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="exampleModalLabel"><i class="fas fa-shopping-cart"></i> Detalle de Orden de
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
                                <select name="compania_id" id="compania_id" class="form-control select2">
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
                                            <th style="width: 20%; text-align: center;">Producto</th>
                                            <th style="width: 5%; text-align: center;">Cant. Sol.</th>
                                            <th style="width: 12%; text-align: center;">RUC Prov.</th>
                                            <th style="width: 20%; text-align: center;">Nombre Proveedor</th>
                                            <th style="width: 8%; text-align: center;">Cant. Compra</th>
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
        /* Fondo transparente y sin borde en el contenedor */
        #example1_wrapper .dt-buttons {
            background-color: transparent;
            box-shadow: none;
            border: none;
            display: flex;
            justify-content: center;
            /* Centrar los botones */
            gap: 10px;
            /* Espaciado entre botones */
            margin-bottom: 15px;
            /* Separar botones de la tabla */
        }

        /* Estilo personalizado para los botones */
        #example1_wrapper .btn {
            color: #fff;
            /* Color del texto en blanco */
            border-radius: 4px;
            /* Bordes redondeados */
            padding: 5px 15px;
            /* Espaciado interno */
            font-size: 14px;
            /* Tamaño de fuente */
        }

        /* Colores por tipo de botón */
        .btn-danger {
            background-color: #dc3545;
            border: none;
        }

        .btn-success {
            background-color: #28a745;
            border: none;
        }

        .btn-info {
            background-color: #17a2b8;
            border: none;
        }

        .btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: none;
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
            $('#detalles_body').empty();

            detalles.forEach(det => {
                let marcaNombre = (det.item.marca && det.item.marca.nombre) ? det.item.marca.nombre : 'S/M';
                let modeloNombre = det.item.modelo ? det.item.modelo : 'S/M';

                // BUSCAR SI ESTE ITEM YA TIENE COTIZACIÓN GUARDADA
                let cot = cotizaciones.find(c => c.item_id === det.item_id);

                // Si existe, usamos sus datos; si no, valores por defecto
                let ruc = (cot && cot.ruc_proveedor) ? cot.ruc_proveedor : '';
                let prov = (cot && cot.nombre_proveedor) ? cot.nombre_proveedor : '';
                let cantCompra = cot ? cot.cantidad_comprada : det.cantidad; // Por defecto la cant. solicitada
                let precio = cot ? parseFloat(cot.precio_unitario).toFixed(2) : '';
                let total = cot ? parseFloat(cot.valor_total).toFixed(2) : '0.00';
                let disabled = (cot && cot.cantidad_comprada == 0) ? 'disabled' : '';

                htmlFilas += `
                    <tr class="fila-detalle" data-item-id="${det.item_id}">
                        <td style="vertical-align: middle;">
                            <b>${det.item.nombre}</b><br>
                            <small class="text-primary"><b>Marca:</b> ${marcaNombre} | <b>Mod:</b> ${modeloNombre}</small>
                        </td>
                        <td class="text-center" style="vertical-align: middle;"><b>${det.cantidad}</b></td>
                        <td>
                            <input type="text" class="form-control form-control-sm input-ruc" maxlength="13" 
                                value="${ruc}" ${disabled} onkeypress="return soloNumeros(event)" onblur="validarLargoRuc(this)">
                        </td>
                        <td><input type="text" class="form-control form-control-sm input-proveedor" value="${prov}" ${disabled}></td>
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

            $('#detalles_body').append(htmlFilas);
            $('#modalDetalleSolicitud').modal('show');
        }

        // Función simple para calcular el total por fila
        function calcularTotal(input) {
            let fila = $(input).closest('tr');
            let cantidad = parseFloat(fila.find('.input-cantidad').val()) || 0;
            let precio = parseFloat($(input).val()) || 0;
            let total = (cantidad * precio).toFixed(2);
            fila.find('td:nth-child(7) input').val(total);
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

        function soloNumeros(e) {
            let key = e.keyCode || e.which;
            let teclado = String.fromCharCode(key);
            let numeros = "0123456789";
            if (numeros.indexOf(teclado) == -1 && key != 8) {
                return false;
            }
        }

        function validarLargoRuc(input) {
            let valor = input.value;
            if (valor.length > 0 && valor.length !== 13) {
                $(input).addClass('is-invalid'); // Pone el borde rojo de Bootstrap
                Swal.fire({
                    icon: 'error',
                    title: 'RUC Inválido',
                    text: 'El RUC debe tener exactamente 13 dígitos.',
                    confirmButtonColor: '#dc3545'
                });
            } else {
                $(input).removeClass('is-invalid').addClass('is-valid');
            }
        }

        function controlarFila(input) {
            let fila = $(input).closest('tr');
            let cantidadIngresada = parseInt($(input).val());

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

            if (cantidadIngresada === 0 || isNaN(cantidadIngresada)) {
                fila.find('.input-ruc, .input-proveedor, .input-precio').val('').prop('disabled', true).removeClass(
                    'is-invalid');
                fila.find('.input-total').val('0.00');
            } else {
                fila.find('.input-ruc, .input-proveedor, .input-precio').prop('disabled', false);
                // Recalculamos el total con la cantidad final validada
                calcularTotal(fila.find('.input-precio'));
            }
        }

        function registrarCotizacion() {
            let errores = 0;
            let datosCotizacion = [];

            $('.fila-detalle').each(function() {
                let fila = $(this);
                let cantidad = parseInt(fila.find('.input-cantidad').val()) || 0;
                let ruc = fila.find('.input-ruc');
                let proveedor = fila.find('.input-proveedor');
                let precio = fila.find('.input-precio');
                let total = fila.find('.input-total').val();

                if (cantidad > 0) {
                    if (ruc.val().length !== 13) {
                        ruc.addClass('is-invalid');
                        errores++;
                    } else {
                        ruc.removeClass('is-invalid');
                    }

                    if (proveedor.val().trim() === "") {
                        proveedor.addClass('is-invalid');
                        errores++;
                    } else {
                        proveedor.removeClass('is-invalid');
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
                    ruc: ruc.val(),
                    proveedor: proveedor.val(),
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
