@extends('adminlte::page')

@section('title', 'Detalle de Inventario')

@section('content_header')
    <h1><i class="fas fa-info-circle"></i> <b>Detalle de Inventario</b></h1>
@stop

@section('content')

    {{-- ALERTAS --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header bg-info">
            <h3 class="card-title"><b>Información del Item en Inventario</b></h3>
            <div class="card-tools">
                <a href="{{ route('admin.inventarios.ubicacion') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                {{-- INFORMACIÓN DEL ITEM --}}
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-primary">
                            <h5 class="card-title mb-0"><i class="fas fa-box"></i> <b>Datos del Item</b></h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Código:</th>
                                    <td><strong>{{ $inventario->item->codigo }}</strong></td>
                                </tr>
                                <tr>
                                    <th>Nombre:</th>
                                    <td>{{ $inventario->item->nombre }}</td>
                                </tr>
                                <tr>
                                    <th>Descripción:</th>
                                    <td>{{ $inventario->item->descripcion ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Cantidad:</th>
                                    <td>{{ $inventario->item->cantidad ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Categoría:</th>
                                    <td>{{ $inventario->item->categoria->nombre ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Marca:</th>
                                    <td>{{ $inventario->item->marca->nombre ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Modelo:</th>
                                    <td>{{ $inventario->item->modelo ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Unidad de Medida:</th>
                                    <td>{{ $inventario->item->unidadMedida->nombre ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- UBICACIÓN DEL ITEM --}}
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-success">
                            <h5 class="card-title mb-0"><i class="fas fa-map-marker-alt"></i> <b>Ubicación</b></h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Bodega:</th>
                                    <td><strong>{{ $inventario->bodega->nombre }}</strong></td>
                                </tr>
                                <tr>
                                    <th>Dirección:</th>
                                    <td>{{ $inventario->bodega->direccion ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Ubicación:</th>
                                    <td>{{ $inventario->ubicacion->tipo ?? 'N/A' }} -
                                        {{ $inventario->ubicacion->nombre_principal }}</td>
                                </tr>
                                <tr>
                                    <th>Subdivisión:</th>
                                    <td>{{ $inventario->subdivisionPercha?->nombre ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Fila:</th>
                                    <td> {{ $inventario->fila_id ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Cajón:</th>
                                    <td>{{ $inventario->cajon->nombre_cajon ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Subdivision cajón:</th>
                                    <td>{{ $inventario->subdivision ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Coordenada Completa:</th>
                                    <td>
                                        <span class="badge badge-dark">
                                            {{ $inventario->bodega->nombre }} >
                                            {{ $inventario->ubicacion->tipo ?? 'N/A' }} -
                                            {{ $inventario->ubicacion->nombre_principal }} >
                                            {{ $inventario->subdivisionPercha?->nombre ?? 'N/A' }} >
                                            Fila {{ $inventario->fila_id ?? 'N/A' }} >
                                            {{ $inventario->cajon->nombre_cajon ?? 'N/A' }} >
                                            {{ $inventario->subdivision ?? 'N/A' }}


                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- STOCK E INFORMACIÓN ADICIONAL --}}
                <div class="col-md-12 mt-3">
                    <div class="card">
                        <div class="card-header bg-warning">
                            <h5 class="card-title mb-0"><i class="fas fa-chart-line"></i> <b>Stock y Estado</b></h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 text-center">
                                    <h5>Stock Actual</h5>
                                    <h1>
                                        <span class="badge {{ $inventario->stock_badge_class }}" style="font-size: 2rem;">
                                            {{ $inventario->stock }}
                                        </span>
                                    </h1>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h5>Estado del Stock</h5>
                                    <h3>
                                        @if ($inventario->stock <= 0)
                                            <span class="badge badge-danger">Sin Stock</span>
                                        @elseif($inventario->stock <= 10)
                                            <span class="badge badge-warning">Stock Bajo</span>
                                        @else
                                            <span class="badge badge-success">Disponible</span>
                                        @endif
                                    </h3>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h5>Estado del Registro</h5>
                                    <h3>
                                        <span class="badge {{ $inventario->estado ? 'badge-success' : 'badge-danger' }}">
                                            {{ $inventario->estado ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </h3>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h5>Fecha de Registro</h5>
                                    <p class="mt-2">
                                        <i class="fas fa-calendar"></i>
                                        {{ $inventario->created_at->format('d/m/Y') }}<br>
                                        <small class="text-muted">{{ $inventario->created_at->diffForHumans() }}</small>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- INFORMACIÓN DE AUDITORÍA --}}
                @if ($inventario->auditor)
                    <div class="col-md-12 mt-3">
                        <div class="card">
                            <div class="card-header bg-secondary">
                                <h5 class="card-title mb-0"><i class="fas fa-user-check"></i> <b>Información de
                                        Auditoría</b></h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <th width="20%">Registrado por:</th>
                                        <td>{{ $inventario->auditor->name }}</td>
                                        <th width="20%">Email:</th>
                                        <td>{{ $inventario->auditor->email }}</td>
                                    </tr>
                                    <tr>
                                        <th>Fecha de Registro:</th>
                                        <td>{{ $inventario->created_at->format('d/m/Y H:i:s') }}</td>
                                        <th>Última Actualización:</th>
                                        <td>{{ $inventario->updated_at->format('d/m/Y H:i:s') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif


            </div>
        </div>
    </div>



@stop

@section('css')
    <style>
        .table-borderless th {
            font-weight: 600;
            color: #495057;
        }

        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .badge {
            padding: 8px 12px;
        }
    </style>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            // Ocultar alertas automáticamente
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 5000);
        });
    </script>
@stop
