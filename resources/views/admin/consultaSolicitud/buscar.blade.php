@extends('adminlte::page')

@section('content_header')
    <h1><b>Consulta de Solicitudes</b></h1>
@stop

@section('content')
    <div class="container-fluid">
        {{-- Sección de Búsqueda --}}
        <div class="row">
            <div class="col-md-10">
                <div class="card card-outline card-primary shadow-sm">
                    <div class="card-body">
                        <label for="codigo_solicitud">Ingrese el Código</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                            </div>
                            <input type="text" id="codigo_solicitud" class="form-control form-control-lg"
                                autocomplete="off">
                            <div class="input-group-append">
                                <button type="button" id="btn-buscar" class="btn btn-primary btn-lg">
                                    <i class="fas fa-search"></i> Buscar
                                </button>

                                @if ($esBodega)
                                    <a href="{{ route('admin.solicitudes.excel') }}" class="btn btn-success btn-lg ml-2"
                                        id="btn-excel">
                                        <i class="fas fa-file-excel"></i> Descargar Solicitudes
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Contenedor de Resultados --}}
        <div class="row mt-4" id="resultado-busqueda" style="display: none;">
            <div class="col-md-10">
                <div class="card card-widget widget-user shadow">
                    {{-- Header dinámico --}}
                    <div class="widget-user-header d-flex flex-column justify-content-center" id="header-estado"
                        style="height: auto; padding: 7px 0;">
                        <h3 class="widget-user-username" id="res-codigo">CÓDIGO: -----</h3>
                        <h5 class="widget-user-desc" id="res-tipo-texto">-----</h5>
                        <div id="wrapper-codigo-operacion" style="display: none; margin-bottom: 10px;">
                            <span class="badge badge-warning shadow-sm" style="font-size: 15px; border: 1px solid #856404;">
                                <i class="fas fa-microchip"></i> CÓDIGO: <span id="res-codigo-operacion">---</span>
                            </span>
                        </div>
                        <h5 class="badge badge-light p-2" id="res-estado">ESTADO: -----</h5>
                    </div>

                    <div class="card-footer bg-white">
                        <div class="row mt-3">
                            <div class="col-sm-4 border-right" id="col-solicitante">
                                <div class="description-block">
                                    <h5 class="description-header text-primary"><i class="fas fa-user"></i> Solicitante</h5>
                                    <span class="description-text text-muted text-uppercase" id="res-usuario">---</span>
                                    <br>
                                    <small class="text-muted" id="res-departamento">---</small>
                                </div>
                            </div>
                            <div class="col-sm-4 border-right" id="col-detalle">
                                <div class="description-block">
                                    <h5 class="description-header text-primary" id="label-centro">
                                        <i class="fas fa-box"></i> Detalle
                                    </h5>
                                    {{-- Contenedor dinámico para productos --}}
                                    <div id="contenedor-items-dinamico">
                                        <span class="description-text text-muted" id="res-detalle-centro">---</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-4" id="col-fecha">
                                <div class="description-block">
                                    <h5 class="description-header text-primary"><i class="fas fa-calendar-alt"></i>
                                        Fecha/Vigencia</h5>
                                    <span class="description-text text-muted" id="res-fechas">---</span>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="p-3">
                            <h6 class="font-weight-bold text-primary"><i class="fas fa-align-justify"></i> Justificación:
                            </h6>
                            <p class="text-justify border p-3 rounded bg-light" id="res-descripcion">---</p>

                            {{-- Bloque para observaciones de rechazo o revisión --}}
                            <div id="wrapper-observacion" style="display: none;">
                                <h6 class="font-weight-bold text-danger"><i class="fas fa-comment-dots"></i> Observación:
                                </h6>
                                <p class="text-justify border border-danger p-3 rounded bg-light text-danger"
                                    id="res-observacion" style="white-space: pre-line;"></p>
                            </div>
                        </div>

                        <div class="text-right pb-3 pr-3">
                            <button class="btn btn-secondary mr-2" onclick="location.reload()">
                                <i class="fas fa-redo"></i> Nueva Consulta
                            </button>

                            {{-- Botón de Procesar (Solo para Bodega y Temporales) --}}
                            <button class="btn btn-success btn-lg shadow" id="btn-confirmar" style="display: none;">
                                <i class="fas fa-check-circle"></i> Procesar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="sin-resultados" class="text-center mt-5 col-md-10" style="display: none;">
            <i class="fas fa-folder-open fa-4x text-muted"></i>
            <h4 class="text-muted mt-3">No se encontró ninguna solicitud. Verifique el código.</h4>
        </div>
    </div>
@stop

@section('js')
    <script>
        let solicitudIdActual = null;
        let tipoActual = null;

        $('#btn-buscar').click(function() {
            let codigo = $('#codigo_solicitud').val().trim();
            if (codigo == "") {
                Swal.fire('Atención', 'Ingrese un código', 'warning');
                return;
            }

            $.ajax({
                url: "{{ route('admin.solicitudes.consulta') }}",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    codigo: codigo
                },
                beforeSend: function() {
                    Swal.fire({
                        title: 'Buscando...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                },
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        let d = response.data;
                        solicitudIdActual = d.id;
                        tipoActual = response.tipo;

                        $('#sin-resultados').hide();
                        $('#resultado-busqueda').fadeIn();

                        // Colores y Textos Básicos
                        $('#header-estado').removeClass().addClass('widget-user-header ' + d.color);
                        $('#res-codigo').text('CÓDIGO: ' + d.codigo);
                        $('#res-estado').text(d.estado.toUpperCase());

                        if (d.codigo_operacion) {
                            $('#res-codigo-operacion').text(d.codigo_operacion);
                            $('#wrapper-codigo-operacion').fadeIn();
                        } else {
                            $('#wrapper-codigo-operacion').hide();
                        }

                        $('#res-tipo-texto').text(
                            tipoActual === 'COMPRA' ? 'REQUERIMIENTO DE COMPRA' :
                            tipoActual === 'SUMINISTRO' ? 'REQUERIMIENTO DE SUMINISTROS (ÍTEMS)' :
                            'BODEGA TEMPORAL'
                        );

                        // Datos del Solicitante
                        $('#res-usuario').text(d.usuario);
                        $('#res-departamento').text(d.departamento);
                        $('#res-descripcion').text(d.descripcion || 'Sin descripción');

                        // Lógica según Tipo (Compra vs Temporal)
                        if (tipoActual === 'COMPRA' || tipoActual === 'SUMINISTRO') {

                            $('#col-solicitante').removeClass('col-sm-4').addClass('col-sm-3');
                            $('#col-detalle').removeClass('col-sm-4').addClass('col-sm-6');
                            $('#col-fecha').removeClass('col-sm-4').addClass('col-sm-3');

                            $('#label-centro').html(
                                '<i class="fas fa-shopping-cart"></i> Productos Solicitados');

                            let esSuministro = (tipoActual === 'SUMINISTRO');

                            // Construir tabla o lista de productos
                            let tablaItems = `
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered table-striped mt-2 w-100">
                                        <thead class="bg-primary text-white">
                                            <tr>
                                                <th style="width: 50%;">Ítem</th>
                                                ${esSuministro ? '<th style="width: 20%;">Bodega Origen</th>' : ''}
                                                ${esSuministro ? '<th style="width: 10%;">Stock</th>' : ''}
                                                ${esSuministro ? '<th style="width: 10%;">¿Dev?</th>' : ''}
                                                <th style="width: 10%;">Cant.</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                            `;

                            // Recorremos el array de productos que enviamos desde el controlador
                            d.productos.forEach(prod => {

                                let cantidadAMostrar = d.tiene_cotizacion ? prod.cantidad_comprada : prod.cantidad;

                                let detallesExtra = `
                                <br>
                                <small class="text-muted">
                                    Marca: ${prod.marca.nombre || 'N/A'} | 
                                    Mod: ${prod.modelo || 'N/A'} | 
                                    Und: ${prod.unidad.nombre || '---'}
                                </small>`;

                                // Si prod.ubicacion existe (no es null ni vacío), añadimos el bloque
                                if (prod.ubicacion) {
                                    detallesExtra += `
                                    <div class="mt-1">
                                        <small class="text-primary font-weight-bold">
                                            <i class="fas fa-map-marker-alt text-danger"></i> UBICACIÓN: 
                                            <span class="text-dark">${prod.ubicacion}</span>
                                        </small>
                                    </div>`;
                                }

                                // Si es suministro, preparamos las celdas de bodega y stock
                                let columnaBodega = esSuministro ?
                                    `<td class="text-center"><span class="badge badge-info">${prod.bodega}</span></td>` :
                                    '';

                                // Color del stock: Rojo si es menor a lo pedido (alerta visual)
                                let colorStock = (prod.stock_v < prod.cantidad_comprada) ?
                                    'text-danger font-weight-bold' : 'text-success';
                                let columnaStock = esSuministro ?
                                    `<td class="text-center ${colorStock}">${prod.stock_v}</td>` :
                                    '';
                                let columnaDevolucion = esSuministro ?
                                    `<td class="text-center">${prod.devolucion ? 
                                        '<span class="badge badge-warning">SI</span>' : 
                                        '<span class="badge badge-light">NO</span>'}</td>` :
                                    '';

                                tablaItems += `
                                    <tr>
                                        <td class="text-left">
                                            <span class="font-weight-bold text-uppercase">${prod.nombre}</span>
                                            ${detallesExtra}
                                        </td>
                                        ${columnaBodega}
                                        ${columnaStock}
                                        ${columnaDevolucion}
                                        <td class="text-center"><b>${cantidadAMostrar}</b></td>
                                    </tr>
                                `;
                            });

                            tablaItems += `</tbody></table></div>`;

                            // Inyectamos la tabla en el contenedor
                            $('#contenedor-items-dinamico').html(tablaItems);
                            $('#res-fechas').text(d.fecha);

                            // Mostrar observación si existe
                            if (d.observacion) {
                                $('#wrapper-observacion').show();
                                $('#res-observacion').text(d.observacion);
                            } else {
                                $('#wrapper-observacion').hide();
                            }

                            // LOGICA DE BOTÓN PARA BODEGA EN COMPRAS
                            let btn = $('#btn-confirmar');

                            // Suponiendo que 'd.es_bodeguero' es un booleano que envías desde el controller
                            if (d.puede_procesar) {

                                if (tipoActual === 'SUMINISTRO') {

                                    if (d.estado === 'Aprobado') {
                                        btn.show().attr('disabled', false)
                                            .removeClass('btn-primary btn-secondary').addClass(
                                                'btn-success')
                                            .html(
                                                '<i class="fas fa-truck-loading"></i> Despachar Suministros'
                                            )
                                            .off('click').on('click', function() {
                                                despacharSuministro(d.id);
                                            });
                                    } else if (d.estado === 'Despachado') {
                                        btn.show().attr('disabled', true)
                                            .removeClass('btn-success').addClass('btn-secondary')
                                            .html(
                                                '<i class="fas fa-check-double"></i> Suministro Entregado'
                                            );
                                    } else {
                                        btn.hide();
                                    }

                                } else if (tipoActual === 'COMPRA') {

                                    if (d.estado === 'Aprobado' && d.estado_impresion === 1) {
                                        btn.show().attr('disabled', false)
                                            .removeClass('btn-primary btn-secondary')
                                            .addClass('btn-success')
                                            .html(
                                                '<i class="fas fa-boxes"></i> Recibir Productos en Matriz'
                                            )
                                            .off('click').on('click', function() {
                                                confirmarRecepcionCompra(d.id);
                                            });
                                    } else if (d.estado === 'Recibido') {
                                        btn.show().attr('disabled', true)
                                            .removeClass('btn-success btn-primary')
                                            .addClass('btn-secondary')
                                            .html(
                                                '<i class="fas fa-check-circle"></i> Compra Recibida');
                                    } else {
                                        btn.hide();
                                    }

                                }

                            } else {
                                btn.hide();
                            }

                        } else {

                            $('#col-solicitante').removeClass('col-sm-3').addClass('col-sm-4');
                            $('#col-detalle').removeClass('col-sm-6').addClass('col-sm-4');
                            $('#col-fecha').removeClass('col-sm-3').addClass('col-sm-4');
                            // CASO TEMPORAL (Mantenemos la vista original de texto simple)
                            $('#label-centro').html('<i class="fas fa-warehouse"></i> Bodega');
                            $('#contenedor-items-dinamico').html(
                                `<span class="description-text text-muted">${d.bodega}</span>`);
                            $('#res-fechas').text(d.fecha);
                            $('#wrapper-observacion').hide();

                            // Lógica de botón procesar para BODEGA (tu código original)
                            if (d.puede_procesar) {
                                let btn = $('#btn-confirmar').show();
                                if (d.estado === 'Pendiente') {
                                    btn.attr('disabled', false).removeClass('btn-primary btn-secondary')
                                        .addClass('btn-success')
                                        .html('<i class="fas fa-download"></i> Confirmar Recepción');
                                } else if (d.estado === 'Recibido') {
                                    btn.attr('disabled', false).removeClass('btn-success btn-secondary')
                                        .addClass('btn-primary')
                                        .html('<i class="fas fa-upload"></i> Confirmar Entrega');
                                } else {
                                    btn.attr('disabled', true).removeClass('btn-success btn-primary')
                                        .addClass('btn-secondary')
                                        .html('<i class="fas fa-check-double"></i> Finalizado');
                                }
                            } else {
                                $('#btn-confirmar').hide();
                            }
                        }

                        $('html, body').animate({
                            scrollTop: $("#resultado-busqueda").offset().top
                        }, 800);
                    } else {
                        $('#resultado-busqueda').hide();

                        if (response.restricted) {
                            // MENSAJE ELEGANTE DE RESTRICCIÓN
                            Swal.fire({
                                icon: 'lock',
                                title: 'Acceso Denegado',
                                text: response.message,
                                footer: '<span class="text-info">Si crees que esto es un error, contacta a Sistemas.</span>',
                                confirmButtonColor: '#d33',
                            });
                        } else {
                            // Mensaje de "No encontrado" normal
                            $('#sin-resultados').fadeIn();
                            Swal.fire('No encontrado', response.message, 'error');
                        }
                    }
                }
            });
        });

        // Evento para procesar (Solo aplica a Temporales en este contexto)
        $('#btn-confirmar').click(function() {
            if (!solicitudIdActual) return;
            Swal.fire({
                title: '¿Desea procesar el cambio de estado?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, confirmar',
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post("{{ route('admin.solicitudes.procesar') }}", {
                        _token: "{{ csrf_token() }}",
                        id: solicitudIdActual
                    }, function(res) {
                        if (res.success) {
                            Swal.fire('¡Éxito!', res.message, 'success');
                            $('#btn-buscar').click();
                        }
                    });
                }
            });
        });

        function confirmarRecepcionCompra(id) {
            Swal.fire({
                title: '¿Confirmar Ingreso de Mercancía?',
                text: "Se incrementará el stock en la Bodega Matriz.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                confirmButtonText: '<i class="fas fa-check"></i> Sí, recibir ahora',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    let url = "{{ route('admin.solicitudes.recibir', ':id') }}".replace(':id', id);

                    // IMPORTANTE: Retornar directamente el $.ajax
                    return $.ajax({
                            url: url,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                _method: 'PATCH'
                            },
                            dataType: 'json'
                        })
                        .then(response => {
                            // Si el controlador responde success: false, lanzamos error para que lo atrape el modal
                            if (!response.success) {
                                throw new Error(response.message || 'Error desconocido');
                            }
                            return response; // Si todo ok, pasa al .then(result)
                        })
                        .catch(error => {
                            Swal.showValidationMessage(`Solicitud fallida: ${error.message}`);
                        });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                // result.value contiene el JSON que retornó el controlador
                if (result.isConfirmed && result.value) {
                    Swal.fire({
                        title: '¡Éxito!',
                        text: result.value.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    // Refrescamos la consulta igual que en tus otros procesos
                    $('#btn-buscar').click();
                }
            });
        }

        function despacharSuministro(id) {
            Swal.fire({
                title: '¿Confirmar Despacho?',
                text: "Se descontará el stock de los productos seleccionados y se marcará como despachado.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'Sí, despachar',
                input: 'textarea',
                inputPlaceholder: 'Ingrese alguna observación opcional del despacho...',
                didOpen: () => {
                    const textarea = Swal.getInput();
                    textarea.style.resize = 'none';
                    textarea.style.height = '100px';
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Procesando despacho...',
                        text: 'Por favor espere mientras actualizamos el inventario.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: "{{ route('admin.solicitudes.suministros_despachar') }}",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            id: id,
                            observacion: result.value
                        },
                        success: function(res) {
                            if (res.success) {
                                Swal.fire('Despachado', res.message, 'success');
                                $('#btn-buscar').click();
                            } else {
                                Swal.fire('Error', res.message, 'error');
                            }
                        },
                        error: function(err) {
                            Swal.fire('Error', 'No se pudo procesar la solicitud', 'error');
                        }
                    });
                }
            });
        }
    </script>
@stop
