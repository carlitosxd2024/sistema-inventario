@extends('adminlte::page')

@section('title', 'Detalles de Transferencia')

@section('content_header')
    <div class="row">
        <div class="col-md-6">
            <h1><i class="fas fa-exchange-alt"></i> Detalles de Transferencia</h1>
        </div>
        <div class="col-md-6 text-right">
            <a href="{{ route('admin.transferencias.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver al Listado
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        {{-- Información Principal --}}
        <div class="col-md-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Información de la Transferencia</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <dl>
                                <dt><i class="fas fa-barcode"></i> Código</dt>
                                <dd><strong class="text-primary">{{ $transferencia->codigo_transferencia }}</strong></dd>

                                <dt><i class="fas fa-box"></i> Item</dt>
                                <dd>
                                    <strong>{{ $transferencia->item->codigo }}</strong>
                                    {{ $transferencia->item->nombre }}
                                </dd>

                                <dt><i class="fas fa-sort-numeric-up"></i> Cantidad</dt>
                                <dd><span class="badge badge-info">{{ $transferencia->cantidad }}</span></dd>
                            </dl>
                        </div>

                        <div class="col-md-6">
                            <dl>
                                <dt><i class="fas fa-flag"></i> Estado</dt>
                                <dd>{!! $transferencia->getBadgeEstado() !!}</dd>



                                @if ($transferencia->fecha_completada)
                                    <dt><i class="fas fa-calendar-check"></i> Fecha de Completado</dt>
                                    <dd>{{ $transferencia->fecha_completada->format('d/m/Y H:i:s') }}</dd>
                                @endif


                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ubicaciones --}}
            <div class="row">
                {{-- Origen --}}
                <div class="col-md-6">
                    <div class="card card-outline card-info">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-map-marker-alt"></i> Ubicación Origen</h3>
                        </div>
                        <div class="card-body">
                            <dl>
                                <dt>Bodega</dt>
                                <dd><i class="fas fa-warehouse"></i> {{ $transferencia->bodegaOrigen->nombre }}</dd>

                                @if ($transferencia->ubicacionOrigen)
                                    <dt>Ubicación</dt>
                                    <dd>{{ ucfirst($transferencia->ubicacionOrigen->tipo) }} -
                                        {{ $transferencia->ubicacionOrigen->nombre_principal }}</dd>
                                @endif

                                @if ($transferencia->subdivisionPerchaOrigen)
                                    <dt>Subdivisión de Percha</dt>
                                    <dd>{{ $transferencia->subdivisionPerchaOrigen->nombre }}</dd>
                                @endif

                                @if ($transferencia->fila_origen_id)
                                    <dt>Fila</dt>
                                    <dd>Fila {{ $transferencia->fila_origen_id }}</dd>
                                @endif

                                @if ($transferencia->cajonOrigen)
                                    <dt>Cajón</dt>
                                    <dd>{{ $transferencia->cajonOrigen->nombre_cajon }}</dd>
                                @endif

                                @if ($transferencia->subdivision_origen)
                                    <dt>Subdivisión</dt>
                                    <dd>{{ $transferencia->subdivision_origen }}</dd>
                                @endif
                            </dl>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Ruta completa:</strong><br>
                                {{ $transferencia->bodegaOrigen->nombre }}
                                @if ($transferencia->ubicacionOrigen)
                                    > {{ ucfirst($transferencia->ubicacionOrigen->tipo) }} -
                                    {{ $transferencia->ubicacionOrigen->nombre_principal }}
                                @endif
                                @if ($transferencia->subdivisionPerchaOrigen)
                                    > {{ $transferencia->subdivisionPerchaOrigen->nombre }}
                                @endif
                                @if ($transferencia->fila_origen_id)
                                    > Fila {{ $transferencia->fila_origen_id }}
                                @endif
                                @if ($transferencia->cajonOrigen)
                                    > {{ $transferencia->cajonOrigen->nombre_cajon }}
                                @endif
                                @if ($transferencia->subdivision_origen)
                                    > {{ $transferencia->subdivision_origen }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Destino --}}
                <div class="col-md-6">
                    <div class="card card-outline card-success">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-map-marked-alt"></i> Ubicación Destino</h3>
                        </div>
                        <div class="card-body">
                            <dl>
                                <dt>Bodega</dt>
                                <dd><i class="fas fa-warehouse"></i> {{ $transferencia->bodegaDestino->nombre }}</dd>

                                @if ($transferencia->ubicacionDestino)
                                    <dt>Ubicación</dt>
                                    <dd>{{ ucfirst($transferencia->ubicacionDestino->tipo) }} -
                                        {{ $transferencia->ubicacionDestino->nombre_principal }}</dd>
                                @endif

                                @if ($transferencia->subdivisionPerchaDestino)
                                    <dt>Subdivisión de Percha</dt>
                                    <dd>{{ $transferencia->subdivisionPerchaDestino->nombre }}</dd>
                                @endif

                                @if ($transferencia->fila_destino_id)
                                    <dt>Fila</dt>
                                    <dd>Fila {{ $transferencia->fila_destino_id }}</dd>
                                @endif

                                @if ($transferencia->cajonDestino)
                                    <dt>Cajón</dt>
                                    <dd>{{ $transferencia->cajonDestino->nombre_cajon }}</dd>
                                @endif

                                @if ($transferencia->subdivision_destino)
                                    <dt>Subdivisión</dt>
                                    <dd>{{ $transferencia->subdivision_destino }}</dd>
                                @endif
                            </dl>

                            <div class="alert alert-success">
                                <i class="fas fa-info-circle"></i>
                                <strong>Ruta completa:</strong><br>
                                {{ $transferencia->bodegaDestino->nombre }}
                                @if ($transferencia->ubicacionDestino)
                                    > {{ ucfirst($transferencia->ubicacionDestino->tipo) }} -
                                    {{ $transferencia->ubicacionDestino->nombre_principal }}
                                @endif
                                @if ($transferencia->subdivisionPerchaDestino)
                                    > {{ $transferencia->subdivisionPerchaDestino->nombre }}
                                @endif
                                @if ($transferencia->fila_destino_id)
                                    > Fila {{ $transferencia->fila_destino_id }}
                                @endif
                                @if ($transferencia->cajonDestino)
                                    > {{ $transferencia->cajonDestino->nombre_cajon }}
                                @endif
                                @if ($transferencia->subdivision_destino)
                                    > {{ $transferencia->subdivision_destino }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel de Acciones --}}
        <div class="col-md-4">



        </div>
    </div>
@stop

@section('css')
    <style>
        .badge-lg {
            font-size: 1.2rem;
            padding: 0.5rem 1rem;
        }

        .timeline {
            margin: 0;
        }
    </style>
@stop

@section('js')
    <script>
        const transferenciaId = {{ $transferencia->id }};

        function aprobarTransferencia() {
            Swal.fire({
                title: '¿Aprobar Transferencia?',
                html: `
                    <div class="form-group text-left">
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
                        url: `/admin/transferencias/${transferenciaId}/aprobar`,
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        data: result.value,
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Aprobada',
                                text: response.message,
                                showConfirmButton: false,
                                timer: 2000
                            }).then(() => location.reload());
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Error al aprobar'
                            });
                        }
                    });
                }
            });
        }

        function rechazarTransferencia() {
            Swal.fire({
                title: '¿Rechazar Transferencia?',
                html: `
                    <div class="form-group text-left">
                        <label>Motivo del rechazo *</label>
                        <textarea id="motivo_rechazo" class="form-control" rows="3" placeholder="Ingrese el motivo..." required></textarea>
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
                        url: `/admin/transferencias/${transferenciaId}/rechazar`,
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
                            }).then(() => location.reload());
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Error al rechazar'
                            });
                        }
                    });
                }
            });
        }

        function completarTransferencia() {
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
                        url: `/admin/transferencias/${transferenciaId}/completar`,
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
                            }).then(() => location.reload());
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Error al completar'
                            });
                        }
                    });
                }
            });
        }

        function cancelarTransferencia() {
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
                        url: `/admin/transferencias/${transferenciaId}/cancelar`,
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
                            }).then(() => location.reload());
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: xhr.responseJSON?.message || 'Error al cancelar'
                            });
                        }
                    });
                }
            });
        }
    </script>
@stop
