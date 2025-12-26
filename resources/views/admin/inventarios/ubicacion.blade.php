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
    <div class="row mb-3">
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
        <div class="card-header bg-info">
            <h3 class="card-title"><i class="fas fa-plus-circle"></i> <b>Asignar Item a Ubicación</b></h3>
        </div>
        <form method="POST" action="{{ route('admin.inventarios.asignar') }}" id="formAsignar">
            @csrf
            <div class="card-body">
                <div class="row">
                    {{-- ITEM --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-control select2" required style="width: 100%;">
                                <option value="">-- Seleccione un Item --</option>
                                @foreach (\App\Models\Item::where('estado', 1)->orderBy('nombre')->get() as $item)
                                    <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                        {{ $item->codigo }} - {{ $item->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- BODEGA --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Bodega <span class="text-danger">*</span></label>
                            <select name="bodega_id" id="a_bodega" class="form-control" required>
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
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Ubicación <span class="text-danger">*</span></label>
                            <select name="ubicacion_id" id="a_ubicacion" class="form-control" required disabled>
                                <option value="">-- Primero seleccione Bodega --</option>
                            </select>
                        </div>
                    </div>

                    {{-- FILA --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Fila <span class="text-danger">*</span></label>
                            <select name="fila_id" id="a_fila" class="form-control" required disabled>
                                <option value="">-- Primero seleccione Ubicación --</option>
                            </select>
                        </div>
                    </div>

                    {{-- CAJÓN --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Cajón <span class="text-danger">*</span></label>
                            <select name="cajon_id" id="a_cajon" class="form-control" required disabled>
                                <option value="">-- Primero seleccione Fila --</option>
                            </select>
                        </div>
                    </div>

                    {{-- CANTIDAD --}}
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Cantidad <span class="text-danger">*</span></label>
                            <input type="number" name="cantidad" min="1" class="form-control"
                                value="{{ old('cantidad', 1) }}" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Asignar Item
                </button>
                <button type="reset" class="btn btn-secondary" id="btnLimpiar">
                    <i class="fas fa-eraser"></i> Limpiar
                </button>
            </div>
        </form>
    </div>

    {{-- TABLA DE INVENTARIO --}}
    <div class="card mt-3">
        <div class="card-header bg-primary">
            <h3 class="card-title"><i class="fas fa-list"></i> <b>Inventario Registrado</b></h3>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-hover table-sm" id="tablaInventario">
                <thead class="bg-primary">
                    <tr>
                        <th width="5%">#</th>
                        <th>Item</th>
                        <th>Bodega</th>
                        <th>Ubicación</th>
                        <th>Fila</th>
                        <th>Cajón</th>
                        <th width="8%">Stock</th>
                        <th width="12%">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventarios as $inv)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <strong>{{ $inv->item->codigo }}</strong><br>
                                <small>{{ $inv->item->nombre }}</small>
                            </td>
                            <td>{{ $inv->bodega->nombre }}</td>
                            <td>{{ $inv->ubicacion->nombre_principal }}</td>
                            <td>{{ $inv->fila->nombre ?? '-' }}</td>
                            <td>{{ $inv->cajon->nombre_cajon ?? '-' }}</td>
                            <td class="text-center">
                                <span class="badge {{ $inv->stock_badge_class }}">
                                    {{ $inv->stock }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-success btn-sm" data-toggle="modal"
                                    data-target="#modalStock{{ $inv->id }}" title="Agregar Stock">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#modalReducir{{ $inv->id }}" title="Reducir Stock">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <a href="{{ route('admin.inventarios.show', $inv->id) }}" class="btn btn-info btn-sm"
                                    title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>

                        {{-- MODAL AGREGAR STOCK --}}
                        <div class="modal fade" id="modalStock{{ $inv->id }}">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('admin.inventarios.addStock', $inv->id) }}">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header bg-success">
                                            <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Agregar Stock</h5>
                                            <button type="button" class="close text-white"
                                                data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body">
                                            <p><strong>Item:</strong> {{ $inv->item->nombre }}</p>
                                            <p><strong>Stock Actual:</strong> <span
                                                    class="badge badge-info">{{ $inv->stock }}</span></p>
                                            <hr>
                                            <div class="form-group">
                                                <label>Cantidad a Agregar <span class="text-danger">*</span></label>
                                                <input type="number" name="cantidad" min="1"
                                                    class="form-control" value="1" required autofocus>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary"
                                                data-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-save"></i> Agregar
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- MODAL REDUCIR STOCK --}}
                        <div class="modal fade" id="modalReducir{{ $inv->id }}">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('admin.inventarios.reduceStock', $inv->id) }}">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title"><i class="fas fa-minus-circle"></i> Reducir Stock</h5>
                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body">
                                            <p><strong>Item:</strong> {{ $inv->item->nombre }}</p>
                                            <p><strong>Stock Actual:</strong> <span
                                                    class="badge badge-info">{{ $inv->stock }}</span></p>
                                            <hr>
                                            <div class="form-group">
                                                <label>Cantidad a Reducir <span class="text-danger">*</span></label>
                                                <input type="number" name="cantidad" min="1"
                                                    max="{{ $inv->stock }}" class="form-control" value="1"
                                                    required autofocus>
                                                <small class="text-muted">Máximo disponible: {{ $inv->stock }}</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary"
                                                data-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-warning">
                                                <i class="fas fa-save"></i> Reducir
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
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

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single {
            height: 38px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px !important;
        }
    </style>
@stop

@section('js')
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Inicializar DataTable solo si hay filas
            @if ($inventarios->count() > 0)
                try {
                    $('#tablaInventario').DataTable({
                        language: {
                            url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
                        },
                        order: [
                            [0, 'desc']
                        ],
                        pageLength: 25,
                        columnDefs: [{
                                orderable: false,
                                targets: 7
                            } // Desactivar ordenamiento en columna de acciones
                        ],
                        destroy: true // Permite reinicializar la tabla
                    });
                } catch (error) {
                    console.error('Error inicializando DataTable:', error);
                }
            @else
                console.log('Tabla vacía - DataTable no inicializado');
            @endif

            // Inicializar Select2
            $('.select2').select2({
                theme: 'bootstrap4',
                placeholder: '-- Seleccione --',
                allowClear: true
            });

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

            // Ubicación -> Filas
            $('#a_ubicacion').on('change', function() {
                const ubicacionId = $(this).val();
                $('#a_fila').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Ubicación --</option>');
                $('#a_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');

                if (ubicacionId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/filas') }}/${ubicacionId}`,
                        $('#a_fila'),
                        '-- Seleccione una Fila --'
                    );

                }
            });

            // Fila -> Cajones
            $('#a_fila').on('change', function() {
                const filaId = $(this).val();
                $('#a_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');

                if (filaId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/cajones') }}/${filaId}`,
                        $('#a_cajon'),
                        '-- Seleccione un Cajón --'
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
            }, 5000);
        });
    </script>
@endsection
