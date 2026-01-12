@extends('adminlte::page')

@section('title', 'Transferencias entre Bodegas')

@section('content_header')
    <div class="row">
        <div class="col-md-6">
            <h1><i class="fas fa-exchange-alt"></i> Transferencias entre Bodegas</h1>
        </div>
        <div class="col-md-6 text-right">
            <a href="{{ route('admin.transferencias.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Nueva Transferencia
            </a>
        </div>
    </div>
@stop

@section('content')
    {{-- Tarjetas de Estadísticas --}}
    <div class="row mb-3">
        <div class="col-lg-4 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $estadisticas['completadas'] }}</h3>
                    <p>Completadas</p>
                </div>
                <div class="icon">
                    <i class="fas fa-check-double"></i>
                </div>
            </div>
        </div>


    </div>

    <div class="card card-outline card-primary collapsed-card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.transferencias.index') }}">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="estado" class="form-control">
                                <option value="">Todos</option>
                                <option value="sin_ejecutar" {{ request('estado') == 'sin_ejecutar' ? 'selected' : '' }}>Sin
                                    Ejecutar</option>
                                <option value="completada" {{ request('estado') == 'completada' ? 'selected' : '' }}>
                                    Completada</option>
                                <option value="cancelada" {{ request('estado') == 'cancelada' ? 'selected' : '' }}>Cancelada
                                </option>
                            </select>
                        </div>
                    </div>



                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Bodega Destino</label>
                            <select name="bodega_destino_id" class="form-control">
                                <option value="">Todas</option>
                                @foreach ($bodegas as $bodega)
                                    <option value="{{ $bodega->id }}"
                                        {{ request('bodega_destino_id') == $bodega->id ? 'selected' : '' }}>
                                        {{ $bodega->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Fecha Desde</label>
                            <input type="date" name="fecha_desde" class="form-control"
                                value="{{ request('fecha_desde') }}">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Fecha Hasta</label>
                            <input type="date" name="fecha_hasta" class="form-control"
                                value="{{ request('fecha_hasta') }}">
                        </div>
                    </div>

                    <div class="col-md-9 text-right align-self-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                        <a href="{{ route('admin.transferencias.index') }}" class="btn btn-secondary">
                            <i class="fas fa-eraser"></i> Limpiar
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabla de Transferencias --}}
    <div class="card">
        <div class="card-body">
            <table id="tablaTransferencias" class="table table-striped table-hover table-sm">
                <thead class="bg-primary">
                    <tr>
                        <th class="text-center">Código</th>
                        <th class="text-center">Item</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Bodega Origen</th>
                        <th class="text-center">Bodega Destino</th>
                        <th class="text-center">Fecha Transferencia</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center no-export">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transferencias as $transferencia)
                        <tr>
                            <td class="text-center">
                                <strong>{{ $transferencia->codigo_transferencia }}</strong>
                            </td>
                            <td>
                                <strong>{{ $transferencia->item->codigo }}</strong><br>
                                <small>{{ $transferencia->item->nombre }}</small>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-info">{{ $transferencia->cantidad }}</span>
                            </td>
                            <td class="text-center">
                                <i class="fas fa-warehouse text-muted"></i>
                                {{ $transferencia->bodegaOrigen->nombre }}
                            </td>
                            <td class="text-center">
                                <i class="fas fa-warehouse text-muted"></i>
                                {{ $transferencia->bodegaDestino->nombre }}
                            </td>
                            <td class="text-center">
                                {{ $transferencia->fecha_transferencia ? $transferencia->fecha_transferencia->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="text-center">{!! $transferencia->getBadgeEstado() !!}</td>
                            <td class="text-center text-nowrap">
                                {{-- Botón PDF - Solo se muestra si está completada --}}
                                @if ($transferencia->estado === true)
                                    <a href="{{ route('admin.transferencias.pdf', $transferencia->id) }}"
                                        class="btn btn-sm btn-danger" title="Descargar PDF" target="_blank">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                @endif

                                <a href="{{ route('admin.transferencias.show', $transferencia->id) }}"
                                    class="btn btn-sm btn-info" title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </a>

                                @if (is_null($transferencia->estado))
                                    <button onclick="cancelarTransferencia({{ $transferencia->id }})"
                                        class="btn btn-sm btn-danger" title="Cancelar">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-2"></i><br>
                                No hay transferencias registradas
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap4.min.css">
    <style>
        .small-box h3 {
            font-size: 2.2rem;
        }

        .table-hover tbody tr:hover {
            background-color: #f5f5f5;
        }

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

    <script>
        $(document).ready(function() {
            @if ($transferencias->count() > 0)
                try {
                    let table = $('#tablaTransferencias').DataTable({
                        responsive: true,
                        language: {
                            emptyTable: "No hay información",
                            info: "Mostrando _START_ a _END_ de _TOTAL_ transferencias",
                            infoEmpty: "Mostrando 0 a 0 de 0 transferencias",
                            infoFiltered: "(Filtrado de _MAX_ total transferencias)",
                            lengthMenu: "Mostrar _MENU_ transferencias",
                            search: "Buscar:",
                            zeroRecords: "Sin resultados encontrados",
                            paginate: {
                                first: "Primero",
                                last: "Último",
                                next: "Siguiente",
                                previous: "Anterior"
                            }
                        },
                        order: [
                            [0, 'asc']
                        ], // Ordenar por código descendente
                        pageLength: 25,
                        columnDefs: [{
                            orderable: false,
                            targets: 7 // Columna de acciones
                        }],
                        dom: "<'row mb-2'<'col-md-6'B><'col-md-6 text-right'f>>rtip",
                        buttons: [{
                            extend: 'excelHtml5',
                            text: '<i class="fas fa-file-excel"></i> Excel',
                            className: 'btn btn-success btn-sm',
                            filename: 'Transferencias_' + new Date().toISOString().split('T')[0],
                            title: 'Reporte de Transferencias',
                            exportOptions: {
                                columns: ':not(.no-export)'
                            }
                        }, {
                            extend: 'pdfHtml5',
                            text: '<i class="fas fa-file-pdf"></i> PDF',
                            className: 'btn btn-danger btn-sm',
                            filename: 'Transferencias_' + new Date().toISOString().split('T')[0],
                            title: 'Reporte de Transferencias',
                            orientation: 'landscape',
                            pageSize: 'A4',
                            exportOptions: {
                                columns: ':not(.no-export)'
                            }
                        }],
                        destroy: true
                    });





                } catch (error) {
                    console.error('Error inicializando DataTable:', error);
                }
            @endif
        });

        // Cancelar Transferencia
        function cancelarTransferencia(id) {
            Swal.fire({
                title: '¿Cancelar Transferencia?',
                text: 'Esta acción no se puede deshacer',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, cancelar',
                cancelButtonText: 'No'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/transferencias/${id}/cancelar`,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Cancelada',
                                text: response.message,
                                showConfirmButton: false,
                                timer: 2000
                            }).then(() => {
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON?.message ||
                                    'Error al cancelar la transferencia'
                            });
                        }
                    });
                }
            });
        }
    </script>
@stop
