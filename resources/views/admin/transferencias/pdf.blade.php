<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transferencia {{ $transferencia->codigo_transferencia }}</title>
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

        .item-box {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ccc;
            background-color: #f9f9f9;
            text-align: center;
        }

        .item-box .item-nombre {
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .item-box .cantidad {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-top: 10px;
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

        .ubicacion-tabla {
            width: 48%;
            float: left;
            border-collapse: collapse;
        }

        .ubicacion-tabla td {
            padding: 8px;
            border: 1px solid #eee;
        }

        .espaciador-columnas {
            width: 4%;
            float: left;
        }

        .clearfix {
            clear: both;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 10px;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #333;
        }

        .badge-danger {
            background-color: #dc3545;
            color: white;
        }

        /* Contenedor de Firmas */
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
    </style>
</head>

<body>

    <div class="codigo-label">N° TRANSFERENCIA: {{ $transferencia->codigo_transferencia }}</div>

    <div class="header">
        <div class="titulo">TRANSFERENCIA ENTRE BODEGAS</div>
        <p>Fecha de emisión: {{ $fechaHoy }}</p>
    </div>

    <table class="tabla-datos">
        <tr>
            <td class="bg-gray">Fecha de Transferencia:</td>
            <td>{{ $transferencia->fecha_transferencia->format('d/m/Y H:i:s') }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Usuario:</td>
            <td>{{ $transferencia->usuarioAuditoria->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Estado:</td>
            <td>
                @if ($transferencia->estado === true)
                    <span >COMPLETADA</span>
                @endif
            </td>
        </tr>
    </table>

    <h4 style="margin-bottom: 5px; margin-top: 20px;">Item a Transferir:</h4>
    <div class="item-box">
        <div class="item-nombre">{{ $transferencia->item->codigo }} - {{ $transferencia->item->nombre }}</div>
        <div class="cantidad">{{ $transferencia->cantidad }} {{ $transferencia->item->unidadMedida->nombre ?? 'UND' }}
        </div>
    </div>

    <div class="seccion-titulo">UBICACIÓN DE ORIGEN</div>

    <table class="tabla-datos">
        <tr>
            <td class="bg-gray">Bodega:</td>
            <td>{{ $transferencia->bodegaOrigen->nombre }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Ubicación:</td>
            <td>{{ $transferencia->ubicacionOrigen->tipo }} - {{ $transferencia->ubicacionOrigen->nombre_principal }}
            </td>
        </tr>
        @if ($transferencia->subdivisionPerchaOrigen)
            <tr>
                <td class="bg-gray">Subdivisión Percha:</td>
                <td>{{ $transferencia->subdivisionPerchaOrigen->nombre }}</td>
            </tr>
        @endif
        @if ($transferencia->fila_origen_id)
            <tr>
                <td class="bg-gray">Fila:</td>
                <td>Fila {{ $transferencia->fila_origen_id }}</td>
            </tr>
        @endif
        @if ($transferencia->cajonOrigen)
            <tr>
                <td class="bg-gray">Cajón:</td>
                <td>{{ $transferencia->cajonOrigen->nombre_cajon }}</td>
            </tr>
        @endif
        @if ($transferencia->subdivision_origen)
            <tr>
                <td class="bg-gray">Subdivisión Cajón:</td>
                <td>{{ $transferencia->subdivision_origen }}</td>
            </tr>
        @endif
    </table>

    <div class="seccion-titulo">UBICACIÓN DE DESTINO</div>

    <table class="tabla-datos">
        <tr>
            <td class="bg-gray">Bodega:</td>
            <td>{{ $transferencia->bodegaDestino->nombre }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Ubicación:</td>
            <td>{{ $transferencia->ubicacionDestino->tipo }} -
                {{ $transferencia->ubicacionDestino->nombre_principal }}</td>
        </tr>
        @if ($transferencia->subdivisionPerchaDestino)
            <tr>
                <td class="bg-gray">Subdivisión Percha:</td>
                <td>{{ $transferencia->subdivisionPerchaDestino->nombre }}</td>
            </tr>
        @endif
        @if ($transferencia->fila_destino_id)
            <tr>
                <td class="bg-gray">Fila:</td>
                <td>Fila {{ $transferencia->fila_destino_id }}</td>
            </tr>
        @endif
        @if ($transferencia->cajonDestino)
            <tr>
                <td class="bg-gray">Cajón:</td>
                <td>{{ $transferencia->cajonDestino->nombre_cajon }}</td>
            </tr>
        @endif
        @if ($transferencia->subdivision_destino)
            <tr>
                <td class="bg-gray">Subdivisión Cajón:</td>
                <td>{{ $transferencia->subdivision_destino }}</td>
            </tr>
        @endif
    </table>

    <div class="seccion-firmas">
        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Autorizado Por:</strong><br>
            Responsable Bodega Origen<br>
        </div>

        <div class="espaciador">&nbsp;</div>

        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Recibí conforme:</strong><br>
            Responsable Bodega Destino<br>
        </div>
        <div class="clearfix"></div>
    </div>

    <div style="position: fixed; bottom: 0; font-size: 9px; color: #999; text-align: center; width: 100%;">
        Este documento es un registro oficial del sistema de inventarios.
    </div>

</body>

</html>
