{{-- resources/views/admin/index.blade.php --}}
@extends('adminlte::page')
@section('content_header')
    <h1 class=""><b>Listado de Items</b></h1>
    <hr>
@stop

@section('content')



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
                        <th class="text-center">Modelo</th>
                        <th class="text-center">Marca</th>
                        <th class="text-center">Serie</th>
                        <th class="text-center">Precio</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Unidad de medida</th>
                        <th class="text-center">Bodega</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center no-export">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td class="text-center">{{ $item->codigo }}</td>
                            <td class="text-center">{{ $item->nombre }}</td>
                            <td class="text-center">{{ $item->categoria->nombre ?? 'Sin categoría' }}</td>
                            <td class="text-center">{{ $item->modelo }}</td>
                            <td class="text-center">{{ $item->marca->nombre ?? 'Sin marca' }}</td>
                            <td class="text-center">{{ $item->serie }}</td>
                            <td class="text-center">${{ number_format($item->precio, 2) }}</td>
                            <td class="text-center">{{ $item->cantidad }}</td>
                            <td class="text-center">
                                {{ $item->unidadMedida ? $item->unidadMedida->nombre . ' (' . $item->unidadMedida->abreviatura . ')' : 'Sin unidad de medida' }}
                            </td>
                            <td class="text-center">{{ $item->bodega->nombre ?? 'Sin bodega' }}</td>

                            <td class="text-center">
                                @if ($item->estado)
                                    <span class="badge badge-success d-block">Activo</span>

                                    @if ($item->solicitudAutorizacion)
                                        @if ($item->solicitudAutorizacion->estado === \App\Models\SolicitudAutorizacion::ESTADO_PENDIENTE)
                                            <small class="badge badge-secondary">
                                                PENDIENTE
                                            </small>
                                        @elseif ($item->solicitudAutorizacion->estado === \App\Models\SolicitudAutorizacion::ESTADO_APROBADO)
                                            <small class="text-success font-weight-bold">
                                                APROBADO
                                            </small>
                                        @endif
                                    @endif
                                @else
                                    <span class="badge badge-secondary">Inactivo</span>
                                    @if ($item->solicitudAutorizacion)
                                        @if ($item->solicitudAutorizacion->estado === \App\Models\SolicitudAutorizacion::ESTADO_PENDIENTE)
                                            <small class="badge badge-secondary">
                                                PENDIENTE
                                            </small>
                                        @elseif ($item->solicitudAutorizacion->estado === \App\Models\SolicitudAutorizacion::ESTADO_APROBADO)
                                            <small class="text-success font-weight-bold">
                                                APROBADO
                                            </small>
                                        @endif
                                    @endif
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.Item.edit', $item->id) }}" class="btn btn-success btn-sm"
                                        title="Editar">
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
            $('#itemTable').DataTable({
                responsive: true,
                pageLength: 5,
                ordering: false,
                language: {
                    emptyTable: "No hay información",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ items",
                    infoEmpty: "Mostrando 0 a 0 de 0 items",
                    infoFiltered: "(Filtrado de _MAX_ total items)",
                    lengthMenu: "Mostrar _MENU_ items",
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
                        filename: 'ReporteItems',
                        title: 'Listado de Items',
                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    },

                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        filename: 'ReporteItems',
                        title: 'Listado de Items',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':not(.no-export)'
                        }
                    }
                ]
            });
        });
    </script>
@stop
