<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Solicitud de Compra - {{ $solicitud->codigo }}</title>
    <style>
        body {
            font-family: 'Helvetica', sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.4;
        }

        /* Encabezado */
        .codigo-label {
            text-align: right;
            font-weight: bold;
            font-size: 14px;
            color: #1a2a6c;
            margin-bottom: 5px;
        }

        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #1a2a6c;
            padding-bottom: 10px;
        }

        .titulo {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #1a2a6c;
            text-transform: uppercase;
        }

        /* Tablas de Datos */
        .tabla-seccion {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .tabla-seccion th {
            text-align: left;
            background-color: #f2f2f2;
            padding: 8px;
            font-size: 13px;
            border: 1px solid #ddd;
            text-transform: uppercase;
        }

        .tabla-datos {
            width: 100%;
            border-collapse: collapse;
        }

        .tabla-datos td {
            padding: 10px;
            border: 1px solid #eee;
        }

        .bg-label {
            background-color: #f9f9f9;
            font-weight: bold;
            width: 25%;
            color: #555;
        }

        /* Resalte del Producto */
        .producto-destacado {
            background-color: #fff;
            border: 2px solid #1a2a6c;
            padding: 15px;
            margin: 20px 0;
        }

        /* Cuadro de descripción */
        .descripcion-titulo {
            font-weight: bold;
            margin-top: 15px;
            margin-bottom: 5px;
            color: #1a2a6c;
        }

        .descripcion-box {
            padding: 15px;
            border: 1px solid #ccc;
            background-color: #fafafa;
            min-height: 20px;
            font-style: italic;
        }

        /* Firmas */
        .seccion-firmas {
            margin-top: 100px;
            width: 100%;
        }

        .firma-box {
            width: 40%;
            float: left;
            text-align: center;
        }

        .firma-linea {
            border-top: 1px solid #000;
            margin: 0 10px;
            padding-top: 5px;
        }

        .espaciador {
            width: 20%;
            float: left;
        }

        .clearfix {
            clear: both;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            font-size: 9px;
            color: #999;
            text-align: center;
            border-top: 1px solid #eee;
            padding-top: 5px;
        }
    </style>
</head>

<body>
    @php
        // Verificamos si existe al menos una cotización registrada
        $mostrarCompra = $solicitud->cotizaciones->isNotEmpty();
    @endphp

    <div class="codigo-label">ORDEN N°: {{ $solicitud->codigo }}</div>

    <div class="header">
        <div class="titulo">Solicitud de Requerimiento de Compra</div>
    </div>

    <table class="tabla-datos">
        <tr>
            <td class="bg-label">Solicitado por:</td>
            <td>{{ $solicitud->usuario->name }}</td>
            <td class="bg-label">Fecha Solicitud:</td>
            <td>{{ date('d/m/Y', strtotime($solicitud->fecha_solicitud)) }}</td>
        </tr>
        <tr>
            <td class="bg-label">Departamento:</td>
            <td colspan="3">{{ $solicitud->usuario->departamento->nombre ?? 'General' }}</td>
        </tr>
    </table>

    <div class="descripcion-titulo">DETALLES DEL PRODUCTO</div>

    <table class="tabla-seccion">
        <thead>
            <tr>
                <th style="width: 15%; text-align: center;">Código</th>
                <th style="width: 35%;">Descripción del Ítem</th>
                <th style="width: 20%; text-align: center;">Marca/Modelo</th>
                <th style="width: 15%; text-align: center;">Cant. Solicitada</th>
                @if ($mostrarCompra)
                    <th style="width: 15%; text-align: center;">Cant. Comprada</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($solicitud->detalles as $detalle)
                <tr>
                    <td style="border: 1px solid #ddd; padding: 10px; text-align: center;">
                        {{ $detalle->item->codigo }}
                    </td>
                    <td style="border: 1px solid #ddd; padding: 10px;">
                        <b>{{ $detalle->item->nombre }}</b><br>
                        <small>U. Medida: {{ $detalle->item->unidadMedida->nombre ?? 'N/A' }}</small>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 10px; text-align: center;">
                        {{ $detalle->item->marca->nombre ?? 'S/M' }}<br>
                        <small>{{ $detalle->item->modelo ?? '' }}</small>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 10px; text-align: center; font-size: 14px;">
                        <strong>{{ $detalle->cantidad }}</strong>
                    </td>
                    @if ($mostrarCompra)
                        <td style="border: 1px solid #ddd; padding: 10px; text-align: center; font-size: 14px;">
                            <strong>{{ $detalle->cantidad_comprada }}</strong>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($solicitud->descripcion)
        <div class="descripcion-titulo">JUSTIFICACIÓN DE LA COMPRA:</div>
        <div class="descripcion-box">
            {{ $solicitud->descripcion ?? 'Sin observaciones adicionales para este requerimiento.' }}
        </div>
    @endif

    @if ($solicitud->observacion_revision)
        <div class="descripcion-titulo">OBSERVACIONES DE APROBACIÓN (SUPERVISOR):</div>
        <div class="descripcion-box" style="border-left: 5px solid #28a745; background-color: #f8fff9;">
            {{ $solicitud->observacion_revision }}
        </div>
    @endif

    <div class="seccion-firmas">

        @if ($solicitud->estado_impresion == 1)
            <div class="firma-box">
                <div style="height: 50px;"></div>
                <div class="firma-linea"></div>
                <strong>DEP. COMPRAS</strong><br>
                Responsable de Compra
            </div>

            <div class="espaciador">&nbsp;</div>

            <div class="firma-box">
                <div style="height: 50px;"></div>
                <div class="firma-linea"></div>
                <strong>RECIBIDO</strong><br>
                Responsable Bodega
            </div>
        @else
            <div class="firma-box">
                <div style="height: 50px;"></div>
                <div class="firma-linea"></div>
                <strong>SOLICITANTE</strong><br>
                Jefe de Área
            </div>

            <div class="espaciador">&nbsp;</div>

            <div class="firma-box">
                <div style="height: 50px;"></div>
                <div class="firma-linea"></div>
                <strong>AUTORIZADO POR</strong><br>
                Supervisor
            </div>
        @endif

        <div class="clearfix"></div>
    </div>

    <div class="footer">
        Este documento es un comprobante oficial de solicitud de compra generado por el Sistema de Inventarios.<br>
        Generado el: {{ date('d/m/Y H:i:s') }}
    </div>

</body>

</html>
