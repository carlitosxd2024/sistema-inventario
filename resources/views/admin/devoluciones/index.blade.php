@extends('adminlte::page')

@section('title', 'Devoluciones')

@section('content_header')
    <h1><i class="fas fa-undo-alt"></i> Gestión de Devoluciones</h1>
@stop

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Listado de Devoluciones</h3>
            <div class="card-tools">
                <a href="{{ route('admin.devoluciones.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle"></i> Nueva Devolución
                </a>
            </div>
        </div>
        <div class="card-body">
            <table id="tablaDevoluciones" class="table table-striped table-hover table-sm">
                <thead class="bg-primary">
                    <tr>
                        <th class="text-center">Código Devolución</th>
                        <th class="text-center">Código Requirimiento</th>
                        <th class="text-center">Usuario</th>
                        <th class="text-center">Departamento</th>
                        <th class="text-center">Fecha</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Items</th>
                        <th class="text-center">Acciones</th>
                        <th class="text-center">Docs</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($devoluciones as $devolucion)
                        <tr>
                            <td class="text-center"><strong>{{ $devolucion->codigo }}</strong></td>
                            <td class="text-center">
                                <span class="text-bold">
                                    {{ $devolucion->solicitudSuministro->codigo }}
                                </span>
                            </td>
                            <td class="text-center">{{ $devolucion->usuario->name }}</td>
                            <td class="text-center">{{ $devolucion->usuario->departamento->nombre ?? 'N/A' }}</td>
                            <td class="text-center">{{ $devolucion->fecha_devolucion->format('d/m/Y') }}</td>
                            <td class="text-center">
                                @if ($devolucion->estado == 'En Revisión')
                                    <span class="badge badge-secondary">
                                        <i class="fas fa-clock"></i> En Revisión
                                    </span>
                                @elseif($devolucion->estado == 'Procesado')
                                    <span class="badge badge-success">
                                        <i class="fas fa-check-circle"></i> Procesado
                                    </span>
                                @else
                                    <span class="badge badge-warning">
                                        <i class="fas fa-warning"></i> En Zona de Merma
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($devolucion->detalles->count() == 1)
                                    <span class="badge badge-primary"
                                        title="{{ $devolucion->detalles->first()->item->nombre }}">
                                        <i class="fas fa-box"></i>
                                        {{ Str::limit($devolucion->detalles->first()->item->nombre, 25) }}
                                    </span>
                                @else
                                    <span class="badge badge-primary">
                                        <i class="fas fa-boxes"></i> {{ $devolucion->detalles->count() }} o más ítems
                                    </span>
                                @endif
                                {{-- Data oculta para exportación --}}
                                <span class="d-none export-items">
                                    @foreach ($devolucion->detalles as $detalle)
                                        {{ $detalle->item->nombre }}{{ !$loop->last ? ', ' : '' }}
                                    @endforeach
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.devoluciones.show', $devolucion->id) }}"
                                        class="btn btn-info btn-sm" title="Ver detalle">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @if ($devolucion->estado == 'En Revisión' && auth()->user()->hasRole('BODEGA'))
                                        <a href="{{ route('admin.devoluciones.revisar', $devolucion->id) }}"
                                            class="btn btn-warning btn-sm" title="Revisar">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.devoluciones.pdf', $devolucion->id) }}"
                                    class="btn btn-sm btn-danger" title="Descargar PDF" target="_blank">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap4.min.css">
    <style>
        /* Ocultar las flechas de ordenamiento */
        table.dataTable thead th.sorting:before,
        table.dataTable thead th.sorting:after,
        table.dataTable thead th.sorting_asc:before,
        table.dataTable thead th.sorting_asc:after,
        table.dataTable thead th.sorting_desc:before,
        table.dataTable thead th.sorting_desc:after {
            display: none !important;
        }

        /* Remover cursor pointer de los headers */
        table.dataTable thead th {
            cursor: default !important;
        }

        /* Estilos para los botones de exportación */
        .dt-buttons .btn {
            margin-right: 8px;
        }
    </style>
@stop

@section('js')
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $('#tablaDevoluciones').DataTable({
                responsive: true,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
                },
                order: [
                    [0, 'desc']
                ], // Orden descendente por código
                ordering: false, // Deshabilitar ordenamiento completamente
                pageLength: 25,
                dom: "<'row mb-2'<'col-md-6'B><'col-md-6 text-right'f>>rtip",
                buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel"></i> Excel',
                        className: 'btn btn-success btn-sm',
                        filename: 'ReporteDevoluciones',
                        title: 'Reporte de Devoluciones',
                        exportOptions: {
                            columns: ':not(:last-child):not(:nth-last-child(2))', // Excluir columnas Acciones y Docs
                            format: {
                                body: function(data, row, column, node) {
                                    // Si la columna contiene items, extraer el texto oculto para exportación
                                    var exportItems = $(node).find('.export-items');
                                    if (exportItems.length) {
                                        return exportItems.text().trim();
                                    }
                                    // Para otras columnas, eliminar todas las etiquetas HTML
                                    return $('<div>').html(data).text().trim();
                                }
                            }
                        }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger btn-sm',
                        filename: 'ReporteDevoluciones',
                        title: 'Reporte de Devoluciones',
                        orientation: 'landscape',
                        pageSize: 'A4',
                        exportOptions: {
                            columns: ':not(:last-child):not(:nth-last-child(2))', // Excluir columnas Acciones y Docs
                            format: {
                                body: function(data, row, column, node) {
                                    // Si la columna contiene items, extraer el texto oculto para exportación
                                    var exportItems = $(node).find('.export-items');
                                    if (exportItems.length) {
                                        return exportItems.text().trim();
                                    }
                                    // Para otras columnas, eliminar todas las etiquetas HTML
                                    return $('<div>').html(data).text().trim();
                                }
                            }
                        }
                    }
                ]
            });
        });

        @if (session('mensaje'))
            Swal.fire({
                icon: '{{ session('icono') }}',
                title: '{{ session('mensaje') }}',
                showConfirmButton: true,
                timer: 3000
            });
        @endif
    </script>
@stop
