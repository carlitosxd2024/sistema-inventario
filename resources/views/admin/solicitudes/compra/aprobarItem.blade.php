@extends('adminlte::page')

@section('content_header')
    <h1><b>Listado de Solicitudes de Compras</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Solicitudes registradas</h3>
                </div>
                <div class="card-body table-responsive">
                    <table id="example1" class="table table-striped table-bordered table-hover table-sm nowrap"
                        style="width:100%">
                        <thead class="thead-light">
                            <tr>
                                <th scope="col" style="text-align: center">Nro</th>
                                <th scope="col" style="text-align: center">Código</th>
                                <th scope="col" style="text-align: center">Producto/Item</th>
                                <th scope="col" style="text-align: center">Cantidad</th>
                                <th scope="col" style="text-align: center">Stock</th>
                                <th scope="col" style="text-align: center">Fecha Solicitud</th>
                                <th scope="col" style="text-align: center">Nombre Solicitante</th>
                                <th scope="col" style="text-align: center">Departamento</th>
                                <th scope="col" style="text-align: center">Descripción</th>
                                <th scope="col" style="text-align: center">Observación</th>
                                <th scope="col" style="text-align: center">Estado</th>
                                <th scope="col" style="text-align: center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $contador = 1; ?>
                            @foreach ($solicitudes_compra as $solicitudes)
                                @php
                                    $tieneMasDeUno = $solicitudes->detalles->count() > 1;
                                    $primerDetalle = $solicitudes->detalles->first();
                                @endphp
                                <tr class="{{ $tieneMasDeUno ? 'fila-multiple-item' : '' }}">
                                    <td style="vertical-align: middle; text-align: center">{{ $contador++ }}</td>
                                    <td style="vertical-align: middle; text-align: center">{{ $solicitudes->codigo }}</td>

                                    {{-- Columna Producto/Item --}}
                                    <td style="vertical-align: middle;">
                                        @if ($primerDetalle)
                                            <div style="display: flex; flex-direction: column; justify-content: center;">
                                                <div>
                                                    <i class="fas fa-caret-right text-blue"></i>
                                                    <span
                                                        class="font-weight-bold text-uppercase">{{ $primerDetalle->item->nombre }}</span>
                                                </div>
                                                <small class="text-muted">
                                                    M: {{ $primerDetalle->item->marca->nombre ?? 'N/A' }} | Mod:
                                                    {{ $primerDetalle->item->modelo ?? 'N/A' }}
                                                </small>
                                            </div>
                                        @else
                                            <span class="text-muted italic" style="font-size: 0.8rem;">
                                                Sin Items Registrados
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Listar cantidades --}}
                                    <td style="vertical-align: middle; text-align: center">
                                        @if ($primerDetalle)
                                            <div
                                                style="height: 50px; display: flex; align-items: center; justify-content: center; margin-bottom: 5px;">
                                                <b style="font-size: 1.1rem;">{{ $primerDetalle->cantidad }}</b>
                                            </div>
                                        @else
                                            <span class="text-muted italic" style="font-size: 0.8rem;">
                                                --
                                            </span>
                                        @endif
                                    </td>

                                    <td style="vertical-align: middle; text-align: center">
                                        @if ($solicitudes->estado == 'Pendiente' && $primerDetalle)
                                            @php $stockTotal = $primerDetalle->item->stock_total ?? 0; @endphp
                                            <span class="badge {{ $stockTotal > 0 ? 'badge-success' : 'badge-danger' }}">
                                                {{ $stockTotal }}
                                            </span>
                                            <button type="button" class="btn btn-xs btn-link p-0 ml-1"
                                                onclick="verDesgloseBodegas({{ $primerDetalle->item_id }}, '{{ $primerDetalle->item->nombre }}', '{{ $primerDetalle->item->marca->nombre ?? 'N/A' }}', '{{ $primerDetalle->item->modelo ?? 'N/A' }}', '{{ $primerDetalle->item->unidadMedida->nombre ?? '---' }}')">
                                                <i class="fas fa-eye text-info"></i>
                                            </button>
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>

                                    <td style="vertical-align: middle; text-align: center">
                                        {{ \Carbon\Carbon::parse($solicitudes->fecha_solicitud)->format('d/m/Y') }}</td>
                                    <td style="vertical-align: middle; text-align: center">
                                        {{ $solicitudes->usuario->name }}</td>
                                    <td style="vertical-align: middle; text-align: center">
                                        {{ $solicitudes->usuario->departamento->nombre ?? 'Sin departamento' }}</td>
                                    <td style="vertical-align: middle; text-align: center">
                                        {{ $solicitudes->descripcion ?? '' }}</td>
                                    <td style="vertical-align: middle; text-align: center">
                                        {{ $solicitudes->observacion_revision ?? '' }}</td>

                                    <td style="vertical-align: middle; text-align: center">
                                        <button type="button" class="btn btn-sm btn-link font-weight-bold btn-historial"
                                            data-id="{{ $solicitudes->id }}">
                                            @if ($primerDetalle)
                                                @if ($solicitudes->estado == 'Pendiente')
                                                    <span class="badge badge-secondary">Pendiente</span>
                                                @elseif($solicitudes->estado == 'Aprobado')
                                                    <span class="badge badge-success">Aprobado</span>
                                                @elseif($solicitudes->estado == 'Recibido')
                                                    <span class="badge badge-info">Recibido</span>
                                                @else
                                                    <span class="badge badge-danger">Rechazado</span>
                                                @endif
                                            @else
                                                <span class="badge badge-secondary">Sin Detalles</span>
                                            @endif
                                        </button>
                                    </td>
                                    <td style="vertical-align: middle; text-align: center">
                                        <div class="btn-group">

                                            @if ($solicitudes->estado == 'Pendiente' && $primerDetalle)
                                                <button type="button" class="btn btn-info btn-sm btn-ver-detalles"
                                                    data-id="{{ $solicitudes->id }}" title="Ver detalles">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <form
                                                    action="{{ route('admin.solicitud_compras.aprobar', $solicitudes->id) }}"
                                                    method="POST" class="form-aprobar" style="display:inline;">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-success btn-sm"><i
                                                            class="fas fa-check" title="Aprobar"></i></button>
                                                </form>
                                                <form
                                                    action="{{ route('admin.solicitud_compras.rechazar', $solicitudes->id) }}"
                                                    method="POST" class="form-rechazar" style="display:inline;">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-danger btn-sm"><i
                                                            class="fas fa-times" title="Rechazar"></i></button>
                                                </form>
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

    <div class="modal fade" id="modalBodegas" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-navy text-white">
                    <h5 class="modal-title"><i class="fas fa-warehouse mr-2"></i> Existencias por Bodega</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Producto: <b id="nombre-producto-modal" class="text-primary text-uppercase"></b></p>
                    <table class="table table-sm table-bordered">
                        <thead class="bg-light text-center">
                            <tr>
                                <th>Bodega / Ubicación</th>
                                <th>Stock</th>
                            </tr>
                        </thead>
                        <tbody id="contenido-bodegas"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-historial" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-navy">
                    <h5 class="modal-title"><i class="fas fa-history"></i> Historial de Movimientos</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="timeline" id="timeline-contenido">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDetallesSolicitud" data-backdrop="static" tabindex="-1" role="dialog"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document"> {{-- Cambiado a modal-xl --}}
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-list mr-2"></i> Ítems de la Solicitud</h5>
                    <button type="button" class="close text-white"
                        onclick="location.reload()"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <table class="table table-striped table-bordered table-hover">
                        <thead class="bg-light text-center">
                            <tr>
                                <th>Producto</th>
                                <th>Marca/Modelo</th>
                                <th>Cantidad</th>
                                <th>Stock General</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-detalles-body"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="location.reload()">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')

    {{-- DataTables --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.1.0/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">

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

        .modal-backdrop.show {
            z-index: 1040 !important;
        }

        .modal.show {
            z-index: 1050 !important;
        }

        #modalBodegas {
            z-index: 1060 !important;
        }

        #modalBodegas+.modal-backdrop {
            z-index: 1055 !important;
        }

        .fila-multiple-item {
            /* Un color cian claro pero bien visible */
            background-color: #e1f5fe !important;
            transition: all 0.3s ease;
        }

        /* Una pequeña marca lateral para que sea más obvio */
        .fila-multiple-item td:first-child {
            border-left: 6px solid #007bff !important;
        }

        /* Efecto al pasar el mouse para que se sienta interactivo */
        .fila-multiple-item:hover {
            background-color: #b3e5fc !important;
            box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.1);
        }

        /* Texto de la primera columna en negrita para estas filas */
        .fila-multiple-item td:first-child {
            font-weight: bold;
        }
    </style>
@stop

@section('js')

    {{-- DataTables --}}
    <script src="https://cdn.datatables.net/buttons/2.1.0/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.1.0/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>

    <script>
        $(function() {
            $('#example1').DataTable({
                "ordering": false, // Desactiva el ordenamiento globalmente
                "pageLength": 10,
                "language": {
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Solicitudes",
                    "infoEmpty": "Mostrando 0 a 0 de 0 Solicitudes",
                    "infoFiltered": "(Filtrado de _MAX_ total Solicitudes)",
                    "lengthMenu": "Mostrar _MENU_ Solicitudes",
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
                "dom": '<lB>frtip',
                "lengthMenu": [
                    [10, 25, 50, -1],
                    [10, 25, 50, "Todos"]
                ],
                "buttons": [{
                    extend: 'pdf',
                    text: '<i class="fas fa-file-pdf"></i> PDF',
                    className: 'btn btn-danger',
                    orientation: 'landscape',
                    exportOptions: {
                        columns: ':not(:last-child)'
                    }
                }],
            }).buttons().container().appendTo('#example1_wrapper .row:eq(0)');
            $('#example1 thead th, #example1 tbody td').css('text-align', 'center');
        });

        $(document).on('submit', '.form-aprobar', function(e) {
            e.preventDefault(); // Detiene el envío automático

            Swal.fire({
                title: '¿Está seguro de aprobar?',
                text: "Esta acción marcará la solicitud como lista para comprar.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, aprobar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });

        $(document).on('submit', '.form-rechazar', function(e) {
            e.preventDefault();
            let formulario = this;

            Swal.fire({
                title: '¿Desea rechazar la solicitud?',
                text: "Por favor, indique la razón del rechazo:",
                input: 'textarea',
                inputPlaceholder: 'Escriba aquí el motivo...',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Sí, rechazar',
                cancelButtonText: 'Cancelar',
                inputValidator: (value) => {
                    if (!value) {
                        return '¡Es obligatorio poner una justificación para rechazar!'
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Añadimos la observación al formulario dinámicamente
                    let input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "observacion_revision";
                    input.value = result.value;
                    formulario.appendChild(input);

                    formulario.submit();
                }
            });
        });

        $(document).on('click', '.btn-historial', function() {
            let id = $(this).data('id');

            let urlOriginal = "{{ route('admin.solicitud_compras.historial', ':id') }}";
            let urlFinal = urlOriginal.replace(':id', id);

            let timeline = $('#timeline-contenido');
            timeline.html(
                '<p class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando historial...</p>');
            $('#modal-historial').modal('show');

            $.get(urlFinal, function(data) {
                timeline.empty();
                if (data.length > 0) {
                    data.forEach(mov => {
                        // Formatear fecha de forma más legible (opcional)
                        let fecha = mov.created_at ? new Date(mov.created_at).toLocaleString() :
                            'N/A';

                        let icono = 'fa-info bg-primary';
                        if (mov.estado === 'Aprobado') icono = 'fa-check bg-success';
                        if (mov.estado === 'Rechazado') icono = 'fa-times bg-danger';
                        if (mov.estado === 'Pendiente') icono = 'fa-plus bg-warning';
                        if (mov.estado === 'Recibido') icono = 'fa-check bg-info';

                        timeline.append(`
                            <div>
                                <i class="fas ${icono}"></i>
                                <div class="timeline-item shadow-sm">
                                    <span class="time"><i class="fas fa-clock"></i> ${fecha}</span>
                                    <h3 class="timeline-header border-0">
                                        <strong>${mov.estado}</strong> por <span class="text-navy">${mov.responsable}</span>
                                    </h3>
                                    <div class="timeline-body pt-0">
                                        ${mov.observacion ? mov.observacion : '<span class="text-muted italic">Sin observaciones registradas.</span>'}
                                    </div>
                                </div>
                            </div>
                        `);
                    });
                    // Añadir el icono final de la línea de tiempo
                    timeline.append('<div><i class="fas fa-clock bg-gray"></i></div>');
                } else {
                    timeline.html('<p class="text-center text-muted">No hay movimientos registrados.</p>');
                }
            }).fail(function() {
                timeline.html('<p class="text-center text-danger">Error al cargar los datos.</p>');
            });
        });

        // Agrega esto al inicio de tu sección de scripts
        const URL_DETALLE_STOCK = "{{ route('admin.inventario.get_detalle', ['id' => ':id']) }}";

        function verDesgloseBodegas(id, nombre, marca, modelo, unidad) {
            // Creamos un subtítulo con la marca, modelo y unidad
            let detalleHTML = `
                <span class="text-uppercase font-weight-bold">${nombre}</span><br>
                <small class="text-muted">
                    Marca: ${marca} | Mod: ${modelo} | Und: ${unidad}
                </small>
            `;

            // Inyectamos el contenido en el título del modal
            $('#nombre-producto-modal').html(detalleHTML);

            // Limpiamos la tabla y mostramos el spinner
            $('#contenido-bodegas').html(
                '<tr><td colspan="2" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>'
            );

            $('#modalBodegas').modal('show');

            let url = URL_DETALLE_STOCK.replace(':id', id);

            $.get(url, function(data) {
                let html = '';
                let total = 0;
                if (data.length > 0) {
                    data.forEach(item => {
                        let stockNum = parseFloat(item.stock) || 0;
                        total += stockNum;

                        // Determinamos el color: verde si hay, rojo si es 0 o menos
                        let colorStock = stockNum > 0 ? 'text-success' : 'text-danger';

                        html += `
                        <tr>
                            <td>
                                <b>${item.bodega.nombre}</b><br>
                                <small class="text-muted">${item.bodega.direccion || ''}</small>
                            </td>
                            <td class="text-center font-weight-bold ${colorStock}">
                                ${stockNum}
                            </td>
                        </tr>`;
                    });

                    html += `
                        <tr class="bg-light">
                            <td class="text-right"><b>TOTAL GENERAL:</b></td>
                            <td class="text-center text-primary" style="font-size: 1.1rem;">
                                <b>${total}</b>
                            </td>
                        </tr>`;
                } else {
                    html =
                        '<tr><td colspan="2" class="text-center text-muted">No hay stock físico en ninguna bodega.</td></tr>';
                }
                $('#contenido-bodegas').html(html);
            });
        }

        $(document).on('click', '.btn-ver-detalles', function() {
            let id = $(this).data('id');
            let url = "{{ route('admin.solicitud_compras.get_detalles', ':id') }}";
            url = url.replace(':id', id);

            $('#tabla-detalles-body').html(
                '<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando detalles...</td></tr>'
            );
            $('#modalDetallesSolicitud').modal('show');

            $.get(url, function(detalles) {
                let html = '';
                if (detalles.length > 0) {
                    console.log(detalles);
                    detalles.forEach(d => {
                        let stockTotal = d.item.stock_general ?? 0;
                        let colorStock = stockTotal > 0 ? 'badge-success' : 'badge-danger';

                        // Escapar comillas simples para el onclick
                        let nombreEscapado = d.item.nombre.replace(/'/g, "\\'");

                        html += `
                            <tr>
                                <td><b class="text-uppercase">${d.item.nombre}</b></td>
                                <td class="text-center">
                                    <small>${d.item.marca.nombre ?? 'S/M'} | ${d.item.modelo ?? 'S/M'}</small>
                                </td>
                                <td class="text-center"><b>${d.cantidad}</b> ${d.item.unidad_medida?.nombre ?? ''}</td>
                                <td class="text-center">
                                    <span class="badge ${colorStock}">${stockTotal}</span>
                                    <button type="button" class="btn btn-xs btn-link p-0 ml-1" title="Ver Stock Bodegas"
                                        onclick="verDesgloseBodegas(${d.item_id}, '${nombreEscapado}', '${d.item.marca.nombre ?? 'N/A'}', '${d.item.modelo ?? 'N/A'}', '${d.item.unidad_medida?.nombre ?? '---'}')">
                                        <i class="fas fa-eye text-info"></i>
                                    </button>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-danger" title="Eliminar ítem" onclick="eliminarItemDetalle(${d.id}, ${id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>`;
                    });
                } else {
                    html = '<tr><td colspan="5" class="text-center">No hay ítems.</td></tr>';
                }
                $('#tabla-detalles-body').html(html);
            });
        });

        function eliminarItemDetalle(detalleId, solicitudId) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción eliminará el ítem de la solicitud de forma permanente.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Usamos AJAX para enviar la petición DELETE
                    $.ajax({
                        url: "{{ route('admin.solicitud_compras.destroy_detalle', ':id') }}".replace(':id',
                            detalleId),
                        type: 'POST',
                        data: {
                            '_method': 'DELETE',
                            '_token': '{{ csrf_token() }}'
                        },
                        success: function(response) {

                            $(`.btn-ver-detalles[data-id="${solicitudId}"]`).first().click();

                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Ítem eliminado correctamente',
                                showConfirmButton: false,
                                timer: 2000
                            });
                        },
                        error: function() {
                            Swal.fire(
                                'Error',
                                'No se pudo procesar la solicitud.',
                                'error'
                            );
                        }
                    });
                }
            });
        }
    </script>
@stop
