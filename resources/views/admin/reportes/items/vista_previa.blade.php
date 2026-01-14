<div class="container-fluid">
    <div class="alert alert-info">
        <strong>Tipo de Reporte:</strong> {{ strtoupper($filtros['tipo_reporte']) }}<br>
        <strong>Período:</strong> {{ $filtros['fecha_desde'] }} al {{ $filtros['fecha_hasta'] }}<br>
        <strong>Generado:</strong> {{ $fecha_generacion->format('d/m/Y H:i:s') }}
    </div>

    @if ($filtros['tipo_reporte'] === 'movimientos' || $filtros['tipo_reporte'] === 'todos')
        @php
            $movimientosData = $filtros['tipo_reporte'] === 'todos' ? $datos['movimientos'] : $datos;
        @endphp
        <div class="card mb-4">
            <div class="card-header bg-info">
                <h4 class="mb-0"><i class="fas fa-exchange-alt"></i> Movimientos de Items</h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3>{{ $movimientosData['resumen']['total_movimientos'] }}</h3>
                                <p>Total Movimientos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>{{ number_format($movimientosData['resumen']['entradas'], 2) }}</h3>
                                <p>Entradas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3>{{ number_format($movimientosData['resumen']['salidas'], 2) }}</h3>
                                <p>Salidas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3>{{ $movimientosData['resumen']['transferencias'] }}</h3>
                                <p>Transferencias</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Item</th>
                                <th>Cantidad</th>
                                <th>Bodega Origen</th>
                                <th>Bodega Destino</th>
                                <th>Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movimientosData['movimientos']->take(50) as $mov)
                                <tr>
                                    <td>{{ $mov->fecha_movimiento->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span
                                            class="badge badge-{{ $mov->tipo_movimiento === 'ENTRADA' ? 'success' : ($mov->tipo_movimiento === 'SALIDA' ? 'danger' : 'warning') }}">
                                            {{ $mov->tipo_movimiento }}
                                        </span>
                                    </td>
                                    <td>{{ $mov->item->nombre }}</td>
                                    <td>{{ number_format($mov->cantidad, 2) }}</td>
                                    <td>{{ $mov->bodegaOrigen->nombre ?? '-' }}</td>
                                    <td>{{ $mov->bodegaDestino->nombre ?? '-' }}</td>
                                    <td>{{ $mov->usuario->name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($movimientosData['movimientos']->count() > 50)
                        <p class="text-muted text-center mt-2">
                            <em>Mostrando los primeros 50 registros de {{ $movimientosData['movimientos']->count() }}
                                totales</em>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if ($filtros['tipo_reporte'] === 'stock' || $filtros['tipo_reporte'] === 'todos')
        @php
            $stockData = $filtros['tipo_reporte'] === 'todos' ? $datos['stock'] : $datos;
        @endphp
        <div class="card mb-4">
            <div class="card-header bg-success">
                <h4 class="mb-0"><i class="fas fa-boxes"></i> Stock Actual de Items</h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3>{{ $stockData['total_items'] }}</h3>
                                <p>Total Items</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>${{ number_format($stockData['valor_total'], 2) }}</h3>
                                <p>Valor Total Inventario</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>Código</th>
                                <th>Item</th>
                                <th>Categoría</th>
                                <th>Marca</th>
                                <th>Stock Total</th>
                                <th>Precio Unit.</th>
                                <th>Valor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stockData['items'] as $item)
                                <tr>
                                    <td>{{ $item['item']->codigo }}</td>
                                    <td>{{ $item['item']->nombre }}</td>
                                    <td>{{ $item['item']->categoria->nombre }}</td>
                                    <td>{{ $item['item']->marca->nombre }}</td>
                                    <td>{{ number_format($item['stock_total'], 2) }}</td>
                                    <td>${{ number_format($item['item']->precio, 2) }}</td>
                                    <td>${{ number_format($item['stock_total'] * $item['item']->precio, 2) }}</td>
                                </tr>
                                @foreach ($item['stock_por_bodega'] as $inv)
                                    <tr class="bg-light text-muted" style="font-size: 0.85em;">
                                        <td colspan="3"></td>
                                        <td>└ {{ $inv->bodega->nombre }}</td>
                                        <td>{{ number_format($inv->stock, 2) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if ($filtros['tipo_reporte'] === 'rotacion' || $filtros['tipo_reporte'] === 'todos')
        @php
            $rotacionData = $filtros['tipo_reporte'] === 'todos' ? $datos['rotacion'] : $datos;
        @endphp
        <div class="card mb-4">
            <div class="card-header bg-warning">
                <h4 class="mb-0"><i class="fas fa-sync-alt"></i> Análisis de Rotación de Items</h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>{{ number_format($rotacionData['total_entradas'], 2) }}</h3>
                                <p>Total Entradas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3>{{ number_format($rotacionData['total_salidas'], 2) }}</h3>
                                <p>Total Salidas</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>Item</th>
                                <th>Entradas</th>
                                <th>Salidas</th>
                                <th>Stock Promedio</th>
                                <th>Índice Rotación</th>
                                <th>Días Inventario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rotacionData['items'] as $item)
                                <tr>
                                    <td>{{ $item['item']->nombre }}</td>
                                    <td>{{ number_format($item['entradas'], 2) }}</td>
                                    <td>{{ number_format($item['salidas'], 2) }}</td>
                                    <td>{{ number_format($item['stock_promedio'], 2) }}</td>
                                    <td>
                                        <span
                                            class="badge badge-{{ $item['rotacion'] > 2 ? 'success' : ($item['rotacion'] > 1 ? 'warning' : 'danger') }}">
                                            {{ $item['rotacion'] }}
                                        </span>
                                    </td>
                                    <td>{{ $item['dias_inventario'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if ($filtros['tipo_reporte'] === 'despachos' || $filtros['tipo_reporte'] === 'todos')
        @php
            $despachosData = $filtros['tipo_reporte'] === 'todos' ? $datos['despachos'] : $datos;
        @endphp
        <div class="card mb-4">
            <div class="card-header bg-danger">
                <h4 class="mb-0"><i class="fas fa-truck"></i> Despachos y Suministros</h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3>{{ number_format($despachosData['total_items_despachados'], 2) }}</h3>
                                <p>Total Items Despachados</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3>{{ $despachosData['total_solicitudes'] }}</h3>
                                <p>Total Solicitudes</p>
                            </div>
                        </div>
                    </div>
                </div>

                <h5>Top Items Despachados</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>Código</th>
                                <th>Item</th>
                                <th>Total Despachado</th>
                                <th>Nº Solicitudes</th>
                                <th>Usuarios</th>
                                <th>Departamentos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($despachosData['despachos']->take(20) as $desp)
                                <tr>
                                    <td>{{ $desp->codigo }}</td>
                                    <td>{{ $desp->nombre }}</td>
                                    <td>{{ number_format($desp->total_despachado, 2) }}</td>
                                    <td>{{ $desp->total_solicitudes }}</td>
                                    <td>{{ $desp->usuarios_distintos }}</td>
                                    <td>{{ $desp->departamentos_distintos }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
