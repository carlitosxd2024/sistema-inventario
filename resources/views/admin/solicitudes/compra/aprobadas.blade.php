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
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Solicitante</th>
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

                                    {{-- Listado de Productos --}}
                                    <td style="text-align: left">
                                        <ul class="list-unstyled mb-0">
                                            @foreach ($solicitud->detalles as $detalle)
                                                <li><i class="fas fa-caret-right text-primary"></i>
                                                    {{ $detalle->item->nombre }}</li>
                                            @endforeach
                                        </ul>
                                    </td>

                                    {{-- Listado de Cantidades --}}
                                    <td>
                                        <ul class="list-unstyled mb-0">
                                            @foreach ($solicitud->detalles as $detalle)
                                                <li><b>{{ $detalle->cantidad }}</b></li>
                                            @endforeach
                                        </ul>
                                    </td>

                                    <td>{{ $solicitud->usuario->name }}</td>
                                    <td>{{ $solicitud->updated_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <a href="{{ route('admin.solicitudes.verPdf', $solicitud->id) }}"
                                            class="btn btn-danger btn-sm" target="_blank"
                                            onclick="setTimeout(function(){ location.reload(); }, 2000);" title="Ver PDF">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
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
@stop
