@extends('adminlte::page')

@section('title', 'Reportería de Items')

@section('content_header')
    <h1><i class="fas fa-chart-line"></i> <b>Reportería de Items</b></h1>
@stop

@section('css')
    <style>
        .filter-card {
            border-left: 4px solid #007bff;
        }

        .report-type-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .report-type-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .report-type-card.selected {
            border-color: #007bff;
            background-color: #e7f3ff;
        }

        .report-icon {
            font-size: 3rem;
            margin-bottom: 10px;
        }
    </style>
@stop

@section('content')
    <form action="{{ route('admin.reportes.items.generar') }}" method="POST" id="form-reporte" target="_blank">
        @csrf

        {{-- Selección de Tipo de Reporte --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title"><i class="fas fa-list-check"></i> Seleccione el Tipo de Reporte</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="report-type-card card text-center p-3" data-type="movimientos">
                                    <i class="fas fa-exchange-alt report-icon text-info"></i>
                                    <h6>Movimientos</h6>
                                    <small>Entradas, Salidas y Transferencias</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="report-type-card card text-center p-3" data-type="stock">
                                    <i class="fas fa-boxes report-icon text-success"></i>
                                    <h6>Stock Actual</h6>
                                    <small>Existencias por Bodega</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="report-type-card card text-center p-3" data-type="rotacion">
                                    <i class="fas fa-sync-alt report-icon text-warning"></i>
                                    <h6>Rotación</h6>
                                    <small>Índice de Rotación de Items</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="report-type-card card text-center p-3" data-type="despachos">
                                    <i class="fas fa-truck report-icon text-danger"></i>
                                    <h6>Despachos</h6>
                                    <small>Suministros Entregados</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="report-type-card card text-center p-3" data-type="todos">
                                    <i class="fas fa-file-invoice report-icon text-dark"></i>
                                    <h6>Reporte Completo</h6>
                                    <small>Todos los Análisis</small>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="tipo_reporte" id="tipo_reporte" required>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtros Avanzados --}}
        <div class="row">
            <div class="col-md-12">
                <div class="card filter-card">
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

                            {{-- Item Específico --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Item Específico (Opcional)</label>
                                    <select name="item_id" class="form-control">
                                        <option value="">Todos los Items</option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">
                                                {{ $item->codigo }} - {{ $item->nombre }} - {{ $item->marca->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Bodega --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Bodega (Opcional)</label>
                                    <select name="bodega_id" class="form-control">
                                        <option value="">Todas las Bodegas</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Categoría --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Categoría (Opcional)</label>
                                    <select name="categoria_id" class="form-control">
                                        <option value="">Todas las Categorías</option>
                                        @foreach ($categorias as $categoria)
                                            <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Marca --}}
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Marca (Opcional)</label>
                                    <select name="marca_id" class="form-control">
                                        <option value="">Todas las Marcas</option>
                                        @foreach ($marcas as $marca)
                                            <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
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
                        <button type="button" class="btn btn-danger btn-lg" id="btn-pdf">
                            <i class="fas fa-file-pdf"></i> Generar PDF
                        </button>
                        <button type="button" class="btn btn-success btn-lg ml-2" id="btn-excel">
                            <i class="fas fa-file-excel"></i> Generar Excel
                        </button>
                        <button type="button" class="btn btn-info btn-lg ml-2" id="btn-vista-previa">
                            <i class="fas fa-eye"></i> Vista Previa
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
                <h3 class="card-title"><i class="fas fa-eye"></i> Vista Previa del Reporte</h3>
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
            // Selección de tipo de reporte
            $('.report-type-card').click(function() {
                $('.report-type-card').removeClass('selected');
                $(this).addClass('selected');
                $('#tipo_reporte').val($(this).data('type'));
            });

            // Cerrar vista previa
            $('#btn-cerrar-preview').click(function() {
                $('#vista-previa-container').slideUp();
            });

            // Función de validación mejorada
            function validarFormulario() {
                // Validar tipo de reporte
                if (!$('#tipo_reporte').val()) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Debe seleccionar un tipo de reporte'
                    });
                    return false;
                }

                // Validar fechas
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

                // Validar que fecha desde sea menor o igual a fecha hasta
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

                // Remover campo formato previo si existe
                $('input[name="formato"]').remove();

                // Agregar campo formato
                $('<input>').attr({
                    type: 'hidden',
                    name: 'formato',
                    value: 'pdf'
                }).appendTo('#form-reporte');

                console.log('Generando PDF...');

                // Mostrar mensaje
                Swal.fire({
                    title: 'Generando PDF...',
                    text: 'Por favor espere',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Submit del formulario
                $('#form-reporte')[0].submit();

                // Cerrar mensaje después de un tiempo
                setTimeout(() => {
                    Swal.close();
                }, 3000);
            });

            // Generar Excel
            $('#btn-excel').click(function() {
                if (!validarFormulario()) return;

                // Remover campo formato previo si existe
                $('input[name="formato"]').remove();

                // Agregar campo formato
                $('<input>').attr({
                    type: 'hidden',
                    name: 'formato',
                    value: 'excel'
                }).appendTo('#form-reporte');

                console.log('Generando Excel...');

                // Mostrar mensaje
                Swal.fire({
                    title: 'Generando Excel...',
                    text: 'Por favor espere',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Submit del formulario
                $('#form-reporte')[0].submit();

                // Cerrar mensaje después de un tiempo
                setTimeout(() => {
                    Swal.close();
                }, 3000);
            });

            // Vista Previa
            $('#btn-vista-previa').click(function() {
                if (!validarFormulario()) return;

                console.log('Cargando vista previa...');

                Swal.fire({
                    title: 'Cargando Vista Previa...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '{{ route('admin.reportes.items.vista_previa') }}',
                    method: 'POST',
                    data: $('#form-reporte').serialize(),
                    success: function(response) {
                        console.log('Vista previa cargada');
                        Swal.close();
                        $('#vista-previa-content').html(response);
                        $('#vista-previa-container').slideDown();
                        $('html, body').animate({
                            scrollTop: $('#vista-previa-container').offset().top - 100
                        }, 500);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                        console.error('Response:', xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'No se pudo cargar la vista previa: ' + error
                        });
                    }
                });
            });

            // Debug: Ver cuando se hace clic en los botones
            $('button').click(function() {
                console.log('Botón clickeado:', $(this).attr('id'));
            });
        });
    </script>
@stop
