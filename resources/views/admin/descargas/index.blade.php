@extends('adminlte::page')

@section('content_header')
    <h1><b>Panel de Descarga de Solicitudes</b></h1>
    <hr>
@stop

@section('content')
    <div class="card card-outline card-info shadow">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de búsqueda</h3>
        </div>
        <div class="card-body">
            <form id="form-filtros">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Tipo de Solicitud</label>
                        <select name="tipo" id="filtro_tipo" class="form-control select2">
                            <option value="">-- Todos --</option>
                            @foreach ($tipos_solicitudes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Departamento</label>
                        <select name="departamento_id" id="filtro_dep" class="form-control select2">
                            <option value="">-- Todos --</option>
                            @foreach ($departamentos as $dep)
                                <option value="{{ $dep->id }}">{{ $dep->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Desde</label>
                        <input type="date" id="fecha_desde" name="fecha_desde" class="form-control"
                            value="{{ date('Y-m-01') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Hasta</label>
                        <input type="date" id="fecha_hasta" name="fecha_hasta" class="form-control"
                            value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>&nbsp;</label>
                        <button type="button" id="btn_buscar" class="btn btn-primary btn-block shadow-sm">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-outline card-primary shadow">
        <div class="card-header">
            <h3 class="card-title">Resultados encontrados</h3>
        </div>
        <div class="card-body table-responsive">
            <table id="example1" class="table table-striped table-bordered table-hover table-sm w-100">
                <thead class="bg-navy">
                    <tr>
                        <th style="text-align: center">Nro</th>
                        <th style="text-align: center">Código</th>
                        <th style="text-align: center">Usuario</th>
                        <th style="text-align: center">Departamento</th>
                        <th style="text-align: center">Fecha Solicitud</th>
                        <th style="text-align: center">Estado</th>
                        <th style="text-align: center">Acción</th>
                    </tr>
                </thead>
                <tbody id="tabla_resultados">
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <style>
        /* Fondo transparente y sin borde en el contenedor */
        #example1_wrapper .dt-buttons {
            background-color: transparent;
            box-shadow: none;
            border: none;
            display: flex;
            justify-content: center;
            /* Centrar los botones */
            gap: 10px;
            /* Espaciado entre botones */
            margin-bottom: 15px;
            /* Separar botones de la tabla */
        }

        /* Estilo personalizado para los botones */
        #example1_wrapper .btn {
            color: #fff;
            /* Color del texto en blanco */
            border-radius: 4px;
            /* Bordes redondeados */
            padding: 5px 15px;
            /* Espaciado interno */
            font-size: 14px;
            /* Tamaño de fuente */
        }

        /* Colores por tipo de botón */
        .btn-danger {
            background-color: #dc3545;
            border: none;
        }

        .btn-success {
            background-color: #28a745;
            border: none;
        }

        .btn-info {
            background-color: #17a2b8;
            border: none;
        }

        .btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: none;
        }
    </style>
@stop

@section('js')
    <script>
        $(function() {
            // Inicializamos la instancia de la API
            let table = $('#example1').DataTable({
                "ordering": false,
                "pageLength": 10,
                "responsive": true,
                "lengthChange": true,
                "autoWidth": false,
                "language": {
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Registros",
                    "infoEmpty": "Mostrando 0 a 0 de 0 Registros",
                    "infoFiltered": "(Filtrado de _MAX_ total registros)",
                    "search": "Buscador:",
                    "paginate": {
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                },
                buttons: [{
                        extend: 'pdf',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger',
                        filename: 'ReporteSolicitudes',
                        title: 'Listado de Solicitudes',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel"></i> EXCEL',
                        className: 'btn btn-success',
                        filename: 'ReporteSolicitudes',
                        title: 'Listado de Solicitudes',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    }
                ]
            });

            // Movemos los botones al contenedor correcto
            table.buttons().container().appendTo('#example1_wrapper .row:eq(0)');

            // Evento Buscar
            $('#btn_buscar').click(function() {
                let datos = $('#form-filtros').serialize();
                $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Buscando...');

                $.ajax({
                    url: "{{ route('admin.descargas.consultar') }}",
                    type: "GET",
                    data: datos,
                    success: function(data) {
                        // Ahora table.clear() funcionará perfectamente
                        table.clear();

                        data.forEach((item, index) => {

                            let badgeClass =
                                'badge-secondary';
                            let estadoTexto = item.estado ? item.estado.toUpperCase() :
                                'PENDIENTE';

                            if (['APROBADO', 'RECIBIDO', 'ENTREGADO', 'DESPACHADO',
                                    'COMPLETADO'
                                ]
                                .includes(estadoTexto)) {
                                badgeClass = 'badge-success';
                            } else if (['RECHAZADO', 'CANCELADO'].includes(
                                    estadoTexto)) {
                                badgeClass = 'badge-danger';
                            } else if (estadoTexto === 'PENDIENTE') {
                                badgeClass = 'badge-secondary';
                            }

                            table.row.add([
                                `<div class="text-center">${index + 1}</div>`,
                                `<div class="text-center"><b>${item.codigo || 'N/A'}</b></div>`,
                                item.user_name,
                                item.dep_nom,
                                `<div class="text-center">${item.fecha}</div>`,
                                `<div class="text-center"><span class="badge ${badgeClass}">${estadoTexto}</span></div>`,
                                `<div class="text-center">
                                    <button class="btn btn-danger btn-sm shadow-sm btn-generar-pdf" 
                                            data-id="${item.id}" 
                                            data-tipo="${item.tipo}" 
                                            title="Descargar PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </button>
                                </div>`
                            ]);
                        });

                        table.draw();
                        $('#btn_buscar').prop('disabled', false).html(
                            '<i class="fas fa-search"></i> Buscar');
                    },
                    error: function(xhr, status, error) {
                        console.error("Detalle:", xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error en la consulta'
                        });
                        $('#btn_buscar').prop('disabled', false).html(
                            '<i class="fas fa-search"></i> Buscar');
                    }
                });
            });

            $('#example1').on('click', '.btn-generar-pdf', function() {
                let id = $(this).data('id');
                let tipo = $(this).data('tipo');

                let url =
                    "{{ route('admin.descargas.pdf', ['tipo' => 'TIPO_SOLICITUD', 'id' => 'ID_SOLICITUD']) }}";

                // Reemplazamos los comodines por los valores reales del botón
                url = url.replace('TIPO_SOLICITUD', tipo).replace('ID_SOLICITUD', id);

                window.open(url, '_blank');
            });
        });
    </script>
@stop
