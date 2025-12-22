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
                        <label for="codigo_solicitud">Ingrese el Código de Solicitud</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                            </div>
                            <input type="text" id="codigo_solicitud" class="form-control form-control-lg"
                                placeholder="TEMP-000001" autocomplete="off">
                            <div class="input-group-append">
                                <button type="button" id="btn-buscar" class="btn btn-primary btn-lg">
                                    <i class="fas fa-search"></i> Buscar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Contenedor de Resultados (Dinámico) --}}
        <div class="row mt-4" id="resultado-busqueda" style="display: none;">
            <div class="col-md-10">
                <div class="card card-widget widget-user shadow">
                    <div class="widget-user-header bg-info" id="header-estado">
                        <h3 class="widget-user-username" id="res-codigo">CÓDIGO: -----</h3>
                        <h5 class="widget-user-desc" id="res-estado">-----</h5>
                    </div>

                    <div class="card-footer bg-white">
                        <div class="row mt-3">
                            <div class="col-sm-4 border-right">
                                <div class="description-block">
                                    <h5 class="description-header text-primary"><i class="fas fa-user"></i> Solicitante</h5>
                                    <span class="description-text text-muted text-uppercase" id="res-usuario">---</span>
                                    <br>
                                    <span class="description-text text-muted" id="res-departamento">---</span>
                                </div>
                            </div>
                            <div class="col-sm-4 border-right">
                                <div class="description-block">
                                    <h5 class="description-header text-primary"><i class="fas fa-warehouse"></i> Bodega</h5>
                                    <span class="description-text text-muted" id="res-bodega">---</span>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="description-block">
                                    <h5 class="description-header text-primary"><i class="fas fa-calendar-alt"></i> Vigencia
                                    </h5>
                                    <span class="description-text text-muted" id="res-fechas">---</span>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="p-3">
                            <h6 class="font-weight-bold text-primary"><i class="fas fa-align-justify"></i> Motivo de
                                Solicitud:</h6>
                            <p class="text-justify border p-3 rounded bg-light" id="res-descripcion">
                                No hay información disponible.
                            </p>
                        </div>

                        <div class="text-right pb-3 pr-3">
                            <button class="btn btn-secondary mr-2" onclick="location.reload()">
                                <i class="fas fa-redo"></i> Nueva Consulta
                            </button>
                            @if (auth()->user()->hasRole('BODEGA'))
                                <button class="btn btn-success btn-lg shadow" id="btn-confirmar">
                                    <i class="fas fa-check-circle"></i> Procesar Solicitud
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Mensaje cuando no se encuentra nada --}}
        <div id="sin-resultados" class="text-center mt-5 col-md-10" style="display: none;">
            <i class="fas fa-folder-open fa-4x text-muted"></i>
            <h4 class="text-muted mt-3">No se encontró ninguna solicitud con ese código.</h4>
        </div>
    </div>
@stop

@section('js')
    <script>
        let solicitudIdActual = null;

        $('#btn-buscar').click(function() {
            let codigo = $('#codigo_solicitud').val();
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
                        // Guardamos el ID para usarlo luego en la confirmación
                        solicitudIdActual = response.data.id;

                        $('#sin-resultados').hide();
                        $('#resultado-busqueda').fadeIn();

                        // Aplicar colores (Gris, Celeste, Verde)
                        $('#header-estado').removeClass(
                                'bg-info bg-warning bg-success bg-primary bg-secondary')
                            .addClass(response.data.color);

                        $('#res-codigo').text('CÓDIGO: ' + response.data.codigo);
                        $('#res-usuario').text(response.data.usuario);
                        $('#res-departamento').text(response.data.departamento);
                        $('#res-bodega').text(response.data.bodega);
                        $('#res-fechas').text(response.data.fecha_inicio + ' al ' + response.data
                            .fecha_fin);
                        $('#res-descripcion').text(response.data.descripcion);
                        $('#res-estado').text('Estado Actual: ' + response.data.estado);

                        // DINAMISMO DEL BOTÓN
                        let btn = $('#btn-confirmar');
                        if (!response.data.puede_procesar) {
                            btn.hide();
                        } else {
                            btn.show(); // Si es bodega, lo mostramos y aplicamos la lógica de estados

                            if (response.data.estado === 'Pendiente') {
                                btn.attr('disabled', false).removeClass('btn-primary btn-secondary')
                                    .addClass('btn-success')
                                    .html('<i class="fas fa-download"></i> Confirmar Recepción');
                            } else if (response.data.estado === 'Recibido') {
                                btn.attr('disabled', false).removeClass('btn-success btn-secondary')
                                    .addClass('btn-primary')
                                    .html('<i class="fas fa-upload"></i> Confirmar Entrega');
                            } else if (response.data.estado === 'Entregado') {
                                btn.attr('disabled', true).removeClass('btn-success btn-primary')
                                    .addClass('btn-secondary')
                                    .html('<i class="fas fa-check-double"></i> Solicitud Finalizada');
                            }
                        }

                        $('html, body').animate({
                            scrollTop: $("#resultado-busqueda").offset().top
                        }, 800);

                    } else {
                        $('#resultado-busqueda').hide();
                        $('#sin-resultados').fadeIn();
                        Swal.fire('No encontrado', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Ocurrió un error al consultar el servidor', 'error');
                }
            });
        });

        $('#btn-confirmar').click(function() {
            if (!solicitudIdActual) return;

            let textoEstado = $(this).text().trim();

            Swal.fire({
                title: '¿Desea continuar?',
                text: "Se registrará como: " + textoEstado,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, procesar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('admin.solicitudes.procesar') }}",
                        method: "POST",
                        data: {
                            _token: "{{ csrf_token() }}",
                            id: solicitudIdActual
                        },
                        success: function(res) {
                            if (res.success) {
                                Swal.fire('¡Éxito!', res.message, 'success');
                                $('#btn-buscar').click(); // Recarga visualmente la tarjeta
                            } else {
                                Swal.fire('Error', res.message, 'error');
                            }
                        }
                    });
                }
            });
        });
    </script>
@stop
