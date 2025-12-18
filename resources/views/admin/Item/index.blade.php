{{-- resources/views/admin/index.blade.php --}}
@extends('adminlte::page')
@section('content_header')
    <h1 class=""><b>Listado de Items</b></h1>
    <hr>
@stop

@section('content')

    <div class="row">
        {{-- Tarjetas de estadísticas --}}
        <div class="col-md-3">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ $items->count() }}</h3>
                    <p>Items</p>
                </div>
                <div class="icon">
                    <i class="fas fa-fw fa-calendar-alt"></i>
                </div>
                <a href="#" class="small-box-footer">
                    Más info <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        {{-- Puedes agregar más tarjetas aquí --}}
    </div>

    {{-- Tabla de Unidades de medida --}}
    <div class="card card-outline card-success mt-4">
        <div class="card-header">
            <h3 class="card-title">Items registrados</h3>
            <div class="card-tools">
                <a href="{{ route('admin.Item.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Crear Nuevo
                </a>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table id="itemTable" class="table table-bordered table-striped table-hover table-sm">
                <thead class="thead-light">
                    <tr>

                        <th class="text-center">Código</th>
                        <th class="text-center">Nombre</th>
                        <th class="text-center">Categoría</th>
                        <th class="text-center">Marca</th>
                        <th class="text-center">Precio</th>
                        <th class="text-center">Unidad de medida</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Estado</th>
                        <th class="no-export">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item->codigo }}</td>
                            <td>{{ $item->nombre }}</td>
                            <td>{{ $item->categoria }}</td>
                            <td>{{ $item->marca }}</td>
                            <td>${{ number_format($item->precio, 2) }}</td>
                            <td>{{ $usuario->unidad_medida->nombre ?? '' }}</td>
                            <td>{{ $item->cantidad }}</td>
                            <td>
                                @if ($item->estado)
                                    <span class="badge badge-success">Activo</span>
                                @else
                                    <span class="badge badge-danger">Inactivo</span>
                                @endif
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap4.min.css">
    <style>
        .dt-buttons .btn {
            margin-right: 8px;
        }
    </style>
@stop

@section('js')
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#itemTable').DataTable({
                responsive: true,
                pageLength: 5,
                ordering: false,
                language: {
                    emptyTable: "No hay información",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ unidades",
                    infoEmpty: "Mostrando 0 a 0 de 0 unidades",
                    infoFiltered: "(Filtrado de _MAX_ total unidades)",
                    lengthMenu: "Mostrar _MENU_ unidades",
                    search: "Buscar:",
                    zeroRecords: "Sin resultados encontrados",
                    paginate: {
                        first: "Primero",
                        last: "Último",
                        next: "Siguiente",
                        previous: "Anterior"
                    }
                },
                dom: 'Bfrtip',
                buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        filename: 'ReporteUnidades_medida',
                        title: 'Listado de Unidades de medidas',
                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        filename: 'ReporteUnidades_medida',
                        title: 'Listado de Unidades de medidas',

                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    }
                ]
            });
        });
    </script>
@stop
