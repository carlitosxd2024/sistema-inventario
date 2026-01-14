{{-- resources/views/admin/reportes/items/vista_previa.blade.php --}}

{{-- Tarjetas de Resumen --}}
<div class="row mb-3">
    <div class="col-md-3">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ number_format($totales['total_entradas'], 2) }}</h3>
                <p>Total Entradas</p>
            </div>
            <div class="icon">
                <i class="fas fa-arrow-down"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>{{ number_format($totales['total_salidas'], 2) }}</h3>
                <p>Total Salidas</p>
            </div>
            <div class="icon">
                <i class="fas fa-arrow-up"></i>
            </div>
        </div>
    </div>
</div>

{{-- Tabla de Movimientos --}}
<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover">
        <thead class="bg-dark">
            <tr>
                <th>Fecha</th>
                <th>Tipo Doc.</th>
                <th>Número</th>
                <th>Tipo Mov.</th>
                <th>Item</th>
                <th>Categoría</th>
                <th>Marca</th>
                <th>Cantidad</th>
                <th>Bodega</th>
                <th>Departamento</th>
                <th>Usuario</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movimientos as $mov)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($mov['fecha_movimiento'])->format('d/m/Y H:i') }}</td>
                    <td>
                        {{-- 🔥 UN SOLO COLOR PARA TODOS LOS TIPOS DE DOCUMENTO --}}
                        <span class="badge badge-primary">{{ $mov['tipo_documento'] }}</span>
                    </td>
                    <td>{{ $mov['numero_documento'] }}</td>
                    <td>
                        @if ($mov['tipo_movimiento'] == 'ENTRADA')
                            <span class="badge badge-success">ENTRADA</span>
                        @elseif($mov['tipo_movimiento'] == 'SALIDA')
                            <span class="badge badge-danger">SALIDA</span>
                        @elseif($mov['tipo_movimiento'] == 'TRANSFERENCIA_INTERNA' || $mov['tipo_movimiento'] == 'TRANSFERENCIA_BODEGA')
                            {{-- 🔥 UN SOLO COLOR PARA AMBAS TRANSFERENCIAS --}}
                            <span class="badge badge-info">
                                {{ $mov['tipo_movimiento'] == 'TRANSFERENCIA_INTERNA' ? 'TRANSF. INTERNA' : 'TRANSF. BODEGA' }}
                            </span>
                        @else
                            <span class="badge badge-secondary">{{ $mov['tipo_movimiento'] }}</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $mov['item_codigo'] }}</strong><br>
                        <small>{{ $mov['item_nombre'] }}</small>
                    </td>
                    <td>{{ $mov['categoria'] }}</td>
                    <td>{{ $mov['marca'] }}</td>
                    <td class="text-center">
                        <strong>{{ number_format($mov['cantidad'], 0) }}</strong>
                    </td>
                    <td>
                        {{ $mov['bodega'] }}
                        @if (isset($mov['bodega_destino']))
                            <br><small class="text-muted">→ {{ $mov['bodega_destino'] }}</small>
                        @endif
                    </td>
                    <td>{{ $mov['departamento'] }}</td>
                    <td>{{ $mov['usuario'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center">
                        <i class="fas fa-inbox"></i> No hay movimientos para mostrar
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot class="bg-light">
            <tr>
                <th colspan="7" class="text-right">TOTALES:</th>
                <th class="text-center">
                    <span class="text-success">↓ {{ number_format($totales['total_entradas'], 2) }}</span>
                    /
                    <span class="text-danger">↑ {{ number_format($totales['total_salidas'], 2) }}</span>
                </th>
                <th colspan="3"></th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="alert alert-info mt-3">
    <i class="fas fa-info-circle"></i>
    <strong>Total de registros encontrados:</strong> {{ $movimientos->count() }}
</div>
