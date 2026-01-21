<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Orden de Compra - {{ $solicitud->codigo }}</title>
    <style>
        body {
            font-family: 'Helvetica', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }

        /* Estructura del Encabezado */
        .tabla-header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1a2a6c;
            margin-bottom: 20px;
        }

        .tabla-header td {
            vertical-align: middle;
            border: none;
        }

        .logo-container {
            width: 20%;
        }

        .info-compania {
            width: 60%;
            text-align: center;
        }

        .info-compania h2 {
            margin: 0;
            font-size: 18px;
            color: #1a2a6c;
            text-transform: uppercase;
        }

        .info-compania p {
            margin: 2px 0;
            font-size: 10px;
            color: #555;
        }

        .codigo-solicitud {
            width: 20%;
            text-align: right;
        }

        .box-codigo {
            border: 1px solid #1a2a6c;
            padding: 10px;
            background-color: #f8f9fa;
        }

        .box-codigo small {
            display: block;
            color: #1a2a6c;
            font-weight: bold;
        }

        .box-codigo span {
            font-size: 14px;
            font-weight: bold;
            color: #d63031;
        }

        /* Reutilizando tus estilos existentes */
        .tabla-datos {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .tabla-datos td {
            padding: 8px;
            border: 1px solid #eee;
        }

        .bg-label {
            background-color: #f9f9f9;
            font-weight: bold;
            width: 20%;
            color: #555;
        }

        .tabla-seccion {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .tabla-seccion th {
            background-color: #1a2a6c;
            color: white;
            padding: 8px;
            font-size: 11px;
            text-transform: uppercase;
        }

        .tabla-seccion td {
            border: 1px solid #ddd;
            padding: 8px;
        }

        .descripcion-titulo {
            font-weight: bold;
            margin-top: 15px;
            color: #1a2a6c;
            font-size: 12px;
        }

        .descripcion-box {
            padding: 10px;
            border: 1px solid #ccc;
            background-color: #fafafa;
            font-style: italic;
            margin-top: 5px;
        }

        .seccion-firmas {
            margin-top: 60px;
            width: 100%;
        }

        .firma-box {
            width: 40%;
            float: left;
            text-align: center;
        }

        .firma-linea {
            border-top: 1px solid #000;
            margin-top: 40px;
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

    <table class="tabla-header">
        <tr>
            <td class="logo-container">
                @if ($compania->logo)
                    <img src="{{ public_path('storage/' . $compania->logo) }}"
                        style="max-width: 120px; max-height: 100px;">
                @else
                    <div
                        style="width: 100px; height: 50px; border: 1px dashed #ccc; text-align: center; line-height: 50px; font-size: 8px;">
                        SIN LOGO</div>
                @endif
            </td>
            <td class="info-compania">
                <h2>{{ $compania->nombre }}</h2>
                <p><strong>RUC:</strong> {{ $compania->ruc }}</p>
                <p><strong>Dirección:</strong> {{ $compania->direccion }}</p>
                <p><strong>Correo:</strong> {{ $compania->correo }}</p>
            </td>
            <td class="codigo-solicitud">
                <div class="box-codigo">
                    <small>ORDEN DE COMPRA</small>
                    <span>N° {{ $solicitud->codigo }}</span>
                </div>
            </td>
        </tr>
    </table>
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
                <th style="width: 10%;">Cant.</th>
                <th style="width: 50%;">Descripción del Ítem</th>
                <th style="width: 20%;">Marca/Modelo</th>
                <th style="width: 20%;">U. Medida</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($solicitud->detalles as $detalle)
                <tr>
                    <td style="text-align: center;"><strong>{{ $detalle->cantidad }}</strong></td>
                    <td>
                        <b>{{ $detalle->item->nombre }}</b><br>
                        <small>Código: {{ $detalle->item->codigo }}</small>
                    </td>
                    <td style="text-align: center;">{{ $detalle->item->marca->nombre ?? 'S/M' }}<br>
                        <small>{{ $detalle->item->modelo ?? '' }}</small>
                    </td>
                    <td style="text-align: center;">{{ $detalle->item->unidadMedida->nombre ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($solicitud->descripcion)
        <div class="descripcion-titulo">JUSTIFICACIÓN DE LA COMPRA:</div>
        <div class="descripcion-box">{{ $solicitud->descripcion }}</div>
    @endif

    @if ($solicitud->observacion_revision)
        <div class="descripcion-titulo">OBSERVACIONES DE APROBACIÓN:</div>
        <div class="descripcion-box" style="border-left: 5px solid #28a745;">{{ $solicitud->observacion_revision }}
        </div>
    @endif

    <div class="footer">
        Generado por Sistema de Inventarios | Compañía: {{ $compania->nombre }} | RUC: {{ $compania->ruc }}<br>
        Fecha de impresión: {{ date('d/m/Y H:i:s') }}
    </div>

</body>

</html>
