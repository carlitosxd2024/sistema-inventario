<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Reporte</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            margin: 15px;
        }

        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #333;
            padding-bottom: 8px;
        }

        .header h1 {
            margin: 5px 0;
            font-size: 16px;
        }

        .filtros {
            background-color: #f5f5f5;
            padding: 8px;
            margin-bottom: 12px;
            border: 1px solid #ddd;
        }

        .filtros p {
            margin: 2px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 8px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 4px;
            text-align: left;
        }

        th {
            background-color: #333;
            color: white;
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-muted {
            color: #999;
        }

        .badge {
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
            display: inline-block;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-danger {
            background-color: #dc3545;
            color: white;
        }

        .badge-primary {
            background-color: #007bff;
            color: white;
        }

        .badge-info {
            background-color: #17a2b8;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: black;
        }

        .badge-secondary {
            background-color: #6c757d;
            color: white;
        }

        .badge-light {
            background-color: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
        }

        .totales {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 7px;
            color: #666;
        }

        .resumen {
            display: table;
            width: 100%;
            margin-bottom: 12px;
        }

        .resumen-item {
            display: table-cell;
            width: 25%;
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
        }

        .resumen-valor {
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }

        .resumen-label {
            font-size: 8px;
            color: #666;
        }
    </style>
</head>

<body>
    {{-- Encabezado --}}
    <div class="header">
        <h1>REPORTE</h1>
        <p>Generado el: {{ date('d/m/Y H:i:s') }} | Usuario: {{ auth()->user()->name }}</p>
    </div>

    {{-- Filtros Aplicados --}}
    <div class="filtros">
        <strong>Filtros Aplicados:</strong>
        <p><strong>Período:</strong> {{ date('d/m/Y', strtotime($filtros['fecha_desde'])) }} -
            {{ date('d/m/Y', strtotime($filtros['fecha_hasta'])) }}</p>
        @if (isset($filtros['tipo_documento']))
            <p><strong>Tipo de Documento:</strong> {{ $filtros['tipo_documento'] }}</p>
        @endif
        @if (isset($filtros['item']))
            <p><strong>Item:</strong> {{ $filtros['item'] }}</p>
        @endif
        @if (isset($filtros['bodega']))
            <p><strong>Bodega:</strong> {{ $filtros['bodega'] }}</p>
        @endif
        @if (isset($filtros['categoria']))
            <p><strong>Categoría:</strong> {{ $filtros['categoria'] }}</p>
        @endif
        @if (isset($filtros['marca']))
            <p><strong>Marca:</strong> {{ $filtros['marca'] }}</p>
        @endif
    </div>

    {{-- Resumen --}}
   {{-- <div class="resumen">
        <div class="resumen-item">
            <div class="resumen-valor">{{ number_format($totales['total_entradas'], 0) }}</div>
            <div class="resumen-label">TOTAL ENTRADAS</div>
        </div>
        <div class="resumen-item">
            <div class="resumen-valor">{{ number_format($totales['total_salidas'], 0) }}</div>
            <div class="resumen-label">TOTAL SALIDAS</div>
        </div>
        <div class="resumen-item">
            <div class="resumen-valor">${{ number_format($totales['valor_entradas'], 2) }}</div>
            <div class="resumen-label">VALOR ENTRADAS</div>
        </div>
        <div class="resumen-item">
            <div class="resumen-valor">${{ number_format($totales['valor_salidas'], 2) }}</div>
            <div class="resumen-label">VALOR SALIDAS</div>
        </div>
    </div>

    {{-- Tabla de Movimientos --}}
    <table>
        <thead>
            <tr>
                <th style="width: 7%;">Fecha</th>
                <th style="width: 5%;">Tipo</th>
                <th style="width: 7%;">N° Doc</th>
                <th style="width: 6%;">Código</th>
                <th style="width: 15%;">Item</th>
                <th style="width: 8%;">Categoría</th>
                <th style="width: 8%;">Marca</th>
                <th style="width: 10%;">Bodega Ori.</th>
                <th style="width: 10%;">Bodega Dest.</th>
                <th style="width: 5%;">Cant.</th>
                <th style="width: 5%;">Stock Ant.</th>
                <th style="width: 5%;">Stock Act.</th>
                <th style="width: 6%;">P.Unit.</th>
                <th style="width: 6%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalCantidad = 0;
                $totalSubtotal = 0;
            @endphp

            @foreach ($movimientos as $grupo)
                @php
                    // Obtener el primer elemento del grupo correctamente
                    if ($grupo instanceof \Illuminate\Support\Collection) {
                        $mov = $grupo->first();
                    } else {
                        $mov = $grupo;
                    }

                    $esTransferencia = ($mov['tipo_documento'] ?? '') === 'TRF';
                    $mostrarStock = ($mov['tipo_documento'] ?? '') !== 'TEMP';

                    // Acumular totales
                    $totalCantidad += $mov['cantidad'] ?? 0;
                    $totalSubtotal += $mov['subtotal'] ?? 0;
                @endphp
                <tr>
                    {{-- Fecha --}}
                    <td class="text-center">
                        @if (isset($mov['fecha_movimiento']))
                            {{ is_object($mov['fecha_movimiento']) ? $mov['fecha_movimiento']->format('d/m/Y') : date('d/m/Y', strtotime($mov['fecha_movimiento'])) }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Tipo Documento --}}
                    <td class="text-center">
                        @php
                            $tipoDoc = $mov['tipo_documento'] ?? 'N/A';
                            $badgeClass = match ($tipoDoc) {
                                'REQC' => 'badge-info',
                                'REQI' => 'badge-info',
                                'OP' => 'badge-primary',
                                'TRF' => 'badge-warning',
                                'TEMP' => 'badge-secondary',
                                default => 'badge-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $tipoDoc }}</span>
                    </td>

                    {{-- N° Documento --}}
                    <td>{{ $mov['numero_documento'] ?? 'N/A' }}</td>

                    {{-- Código Item --}}
                    <td><strong>{{ $mov['item_codigo'] ?? 'N/A' }}</strong></td>

                    {{-- Nombre Item --}}
                    <td>
                        @if (isset($mov['item_nombre']))
                            {{ strlen($mov['item_nombre']) > 25 ? substr($mov['item_nombre'], 0, 25) . '...' : $mov['item_nombre'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Categoría --}}
                    <td>
                        @if (isset($mov['categoria']))
                            {{ strlen($mov['categoria']) > 15 ? substr($mov['categoria'], 0, 15) . '...' : $mov['categoria'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Marca --}}
                    <td>
                        @if (isset($mov['marca']))
                            {{ strlen($mov['marca']) > 15 ? substr($mov['marca'], 0, 15) . '...' : $mov['marca'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Bodega Origen --}}
                    <td>
                        @if (isset($mov['bodega']))
                            {{ strlen($mov['bodega']) > 18 ? substr($mov['bodega'], 0, 18) . '...' : $mov['bodega'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Bodega Destino --}}
                    <td>
                        @if ($esTransferencia && isset($mov['bodega_destino']))
                            {{ strlen($mov['bodega_destino']) > 18 ? substr($mov['bodega_destino'], 0, 18) . '...' : $mov['bodega_destino'] }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>

                    {{-- Cantidad --}}
                    <td class="text-right">{{ number_format($mov['cantidad'] ?? 0, 0) }}</td>

                    {{-- Stock Anterior --}}
                    <td class="text-center">
                        @if ($mostrarStock && isset($mov['stock_anterior']))
                            <span class="badge badge-light">{{ number_format($mov['stock_anterior'], 0) }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>

                    {{-- Stock Actual --}}
                    <td class="text-center">
                        @if ($mostrarStock && isset($mov['stock_actual']))
                            @php
                                $stockActual = $mov['stock_actual'];
                                $stockClass =
                                    $stockActual <= 0
                                        ? 'badge-danger'
                                        : ($stockActual < 10
                                            ? 'badge-warning'
                                            : 'badge-success');
                            @endphp
                            <span class="badge {{ $stockClass }}">{{ number_format($stockActual, 0) }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>

                    {{-- Precio Unitario --}}
                    <td class="text-right">${{ number_format($mov['precio_unitario'] ?? 0, 2) }}</td>

                    {{-- Subtotal --}}
                    <td class="text-right">${{ number_format($mov['subtotal'] ?? 0, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="totales">
            <tr>
                <td colspan="9" class="text-right"><strong>TOTALES:</strong></td>
                <td class="text-right"><strong>{{ number_format($totalCantidad, 0) }}</strong></td>
                <td colspan="2"></td>
                <td></td>
                <td class="text-right"><strong>${{ number_format($totalSubtotal, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    {{-- Footer --}}
    <div class="footer">
        <p>Sistema de Gestión de Inventarios</p>
    </div>
</body>

</html>
