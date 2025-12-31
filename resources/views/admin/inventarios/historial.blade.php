@extends('adminlte::page')

@section('title', 'Historial de Movimientos')

@section('content_header')
    <h1><i class="fas fa-history"></i> Historial de Movimientos</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header bg-info">
            <h3 class="card-title">
                <i class="fas fa-box"></i>
                <strong>Item:</strong> {{ $item->codigo }} - {{ $item->nombre }}
            </h3>
            <div class="card-tools">
                <a href="{{ route('admin.inventarios.ubicacion') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
        <div class="card-body">
            @if ($movimientos->count() > 0)
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm">
                        <thead class="bg-primary">
                            <tr>
                                <th class="text-center" width="5%">#</th>
                                <th class="text-center" width="12%">Fecha</th>
                                <th class="text-center" width="10%">Usuario</th>
                                <th class="text-center" width="10%">Tipo</th>
                                <th class="text-center" width="28%">Ubicación Origen</th>
                                <th class="text-center" width="28%">Ubicación Destino</th>
                                <th class="text-center" width="7%">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movimientos as $mov)
                                <tr>
                                    <td class="text-center">{{ $loop->iteration }}</td>
                                    <td class="text-center">
                                        {{ $mov->created_at->format('d/m/Y') }}<br>
                                        <small class="text-muted">{{ $mov->created_at->format('H:i:s') }}</small>
                                    </td>
                                    <td class="text-center">{{ $mov->usuario->name ?? 'N/A' }}</td>
                                    <td class="text-center">
                                        @switch($mov->tipo_movimiento)
                                            @case('reubicacion')
                                                <span class="badge badge-info">
                                                    <i class="fas fa-exchange-alt"></i> Reubicación
                                                </span>
                                            @break

                                            @case('entrada')
                                                <span class="badge badge-success">
                                                    <i class="fas fa-arrow-down"></i> Entrada
                                                </span>
                                            @break

                                            @case('salida')
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-arrow-up"></i> Salida
                                                </span>
                                            @break

                                            @case('ajuste')
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-cog"></i> Ajuste
                                                </span>
                                            @break
                                        @endswitch
                                    </td>
                                    <td>
                                        <small>{{ $mov->ubicacion_origen_formateada }}</small>
                                    </td>
                                    <td>
                                        <small>{{ $mov->ubicacion_destino_formateada }}</small>
                                    </td>
                                    <td class="text-center">
                                        <strong>{{ $mov->cantidad }}</strong>
                                    </td>
                                </tr>
                                @if ($mov->observaciones)
                                    <tr>
                                        <td colspan="7" class="bg-light">
                                            <small><strong>Observaciones:</strong> {{ $mov->observaciones }}</small>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $movimientos->links() }}
                </div>
            @else
                <div class="text-center text-muted py-5">
                    <i class="fas fa-inbox fa-3x mb-3"></i><br>
                    <h5>No hay movimientos registrados para este item</h5>
                </div>
            @endif
        </div>
    </div>
@stop

@section('css')
    <style>
        .table-sm td,
        .table-sm th {
            padding: 0.5rem;
            font-size: 0.875rem;
        }
    </style>
@stop
