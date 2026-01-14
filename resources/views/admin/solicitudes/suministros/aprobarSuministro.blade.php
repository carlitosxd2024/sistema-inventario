@extends('adminlte::page')

@section('content_header')
    <h1><b>Listado de Solicitudes de Requerimientos</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Suministros Pendientes de Revisión</h3>
                </div>
                <div class="card-body table-responsive">
                    <table id="example1" class="table table-striped table-bordered table-hover table-sm nowrap"
                        style="width:100%">
                        <thead class="thead-light">
                            <tr>
                                <th style="text-align: center">Nro</th>
                                <th style="text-align: center">Código</th>
                                <th style="text-align: center">Producto/Item</th>
                                <th style="text-align: center">Cantidad</th>
                                <th style="text-align: center">Stock</th>
                                <th style="text-align: center">Fecha Solicitud</th>
                                <th style="text-align: center">Solicitante</th>
                                <th style="text-align: center">Cód. Operación</th>
                                <th style="text-align: center">Descripción</th>
                                <th style="text-align: center">Estado</th>
                                <th style="text-align: center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($solicitudes_suministro as $key => $solicitud)
                                <tr class="{{ $solicitud->detalles->count() > 1 ? 'fila-multiple-item' : '' }}">
                                    <td class="align-middle text-center">{{ $key + 1 }}</td>
                                    <td class="align-middle text-center">{{ $solicitud->codigo }}</td>
                                    <td class="align-middle">
                                        @php $primerDetalle = $solicitud->detalles->first(); @endphp
                                        @if ($primerDetalle)
                                            <div
                                                style="min-height: 50px; display: flex; flex-direction: column; justify-content: center;">
                                                <div>
                                                    <i class="fas fa-caret-right text-blue"></i>
                                                    <span
                                                        class="font-weight-bold text-uppercase">{{ $primerDetalle->item->nombre }}</span>
                                                </div>
                                                <small class="text-muted" style="margin-left: 15px;">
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
                                    <td class="align-middle text-center">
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
                                    <td class="align-middle text-center">
                                        @if ($primerDetalle)
                                            <div
                                                style="height: 50px; display: flex; align-items: center; justify-content: center; margin-bottom: 5px;">
                                                @php $stockTotal = $primerDetalle->item->stock_total ?? 0; @endphp
                                                <span
                                                    class="badge {{ $stockTotal >= $primerDetalle->cantidad ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $stockTotal }}
                                                </span>
                                                <button type="button" class="btn btn-xs btn-link p-0 ml-1"
                                                    onclick="verDesgloseBodegas({{ $primerDetalle->item_id }}, '{{ $primerDetalle->item->nombre }}', '{{ $primerDetalle->item->marca->nombre ?? 'N/A' }}', '{{ $primerDetalle->item->modelo ?? 'N/A' }}', '{{ $primerDetalle->item->unidadMedida->nombre ?? '---' }}')">
                                                    <i class="fas fa-eye text-info"></i>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-muted italic" style="font-size: 0.8rem;">
                                                --
                                            </span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        {{ \Carbon\Carbon::parse($solicitud->fecha_solicitud)->format('d/m/Y') }}</td>
                                    <td class="align-middle text-center">
                                        {{ $solicitud->usuario->name }}<br>
                                        <small
                                            class="text-muted">{{ $solicitud->usuario->departamento->nombre ?? '' }}</small>
                                    </td>
                                    <td class="align-middle text-center">
                                        @if ($solicitud->codigo_operacion)
                                            <span class="badge badge-warning p-2 shadow-sm"
                                                style="font-size: 0.85rem; border: 1px solid #856404;">
                                                <i class="fas fa-tag"></i> {{ $solicitud->codigo_operacion }}
                                            </span>
                                        @else
                                            <span class="text-muted italic" style="font-size: 0.8rem;">
                                                <i class="fas fa-minus-circle"></i> Sin Código
                                            </span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        <span
                                            class="badge badge-outline-dark">{{ $solicitud->descripcion ?? 'N/A' }}</span>
                                    </td>
                                    <td class="align-middle text-center">
                                        @if ($primerDetalle)
                                            @if ($solicitud->estado == 'Pendiente')
                                                <span class="badge badge-secondary">Pendiente</span>
                                            @elseif($solicitud->estado == 'Aprobado')
                                                <span class="badge badge-success">Aprobado</span>
                                            @else
                                                <span class="badge badge-info">{{ $solicitud->estado }}</span>
                                            @endif
                                        @else
                                            <span class="badge badge-secondary">Sin Detalles</span>
                                        @endif
                                    </td>
                                    <td class="align-middle text-center">
                                        <div class="btn-group">

                                            {{-- BOTÓN APROBAR (Solo si está pendiente) --}}
                                            @if ($solicitud->estado == 'Pendiente' && $primerDetalle)
                                                <button type="button" class="btn btn-info btn-sm btn-ver-detalles"
                                                    data-id="{{ $solicitud->id }}" title="Ver ítems">
                                                    <i class="fas fa-eye"></i>
                                                </button>

                                                <form
                                                    action="{{ route('admin.solicitud_suministro.aprobar', $solicitud->id) }}"
                                                    action="" method="POST" class="form-aprobar"
                                                    style="display:inline;">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="btn btn-success btn-sm ml-1"
                                                        title="Dar Visto Bueno">
                                                        <i class="fas fa-check"></i>
                                                    </button>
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

    <div class="modal fade" id="modalDetallesUnificado" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-list mr-2"></i> Detalles de la Solicitud
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <table class="table table-striped table-bordered table-hover">
                        <thead class="bg-light text-center">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Marca/Modelo</th>
                                <th class="text-center">Cant. Solicitada</th>
                                <th class="text-center">Stock Gral.</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-unificada-body">
                            {{-- Se llena con AJAX --}}
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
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

        /* Si abres un modal desde otro, este ajuste manual ayuda */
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
                text: "Esta acción marcará la solicitud como aprobada.",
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
            let url = "{{ route('admin.solicitudes.get_detalles', ':id') }}";
            url = url.replace(':id', id);

            $('#tabla-unificada-body').html(
                '<tr><td colspan="5" class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x text-info"></i><br>Cargando información...</td></tr>'
            );

            $('#modalDetallesUnificado').modal('show');

            $.get(url, function(detalles) {
                let html = '';
                if (detalles.length > 0) {
                    detalles.forEach(d => {
                        console.log(d);
                        // Obtenemos el stock general que definimos en el controlador/modelo
                        let stockGral = d.item.stock_total || d.item.stock_general || 0;
                        let badgeColor = (stockGral >= d.cantidad) ? 'badge-success' :
                            'badge-danger';

                        // Botón eliminar condicional
                        let botonEliminar = '';
                        if (d.item.autorizaciones == 1) {
                            botonEliminar = `
                                <button class="btn btn-sm btn-danger" title="Eliminar ítem" onclick="eliminarItemDetalle(${d.id}, ${id})">
                                    <i class="fas fa-trash"></i>
                                </button>`;
                        } else {
                            botonEliminar = '<small class="text-muted">Sin Autorización</small>';
                        }

                        html += `
                        <tr>
                            <td class="align-middle">
                                <b class="text-uppercase">${d.item.nombre}</b>
                            </td>
                            <td class="text-center align-middle">
                                <small class="text-muted">${d.item.marca?.nombre ?? 'S/M'} | ${d.item.modelo ?? 'S/M'}</small>
                            </td>
                            <td class="text-center align-middle">
                                <span class="h6 font-weight-bold">${d.cantidad}</span> 
                                <small>${d.item.unidad_medida?.nombre ?? ''}</small>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge ${badgeColor} p-2" style="font-size: 0.9rem;">${stockGral}</span>
                                <button type="button" class="btn btn-xs btn-link p-0 ml-1" title="Ver Stock Bodegas" 
                                    onclick="verDesgloseBodegas(${d.item_id}, '${d.item.nombre}', '${d.item.marca?.nombre ?? 'N/A'}', '${d.item.modelo ?? 'N/A'}', '${d.item.unidad_medida?.nombre ?? '---'}')">
                                    <i class="fas fa-eye text-info"></i>
                                </button>
                            </td>
                            <td class="text-center align-middle">
                                ${botonEliminar}
                            </td>
                        </tr>`;
                    });
                } else {
                    html =
                        '<tr><td colspan="5" class="text-center text-muted py-4">No hay ítems registrados.</td></tr>';
                }
                $('#tabla-unificada-body').html(html);
            });
        });

        function eliminarItemDetalle(detalleId, solicitudId) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción eliminará el ítem de la solicitud.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('admin.solicitudes.destroy_detalle', ':id') }}".replace(':id',
                            detalleId),
                        type: 'POST',
                        data: {
                            '_method': 'DELETE',
                            '_token': '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            // En lugar de location.reload(), disparamos el click del botón "ver" 
                            $(`.btn-ver-detalles[data-id="${solicitudId}"]`).first().click();

                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Ítem eliminado correctamente',
                                showConfirmButton: false,
                                timer: 2000
                            });
                        }
                    });
                }
            });
        }

        $(document).ready(function() {
            // Este evento se dispara cuando el modal se termina de cerrar
            $('#modalDetallesUnificado').on('hidden.bs.modal', function() {
                location.reload();
            });
        });
    </script>
@stop
