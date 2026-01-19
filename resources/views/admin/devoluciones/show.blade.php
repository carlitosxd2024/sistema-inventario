@extends('adminlte::page')

@section('title', 'Detalle de Devolución')

@section('content_header')
    <h1><i class="fas fa-file-alt"></i> Detalle de Devolución</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary">

                {{-- HEADER --}}
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <strong>{{ $devolucion->codigo }}</strong>
                    </h3>

                    <div>
                      

                        <a href="{{ route('admin.devoluciones.index') }}"  class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                {{-- BODY --}}
                <div class="card-body">
                    <div class="row">
                        {{-- COLUMNA IZQUIERDA --}}
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="40%">REQI Asociado:</th>
                                    <td>
                                        <span class="badge badge-info">
                                            {{ $devolucion->solicitudSuministro->codigo }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Fecha Devolución:</th>
                                    <td>{{ $devolucion->fecha_devolucion->format('d/m/Y') }}</td>
                                </tr>
                                <tr>
                                    <th>Solicitante:</th>
                                    <td>{{ $devolucion->usuario->name }}</td>
                                </tr>
                                <tr>
                                    <th>Departamento:</th>
                                    <td>{{ $devolucion->usuario->departamento->nombre ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>

                        {{-- COLUMNA DERECHA --}}
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <th width="40%">Estado:</th>
                                    <td>
                                        @switch($devolucion->estado)
                                            @case('En Revisión')
                                                <span class="badge badge-secondary">
                                                    <i class="fas fa-clock"></i> EN REVISIÓN
                                                </span>
                                            @break

                                            @case('Procesado')
                                                <span class="badge badge-success">
                                                    <i class="fas fa-check-circle"></i> PROCESADO
                                                </span>
                                            @break

                                            @case('No Procesado')
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-times-circle"></i> NO PROCESADO
                                                </span>
                                            @break
                                        @endswitch
                                    </td>
                                </tr>

                                @if ($devolucion->responsable)
                                    <tr>
                                        <th>Procesado por:</th>
                                        <td>{{ $devolucion->responsable->name }}</td>
                                    </tr>
                                    <tr>
                                        <th>Fecha Proceso:</th>
                                        <td>{{ $devolucion->updated_at->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @endif

                                <tr>
                                    <th>Ítems:</th>
                                    <td>
                                        <span class="badge badge-primary">
                                            {{ $devolucion->detalles->count() }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- OBSERVACIÓN --}}
                    @if ($devolucion->observacion)
                        <div class="alert alert-info mt-3">
                            <strong>Observación:</strong>
                            <p class="mb-0">{{ $devolucion->observacion }}</p>
                        </div>
                    @endif

                    {{-- MENSAJES SEGÚN ESTADO --}}
                    @if ($devolucion->estado === 'Procesado')
                        <div class="alert alert-success mt-3">
                            <i class="fas fa-check-circle"></i>
                            Los ítems permanecen en la bodega de origen.
                        </div>
                    @endif

                    @if ($devolucion->estado === 'No Procesado')
                        <div class="alert alert-danger mt-3">
                            <i class="fas fa-warehouse"></i>
                            Los ítems fueron trasladados a <strong>BODEGA DEVOLUCIONES</strong>.
                        </div>
                    @endif

                    {{-- TABLA DETALLE --}}
                    <h5 class="mt-4 mb-3">
                        <i class="fas fa-box"></i> Detalle de Ítems
                    </h5>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-primary">
                                <tr>
                                    <th>Código</th>
                                    <th>Descripción</th>
                                    <th>Marca</th>
                                    <th>Unidad de medida</th>
                                    <th>Bodega Origen</th>
                                    <th class="text-center">Solicitada</th>
                                    <th class="text-center">Devuelta</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($devolucion->detalles as $detalle)
                                    <tr>
                                        <td>{{ $detalle->item->codigo }}</td>
                                        <td>
                                            <strong>{{ $detalle->item->nombre }}</strong><br>
                                            <small class="text-muted">{{ $detalle->item->modelo }}</small>
                                        </td>
                                        <td>{{ $detalle->item->marca->nombre ?? 'N/A' }}</td>
                                        <td>{{ $detalle->item->unidadMedida->nombre ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge badge-info">
                                                {{ $detalle->bodegaOrigen->nombre }}
                                            </span>
                                        </td>
                                        <td class="text-center">{{ $detalle->cantidad_solicitada }}</td>
                                        <td class="text-center text-danger">
                                            <strong>{{ $detalle->cantidad_devuelta }}</strong>
                                        </td>
                                        <td>{{ $detalle->motivo }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
@stop
