{{-- resources/views/admin/index.blade.php --}}
@extends('adminlte::page')
@section('content_header')
    <h1 class=""><b>Listado de Categorias</b></h1>
    <hr>
@stop

@section('content')

   

        {{-- Puedes agregar más tarjetas aquí --}}
    </div>

    {{-- Tabla de Unidades de medida --}}
    <div class="card card-outline card-success mt-4">
        <div class="card-header">
            <h3 class="card-title">Categorias registradas</h3>
            <div class="card-tools">
                <a href="{{ route('admin.categorias.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Crear Nueva
                </a>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table id="categoriasTable" class="table table-bordered table-striped table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center">Nro</th>
                        <th class="text-center">Nombre</th>
                        <th class="text-center">Estado</th>
                        <th class="no-export text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categoria as $index => $categorias)
                        <tr style="text-align: center">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $categorias->nombre }}</td>
                            <td>
                                @if ($categorias->estado)
                                    <span class="badge bg-success">Activo</span>
                                @else
                                    <span class="badge bg-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.categorias.edit', $categorias->id) }}"
                                        class="btn btn-success btn-sm" title="Editar">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                </div>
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
            $('#categoriasTable').DataTable({
                responsive: true,
                pageLength: 5,
                ordering: false,
                language: {
                    emptyTable: "No hay información",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ categorias",
                    infoEmpty: "Mostrando 0 a 0 de 0 categorias",
                    infoFiltered: "(Filtrado de _MAX_ total categorias)",
                    lengthMenu: "Mostrar _MENU_ categorias",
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
                        filename: 'ReporteCategorias',
                        title: 'Listado de categorias',
                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        filename: 'ReporteCategorias',
                        title: 'Listado de categorias',

                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    }
                ]
            });
        });
    </script>
@stop
