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
                                {{-- STOCK ACTUAL --}}
                                <div class="col-md-3 text-center">
                                    <h5>Stock Actual</h5>
                                    @php
                                        $stockTotal = $inventario->stock;
                                        $stockDevolucion = $inventario->stock_devolucion ?? 0;
                                        $stockReal = $stockTotal - $stockDevolucion;
                                        $stockReal = $stockReal < 0 ? 0 : $stockReal;

                                        // Determinar clase del badge según stock real
                                        if ($stockReal <= 0) {
                                            $badgeClass = 'badge-danger';
                                        } elseif ($stockReal <= 10) {
                                            $badgeClass = 'badge-warning';
                                        } else {
                                            $badgeClass = 'badge-success';
                                        }
                                    @endphp

                                    <h1>
                                        <span class="badge {{ $badgeClass }}" style="font-size: 2rem;">
                                            {{ $stockReal }}
                                        </span>
                                    </h1>

                                    {{-- Mostrar stock de devolución si existe --}}
                                    @if ($stockDevolucion > 0)
                                        <div class="mt-2">
                                            <span class="badge badge-warning-devolucion"
                                                style="font-size: 0.9rem; padding: 8px 12px;" data-toggle="tooltip"
                                                title="Items devueltos pendientes de revisión">
                                                <i class="fas fa-undo-alt"></i> {{ $stockDevolucion }} devueltos
                                            </span>
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            Stock total en bodega: {{ $stockTotal }}
                                        </small>
                                    @endif
                                </div>

                                {{-- ESTADO DEL STOCK --}}
                                <div class="col-md-3 text-center">
                                    <h5>Estado del Stock</h5>
                                    <h3>
                                        @if ($stockReal <= 0)
                                            <span class="badge badge-danger">Sin Stock</span>
                                        @elseif($stockReal <= 10)
                                            <span class="badge badge-warning">Stock Bajo</span>
                                        @else
                                            <span class="badge badge-success">Disponible</span>
                                        @endif
                                    </h3>

                                    @if ($stockDevolucion > 0 && $stockReal <= 0)
                                        <small class="text-muted d-block mt-2">
                                            <i class="fas fa-info-circle"></i>
                                            Solo hay stock de devolución
                                        </small>
                                    @endif
                                </div>

                                {{-- ESTADO DEL REGISTRO --}}
                                <div class="col-md-3 text-center">
                                    <h5>Estado del Registro</h5>
                                    <h3>
                                        <span class="badge {{ $inventario->estado ? 'badge-success' : 'badge-danger' }}">
                                            {{ $inventario->estado ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </h3>
                                </div>

                                {{-- FECHA DE REGISTRO --}}
                                <div class="col-md-3 text-center">
                                    <h5>Fecha de Registro</h5>
                                    <p class="mt-2">
                                        <i class="fas fa-calendar"></i>
                                        {{ $inventario->created_at->format('d/m/Y') }}<br>
                                        <small class="text-muted">{{ $inventario->created_at->diffForHumans() }}</small>
                                    </p>
                                </div>
                            </div>

                            {{-- DESGLOSE DE STOCK (si hay devolución) --}}
                            @if ($stockDevolucion > 0)
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="alert alert-info">
                                            <h6 class="mb-2"><i class="fas fa-info-circle"></i> <b>Desglose de Stock:</b>
                                            </h6>
                                            <ul class="mb-0">
                                                <li><strong>Stock Disponible:</strong> {{ $stockReal }} unidades</li>
                                                <li><strong>Stock de Devolución:</strong> {{ $stockDevolucion }} unidades
                                                    <small class="text-muted">(pendientes de revisión)</small></li>
                                                <li><strong>Stock Total en Bodega:</strong> {{ $stockTotal }} unidades
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            @endif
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
        /* Estilos base */
        .table-borderless th {
            font-weight: 600;
            color: #495057;
            word-wrap: break-word;
        }

        .table-borderless td {
            word-wrap: break-word;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .card {
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
        }

        .badge {
            padding: 8px 12px;
            word-wrap: break-word;
            white-space: normal;
            display: inline-block;
            max-width: 100%;
        }

        /* Badge de devolución */
        .badge-warning-devolucion {
            background-color: #ff9800 !important;
            color: white !important;
            border: 2px solid #f57c00;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-warning-devolucion i {
            font-size: 0.85em;
        }

        /* Badge de coordenada completa */
        .badge-dark {
            font-size: 0.85rem;
            line-height: 1.5;
            padding: 10px;
        }

        /* Tabla responsiva */
        .table-borderless {
            table-layout: fixed;
            width: 100%;
        }

        .table-borderless th,
        .table-borderless td {
            padding: 0.5rem;
            vertical-align: top;
        }

        /* Contenedor de stock */
        .badge[style*="font-size: 2rem"] {
            font-size: 1.8rem !important;
            padding: 15px 20px;
        }

        /* Alert de desglose */
        .alert-info ul {
            padding-left: 20px;
        }

        .alert-info li {
            margin-bottom: 5px;
        }

        /* Responsive para tablets */
        @media (max-width: 992px) {
            .col-md-6 {
                margin-bottom: 1rem;
            }

            .badge-dark {
                font-size: 0.75rem;
            }

            .table-borderless th {
                width: 35%;
            }

            .table-borderless td {
                width: 65%;
            }

            h5 {
                font-size: 1rem;
            }

            .badge[style*="font-size: 2rem"] {
                font-size: 1.5rem !important;
                padding: 10px 15px;
            }

            .badge-warning-devolucion {
                font-size: 0.8rem !important;
            }
        }

        /* Responsive para móviles */
        @media (max-width: 768px) {
            .col-md-3 {
                margin-bottom: 1.5rem;
            }

            .badge-dark {
                font-size: 0.7rem;
                padding: 8px;
                line-height: 1.3;
            }

            .table-borderless {
                font-size: 0.9rem;
            }

            .table-borderless th {
                width: 40%;
                font-size: 0.85rem;
            }

            .table-borderless td {
                width: 60%;
                font-size: 0.85rem;
            }

            h1 {
                font-size: 1.5rem;
            }

            h3 {
                font-size: 1.2rem;
            }

            h5 {
                font-size: 0.95rem;
            }

            .badge[style*="font-size: 2rem"] {
                font-size: 1.3rem !important;
                padding: 8px 12px;
            }

            .badge-warning-devolucion {
                font-size: 0.75rem !important;
                padding: 6px 10px !important;
            }

            .card-header h5 {
                font-size: 0.9rem;
            }

            .btn-sm {
                font-size: 0.8rem;
                padding: 0.35rem 0.6rem;
            }
        }

        /* Responsive para móviles pequeños */
        @media (max-width: 576px) {

            .table-borderless th,
            .table-borderless td {
                display: block;
                width: 100% !important;
                padding: 0.3rem;
            }

            .table-borderless th {
                font-weight: bold;
                padding-bottom: 0.2rem;
                border-bottom: none;
            }

            .table-borderless td {
                padding-top: 0;
                padding-bottom: 0.8rem;
                border-bottom: 1px solid #dee2e6;
            }

            .table-borderless tr {
                display: block;
                margin-bottom: 1rem;
            }

            .badge-dark {
                font-size: 0.65rem;
                padding: 6px;
                line-height: 1.2;
            }

            .card-body {
                padding: 0.75rem;
            }

            .badge[style*="font-size: 2rem"] {
                font-size: 1.2rem !important;
                padding: 6px 10px;
            }

            .badge-warning-devolucion {
                font-size: 0.7rem !important;
                padding: 5px 8px !important;
            }

            .col-md-3.text-center h5 {
                font-size: 0.85rem;
                margin-bottom: 0.5rem;
            }

            .card-header .card-title {
                font-size: 0.85rem;
            }

            .btn-light {
                font-size: 0.75rem;
                padding: 0.25rem 0.5rem;
            }

            .alert-info {
                font-size: 0.85rem;
            }
        }

        /* Ajustes específicos para el badge de coordenada */
        .badge-dark {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Tooltip para coordenadas largas en móvil */
        @media (max-width: 576px) {
            .badge-dark {
                white-space: normal;
                overflow: visible;
                text-overflow: initial;
            }
        }

        /* Asegurar que las cards no se salgan */
        .card {
            overflow: hidden;
        }

        .card-body {
            overflow-x: auto;
        }

        /* Mejorar legibilidad en móviles */
        @media (max-width: 576px) {
            body {
                font-size: 14px;
            }

            .content-wrapper {
                padding: 0.5rem;
            }
        }

        /* Ajuste para el contenedor principal */
        @media (max-width: 768px) {
            .content-header h1 {
                font-size: 1.3rem;
            }

            .content-header {
                padding: 0.5rem 1rem;
            }
        }

        /* Mejorar espaciado en sección de stock */
        .row>[class*='col-'] {
            margin-bottom: 1rem;
        }

        @media (min-width: 768px) {
            .row>[class*='col-'].text-center:last-child {
                margin-bottom: 0;
            }
        }

        /* Asegurar que los badges sean legibles */
        .badge {
            min-width: fit-content;
        }

        /* Ajuste para tablas en cards pequeñas */
        .card-body table {
            margin-bottom: 0;
        }

        /* Prevenir overflow en el header */
        .card-header {
            overflow: hidden;
        }

        .card-title {
            margin-bottom: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (max-width: 576px) {
            .card-title {
                white-space: normal;
            }
        }
    </style>
@stop

@section('js')
    <script>
        // Activar tooltips de Bootstrap
        $(function() {
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
@stop
