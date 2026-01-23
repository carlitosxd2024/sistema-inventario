@extends('adminlte::page')

@section('title', 'Reportería de Items')

@section('content_header')
    <h1><i class="fas fa-chart-line"></i> <b>Reportería de Movimientos</b></h1>
@stop

@section('css')
    <style>
        .filter-card {
            border-left: 4px solid #007bff;
        }

        .stats-card {
            border-radius: 10px;
            transition: transform 0.3s;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .badge-doc {
            font-size: 0.9rem;
            padding: 0.4rem 0.8rem;
        }

        /*  CENTRAR FOOTER DE ADMINLTE */
        .main-footer {
            text-align: center !important;
            padding: 160px !important;
           
        }

        .main-footer strong,
        .main-footer div {
            display: inline !important;
        }
    </style>
@stop

@section('content')
    <form action="{{ route('admin.reportes.items.generar') }}" method="POST" id="form-reporte" target="_blank">
        @csrf

        {{-- Filtros Avanzados --}}
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de Búsqueda</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            {{-- Fechas --}}
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Fecha Desde <span class="text-danger">*</span></label>
                                    <input type="date" name="fecha_desde" class="form-control"
                                        value="{{ date('Y-m-01') }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Fecha Hasta <span class="text-danger">*</span></label>
                                    <input type="date" name="fecha_hasta" class="form-control"
                                        value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>

                            {{-- Tipo de Documento --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tipo de Documento</label>
                                    <select name="tipo_documento" id="tipo_documento" class="form-control">
                                        <option value="NONE">-- Seleccione una opción --</option>
                                        <option value="ALL">Todos los Documentos</option>
                                        <option value="REQC">
                                            <span class="badge badge-success">REQC</span> Solicitud de Compra
                                        </option>
                                        <option value="REQI">
                                            <span class="badge badge-danger">REQI</span> Solicitud de Suministro
                                        </option>
                                        <option value="TEMP">
                                            <span class="badge badge-info">TEMP</span> Solicitud Temporal
                                        </option>
                                        <option value="TRF">
                                            <span class="badge badge-warning">TRF</span> Transferencias
                                        </option>
                                        <option value="OP">
                                            <span class="badge badge-primary">OP</span> Orden de Producción
                                        </option>
                                        @role(['BODEGA', 'SUPERVISOR'])
                                            <option value="DEV">DEV Devoluciones</option>
                                        @endrole

                                    </select>
                                </div>
                            </div>



                            {{-- Item --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Item</label>
                                    <select name="item_id" class="form-control">
                                        <option value="">-- Seleccione una opción --</option>
                                        <option value="ALL">Todos los Items</option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">
                                                {{ $item->codigo }} - {{ $item->nombre }} - {{ $item->marca->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Bodega --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bodega</label>
                                    <select name="bodega_id" class="form-control">
                                        <option value="">-- Seleccione una opción --</option>
                                        <option value="ALL">Todas las Bodegas</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Categoría --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Categoría</label>
                                    <select name="categoria_id" class="form-control">
                                        <option value="">-- Seleccione una opción --</option>
                                        <option value="ALL">Todas las Categorías</option>
                                        @foreach ($categorias as $categoria)
                                            <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Marca --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Marca</label>
                                    <select name="marca_id" class="form-control">
                                        <option value="">-- Seleccione una opción --</option>
                                        <option value="ALL">Todas las Marcas</option>
                                        @foreach ($marcas as $marca)
                                            <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Departamento --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Departamento</label>
                                    <select name="departamento_id" class="form-control">
                                        <option value="">-- Seleccione una opción --</option>
                                        <option value="ALL">Todos los Departamentos</option>
                                        @foreach ($departamentos as $departamento)
                                            <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Leyenda informativa --}}
                        {{-- <div class="alert alert-info">
                            <h5><i class="icon fas fa-info-circle"></i> Información:</h5>
                            <ul class="mb-0">
                                <li><strong>REQC:</strong> Solicitudes de Compra (Entradas al inventario)</li>
                                <li><strong>REQI:</strong> Solicitudes de Suministro (Salidas del inventario)</li>
                                <li><strong>TEMP:</strong> Solicitudes Temporales (No afectan inventario, solo proceso
                                    administrativo)</li>
                                <li><strong>TRF:</strong> Transferencias de items entre ubicaciones o bodegas</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Botones de Acción --}}
                        <div class="row">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <button type="button" class="btn btn-info btn-lg" id="btn-vista-previa">
                                            <i class="fas fa-search"></i> Buscar
                                        </button>
                                        <button type="button" class="btn btn-danger btn-lg ml-2" id="btn-pdf">
                                            <i class="fas fa-file-pdf"></i> Generar PDF
                                        </button>
                                        <button type="button" class="btn btn-success btn-lg ml-2" id="btn-excel">
                                            <i class="fas fa-file-excel"></i> Generar Excel
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
    </form>

    {{-- Área de Vista Previa --}}
    <div id="vista-previa-container" style="display: none;">
        <div class="card">
            <div class="card-header bg-info">
                <h3 class="card-title"><i class="fas fa-eye"></i> Reporte</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" id="btn-cerrar-preview">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="card-body" id="vista-previa-content">
                {{-- Contenido dinámico --}}
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            // Mostrar/ocultar subtipo de transferencia según selección
            $('#tipo_documento').change(function() {
                if ($(this).val() === 'TRF') {
                    $('#div_subtipo_transferencia').slideDown();
                } else {
                    $('#div_subtipo_transferencia').slideUp();
                    $('select[name="subtipo_transferencia"]').val('ALL');
                }
            });

            // Cerrar vista previa
            $('#btn-cerrar-preview').click(function() {
                $('#vista-previa-container').slideUp();
            });

            // Función de validación
            function validarFormulario() {
                var fechaDesde = $('input[name="fecha_desde"]').val();
                var fechaHasta = $('input[name="fecha_hasta"]').val();

                if (!fechaDesde || !fechaHasta) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Las fechas son obligatorias'
                    });
                    return false;
                }

                if (fechaDesde > fechaHasta) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'La fecha desde no puede ser mayor a la fecha hasta'
                    });
                    return false;
                }

                return true;
            }

            // Generar PDF
            $('#btn-pdf').click(function() {
                if (!validarFormulario()) return;

                $('input[name="formato"]').remove();
                $('<input>').attr({
                    type: 'hidden',
                    name: 'formato',
                    value: 'pdf'
                }).appendTo('#form-reporte');

                Swal.fire({
                    title: 'Generando PDF...',
                    text: 'Por favor espere',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $('#form-reporte')[0].submit();

                setTimeout(() => {
                    Swal.close();
                }, 3000);
            });

            // Generar Excel
            $('#btn-excel').click(function() {
                if (!validarFormulario()) return;

                $('input[name="formato"]').remove();
                $('<input>').attr({
                    type: 'hidden',
                    name: 'formato',
                    value: 'excel'
                }).appendTo('#form-reporte');

                Swal.fire({
                    title: 'Generando Excel...',
                    text: 'Por favor espere',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $('#form-reporte')[0].submit();

                setTimeout(() => {
                    Swal.close();
                }, 3000);
            });

            // Vista Previa
            $('#btn-vista-previa').click(function() {
                if (!validarFormulario()) return;

                Swal.fire({
                    title: 'Cargando...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '{{ route('admin.reportes.items.vista_previa') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        fecha_desde: $('input[name="fecha_desde"]').val(),
                        fecha_hasta: $('input[name="fecha_hasta"]').val(),
                        tipo_documento: $('select[name="tipo_documento"]').val(),
                        subtipo_transferencia: $('select[name="subtipo_transferencia"]').val(),
                        item_id: $('select[name="item_id"]').val(),
                        bodega_id: $('select[name="bodega_id"]').val(),
                        categoria_id: $('select[name="categoria_id"]').val(),
                        marca_id: $('select[name="marca_id"]').val(),
                        departamento_id: $('select[name="departamento_id"]').val()
                    },
                    success: function(response) {
                        console.log('✅ Respuesta recibida:', response);
                        Swal.close();
                        $('#vista-previa-content').html(response);
                        $('#vista-previa-container').slideDown();
                        $('html, body').animate({
                            scrollTop: $('#vista-previa-container').offset().top - 100
                        }, 500);
                    },
                    error: function(xhr, status, error) {
                        console.error('❌ Error:', xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo cargar la vista previa: ' + error,
                            footer: '<small>Revisa la consola para más detalles</small>'
                        });
                    }
                });
            });
        });
    </script>

@stop
