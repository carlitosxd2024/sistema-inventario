@extends('adminlte::page')

@section('plugins.Select2', true) {{-- Activamos el plugin de AdminLTE --}}

@section('content_header')
    <h1><b>Nueva Solicitud de Compras</b></h1>
@stop

@section('css')
    <style>
        .select2-container--bootstrap4 .select2-selection--single {
            height: calc(2.25rem + 2px) !important;
            border: 1px solid #ced4da !important;
        }

        /* Mover la X de 'allowClear' a la derecha */
        .select2-container--bootstrap4 .select2-selection--single .select2-selection__clear {
            float: right !important;
            margin-right: 10px !important;
            margin-left: 0 !important;
            position: relative !important;
        }

        /* Quitar el borde azul por defecto y usar el de AdminLTE */
        .select2-container--bootstrap4.select2-container--focus .select2-selection {
            border-color: #80bdff !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }
    </style>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <form action="{{ route('admin.solicitud_compras.store') }}" method="POST" id="form-compra">
                @csrf
                <div class="card card-primary card-outline shadow">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-shopping-cart"></i> Formulario de Requerimiento</h3>
                    </div>

                    <div class="card-body">

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Persona Solicitante</label>
                                <input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Departamento</label>
                                <input type="text" class="form-control"
                                    value="{{ auth()->user()->departamento->nombre ?? 'N/A' }}" readonly>
                            </div>
                        </div>

                        <hr>

                        <div class="row mt-3">
                            <div class="col-md-5">
                                <label>Producto / Item <span class="text-danger">*</span></label>
                                <select id="select_producto" class="form-control select2">
                                    <option value="">Buscar producto...</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->id }}" data-nombre="{{ $producto->nombre }}">
                                            {{ $producto->codigo }} -
                                            {{ $producto->nombre }} - {{ $producto->marca->nombre }} -
                                            {{ $producto->modelo }} -
                                            {{ $producto->unidadMedida->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label>Cantidad <span class="text-danger">*</span></label>
                                <input type="number" id="input_cantidad" class="form-control" min="1"
                                    value="1">
                            </div>
                            <div class="col-md-2">
                                <label>&nbsp;</label>
                                <button type="button" id="btn-agregar" class="btn btn-primary btn-block">
                                    <i class="fas fa-plus"></i> Añadir
                                </button>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Fecha de Solicitud</label>
                                <input type="date" name="fecha_solicitud" class="form-control"
                                    value="{{ $fecha_hoy }}" readonly>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <label>Productos Seleccionados:</label>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead class="bg-navy">
                                            <tr>
                                                <th>Nº</th>
                                                <th>Producto</th>
                                                <th>Cantidad</th>
                                                <th style="width: 50px">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tabla_cuerpo">
                                            {{-- Aquí se cargarán los productos dinámicamente --}}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12 form-group">
                                <label>Descripción / Justificación (Opcional)</label>
                                <textarea name="descripcion" class="form-control" rows="2" style="resize: none;"
                                    placeholder="Detalles adicionales..."></textarea>
                            </div>
                        </div>

                        <div class="card-footer mt-2 text-right">
                            <button type="button" id="btn-guardar" class="btn btn-success shadow-lg">
                                <i class="fas fa-check-double"></i> Enviar Solicitud
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
    <script>
        let contadorFilas = 0;

        $('#btn-agregar').click(function() {
            let idProducto = $('#select_producto').val();
            let nombreProducto = $('#select_producto').find('option:selected').data('nombre');
            let cantidad = $('#input_cantidad').val();

            if (!idProducto || cantidad < 1) {
                Swal.fire('Error', 'Seleccione un producto y cantidad válida', 'error');
                return;
            }

            let existe = false;
            $('input[name="items[]"]').each(function() {
                if ($(this).val() == idProducto) {
                    existe = true;
                }
            });

            if (existe) {
                Swal.fire('Producto Duplicado', 'Este producto ya ha sido agregado a la lista.', 'error');
                return;
            }

            contadorFilas++;

            let fila = `
                    <tr id="fila_${contadorFilas}">
                        <td>${contadorFilas}</td>
                        <td>
                            <input type="hidden" name="items[]" value="${idProducto}">
                            ${nombreProducto}
                        </td>
                        <td>
                            <input type="hidden" name="cantidades[]" value="${cantidad}">
                            ${cantidad}
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarFila(${contadorFilas})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;

            $('#tabla_cuerpo').append(fila);
            reenumerarFilas();
            // Limpiar select y cantidad
            $('#select_producto').val(null).trigger('change');
            $('#input_cantidad').val(1);
        });

        function eliminarFila(index) {
            $(`#fila_${index}`).remove();
            reenumerarFilas();
        }

        function reenumerarFilas() {
            $('#tabla_cuerpo tr').each(function(index) {
                // index empieza en 0, así que sumamos 1
                $(this).find('td:first').text(index + 1);
            });
        }

        $(document).ready(function() {
            // Inicializar Select2
            $('#select_producto').select2({
                theme: 'bootstrap4',
                placeholder: "Busque y seleccione un producto",
                allowClear: true,
                width: '100%'
            });

            // Lógica de Guardado
            $('#btn-guardar').click(function(e) {
                let form = $('#form-compra');
                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }

                Swal.fire({
                    title: '¿Confirmar Solicitud?',
                    text: "Se registrará el pedido del producto en el sistema.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'Sí, enviar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();

                        Swal.fire({
                            title: '¡Solicitud Generada!',
                            text: 'El registro se guardó y el PDF se está descargando.',
                            icon: 'success',
                            timer: 3500,
                            showConfirmButton: false
                        });

                        setTimeout(function() {
                            form[0].reset();
                            window.location.reload();
                        }, 3000);
                    }
                });
            });
        });
    </script>
@stop
