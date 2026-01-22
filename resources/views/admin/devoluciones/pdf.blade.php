<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Devolución {{ $devolucion->codigo }}</title>
    <style>
        body {
            font-family: 'Helvetica', sans-serif;
            font-size: 12px;
            color: #333;
            padding: 20px;
        }

        .codigo-label {
            text-align: right;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .titulo {
            font-size: 16px;
            font-weight: bold;
            background: #f2f2f2;
            padding: 10px;
            border: 1px solid #ccc;
        }

        .tabla-datos {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .tabla-datos td {
            padding: 8px;
            border: 1px solid #eee;
        }

        .bg-gray {
            background-color: #f9f9f9;
            font-weight: bold;
            width: 30%;
        }

        .seccion-titulo {
            font-weight: bold;
            font-size: 13px;
            margin-top: 25px;
            margin-bottom: 10px;
            padding: 5px;
            background-color: #f2f2f2;
            border-left: 3px solid #666;
            padding-left: 10px;
        }

        .tabla-items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .tabla-items th {
            background-color: #f2f2f2;
            padding: 8px;
            border: 1px solid #ccc;
            font-weight: bold;
            font-size: 11px;
            text-align: left;
        }

        .tabla-items td {
            padding: 8px;
            border: 1px solid #eee;
            font-size: 11px;
        }

        .motivo-cell {
            font-size: 10px;
            max-width: 250px;
            word-wrap: break-word;
        }

        .observaciones {
            margin-top: 15px;
            padding: 10px;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            border-radius: 3px;
        }

        .observaciones strong {
            color: #333;
        }

        .seccion-firmas {
            margin-top: 80px;
            width: 100%;
        }

        .firma-box {
            width: 45%;
            float: left;
            text-align: center;
        }

        .firma-linea {
            border-top: 1px solid #000;
            margin: 0 20px;
            padding-top: 5px;
        }

        .espaciador {
            width: 10%;
            float: left;
        }

        .clearfix {
            clear: both;
        }

        .footer {
            position: fixed;
            bottom: 0;
            font-size: 9px;
            color: #999;
            text-align: center;
            width: 100%;
        }
    </style>
</head>

<body>

    <div class="codigo-label">N° DEVOLUCIÓN: {{ $devolucion->codigo }}</div>

    <div class="header">
        <div class="titulo">NOTA DE DEVOLUCIÓN</div>
        <p>Fecha de emisión: {{ $fechaHoy }}</p>
    </div>

    <table class="tabla-datos">
        <tr>
            <td class="bg-gray">Código de requirimiento Asociado:</td>
            <td>{{ $devolucion->solicitudSuministro->codigo }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Fecha de Devolución:</td>
            <td>{{ $devolucion->fecha_devolucion->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Solicitante:</td>
            <td>{{ $devolucion->usuario->name }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Departamento:</td>
            <td>{{ $devolucion->usuario->departamento->nombre ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Estado:</td>
            <td> @switch($devolucion->estado)
                    @case('No Procesado')
                        <span>En Zona de Merma</span>
                    @break
                @endswitch
            </td>
        </tr>
        @if ($devolucion->responsable)
            <tr>
                <td class="bg-gray">Procesado por:</td>
                <td>{{ $devolucion->responsable->name }}</td>
            </tr>
        @endif
    </table>

    <div class="seccion-titulo">ÍTEMS DEVUELTOS</div>

    <table class="tabla-items">
        <thead>
            <tr>
                <th style="width: 10%;">Código</th>
                <th style="width: 25%;">Descripción</th>
                <th style="width: 15%;">Bodega Origen</th>
                <th style="width: 8%;">Cant. Sol.</th>
                <th style="width: 8%;">Cant. Dev.</th>
                <th style="width: 34%;">Motivo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($devolucion->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->item->codigo }}</td>
                    <td>
                        <strong>{{ $detalle->item->nombre }}</strong><br>
                        <small style="color: #666;">{{ $detalle->item->marca->nombre ?? 'N/A' }}</small>
                    </td>
                    <td>{{ $detalle->bodegaOrigen->nombre }}</td>
                    <td style="text-align: center;">{{ $detalle->cantidad_solicitada }}</td>
                    <td style="text-align: center;"><strong>{{ $detalle->cantidad_devuelta }}</strong></td>
                    <td class="motivo-cell">{{ $detalle->motivo }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($devolucion->observacion)
        <div class="observaciones">
            <strong>OBSERVACIONES:</strong><br>
            {{ $devolucion->observacion }}
        </div>
    @endif

    @if ($devolucion->estado == 'Procesado')
        <div
            style="margin-top: 15px; padding: 10px; background-color: #f9f9f9; border: 1px solid #ccc; border-radius: 3px;">
            <strong>DEVOLUCIÓN PROCESADA</strong><br>
            <span style="font-size: 10px;">
                Los ítems procederan a gestionarse.
            </span>
        </div>
    @endif

    @if ($devolucion->estado == 'No Procesado')
        <div
            style="margin-top: 15px; padding: 10px; background-color: #f9f9f9; border: 1px solid #ccc; border-radius: 3px;">
            <strong>DEVOLUCIÓN NO PROCESADA</strong><br>
            <span style="font-size: 10px;">
                Los ítems han sido transferidos a ZONA DE MERMA.
            </span>
        </div>
    @endif

    <div class="seccion-firmas">
        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Solicitante:</strong><br>
            {{ $devolucion->usuario->name }}<br>
        </div>

        <div class="espaciador">&nbsp;</div>

        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Responsable:</strong><br>
            @if ($devolucion->responsable)
                {{ $devolucion->responsable->name }}<br>
            @endif
        </div>
        <div class="clearfix"></div>
    </div>

    <div class="footer">
        Este documento es un registro oficial del sistema de inventarios.
    </div>

</body>

</html>
