@extends('adminlte::page')

@section('content_header')
    <h1><b>Listado de Bodegas</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Bodegas registradas</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.bodegas.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i>
                            Crear Nuevo</a>
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <table id="example1" class="table table-striped table-bordered table-hover table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th scope="col" style="text-align: center">Nro</th>
                                <th scope="col" style="text-align: center">Nombre</th>
                                <th scope="col" style="text-align: center">Dirección</th>
                                <th scope="col" style="text-align: center">N° Perchas</th>
                                <th scope="col" style="text-align: center">N° Zonas</th>
                                <th scope="col" style="text-align: center">Estado</th>
                                <th scope="col" style="text-align: center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $contador = 1; ?>
                            @foreach ($bodegas as $bodega)
                                <tr>
                                    <td style="text-align: center">{{ $contador++ }}</td>
                                    <td>{{ $bodega->nombre }}</td>
                                    <td>{{ $bodega->direccion }}</td>
                                    <td style="text-align: center">{{ $bodega->numero_perchas }}</td>
                                    <td style="text-align: center">{{ $bodega->numero_zonas }}</td>
                                    <td style="text-align: center">
                                        @if ($bodega->estado == 1)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('admin.bodegas.edit', $bodega->id) }}"
                                                class="btn btn-success btn-sm mr-1" title="Editar"><i
                                                    class="fas fa-pencil"></i></a>

                                            <a href="{{ route('admin.bodegas.ubicaciones', $bodega->id) }}"
                                                class="btn btn-info btn-sm" title="Configurar Ubicaciones">
                                                <i class="fas fa-sitemap"></i>
                                            </a>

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
    </style>
@stop

@section('js')
    <script>
        $(function() {
            $('#example1').DataTable({
                "ordering": false,
                "pageLength": 5,
                "language": {
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Bodegas",
                    "infoEmpty": "Mostrando 0 a 0 de 0 Bodegas",
                    "infoFiltered": "(Filtrado de _MAX_ total Bodegas)",
                    "lengthMenu": "Mostrar _MENU_ Bodegas",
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
                        filename: 'ReporteBodegas',
                        title: 'Listado de Bodegas',
                        exportOptions: {
                            columns: ':not(:last-child)' // Excluye la última columna (Acción)
                        }
                    },
                    {
                        text: '<i class="fas fa-file-excel"></i> EXCEL',
                        extend: 'excel',
                        className: 'btn btn-success',
                        filename: 'ReporteBodegas',
                        title: 'Listado de Bodegas',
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
