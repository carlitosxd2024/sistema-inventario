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
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $estadisticas['pendientes'] }}</h3>
                    <p>Pendientes</p>
                </div>
                <div class="icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $estadisticas['aprobadas'] }}</h3>
                    <p>Aprobadas</p>
                </div>
                <div class="icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-6">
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

        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $estadisticas['rechazadas'] }}</h3>
                    <p>Rechazadas</p>
                </div>
                <div class="icon">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="card card-outline card-primary collapsed-card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de Búsqueda</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.transferencias.index') }}">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="estado" class="form-control">
                                <option value="">Todos</option>
                                <option value="pendiente" {{ request('estado') == 'pendiente' ? 'selected' : '' }}>Pendiente
                                </option>
                                <option value="aprobada" {{ request('estado') == 'aprobada' ? 'selected' : '' }}>Aprobada
                                </option>
                                <option value="completada" {{ request('estado') == 'completada' ? 'selected' : '' }}>
                                    Completada</option>
                                <option value="rechazada" {{ request('estado') == 'rechazada' ? 'selected' : '' }}>Rechazada
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Bodega Origen</label>
                            <select name="bodega_origen_id" class="form-control">
                                <option value="">Todas</option>
                                @foreach ($bodegas as $bodega)
                                    <option value="{{ $bodega->id }}"
                                        {{ request('bodega_origen_id') == $bodega->id ? 'selected' : '' }}>
                                        {{ $bodega->nombre }}
                                    </option>
                                @endforeach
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
                    <div class="col-md-12 text-right">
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
        <div class="card-body table-responsive">
            <table id="tablaTransferencias" class="table table-striped table-hover">
                <thead class="bg-primary">
                    <tr>
                        <th>Código</th>
                        <th>Fecha Solicitud</th>
                        <th>Item</th>
                        <th>Cantidad</th>
                        <th>Bodega Origen</th>
                        <th>Bodega Destino</th>
                        <th>Solicitante</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transferencias as $transferencia)
                        <tr>
                            <td>
                                <strong>{{ $transferencia->codigo_transferencia }}</strong>
                            </td>
                            <td>{{ $transferencia->fecha_solicitud->format('d/m/Y H:i') }}</td>
                            <td>
                                <strong>{{ $transferencia->item->codigo }}</strong><br>
                                <small>{{ $transferencia->item->nombre }}</small>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-secondary">{{ $transferencia->cantidad }}</span>
                            </td>
                            <td>
                                <i class="fas fa-warehouse text-muted"></i>
                                {{ $transferencia->bodegaOrigen->nombre }}
                            </td>
                            <td>
                                <i class="fas fa-warehouse text-muted"></i>
                                {{ $transferencia->bodegaDestino->nombre }}
                            </td>
                            <td>{{ $transferencia->usuarioSolicitante->name }}</td>
                            <td>{!! $transferencia->getBadgeEstado() !!}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.transferencias.show', $transferencia->id) }}"
                                    class="btn btn-sm btn-info" title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </a>

                                @if ($transferencia->estado == 'pendiente' && auth()->user()->can('aprobar transferencias'))
                                    <button onclick="aprobarTransferencia({{ $transferencia->id }})"
                                        class="btn btn-sm btn-success" title="Aprobar">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button onclick="rechazarTransferencia({{ $transferencia->id }})"
                                        class="btn btn-sm btn-danger" title="Rechazar">
                                        <i class="fas fa-times"></i>
                                    </button>
                                @endif

                                @if ($transferencia->estado == 'aprobada' && auth()->user()->can('completar transferencias'))
                                    <button onclick="completarTransferencia({{ $transferencia->id }})"
                                        class="btn btn-sm btn-primary" title="Completar">
                                        <i class="fas fa-truck"></i>
                                    </button>
                                @endif

                                @if (in_array($transferencia->estado, ['pendiente', 'aprobada']) && auth()->user()->can('cancelar transferencias'))
                                    <button onclick="cancelarTransferencia({{ $transferencia->id }})"
                                        class="btn btn-sm btn-secondary" title="Cancelar">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center">No hay transferencias registradas</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-3">
                {{ $transferencias->links() }}
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        .small-box h3 {
            font-size: 2.2rem;
        }

        .table-hover tbody tr:hover {
            background-color: #f5f5f5;
        }
    </style>
@stop

@section('js')
    <script>
        // Aprobar Transferencia
        function aprobarTransferencia(id) {
            Swal.fire({
                title: '¿Aprobar Transferencia?',
                html: `
                    <div class="form-group">
                        <label>Observaciones (opcional)</label>
                        <textarea id="observaciones" class="form-control" rows="3" placeholder="Ingrese observaciones..."></textarea>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, aprobar',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    return {
                        observaciones: document.getElementById('observaciones').value
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/transferencias/${id}/aprobar`,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: {
                            observaciones: result.value.observaciones
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Aprobada',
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
                                    'Error al aprobar la transferencia'
                            });
                        }
                    });
                }
            });
        }

        // Rechazar Transferencia
        function rechazarTransferencia(id) {
            Swal.fire({
                title: '¿Rechazar Transferencia?',
                html: `
                    <div class="form-group">
                        <label>Motivo del rechazo *</label>
                        <textarea id="motivo_rechazo" class="form-control" rows="3" placeholder="Ingrese el motivo del rechazo..." required></textarea>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Rechazar',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const motivo = document.getElementById('motivo_rechazo').value;
                    if (!motivo) {
                        Swal.showValidationMessage('Debe indicar el motivo del rechazo');
                        return false;
                    }
                    return {
                        motivo_rechazo: motivo
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/transferencias/${id}/rechazar`,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: result.value,
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Rechazada',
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
                                    'Error al rechazar la transferencia'
                            });
                        }
                    });
                }
            });
        }

        // Completar Transferencia
        function completarTransferencia(id) {
            Swal.fire({
                title: '¿Completar Transferencia?',
                text: 'Se ejecutará el movimiento físico del inventario',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#007bff',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, completar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/transferencias/${id}/completar`,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Completada',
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
                                    'Error al completar la transferencia'
                            });
                        }
                    });
                }
            });
        }

        // Cancelar Transferencia
        function cancelarTransferencia(id) {
            Swal.fire({
                title: '¿Cancelar Transferencia?',
                text: 'Esta acción no se puede deshacer',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#6c757d',
                cancelButtonColor: '#007bff',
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

        $(document).ready(function() {
            $('#tablaTransferencias').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                order: [
                    [1, 'desc']
                ],
                responsive: true,
                pageLength: 25
            });
        });
    </script>
@stop
