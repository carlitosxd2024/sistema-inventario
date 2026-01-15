@extends('adminlte::page')

@section('plugins.Select2', true) {{-- Activamos el plugin de AdminLTE --}}

@section('content_header')
    <h1><b>Requerimiento de Items</b></h1>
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

        .select2-results__options {
            max-height: 150px;
            /* Altura máxima antes de mostrar scroll */
            overflow-y: auto;
        }
    </style>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            {{-- Cambiamos la ruta al store de suministros --}}
            <form action="{{ route('admin.solicitudes.suministros_store') }}" method="POST" id="form-suministro">
                @csrf
                <div class="card card-info card-outline shadow"> {{-- Color azul claro para diferenciar de compras --}}
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-boxes"></i> Formulario de Pedido Interno</h3>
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
                                    <option value="">Buscar producto disponible...</option>
                                    @foreach ($productos as $producto)
                                        <option value="{{ $producto->id }}" data-nombre="{{ $producto->nombre }}"
                                            data-marca="{{ $producto->marca->nombre }}"
                                            data-modelo="{{ $producto->modelo }}"
                                            data-unidad="{{ $producto->unidadMedida->nombre }}"
                                            data-stock="{{ $producto->stock_matriz ?? 0 }}"
                                            data-autorizacion="{{ $producto->autorizaciones }}"
                                            data-existe-inv="{{ $producto->existe_en_matriz > 0 ? '1' : '0' }}">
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
                                <button type="button" id="btn-agregar" class="btn btn-info btn-block">
                                    <i class="fas fa-plus"></i> Añadir
                                </button>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Fecha de Pedido</label>
                                <input type="date" name="fecha_solicitud" class="form-control"
                                    value="{{ $fecha_hoy }}" readonly>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <label>Lista de Artículos a Solicitar:</label>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead class="bg-navy">
                                            <tr>
                                                <th>Nº</th>
                                                <th>Producto / Item</th>
                                                <th class="text-center">Cant. Solicitada</th>
                                                <th class="text-center">Stock Disponible (Matriz)</th>
                                                <th class="text-center">Bodega a Solicitar</th>
                                                <th style="width: 50px">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tabla_cuerpo"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12 form-group">
                                <label>Observaciones / Justificación del uso</label>
                                <textarea name="descripcion" class="form-control" rows="2" style="resize: none;"
                                    placeholder="Ej: Para uso en el área de recepción..."></textarea>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-3 form-group">
                                <label>Código de Operación</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-gray">OP-SERV</span>
                                    </div>
                                    {{-- Usamos un input mask o validación simple por JS --}}
                                    <input type="text" name="codigo_operacion" id="codigo_operacion" class="form-control"
                                        style="text-transform: uppercase; font-weight: bold;">
                                </div>
                                <small id="op-helper" class="text-muted">
                                    (Total esperado: OP-XXXXXX o SERVI-XXXXXX)
                                </small>
                            </div>
                        </div>

                        <div class="card-footer mt-2 text-right">
                            <button type="button" id="btn-guardar" class="btn btn-primary shadow-lg">
                                <i class="fas fa-paper-plane"></i> Procesar Requerimiento
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="modalBodegas" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-navy text-white">
                    <h5 class="modal-title"><i class="fas fa-boxes mr-2"></i> Stock por Ubicación</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Producto: <b id="nombre-producto-modal" class="text-primary text-uppercase"></b>
                    </p>
                    <div id="loading-inventario" class="text-center d-none">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                    </div>
                    <table class="table table-sm table-hover table-bordered" id="tabla-bodegas">
                        <thead class="bg-light">
                            <tr>
                                <th>Bodega / Estantería</th>
                                <th class="text-center">Stock</th>
                            </tr>
                        </thead>
                        <tbody id="contenido-bodegas"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        // Convertimos las bodegas de PHP a un objeto JS
        const bodegasDestino = @json($bodegasDestino);
        // Definimos la ruta usando Laravel, pero dejamos ":item" y ":bodega" como marcas
        const URL_CONSULTAR_STOCK =
            "{{ route('admin.inventario.consultar_stock', ['item_id' => ':item', 'bodega_id' => ':bodega']) }}";
    </script>
    <script>
        let contadorFilas = 0;

        $('#btn-agregar').click(function() {
            let idProducto = $('#select_producto').val();
            let selectedOpt = $('#select_producto').find('option:selected');
            let nombre = selectedOpt.data('nombre');
            let marca = selectedOpt.data('marca');
            let modelo = selectedOpt.data('modelo');
            let unidad = selectedOpt.data('unidad');
            let stockTotal = selectedOpt.data('stock');
            let requiereAutorizacion = selectedOpt.data('autorizacion');
            let cantidad = $('#input_cantidad').val();
            let existeEnInventario = selectedOpt.data('existe-inv');

            if (!idProducto || cantidad < 1) {
                Swal.fire('Error', 'Seleccione un producto y cantidad válida', 'error');
                return;
            }

            if (existeEnInventario == '0') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Ítem no parametrizado',
                    html: 'Este producto no tiene una <b>UBICACIÓN</b> definida en la Bodega Matriz.<br>',
                    confirmButtonColor: '#f39c12'
                });
                return;
            }

            if (requiereAutorizacion == 1) {
                Swal.fire({
                    title: '¡Atención!',
                    html: `El item "${nombre}" requiere autorización del <b>SUPERVISOR</b>. <br> Podrá agregarlo, pero pasará por revisión técnica.`,
                    icon: 'info',
                    confirmButtonText: 'Entendido',
                    confirmButtonColor: '#17a2b8' // Color info (azul cian)
                });
            }

            let opcionesBodegas = '<option value="">Seleccione bodega...</option>';
            bodegasDestino.forEach(bodega => {
                opcionesBodegas += `<option value="${bodega.id}">${bodega.nombre}</option>`;
            });

            contadorFilas++;

            let fila = `
                <tr id="fila_${contadorFilas}" class="fila-producto" data-stock-original="${stockTotal}" data-nombre-prod="${nombre}">
                    <td class="text-center align-middle">${contadorFilas}</td>
                    <td class="align-middle">
                        <input type="hidden" name="items[]" value="${idProducto}">
                        <b class="text-uppercase">${nombre}</b><br>
                        <small class="text-muted"><b>Marca:</b> ${marca} | <b>Mod:</b> ${modelo} | <b>Und:</b> ${unidad}</small>
                    </td>
                    <td class="text-center align-middle" style="width: 150px">
                        <input type="hidden" name="cantidades[]" value="${cantidad}">
                        <span class="badge badge-primary" style="font-size: 1rem px-3 py-2">${cantidad}</span>
                    </td>
                    <td class="text-center align-middle" style="width: 200px">
                        <div class="d-flex flex-column align-items-center">
                            <span class="badge ${stockTotal > 0 ? 'badge-success' : 'badge-danger'} mb-1" style="font-size: 0.9rem">
                                <i class="fas fa-warehouse"></i> ${stockTotal}
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-info border-0" 
                                    onclick="verDesgloseBodegas(${idProducto}, '${nombre}', '${marca}', '${modelo}', '${unidad}')">
                                <i class="fas fa-eye"></i> Detalle bodegas
                            </button>
                        </div>
                    </td>
                    <td class="text-center align-middle" style="width: 250px">
                        <select name="bodegas_destino[]" class="form-control form-control-sm select2-tabla" required>
                            ${opcionesBodegas}
                        </select>
                    </td>
                    <td class="text-center align-middle" style="width: 50px">
                        <button type="button" class="btn btn-danger btn-sm shadow-sm" onclick="eliminarFila(${contadorFilas})">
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

        $(document).on('change', '.select2-tabla', function() {
            let select = $(this);
            let bodegaId = select.val();
            let fila = select.closest('tr');
            let itemId = fila.find('input[name="items[]"]').val();
            let cantidadPedida = parseFloat(fila.find('input[name="cantidades[]"]').val());
            let nombreProd = fila.data('nombre-prod');
            let nombreBodega = select.find('option:selected').text();

            if (!bodegaId || !itemId) return;

            // Sustituimos los placeholders :item y :bodega por las variables de JS
            let urlFinal = URL_CONSULTAR_STOCK
                .replace(':item', itemId)
                .replace(':bodega', bodegaId);

            $.ajax({
                url: urlFinal, // Usamos la ruta generada por Laravel
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    let stockDisponible = parseFloat(response.stock);

                    if (cantidadPedida > stockDisponible) {
                        Swal.fire({
                            title: 'Stock Insuficiente',
                            html: `En la <b>${nombreBodega}</b> hay <b>${stockDisponible}</b> cantidades de ${nombreProd}.<br>` +
                                `La cantidad solicitada (<b>${cantidadPedida}</b>) supera lo disponible.<br>` +
                                `<b>Seleccione otra Bodega</b>`,
                            icon: 'error',
                            confirmButtonColor: '#d33'
                        });

                        // Limpiamos el select
                        select.val(null).trigger('change');
                    }
                },
                error: function(xhr) {
                    console.error("Error en la consulta:", xhr.responseText);
                }
            });
        });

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
                let form = $('#form-suministro');
                let valid = true;

                if ($('input[name="items[]"]').length === 0) {
                    Swal.fire('Atención', 'Debe añadir al menos un producto a la lista.', 'warning');
                    return;
                }

                //Verificar que todas las filas tengan una bodega seleccionada
                $('.select2-tabla').each(function() {
                    if (!$(this).val()) {
                        $(this).addClass('is-invalid');
                        valid = false;
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });

                if (!valid) {
                    Swal.fire('Atención', 'Debe asignar una bodega de destino a todos los artículos.',
                        'warning');
                    return;
                }

                Swal.fire({
                    title: '¿Confirmar Solicitud?',
                    text: "Se registrará el pedido y se generará el comprobante PDF.",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    confirmButtonText: 'Sí, enviar',
                    cancelButtonText: 'Cancelar',
                    showLoaderOnConfirm: true, // Muestra un loader en el botón
                    preConfirm: () => {
                        // Realizamos la petición AJAX dentro del preConfirm de SweetAlert
                        return $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize(),
                            dataType: 'json'
                        }).catch(error => {
                            Swal.showValidationMessage(
                                `Error: ${error.responseJSON.text}`);
                        });
                    },
                    allowOutsideClick: () => !Swal.isLoading()
                }).then((result) => {
                    if (result.isConfirmed && result.value) {
                        const response = result.value;

                        // Descarga forzada del PDF usando el base64 recibido
                        const linkSource = `data:application/pdf;base64,${response.pdf_base64}`;
                        const downloadLink = document.createElement("a");
                        downloadLink.href = linkSource;
                        downloadLink.download = response.filename;
                        downloadLink.click();

                        // Mostrar mensaje de éxito final
                        Swal.fire({
                            title: response.title,
                            text: response.text + " El PDF se ha descargado.",
                            icon: 'success',
                            timer: 4000,
                            showConfirmButton: false
                        }).then(() => {
                            // Refrescar o Redirigir al index
                            window.location.href =
                                "{{ route('admin.solicitudes.suministros_create') }}";
                        });
                    }
                });
            });
        });

        const URL_DETALLE_INVENTARIO = "{{ route('admin.inventario.get_detalle', ['id' => ':id']) }}";

        // Recibe los nuevos parámetros: marca, modelo, unidad
        function verDesgloseBodegas(id, nombre, marca, modelo, unidad) {
            if (!id) return;

            // Formateamos el encabezado con los detalles técnicos
            let encabezadoHTML = `
                <span class="text-uppercase font-weight-bold">${nombre}</span><br>
                <small class="text-muted">
                    <b>Marca:</b> ${marca} | <b>Mod:</b> ${modelo} | <b>Und:</b> ${unidad}
                </small>
            `;

            $('#nombre-producto-modal').html(encabezadoHTML);
            $('#contenido-bodegas').empty();
            $('#loading-inventario').removeClass('d-none');
            $('#modalBodegas').modal('show');

            let url = URL_DETALLE_INVENTARIO.replace(':id', id);

            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    let html = '';
                    let totalGeneral = 0;

                    if (data.length > 0) {
                        data.forEach(item => {
                            let stockNum = parseFloat(item.stock) || 0;
                            totalGeneral += stockNum;

                            html += `
                            <tr>
                                <td>
                                    <b>${item.bodega.nombre}</b><br>
                                    <small class="text-muted">${item.bodega.direccion || ''}</small>
                                </td>
                                <td class="text-center font-weight-bold ${stockNum > 0 ? 'text-success' : 'text-danger'}">
                                    ${item.stock}
                                </td>
                            </tr>`;
                        });

                        html += `
                        <tr class="bg-light">
                            <td class="text-right"><strong>TOTAL GENERAL:</strong></td>
                            <td class="text-center font-weight-bold text-primary" style="font-size: 1.1rem">
                                ${totalGeneral}
                            </td>
                        </tr>`;
                    } else {
                        html =
                            '<tr><td colspan="2" class="text-center text-muted">Sin stock en bodegas</td></tr>';
                    }

                    $('#loading-inventario').addClass('d-none');
                    $('#contenido-bodegas').html(html);
                },
                error: function(xhr) {
                    console.error(xhr.responseText);
                    alert("Error al consultar el inventario.");
                }
            });
        }

        $('#codigo_operacion').on('input', function() {
            let value = this.value.toUpperCase();

            // Si no hay guion, validamos el prefijo (solo letras, max 4)
            if (!value.includes('-')) {
                // Limpiamos: solo letras
                let prefijo = value.replace(/[^A-Z]/g, '');
                // Limitamos longitud a 4
                if (prefijo.length > 4) {
                    prefijo = prefijo.substring(0, 4);
                }
                this.value = prefijo;
            } else {
                // Si ya hay guion, separamos las partes
                let partes = value.split('-');
                let prefijo = partes[0].replace(/[^A-Z]/g, '').substring(0, 4);
                let sufijo = partes[1] || '';

                // Limpiamos sufijo: solo números y max 6
                sufijo = sufijo.replace(/[^0-9]/g, '').substring(0, 6);

                this.value = prefijo + '-' + sufijo;
            }
        });

        $('#codigo_operacion').on('keypress', function(e) {
            let value = this.value;
            // Si ya escribió 4 letras y no hay guion, lo ponemos automáticamente
            if (value.length === 4 && !value.includes('-') && e.which !== 8) {
                this.value = value + '-';
            }
        });
    </script>
@stop
