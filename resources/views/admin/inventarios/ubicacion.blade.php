@extends('adminlte::page')

@section('title', 'Inventario por Ubicación')

@section('content_header')
    <h1><i class="fas fa-archive"></i> <b>Inventario por Ubicación</b></h1>
@stop

@section('content')

    {{-- ALERTAS --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <strong>Errores encontrados:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TARJETAS RESUMEN --}}
    <div class="row mb-2">
        <div class="col-lg-3 col-md-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>{{ $totalItems }}</h3>
                    <p>Total Items</p>
                </div>
                <div class="icon"><i class="fas fa-boxes"></i></div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $disponibles }}</h3>
                    <p>Disponibles</p>
                </div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $stockBajo }}</h3>
                    <p>Stock Bajo</p>
                </div>
                <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ $sinStock }}</h3>
                    <p>Sin Stock</p>
                </div>
                <div class="icon"><i class="fas fa-times-circle"></i></div>
            </div>
        </div>
    </div>

    {{-- FORMULARIO DE ASIGNACIÓN --}}
    <div class="card">
        <div class="card-header bg-info py-2">
            <h3 class="card-title mb-0"><i class="fas fa-plus-circle"></i> <b>Asignar Item a Ubicación</b></h3>
        </div>
        <form method="POST" action="{{ route('admin.inventarios.asignar') }}" id="formAsignar">
            @csrf
            <div class="card-body py-2">
                <div class="row">
                    {{-- ITEM --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-control form-control-sm" required style="width: 100%;">
                                <option value="">-- Seleccione un Item --</option>
                                @foreach (\App\Models\Item::where('estado', 1)->orderBy('codigo')->get() as $item)
                                    <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                        {{ $item->codigo }} - {{ $item->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- BODEGA --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Bodega <span class="text-danger">*</span></label>
                            <select name="bodega_id" id="a_bodega" class="form-control form-control-sm" required>
                                <option value="">-- Seleccione una Bodega --</option>
                                @foreach ($bodegas as $bodega)
                                    <option value="{{ $bodega->id }}"
                                        {{ old('bodega_id') == $bodega->id ? 'selected' : '' }}>
                                        {{ $bodega->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- UBICACIÓN --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Ubicación <span class="text-danger">*</span></label>
                            <select name="ubicacion_id" id="a_ubicacion" class="form-control form-control-sm" required
                                disabled>
                                <option value="">-- Primero seleccione Bodega --</option>
                            </select>
                        </div>
                    </div>
                    {{-- SUBDIVISIONES PERCHA --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Subdivisiones Percha</label>
                            <select id="select_subdivisiones_percha" name="subdivision_percha_id"
                                class="form-control form-control-sm" disabled>
                                <option value="">-- Primero seleccione una Ubicación --</option>
                            </select>
                        </div>
                    </div>

                    {{-- FILA --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Fila <small class="text-muted"></small></label>
                            <select name="fila_id" id="a_fila" class="form-control form-control-sm" disabled>
                                <option value="">-- Primero seleccione Ubicación --</option>
                            </select>
                        </div>
                    </div>

                    {{-- CAJÓN --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Cajón <small class="text-muted"></small></label>
                            <select name="cajon_id" id="a_cajon" class="form-control form-control-sm" disabled>
                                <option value="">-- Primero seleccione Fila --</option>
                            </select>
                        </div>
                    </div>

                    {{-- SUBDIVISIÓN --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Subdivisión Cajón <small class="text-muted"></small></label>
                            <select name="subdivision" id="a_subdivision" class="form-control form-control-sm" disabled>
                                <option value="">-- Primero seleccione un Cajón --</option>
                            </select>
                        </div>
                    </div>
                    {{-- BOTONES --}}
                    <div class="col-md-4 col-sm-12 d-flex align-items-end">
                        <div class="form-group mb-2 w-100">
                            <button type="submit" class="btn btn-success btn-sm mr-1">
                                <i class="fas fa-save"></i> Asignar
                            </button>
                            <button type="reset" class="btn btn-secondary btn-sm" id="btnLimpiar">
                                <i class="fas fa-eraser"></i> Limpiar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- TABLA DE INVENTARIO --}}
    <div class="card mt-2">
        <div class="card-header bg-primary py-2">
            <h3 class="card-title mb-0"><i class="fas fa-list"></i> <b>Inventario Registrado</b></h3>
        </div>
        <div class="card-body" style="min-height: 500px;">
            <table class="table table-bordered table-hover table-sm" id="tablaInventario">
                <thead class="bg-primary">
                    <tr>
                        <th class="text-center" width="5%">#</th>
                        <th class="text-center">Item</th>
                        <th class="text-center">Bodega</th>
                        <th class="text-center">Ubicación</th>
                        <th class="text-center">Fila</th>
                        <th class="text-center">Cajón</th>
                        <th class="text-center">Stock Actual</th>
                        <th class="text-center no-export">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventarios as $inv)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-center">
                                <strong>{{ $inv->item->codigo }}</strong><br>
                                <small>{{ $inv->item->nombre }}</small>
                            </td>
                            <td class="text-center">{{ $inv->bodega->nombre }}</td>
                            <td class="text-center">
                                {{ $inv->ubicacion->tipo ?? 'N/A' }}-{{ $inv->ubicacion->nombre_principal ?? 'N/A' }}</td>
                            <td class="text-center">{{ $inv->fila->nombre ?? '-' }}</td>
                            <td class="text-center">
                                {{ $inv->cajon->nombre_cajon ?? '-' }}
                                @if ($inv->subdivision)
                                    - {{ $inv->subdivision }}
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $inv->stock_badge_class }}">
                                    {{ $inv->stock }}
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('admin.inventarios.show', $inv->id) }}" class="btn btn-info btn-sm"
                                    title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-2"></i><br>
                                No hay inventario registrado
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@stop

{{-- SECCIÓN CSS --}}
@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap4.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            height: 32px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 30px !important;
        }

        .dt-buttons .btn {
            margin-right: 8px;
        }

        .form-control-sm {
            height: calc(1.5em + .5rem + 2px) !important;
            padding: .25rem .5rem !important;
            font-size: .875rem !important;
        }

        .small-box {
            margin-bottom: 10px !important;
        }

        .card {
            margin-bottom: 10px !important;
        }
    </style>
@stop

{{-- SECCIÓN JS --}}
@section('js')
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap4.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Inicializar DataTable solo si hay filas
            @if ($inventarios->count() > 0)
                try {
                    let table = $('#tablaInventario').DataTable({
                        responsive: true,
                        language: {
                            emptyTable: "No hay información",
                            info: "Mostrando _START_ a _END_ de _TOTAL_ items",
                            infoEmpty: "Mostrando 0 a 0 de 0 items",
                            infoFiltered: "(Filtrado de _MAX_ total items)",
                            lengthMenu: "Mostrar _MENU_ items",
                            search: "Buscar:",
                            zeroRecords: "Sin resultados encontrados",
                            paginate: {
                                first: "Primero",
                                last: "Último",
                                next: "Siguiente",
                                previous: "Anterior"
                            }
                        },
                        order: [
                            [0, 'desc']
                        ],
                        pageLength: 25,
                        columnDefs: [{
                            orderable: false,
                            targets: 7
                        }],
                        dom: "<'row mb-2'<'col-md-6'B><'col-md-6 text-right'f>>rtip",
                        buttons: [{
                                extend: 'excelHtml5',
                                text: '<i class="fas fa-file-excel"></i> Excel',
                                className: 'btn btn-success btn-sm',
                                filename: 'ReporteInventario',
                                title: 'Inventario por Ubicación',
                                exportOptions: {
                                    columns: ':not(.no-export)'
                                }
                            },
                            {
                                extend: 'pdfHtml5',
                                text: '<i class="fas fa-file-pdf"></i> PDF',
                                className: 'btn btn-danger btn-sm',
                                filename: 'ReporteInventario',
                                title: 'Inventario por Ubicación',
                                orientation: 'landscape',
                                pageSize: 'A4',
                                exportOptions: {
                                    columns: ':not(.no-export)'
                                }
                            }
                        ],
                        destroy: true
                    });

                    let filtroBodega = `
                        <div class="d-inline-flex align-items-center ml-2">
                            <label class="mb-0 mr-2 font-weight-bold" style="font-size: 13px;">
                                Filtro por bodega:
                            </label>
                            <select id="filtroBodega" class="form-control form-control-sm" style="width:220px;">
                                <option value="">--- Selecciona una ---</option>
                                @foreach ($bodegas as $bodega)
                                    <option value="{{ $bodega->nombre }}">{{ $bodega->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    `;

                    $('.dt-buttons').append(filtroBodega);

                    $('#filtroBodega').on('change', function() {
                        let valor = this.value;
                        if (valor === '') {
                            table.column(2).search('^$', true, false).draw();
                        } else {
                            table.column(2).search(valor, true, false).draw();
                        }
                    });
                    table.column(2).search('^$', true, false).draw();
                } catch (error) {
                    console.error('Error inicializando DataTable:', error);
                }
            @else
                console.log('Tabla vacía - DataTable no inicializado');
            @endif

            // Función para cargar opciones en select
            const cargarOpciones = (url, selectElement, placeholder = '-- Seleccione --') => {
                console.log('Cargando desde URL:', url);

                selectElement.prop('disabled', true)
                    .html(`<option value="">Cargando...</option>`);

                $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    success: function(data) {
                        console.log('Datos recibidos:', data);

                        selectElement.html(`<option value="">${placeholder}</option>`);

                        if (Array.isArray(data) && data.length > 0) {
                            selectElement.prop('disabled', false);

                            data.forEach(item => {
                                selectElement.append(
                                    `<option value="${item.id}">${item.label ?? item.nombre ?? item.nombre_principal}</option>`
                                );
                            });

                        } else {
                            selectElement.html(
                                `<option value="">No hay opciones disponibles</option>`
                            );
                        }
                    },
                    error: function(xhr) {
                        console.error('Error AJAX:', xhr.responseText);
                        selectElement.prop('disabled', false);
                        selectElement.html(`<option value="">Error al cargar datos</option>`);
                    }
                });
            };

            // Limpiar selects dependientes
            const limpiarSelectsDependientes = () => {
                $('#a_ubicacion').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Bodega --</option>');
                $('#a_fila').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Ubicación --</option>');
                $('#a_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#a_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione un Cajón --</option>'
                );
            };

            // Bodega -> Ubicaciones
            $('#a_bodega').on('change', function() {
                const bodegaId = $(this).val();
                limpiarSelectsDependientes();

                if (bodegaId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/ubicaciones') }}/${bodegaId}`,
                        $('#a_ubicacion'),
                        '-- Seleccione una Ubicación --'
                    );
                }
            });

            // Ubicación -> Subdivisiones Percha
            // Ubicación -> Subdivisiones Percha (Ahora muestra nombres de filas)
            $('#a_ubicacion').on('change', function() {
                const ubicacionId = $(this).val();
                const selectSubPercha = $('#select_subdivisiones_percha');

                // Limpiar selects dependientes
                selectSubPercha.prop('disabled', true)
                    .html('<option value="">Cargando...</option>');
                $('#a_fila').prop('disabled', true)
                    .html('<option value="">-- Primero seleccione Subdivisión Percha --</option>');
                $('#a_cajon').prop('disabled', true)
                    .html('<option value="">-- Primero seleccione Fila --</option>');
                $('#a_subdivision').prop('disabled', true)
                    .html('<option value="">-- Primero seleccione un Cajón --</option>');

                if (ubicacionId) {
                    $.getJSON(`{{ url('admin/inventarios/api/subdivisiones_por_fila') }}/${ubicacionId}`,
                        function(
                            data) {
                            selectSubPercha.html('<option value="">-- Seleccione una Fila --</option>');

                            if (Array.isArray(data) && data.length > 0) {
                                selectSubPercha.prop('disabled', false);
                                data.forEach(fila => {
                                    selectSubPercha.append(
                                        `<option value="${fila.id}">${fila.nombre}</option>`
                                    );
                                });
                            } else {
                                selectSubPercha.html(
                                    '<option value="">No hay filas para esta ubicación</option>'
                                );
                            }
                        }).fail(function(xhr) {
                        console.error('Error al cargar filas:', xhr.responseText);
                        selectSubPercha.prop('disabled', false)
                            .html('<option value="">Error al cargar filas</option>');
                    });
                } else {
                    selectSubPercha.prop('disabled', true)
                        .html('<option value="">-- Primero seleccione una Ubicación --</option>');
                }
            });



            // Subdivisión Percha -> Filas
            // Subdivisión Percha -> Filas (fila_numero)
            $('#select_subdivisiones_percha').on('change', function() {
                const perchaFilaId = $(this).val();
                const filaSelect = $('#a_fila');

                filaSelect.prop('disabled', true)
                    .html('<option value="">Cargando...</option>');
                $('#a_cajon').prop('disabled', true)
                    .html('<option value="">-- Primero seleccione Fila --</option>');
                $('#a_subdivision').prop('disabled', true)
                    .html('<option value="">-- Primero seleccione un Cajón --</option>');

                if (perchaFilaId) {
                    $.getJSON(
                        `{{ url('admin/inventarios/api/filas_por_sub_percha') }}/${perchaFilaId}`,
                        function(data) {
                            filaSelect.html('<option value="">-- Seleccione una Fila --</option>');

                            if (Array.isArray(data) && data.length > 0) {
                                filaSelect.prop('disabled', false);
                                data.forEach(fila => {
                                    filaSelect.append(
                                        `<option value="${fila.id}">${fila.nombre}</option>`
                                    );
                                });
                            } else {
                                filaSelect.html('<option value="">No hay filas registradas</option>');
                            }
                        }
                    ).fail(function(xhr) {
                        console.error('Error al cargar filas:', xhr.responseText);
                        filaSelect.html('<option value="">Error al cargar filas</option>');
                    });
                } else {
                    filaSelect.prop('disabled', true)
                        .html('<option value="">-- Primero seleccione Subdivisión Percha --</option>');
                }
            });

            // Fila -> Cajones
            $('#a_fila').on('change', function() {
                const filaNumero = $(this).val();
                const ubicacionId = $('#a_ubicacion').val();

                $('#a_cajon').prop('disabled', true)
                    .html('<option value="">Cargando...</option>');

                if (filaNumero && ubicacionId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/cajones') }}/${ubicacionId}/${filaNumero}`,
                        $('#a_cajon'),
                        '-- Seleccione un Cajón  --'
                    );
                }
            });

            // Cajón -> Subdivisiones
            $('#a_cajon').on('change', function() {
                const cajonId = $(this).val();

                $('#a_subdivision').prop('disabled', true)
                    .html('<option value="">Cargando...</option>');

                if (cajonId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/subdivisiones') }}/${cajonId}`,
                        $('#a_subdivision'),
                        '-- Seleccione una Subdivisión  --'
                    );
                }
            });


            // Botón limpiar
            $('#btnLimpiar').on('click', function() {
                limpiarSelectsDependientes();
            });

            // Ocultar alertas automáticamente
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 20000);
        });
    </script>
@endsection
