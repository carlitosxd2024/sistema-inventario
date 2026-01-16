<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Reporte</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 7px;
            margin: 8px;
        }

        .header {
            text-align: center;
            margin-bottom: 8px;
            border-bottom: 2px solid #333;
            padding-bottom: 5px;
        }

        .header h1 {
            margin: 3px 0;
            font-size: 14px;
        }

        .header p {
            font-size: 7px;
            margin: 2px 0;
        }

        .filtros {
            background-color: #f5f5f5;
            padding: 5px;
            margin-bottom: 8px;
            border: 1px solid #ddd;
        }

        .filtros p {
            margin: 1px 0;
            font-size: 7px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 6px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 2px;
            text-align: left;
            line-height: 1.2;
        }

        th {
            background-color: #333;
            color: white;
            font-weight: bold;
            font-size: 6px;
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
            padding: 1px 3px;
            border-radius: 2px;
            font-size: 5px;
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
            font-size: 6px;
            color: #666;
        }
    </style>
</head>

<body>
    {{-- Encabezado --}}
    <div class="header">
        <h1>REPORTE DE MOVIMIENTOS</h1>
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

    {{-- Tabla de Movimientos - IDÉNTICA AL EXCEL --}}
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">FECHA MOV.</th>
                <th style="width: 4%;">TIPO</th>
                <th style="width: 5%;">N° DOC.</th>
                <th style="width: 4%;">CÓD.</th>
                <th style="width: 11%;">NOMBRE ITEM</th>
                <th style="width: 6%;">CATEGORÍA</th>
                <th style="width: 6%;">MARCA</th>
                <th style="width: 7%;">BOD. ORI.</th>
                <th style="width: 7%;">BOD. DEST.</th>
                <th style="width: 5%;">TIPO MOV.</th>
                <th style="width: 3%;">CANT.</th>
                <th style="width: 4%;">ST.ANT</th>
                <th style="width: 4%;">ST.ACT</th>
                <th style="width: 4%;">P.UNIT</th>
                <th style="width: 5%;">INV_TOT</th>
                <th style="width: 7%;">DEPTO.</th>
                <th style="width: 5%;">USUARIO</th>
                <th style="width: 8%;">OBSERV.</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalCantidad = 0;
                $totalInvTotal = 0;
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
                    $esOP = ($mov['tipo_documento'] ?? '') === 'OP';

                    // Calcular INV_TOTAL = PRECIO UNITARIO × STOCK ACTUAL
                    $precioUnitario = floatval($mov['precio_unitario'] ?? 0);
                    $stockActual = $mostrarStock && isset($mov['stock_actual']) ? floatval($mov['stock_actual']) : 0;
                    $invTotal = $precioUnitario * $stockActual;

                    // N° DOCUMENTO: Si es OP, agregar código de operación
                    $numeroDocumento = $mov['numero_documento'] ?? '';
                    if ($esOP && !empty($mov['codigo_operacion'])) {
                        $numeroDocumento .= ' - OP: ' . $mov['codigo_operacion'];
                    }

                    // Acumular totales
                    $totalCantidad += $mov['cantidad'] ?? 0;
                    $totalInvTotal += $invTotal;
                @endphp
                <tr>
                    {{-- Fecha Movimiento --}}
                    <td class="text-center">
                        @if (isset($mov['fecha_movimiento']))
                            {{ is_object($mov['fecha_movimiento']) ? $mov['fecha_movimiento']->format('d/m/Y H:i:s') : date('d/m/Y H:i:s', strtotime($mov['fecha_movimiento'])) }}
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

                    {{-- N° Documento (con código OP si aplica) --}}
                    <td>{{ $numeroDocumento }}</td>

                    {{-- Código Item --}}
                    <td><strong>{{ $mov['item_codigo'] ?? 'N/A' }}</strong></td>

                    {{-- Nombre Item --}}
                    <td>
                        @if (isset($mov['item_nombre']))
                            {{ strlen($mov['item_nombre']) > 20 ? substr($mov['item_nombre'], 0, 20) . '...' : $mov['item_nombre'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Categoría --}}
                    <td>{{ $mov['categoria'] ?? 'Sin categoría' }}</td>

                    {{-- Marca --}}
                    <td>{{ $mov['marca'] ?? 'Sin marca' }}</td>

                    {{-- Bodega Origen --}}
                    <td>
                        @if (isset($mov['bodega']))
                            {{ strlen($mov['bodega']) > 12 ? substr($mov['bodega'], 0, 12) . '...' : $mov['bodega'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Bodega Destino --}}
                    <td>
                        @if ($esTransferencia && isset($mov['bodega_destino']))
                            {{ strlen($mov['bodega_destino']) > 12 ? substr($mov['bodega_destino'], 0, 12) . '...' : $mov['bodega_destino'] }}
                        @else
                            N/A
                        @endif
                    </td>

                    {{-- Tipo Movimiento --}}
                    <td class="text-center">{{ strtoupper($mov['tipo_movimiento'] ?? '') }}</td>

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
                    <td class="text-right">${{ number_format($precioUnitario, 2) }}</td>

                    {{-- INV_TOTAL (Precio Unitario × Stock Actual) --}}
                    <td class="text-right">${{ number_format($invTotal, 2) }}</td>

                    {{-- Departamento --}}
                    <td>{{ $mov['departamento'] ?? '' }}</td>

                    {{-- Usuario --}}
                    <td>{{ $mov['usuario'] ?? '' }}</td>

                    {{-- Observaciones --}}
                    <td>
                        @if (isset($mov['observaciones']))
                            {{ strlen($mov['observaciones']) > 15 ? substr($mov['observaciones'], 0, 15) . '...' : $mov['observaciones'] }}
                        @else
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="totales">
            <tr>
                <td colspan="10" class="text-right"><strong>TOTALES:</strong></td>
                <td class="text-right"><strong>{{ number_format($totalCantidad, 0) }}</strong></td>
                <td colspan="3"></td>
                <td class="text-right"><strong>${{ number_format($totalInvTotal, 2) }}</strong></td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>

    {{-- Footer --}}
    <div class="footer">
        <p>Sistema de Gestión de Inventarios</p>
    </div>
</body>

</html>
