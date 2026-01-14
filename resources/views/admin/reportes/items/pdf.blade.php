<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Reporte de Items</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }

        .info-box {
            background: #f4f4f4;
            padding: 10px;
            margin: 15px 0;
            border-left: 4px solid #007bff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        th {
            background: #007bff;
            color: white;
            padding: 8px;
            text-align: left;
            font-size: 9px;
        }

        td {
            padding: 6px;
            border-bottom: 1px solid #ddd;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .totales {
            background: #e7f3ff;
            font-weight: bold;
            border-top: 2px solid #007bff;
        }

        .resumen-box {
            display: inline-block;
            width: 48%;
            padding: 10px;
            margin: 5px;
            border: 1px solid #ddd;
            background: #f9f9f9;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>REPORTE DE ITEMS - {{ strtoupper($filtros['tipo_reporte']) }}</h1>
        <p>Sistema de Inventarios Sendero</p>
        <p>Período: {{ $filtros['fecha_desde'] }} al {{ $filtros['fecha_hasta'] }}</p>
        <p><small>Generado: {{ $fecha_generacion->format('d/m/Y H:i:s') }}</small></p>
    </div>

    @if ($filtros['tipo_reporte'] === 'movimientos' || $filtros['tipo_reporte'] === 'todos')
        <h2>Movimientos de Items</h2>

        <div class="info-box">
            <strong>Resumen:</strong><br>
            Total Movimientos: {{ $datos['movimientos']['resumen']['total_movimientos'] }}<br>
            Entradas: {{ number_format($datos['movimientos']['resumen']['entradas'], 2) }}<br>
            Salidas: {{ number_format($datos['movimientos']['resumen']['salidas'], 2) }}<br>
            Transferencias: {{ $datos['movimientos']['resumen']['transferencias'] }}
        </div>

        <table>
            <thead>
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
                @foreach ($datos['movimientos']['movimientos'] as $mov)
                    <tr>
                        <td>{{ $mov->fecha_movimiento->format('d/m/Y H:i') }}</td>
                        <td>{{ $mov->tipo_movimiento }}</td>
                        <td>{{ $mov->item->nombre }}</td>
                        <td>{{ number_format($mov->cantidad, 2) }}</td>
                        <td>{{ $mov->bodegaOrigen->nombre ?? '-' }}</td>
                        <td>{{ $mov->bodegaDestino->nombre ?? '-' }}</td>
                        <td>{{ $mov->usuario->name }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($filtros['tipo_reporte'] === 'todos')
            <div class="page-break"></div>
        @endif
    @endif

    @if ($filtros['tipo_reporte'] === 'stock' || $filtros['tipo_reporte'] === 'todos')
        <h2>Stock Actual de Items</h2>

        <div class="info-box">
            <strong>Resumen:</strong><br>
            Total Items: {{ $datos['stock']['total_items'] }}<br>
            Valor Total Inventario: ${{ number_format($datos['stock']['valor_total'], 2) }}
        </div>

        <table>
            <thead>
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
                @foreach ($datos['stock']['items'] as $item)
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
                        <tr style="font-size: 8px; color: #666;">
                            <td colspan="3"></td>
                            <td>└ {{ $inv->bodega->nombre }}</td>
                            <td>{{ number_format($inv->stock, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        @if ($filtros['tipo_reporte'] === 'todos')
            <div class="page-break"></div>
        @endif
    @endif

    @if ($filtros['tipo_reporte'] === 'rotacion' || $filtros['tipo_reporte'] === 'todos')
        <h2>Análisis de Rotación de Items</h2>

        <div class="info-box">
            <strong>Resumen:</strong><br>
            Total Entradas: {{ number_format($datos['rotacion']['total_entradas'], 2) }}<br>
            Total Salidas: {{ number_format($datos['rotacion']['total_salidas'], 2) }}
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Entradas</th>
                    <th>Salidas</th>
                    <th>Stock Prom.</th>
                    <th>Índice Rot.</th>
                    <th>Días Inv.</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($datos['rotacion']['items'] as $item)
                    <tr>
                        <td>{{ $item['item']->nombre }}</td>
                        <td>{{ number_format($item['entradas'], 2) }}</td>
                        <td>{{ number_format($item['salidas'], 2) }}</td>
                        <td>{{ number_format($item['stock_promedio'], 2) }}</td>
                        <td>{{ $item['rotacion'] }}</td>
                        <td>{{ $item['dias_inventario'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($filtros['tipo_reporte'] === 'todos')
            <div class="page-break"></div>
        @endif
    @endif

    @if ($filtros['tipo_reporte'] === 'despachos' || $filtros['tipo_reporte'] === 'todos')
        <h2>Despachos y Suministros</h2>

        <div class="info-box">
            <strong>Resumen:</strong><br>
            Total Items Despachados: {{ number_format($datos['despachos']['total_items_despachados'], 2) }}<br>
            Total Solicitudes: {{ $datos['despachos']['total_solicitudes'] }}
        </div>

        <h3>Top Items Despachados</h3>
        <table>
            <thead>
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
                @foreach ($datos['despachos']['despachos']->take(20) as $desp)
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
    @endif
</body>

</html>
