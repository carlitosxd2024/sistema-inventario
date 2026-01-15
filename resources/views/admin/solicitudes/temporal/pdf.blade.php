<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Solicitud Bodega Temporal - {{ $solicitud->codigo }}</title>
    <style>
        body {
            font-family: 'Helvetica', sans-serif;
            font-size: 12px;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .codigo-label {
            text-align: right;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 10px;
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

        .descripcion-box {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ccc;
            min-height: 100px;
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

        .clearfix {
            clear: both;
        }
    </style>
</head>

<body>

    <div class="codigo-label">N° SOLICITUD: {{ $solicitud->codigo }}</div>

    <div class="header">
        <div class="titulo">REQUERIMIENTO DE BODEGA TEMPORAL</div>
        <p>Fecha de emisión: {{ $fechaHoy }}</p>
    </div>

    <table class="tabla-datos">
        <tr>
            <td class="bg-gray">Solicitante:</td>
            <td>{{ $solicitud->user->name }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Departamento:</td>
            <td>{{ $solicitud->user->departamento->nombre ?? 'Sin Departamento' }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Bodega Destino:</td>
            <td>{{ $solicitud->bodega->nombre }}</td>
        </tr>
        <tr>
            <td class="bg-gray">Periodo:</td>
            <td>Desde: <b>{{ $solicitud->fecha_inicio }}</b> hasta: <b>{{ $solicitud->fecha_fin }}</b></td>
        </tr>
    </table>

    <h4 style="margin-bottom: 5px;">Descripción y Justificación:</h4>
    <div class="descripcion-box">
        {{ $solicitud->descripcion }}
    </div>

    <div class="seccion-firmas">
        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Entregada Por:</strong><br>
            Responsable Area<br>
        </div>

        <div class="espaciador">&nbsp;</div>

        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Recibí conforme:</strong><br>
            Responsable Bodega<br>
        </div>
        <div class="clearfix"></div>
    </div>
    <br>
    <br>
    <div class="seccion-firmas">
        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Entregada Por:</strong><br>
            Responsable Bodega<br>
        </div>

        <div class="espaciador">&nbsp;</div>

        <div class="firma-box">
            <div class="firma-linea"></div>
            <strong>Recibí conforme:</strong><br>
            Responsable Area<br>
        </div>
        <div class="clearfix"></div>
    </div>

    <div style="position: fixed; bottom: 0; font-size: 9px; color: #999; text-align: center; width: 100%;">
        Este documento es un registro oficial del sistema de inventarios.
    </div>

</body>

</html>
