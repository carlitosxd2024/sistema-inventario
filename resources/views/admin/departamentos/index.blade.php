{{-- resources/views/admin/index.blade.php --}}
@extends('adminlte::page')
@section('content_header')
    <h1 class=""><b>Listado de departamentos</b></h1>
    <hr>
@stop

@section('content')

    <div class="row">
        {{-- Tarjetas de estadísticas --}}
        <div class="col-md-3">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ $departamentos->count() }}</h3>
                    <p>Departamento</p>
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

    {{-- Tabla de Departamentos --}}
    <div class="card card-outline card-success mt-4">
        <div class="card-header">
            <h3 class="card-title">Departamentos registrados</h3>
            <div class="card-tools">
                <a href="{{ route('admin.departamentos.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Crear Nuevo
                </a>
            </div>
        </div>
        <div class="card-body table-responsive">
            <table id="departamentosTable" class="table table-bordered table-striped table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center">Nro</th>
                        <th class="text-center">Nombre</th>
                        <th class="text-center">Estado</th>
                        <th class="no-export text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($departamentos as $index => $departamento)
                        <tr style="text-align: center">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $departamento->nombre }}</td>
                            <td>
                                @if ($departamento->estado)
                                    <span class="badge bg-success">Activo</span>
                                @else
                                    <span class="badge bg-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.departamentos.edit', $departamento->id) }}"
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
            $('#departamentosTable').DataTable({
                responsive: true,
                pageLength: 5,
                ordering: false,
                language: {
                    emptyTable: "No hay información",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ departamentos",
                    infoEmpty: "Mostrando 0 a 0 de 0 departamentos",
                    infoFiltered: "(Filtrado de _MAX_ total departamentos)",
                    lengthMenu: "Mostrar _MENU_ departamentos",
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
                        filename: 'ReporteDepartamentos',
                        title: 'Listado de Departamentos',
                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        filename: 'ReporteDepartamentos',
                        title: 'Listado de Departamentos',

                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    }
                ]
            });
        });
    </script>
@stop
