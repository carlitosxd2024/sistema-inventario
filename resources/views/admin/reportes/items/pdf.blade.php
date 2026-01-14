<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Reporte de Movimientos</title>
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
            margin: 5px 0;
            font-size: 18px;
        }

        .filtros {
            background-color: #f5f5f5;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
        }

        .filtros p {
            margin: 3px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 6px;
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

        .badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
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

        .totales {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #666;
        }

        .resumen {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .resumen-item {
            display: table-cell;
            width: 25%;
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
        }

        .resumen-valor {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }

        .resumen-label {
            font-size: 9px;
            color: #666;
        }
    </style>
</head>

<body>
    {{-- Encabezado --}}
    <div class="header">
        <h1>REPORTE DE MOVIMIENTOS DE ITEMS</h1>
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
        @if (isset($filtros['tipo_movimiento']))
            <p><strong>Tipo de Movimiento:</strong> {{ $filtros['tipo_movimiento'] }}</p>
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
    <div class="resumen">
        <div class="resumen-item">
            <div class="resumen-valor">{{ number_format($totales['total_entradas'], 2) }}</div>
            <div class="resumen-label">TOTAL ENTRADAS</div>
        </div>
        <div class="resumen-item">
            <div class="resumen-valor">{{ number_format($totales['total_salidas'], 2) }}</div>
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
                <th style="width: 8%;">Fecha</th>
                <th style="width: 6%;">Tipo</th>
                <th style="width: 10%;">N° Doc</th>
                <th style="width: 20%;">Item</th>
                <th style="width: 12%;">Bodega</th>
                <th style="width: 8%;">Mov.</th>
                <th style="width: 8%;">Cant.</th>
                <th style="width: 8%;">P.Unit.</th>
                <th style="width: 8%;">Subtotal</th>
                <th style="width: 12%;">Usuario</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movimientos as $mov)
                <tr>
                    {{-- 🔥 Accedemos como array, no como objeto --}}
                    <td class="text-center">
                        {{ is_object($mov['fecha_movimiento']) ? $mov['fecha_movimiento']->format('d/m/Y') : date('d/m/Y', strtotime($mov['fecha_movimiento'])) }}
                    </td>
                    <td class="text-center">
                        <span
                            class="badge badge-{{ $mov['tipo_documento'] === 'REQC' ? 'primary' : ($mov['tipo_documento'] === 'REQI' ? 'info' : 'warning') }}">
                            {{ $mov['tipo_documento'] }}
                        </span>
                    </td>
                    <td>{{ $mov['numero_documento'] }}</td>
                    <td>
                        <strong>{{ $mov['item_codigo'] }}</strong><br>
                        {{ substr($mov['item_nombre'], 0, 35) }}{{ strlen($mov['item_nombre']) > 35 ? '...' : '' }}
                    </td>
                    <td>{{ substr($mov['bodega'], 0, 18) }}</td>
                    <td class="text-center">
                        <span class="badge badge-{{ $mov['tipo_movimiento'] === 'ENTRADA' ? 'success' : 'danger' }}">
                            {{ substr($mov['tipo_movimiento'], 0, 3) }}
                        </span>
                    </td>
                    <td class="text-right">{{ number_format($mov['cantidad'], 2) }}</td>
                    <td class="text-right">${{ number_format($mov['precio_unitario'], 2) }}</td>
                    <td class="text-right">${{ number_format($mov['subtotal'], 2) }}</td>
                    <td>{{ substr($mov['usuario'], 0, 15) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="totales">
            <tr>
                <td colspan="6" class="text-right"><strong>TOTALES:</strong></td>
                <td class="text-right"><strong>{{ number_format($movimientos->sum('cantidad'), 2) }}</strong></td>
                <td></td>
                <td class="text-right"><strong>${{ number_format($movimientos->sum('subtotal'), 2) }}</strong></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    {{-- Footer --}}
    <div class="footer">
        <p>Sistema de Gestión de Inventarios</p>
    </div>
</body>

</html>
