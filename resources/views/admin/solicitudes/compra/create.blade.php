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
                            <div class="col-md-5 form-group">
                                <label>Producto / Item <span class="text-danger">*</span></label>
                                <select id="select_producto" name="item_id" class="form-control select2" required>
                                    <option value="">Escriba el nombre del producto...</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->id }}">{{ $producto->codigo }} -
                                            {{ $producto->nombre }} - {{ $producto->marca }} - {{ $producto->modelo }} -
                                            {{ $producto->unidad_medida->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Cantidad <span class="text-danger">*</span></label>
                                <input type="number" id="input_cantidad" name="cantidad" class="form-control"
                                    min="1" value="1" required>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Fecha de Solicitud</label>
                                <input type="date" name="fecha_solicitud" class="form-control"
                                    value="{{ $fecha_hoy }}" readonly>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <label>Resumen de Solicitud:</label>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead class="bg-navy">
                                            <tr>
                                                <th style="width: 50px">Nº</th>
                                                <th>Producto</th>
                                                <th>Bodega</th>
                                                <th style="width: 150px">Cantidad</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tabla_cuerpo">
                                            {{-- Aquí se insertará el contenido mediante JS --}}
                                            <tr id="fila_vacia">
                                                <td colspan="4" class="text-center text-muted">
                                                    <em>Debe seleccionar un producto arriba para visualizar el
                                                        inventario...</em>
                                                </td>
                                            </tr>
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
                                <i class="fas fa-check-double"></i> Confirmar y Enviar Solicitud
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
        $(document).ready(function() {
            // Inicializar Select2
            $('#select_producto').select2({
                theme: 'bootstrap4',
                placeholder: "Busque y seleccione un producto",
                allowClear: true,
                width: '100%'
            });

            // Eventos
            $('#select_producto').on('change', actualizarTabla);
            $('#input_cantidad').on('input', actualizarTabla);

            // Función para actualizar la tabla
            function actualizarTabla() {
                let idProducto = $('#select_producto').val();
                let nombreProducto = $('#select_producto').find('option:selected').text();
                let cantidad = $('#input_cantidad').val();
                let bodegaHtml = $('select[name="bodega_id"]').prop('outerHTML'); // Mantenemos el select de bodega

                let cuerpo = $('#tabla_cuerpo');

                if (idProducto) {
                    // Si hay producto, mostramos la fila con datos
                    cuerpo.html(`
                        <tr>
                            <td>1</td>
                            <td><strong>${nombreProducto}</strong></td>
                            <td>${bodegaHtml}</td>
                            <td class="font-weight-bold">${cantidad}</td>
                        </tr>
                    `);
                } else {
                    // Si está vacío (o se presiona la X), volvemos al mensaje que ocupa todo
                    cuerpo.html(`
                        <tr id="fila_vacia">
                            <td colspan="4" class="text-center text-muted">
                                <em>Debe seleccionar un producto arriba para visualizar el inventario...</em>
                            </td>
                        </tr>
                    `);
                }
            }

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
                            formulario[0].reset();
                            // Opcional: Recargar la página si quieres limpiar todo el estado de Laravel
                            // window.location.reload(); 
                        }, 2000);
                    }
                });
            });
        });
    </script>
@stop
