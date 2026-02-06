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
            <i class="fas fa-exclamation-triangle"></i> {!! session('error') !!}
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
            <input type="hidden" name="accion_item_anterior" id="accion_item_anterior">
            <input type="hidden" name="inventario_reemplazado_id" id="inventario_reemplazado_id">

            <div class="card-body py-2">
                <div class="row">
                    {{-- ITEM - SOLO MOSTRAR ITEMS CON BODEGA ASIGNADA --}}
                    <div class="col-md-4 col-sm-6">
                        <div class="form-group mb-2">
                            <label class="mb-1">Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-control form-control-sm" required style="width: 100%;">
                                <option value="">-- Seleccione un Item --</option>
                                @foreach (\App\Models\Item::where('estado', 1)->whereNotNull('bodegas_id')->with('bodega')->orderBy('codigo')->get() as $item)
                                    <option value="{{ $item->id }}" data-bodega-id="{{ $item->bodegas_id }}"
                                        data-bodega-nombre="{{ $item->bodega->nombre ?? '' }}"
                                        {{ old('item_id') == $item->id ? 'selected' : '' }}>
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
                                <option value=""></option>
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
                                <option value="">-- Seleccione una ubicación --</option>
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
                                <option value="">-- Primero seleccione una Subdivisión --</option>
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
                            <button type="button" id="btnAsignarItem" class="btn btn-success btn-sm mr-1">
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
                        <th class="text-center">Sub-Percha</th>
                        <th class="text-center">Fila</th>
                        <th class="text-center">Cajón</th>
                        <th class="text-center">Stock Actual</th>
                        <th class="text-center no-export" width="10%">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventarios as $inv)
                        <tr>
                            <td class="text-center">{{ $inv->id }}</td>
                            <td class="text-center">
                                <strong>{{ $inv->item->codigo }}</strong><br>
                                <small>{{ $inv->item->nombre }}</small>
                            </td>
                            <td class="text-center">{{ $inv->bodega->nombre }}</td>
                            <td class="text-center">
                                {{ $inv->ubicacion->tipo ?? '-' }} - {{ $inv->ubicacion->nombre_principal ?? '-' }}
                            </td>

                            {{-- SUBDIVISIÓN PERCHA --}}
                            <td class="text-center">
                                {{ $inv->subdivisionPercha?->nombre ?? '-' }}
                            </td>

                            {{-- FILA -  --}}
                            <td class="text-center">
                                @if ($inv->fila_id)
                                    Fila {{ $inv->fila_id }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            {{-- CAJÓN Y SUBDIVISIÓN --}}
                            <td class="text-center">
                                @if ($inv->cajon)
                                    {{ $inv->cajon->nombre_cajon }}
                                    @if ($inv->subdivision)
                                        <br><small class="badge badge-info">Sub: {{ $inv->subdivision }}</small>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <span class="badge {{ $inv->stock_badge_class }}">
                                    {{ $inv->stock }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-warning btn-sm btn-reubicar" data-id="{{ $inv->id }}"
                                    data-item="{{ $inv->item->codigo }} - {{ $inv->item->nombre }}"
                                    data-bodega="{{ $inv->bodega_id }}" data-ubicacion="{{ $inv->ubicacion_id }}"
                                    data-bodega-nombre="{{ $inv->bodega->nombre }}"
                                    data-subdivision-percha="{{ $inv->subdivision_percha_id }}"
                                    data-fila="{{ $inv->fila_id }}" data-cajon="{{ $inv->cajon_id }}"
                                    data-subdivision="{{ $inv->subdivision }}" title="Reubicar Item">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                                <a href="{{ route('admin.inventarios.show', $inv->id) }}" class="btn btn-info btn-sm"
                                    title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-2"></i><br>
                                No hay inventario registrado
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL DE DECISIÓN (Para item con stock 0) --}}
    <div class="modal fade" id="modalDecision" tabindex="-1" role="dialog" data-backdrop="static"
        data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle"></i> Item con Stock 0 Detectado
                    </h5>
                </div>
                <div class="modal-body">
                    {{--  NUEVO: Alerta dentro del modal --}}
                    <div id="alertModalDecision" class="alert d-none mb-3"></div>

                    <div class="alert alert-warning">
                        <h6 class="font-weight-bold">La ubicación seleccionada contiene:</h6>
                        <p class="mb-0" id="itemAnteriorInfo"></p>
                    </div>
                    <p class="mb-3"><strong>¿Qué desea hacer con este item?</strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="btnReubicarAnterior">
                        <i class="fas fa-exchange-alt"></i> Reubicarlo
                    </button>
                    <button type="button" class="btn btn-danger" id="btnNoReubicarAnterior">
                        <i class="fas fa-trash-alt"></i> No Reubicarlo (Eliminar de inventario)
                    </button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DE REUBICACIÓN --}}
    <div class="modal fade" id="modalReubicar" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        <i class="fas fa-exchange-alt"></i> Reubicar Item
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form id="formReubicar" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="accion_item_anterior" id="r_accion_item_anterior">
                    <input type="hidden" name="inventario_reemplazado_id" id="r_inventario_reemplazado_id">

                    <div id="alertReubicacion" class="alert d-none"></div>

                    <div class="modal-body">
                        <div id="alertReubicacion" class="alert d-none"></div>

                        <input type="hidden" id="r_inventario_id" name="inventario_id">

                        {{-- INFO DEL ITEM --}}
                        <div class="alert alert-info">
                            <strong><i class="fas fa-box"></i> Item:</strong>
                            <span id="r_item_nombre"></span>
                        </div>

                        <div class="row">
                            {{-- BODEGA --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bodega</label>
                                    <input type="text" id="r_bodega_nombre" class="form-control" readonly>
                                    <input type="hidden" name="bodega_id" id="r_bodega">
                                </div>
                            </div>

                            {{-- UBICACIÓN --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Ubicación <span class="text-danger">*</span></label>
                                    <select name="ubicacion_id" id="r_ubicacion" class="form-control" required disabled>
                                        <option value="">-- Primero seleccione Bodega --</option>
                                    </select>
                                </div>
                            </div>

                            {{-- SUBDIVISIÓN PERCHA --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Subdivisión Percha</label>
                                    <select name="subdivision_percha_id" id="r_subdivision_percha" class="form-control"
                                        disabled>
                                        <option value="">-- Primero seleccione Ubicación --</option>
                                    </select>
                                </div>
                            </div>

                            {{-- FILA --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Fila</label>
                                    <select name="fila_id" id="r_fila" class="form-control" disabled>
                                        <option value="">-- Primero seleccione Subdivisión --</option>
                                    </select>
                                </div>
                            </div>

                            {{-- CAJÓN --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Cajón</label>
                                    <select name="cajon_id" id="r_cajon" class="form-control" disabled>
                                        <option value="">-- Primero seleccione Fila --</option>
                                    </select>
                                </div>
                            </div>

                            {{-- SUBDIVISIÓN CAJÓN --}}
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Subdivisión Cajón</label>
                                    <select name="subdivision" id="r_subdivision" class="form-control" disabled>
                                        <option value="">-- Primero seleccione Cajón --</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="button" class="btn btn-warning" id="btnReubicar">
                            <i class="fas fa-exchange-alt"></i> Reubicar
                        </button>
                    </div>
                </form>
            </div>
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

        /* Mantener botones Excel y PDF compactos aunque se agreguen más controles */
        .dt-buttons {
            display: inline-flex !important;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap !important;
            width: auto !important;
        }

        /* Evitar que Excel y PDF se estiren */
        .dt-buttons .btn {
            width: auto !important;
            min-width: auto !important;
            white-space: nowrap !important;
            padding: 0.375rem 0.75rem !important;
            display: inline-flex !important;
            align-items: center;
        }

        .small-box {
            margin-bottom: 10px !important;
        }

        .card {
            margin-bottom: 10px !important;
        }

        .btn-reubicar {
            margin-right: 5px;
        }

        /* Estilos para stock de devolución */
        .badge-warning-devolucion {
            background-color: #ff9800 !important;
            color: white !important;
            border: 2px solid #f57c00;
            font-weight: bold;
            padding: 0.35em 0.65em;
            margin-left: 5px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-warning-devolucion i {
            font-size: 0.85em;
        }

        .stock-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .tooltip-devolucion {
            position: relative;
            cursor: help;
        }

        .tooltip-devolucion:hover::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            background-color: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            white-space: nowrap;
            font-size: 12px;
            z-index: 1000;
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


            $('#a_bodega').prop('disabled', true).css({
                'background-color': '#e9ecef',
                'cursor': 'not-allowed'
            });

            // Variables globales para manejar el contexto de decisión
            let contextoDecision = {
                tipo: null,
                itemReemplazadoId: null,
                itemReemplazadoInfo: null,
                datosOriginales: null,
                formOriginal: null
            };

            // ========================================
            // CONFIGURACIÓN GLOBAL DE AJAX
            // ========================================
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            // ========================================
            // DATATABLE
            // ========================================
            // ========================================
            // ========================================
            // DATATABLE CON ACTUALIZACIÓN EN TIEMPO REAL
            // ========================================
            try {
                let table = $('#tablaInventario').DataTable({
                    responsive: true,
                    processing: false,
                    serverSide: false,
                    ajax: {
                        url: '{{ route('admin.inventarios.api.datos') }}',
                        type: 'GET',
                        data: function(d) {
                            const bodegaId = $('#filtroBodega').val();
                            if (bodegaId && bodegaId !== '') {
                                d.bodega_id = bodegaId;
                            }
                        },
                        dataSrc: function(json) {
                            // Actualizar resúmenes en tiempo real
                            if (json.resumen) {
                                $('.small-box.bg-primary h3').text(json.resumen.totalItems);
                                $('.small-box.bg-success h3').text(json.resumen.disponibles);
                                $('.small-box.bg-warning h3').text(json.resumen.stockBajo);
                                $('.small-box.bg-danger h3').text(json.resumen.sinStock);
                            }
                            return json.data;
                        }
                    },
                    columns: [{
                            data: 'id',
                            className: 'text-center'
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(data, type, row) {
                                if (type === 'export') {
                                    return `${data.item_codigo} ${data.item_nombre}`;
                                }
                                return `${data.item_codigo}<br>${data.item_nombre}`;
                            }
                        },
                        {
                            data: 'bodega_nombre',
                            className: 'text-center'
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(data) {
                                return `${data.ubicacion_tipo || '-'} - ${data.ubicacion_nombre || '-'}`;
                            }
                        },
                        {
                            data: 'subdivision_percha_nombre',
                            className: 'text-center',
                            defaultContent: '-'
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(data) {
                                return data.fila_id ? `Fila ${data.fila_id}` :
                                    '<span class="text-muted">-</span>';
                            }
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(data, type, row) {
                                let cajon = data.cajon_nombre ?? '-';
                                let subdivision = data.subdivision ? ` Sub: ${data.subdivision}` :
                                    '';

                                if (type === 'export') {
                                    return cajon + subdivision;
                                }

                                if (!data.cajon_nombre) {
                                    return '<span class="text-muted">-</span>';
                                }

                                let html = `${cajon}`;
                                if (data.subdivision) {
                                    html +=
                                        `<br><small class="badge badge-info">Sub: ${data.subdivision}</small>`;
                                }
                                return html;
                            }
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(data, type) {
                                let stock = parseInt(data.stock) || 0;
                                let esZonaMerma = data.es_zona_merma || false;

                                // Para exportación
                                if (type === 'export') {
                                    let texto = `Stock: ${stock}`;
                                    if (esZonaMerma) {
                                        texto += ' (Devolución)';
                                    }
                                    return texto;
                                }

                                // Determinar clase del badge
                                let badgeClass = 'badge-success';
                                if (stock <= 5) {
                                    badgeClass = 'badge-danger';
                                } else if (stock <= 10) {
                                    badgeClass = 'badge-warning';
                                }

                                // 🎯 Si es Zona de Merma, agregar indicador visual
                                let html = `<span class="badge ${badgeClass}">${stock}</span>`;

                                if (esZonaMerma) {
                                    html += `<br><small class="badge badge-info mt-1">
                        <i class="fas fa-undo"></i> Devolución
                     </small>`;
                                }

                                return html;
                            }
                        },
                        {
                            data: null,
                            className: 'text-center',
                            orderable: false,
                            render: function(data) {
                                const urlShow = "{{ url('admin/inventarios') }}/" + data.id;

                                return `
                        <button class="btn btn-warning btn-sm btn-reubicar" 
                            data-id="${data.id}"
                            data-item="${data.item_codigo} - ${data.item_nombre}"
                            data-bodega="${data.bodega_id}"
                            data-ubicacion="${data.ubicacion_id}"
                            data-bodega-nombre="${data.bodega_nombre}"
                            data-subdivision-percha="${data.subdivision_percha_id || ''}"
                            data-fila="${data.fila_id || ''}"
                            data-cajon="${data.cajon_id || ''}"
                            data-subdivision="${data.subdivision || ''}"
                            title="Reubicar Item">
                            <i class="fas fa-exchange-alt"></i>
                        </button>
                        <a href="${urlShow}" class="btn btn-info btn-sm" title="Ver Detalles">
                            <i class="fas fa-eye"></i>
                        </a>
                    `;
                            }
                        }
                    ],
                    language: {
                        emptyTable: "Filtre bodega para buscar",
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
                        },
                    },
                    order: [
                        [0, 'asc']
                    ],
                    pageLength: 25,
                    dom: "<'row mb-2'<'col-md-6'B><'col-md-6 text-right'f>>rtip",
                    buttons: [{
                            extend: 'excelHtml5',
                            text: '<i class="fas fa-file-excel"></i> Excel',
                            className: 'btn btn-success btn-sm',
                            filename: 'ReporteInventario',
                            title: 'Inventario por Ubicación',
                            exportOptions: {
                                columns: ':not(:last-child)',
                                orthogonal: 'export'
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
                                columns: ':not(:last-child)',
                                orthogonal: 'export'
                            }
                        }
                    ],
                    destroy: true
                });

                // Filtro de bodega
                let filtroBodega = `
        <div class="d-inline-flex align-items-center ml-2">
            <label class="mb-0 mr-2 font-weight-bold" style="font-size: 13px;">
                Filtro por bodega:
            </label>
            <select id="filtroBodega" class="form-control form-control-sm" style="width:220px;">
                <option value="" selected>-- Selecciona una bodega --</option>
                <option value="todas">📦 TODAS LAS BODEGAS</option>
                @foreach ($bodegas as $bodega)
                    <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-info btn-sm ml-2" id="btnVerResumen">
                <i class="fas fa-chart-bar"></i> Ver Resumen General
            </button>
        </div>
    `;

                $('.dt-buttons').append(filtroBodega);

                // Evento del filtro
                $('#filtroBodega').on('change', function() {
                    const bodegaId = $(this).val();

                    if (bodegaId === 'todas') {
                        console.log('🔍 Mostrando TODAS las bodegas');
                    } else if (bodegaId === '' || bodegaId === null) {
                        console.log('🔍 Sin filtro - No mostrar datos');
                    } else {
                        console.log('🔍 Filtrando por bodega ID:', bodegaId);
                    }

                    table.ajax.reload(null, false);
                });

            } catch (error) {
                console.error('Error inicializando DataTable:', error);
            }

            // ========================================
            // FUNCIONES AUXILIARES
            // ========================================

            function mostrarMensajeExito(mensaje) {
                $('.alert').remove();
                const alertHtml = `
            <div class="alert alert-success alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fas fa-check-circle"></i> ${mensaje}
            </div>
        `;
                $(alertHtml).insertBefore('.card:first');

                // Auto-hide después de 5 segundos
                setTimeout(() => {
                    $('.alert').fadeOut('slow', function() {
                        $(this).remove();
                    });
                }, 5000);
            }

            function mostrarMensajeError(mensaje) {
                $('.alert').remove();
                const alertHtml = `
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fas fa-exclamation-triangle"></i> ${mensaje}
            </div>
        `;
                $(alertHtml).insertBefore('.card:first');

                // Scroll al top para que se vea el mensaje
                $('html, body').animate({
                    scrollTop: 0
                }, 'fast');
            }

            const cargarOpciones = (url, selectElement, placeholder = '-- Seleccione --') => {
                console.log('Cargando desde URL:', url);

                selectElement.prop('disabled', true).html(`<option value="">Cargando...</option>`);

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
                                `<option value="">No hay opciones disponibles</option>`);
                        }
                    },
                    error: function(xhr) {
                        console.error('Error AJAX:', xhr.responseText);
                        selectElement.prop('disabled', false);
                        selectElement.html(`<option value="">Error al cargar datos</option>`);
                    }
                });
            };

            const limpiarSelectsDependientes = () => {
                $('#a_ubicacion').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Bodega --</option>');
                $('#select_subdivisiones_percha').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Ubicación --</option>');
                $('#a_fila').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Subdivisión --</option>');
                $('#a_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#a_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione un Cajón --</option>');
            };

            // ========================================
            // FORMULARIO DE ASIGNACIÓN - CASCADAS
            // ========================================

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

            $('#a_ubicacion').on('change', function() {
                const ubicacionId = $(this).val();
                const selectSubPercha = $('#select_subdivisiones_percha');

                selectSubPercha.prop('disabled', true).html('<option value="">Cargando...</option>');
                $('#a_fila').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Subdivisión Percha --</option>');
                $('#a_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#a_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione un Cajón --</option>');

                if (ubicacionId) {
                    $.getJSON(`{{ url('admin/inventarios/api/subdivisiones_por_fila') }}/${ubicacionId}`,
                        function(data) {
                            selectSubPercha.html(
                                '<option value="">-- Seleccione una Subdivisión --</option>');

                            if (Array.isArray(data) && data.length > 0) {
                                selectSubPercha.prop('disabled', false);
                                data.forEach(fila => {
                                    selectSubPercha.append(
                                        `<option value="${fila.id}">${fila.nombre}</option>`
                                    );
                                });
                            } else {
                                selectSubPercha.html(
                                    '<option value="">No hay filas para esta ubicación</option>');
                            }
                        }).fail(function(xhr) {
                        console.error('Error al cargar filas:', xhr.responseText);
                        selectSubPercha.prop('disabled', false).html(
                            '<option value="">Error al cargar filas</option>');
                    });
                }
            });

            $('#select_subdivisiones_percha').on('change', function() {
                const perchaFilaId = $(this).val();
                const filaSelect = $('#a_fila');

                filaSelect.prop('disabled', true).html('<option value="">Cargando...</option>');
                $('#a_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#a_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione un Cajón --</option>');

                if (perchaFilaId) {
                    $.getJSON(`{{ url('admin/inventarios/api/filas_por_sub_percha') }}/${perchaFilaId}`,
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
                        }).fail(function(xhr) {
                        console.error('Error al cargar filas:', xhr.responseText);
                        filaSelect.html('<option value="">Error al cargar filas</option>');
                    });
                }
            });

            $('#a_fila').on('change', function() {
                const filaSeleccionadaId = $(this).val();
                const ubicacionId = $('#a_ubicacion').val();

                $('#a_cajon').prop('disabled', true).html('<option value="">Cargando...</option>');

                if (filaSeleccionadaId && ubicacionId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/cajones') }}/${ubicacionId}/${filaSeleccionadaId}`,
                        $('#a_cajon'),
                        '-- Seleccione un Cajón --'
                    );
                }
            });

            $('#a_cajon').on('change', function() {
                const cajonId = $(this).val();

                $('#a_subdivision').prop('disabled', true).html('<option value="">Cargando...</option>');

                if (cajonId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/subdivisiones') }}/${cajonId}`,
                        $('#a_subdivision'),
                        '-- Seleccione una Subdivisión --'
                    );
                }
            });

            $('#btnLimpiar').on('click', function() {
                limpiarSelectsDependientes();
            });
            // ========================================
            // AUTOCARGAR Y BLOQUEAR BODEGA AL SELECCIONAR ITEM
            // ========================================

            $('select[name="item_id"]').on('change', function() {
                const itemId = $(this).val();
                const selectedOption = $(this).find('option:selected');

                // Limpiar selects dependientes
                limpiarSelectsDependientes();

                if (!itemId) {
                    // Si no hay item seleccionado, limpiar bodega pero mantenerla bloqueada
                    $('#a_bodega').val('');
                    return;
                }
                // Obtener datos del item desde data-attributes
                const bodegaId = selectedOption.data('bodega-id');
                const bodegaNombre = selectedOption.data('bodega-nombre');

                if (bodegaId) {
                    console.log(`📦 Cargando bodega automática: ${bodegaNombre} (ID: ${bodegaId})`);

                    // Seleccionar la bodega automáticamente
                    $('#a_bodega').val(bodegaId).trigger('change');

                    // 🔒 BLOQUEAR el select de bodega
                    $('#a_bodega').prop('disabled', true);

                    // Agregar estilo visual para indicar que está bloqueado
                    $('#a_bodega').css({
                        'background-color': '#e9ecef',
                        'cursor': 'not-allowed'
                    });

                } else {
                    // Si el item no tiene bodega asignada, mostrar alerta
                    mostrarNotificacion('Este item no tiene una bodega asignada', 'warning');
                    $('#a_bodega').val('').prop('disabled', false);
                }
            });

            // ========================================
            // MODIFICAR BOTÓN LIMPIAR PARA DESBLOQUEAR BODEGA
            // ========================================

            $('#btnLimpiar').on('click', function() {
                limpiarSelectsDependientes();

                // Mantener bodega SIEMPRE bloqueada
                $('#a_bodega').prop('disabled', true).css({
                    'background-color': '#e9ecef',
                    'cursor': 'not-allowed'
                });
            });


            // Función auxiliar para mostrar notificaciones pequeñas
            function mostrarNotificacion(mensaje, tipo = 'info') {
                // Remover notificación anterior si existe
                $('.notificacion-temp').remove();

                const iconos = {
                    'info': 'fa-info-circle',
                    'success': 'fa-check-circle',
                    'warning': 'fa-exclamation-triangle',
                    'danger': 'fa-times-circle'
                };

                const notificacion = $(`
        <div class="alert alert-${tipo} alert-dismissible fade show notificacion-temp" 
             style="position: fixed; top: 80px; right: 20px; z-index: 9999; min-width: 300px;">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas ${iconos[tipo]}"></i> ${mensaje}
        </div>
    `);

                $('body').append(notificacion);

                // Auto-ocultar después de 3 segundos
                setTimeout(() => {
                    notificacion.fadeOut('slow', function() {
                        $(this).remove();
                    });
                }, 3000);
            }
            // ========================================
            // BOTÓN ASIGNAR - CON DETECCIÓN AJAX
            // ========================================

            $('#btnAsignarItem').on('click', function() {
                //  Habilitar temporalmente bodega para enviar el formulario
                $('#a_bodega').prop('disabled', false);

                const form = $('#formAsignar');

                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    // 🔒 Volver a bloquear si hay error de validación
                    $('#a_bodega').prop('disabled', true);
                    return;
                }

                const url = form.attr('action');
                const formData = form.serialize();

                console.log('📤 Enviando asignación AJAX:', formData);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log(' Respuesta exitosa:', response);

                        if (response.status === 'success') {
                            mostrarMensajeExito(response.message);
                            $('#a_bodega').prop('disabled', true).css({
                                'background-color': '#e9ecef',
                                'cursor': 'not-allowed'
                            });
                            // Limpiar formulario
                            form[0].reset();
                            limpiarSelectsDependientes();

                            // Recargar después de 2 segundos
                            setTimeout(() => location.reload(), 2000);
                        }
                    },
                    error: function(xhr) {
                        console.log('⚠️ Error o decisión requerida:', xhr);
                        console.log('Status:', xhr.status);
                        console.log('Response:', xhr.responseJSON);
                        $('#a_bodega').prop('disabled', true).css({
                            'background-color': '#e9ecef',
                            'cursor': 'not-allowed'
                        });
                        if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON
                            .status === 'decision_required') {
                            const data = xhr.responseJSON;

                            contextoDecision = {
                                tipo: data.tipo,
                                itemReemplazadoId: data.inventario_reemplazado_id,
                                itemReemplazadoInfo: data.item,
                                datosOriginales: form.serializeArray(),
                                formOriginal: form
                            };

                            console.log('🔔 Abriendo modal de decisión:', contextoDecision);

                            $('#itemAnteriorInfo').html(
                                `<strong>Código:</strong> ${data.item.codigo}<br>` +
                                `<strong>Nombre:</strong> ${data.item.nombre}<br>` +
                                `<strong>Stock:</strong> 0`
                            );

                            $('#modalDecision').modal('show');

                        } else {
                            let errorMsg = 'Error al asignar el item';

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            } else if (xhr.responseText) {
                                try {
                                    const response = JSON.parse(xhr.responseText);
                                    errorMsg = response.message || errorMsg;
                                } catch (e) {
                                    errorMsg = xhr.responseText;
                                }
                            }

                            mostrarMensajeError(errorMsg);
                        }
                    }
                });
            });

            // ========================================
            // BOTONES DEL MODAL DE DECISIÓN
            // ========================================

            $('#btnReubicarAnterior').on('click', function() {
                console.log('🔄 Usuario decidió: REUBICAR item anterior');

                $('#modalDecision').modal('hide');

                const itemId = contextoDecision.itemReemplazadoId;

                $.ajax({
                    url: `{{ url('admin/inventarios') }}/${itemId}/data`,
                    type: 'GET',
                    dataType: 'json',
                    success: function(inventario) {
                        abrirModalReubicacion(inventario);
                    },
                    error: function() {
                        mostrarMensajeError('Error al cargar los datos del item a reubicar');
                    }
                });
            });

            $('#btnNoReubicarAnterior').on('click', function() {
                console.log('🗑️ Usuario decidió: NO REUBICAR (eliminar)');

                // Deshabilitar botones mientras procesa
                $('#modalDecision .modal-footer button').prop('disabled', true);

                // Mostrar alerta de procesamiento
                $('#alertModalDecision')
                    .removeClass('d-none alert-success alert-danger')
                    .addClass('alert-info')
                    .html('<i class="fas fa-spinner fa-spin"></i> Procesando...');

                // 🔹 VIENE DE REUBICAR
                if (contextoDecision.formOriginal.attr('id') === 'formReubicar') {

                    $('#r_accion_item_anterior').val('reemplazar');
                    $('#r_inventario_reemplazado_id').val(contextoDecision.itemReemplazadoId);

                    const form = $('#formReubicar');
                    const formData = form.serialize();

                    $.ajax({
                        url: form.attr('action'),
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            // Mostrar mensaje de éxito en el modal
                            $('#alertModalDecision')
                                .removeClass('alert-info alert-danger')
                                .addClass('alert-success')
                                .html('<i class="fas fa-check-circle"></i> ' + (response
                                    .message || 'Item reemplazado correctamente'));

                            // Recargar después de 2 segundos
                            setTimeout(() => location.reload(), 2000);
                        },
                        error: function(xhr) {
                            // Mostrar error en el modal
                            let msg = 'Error al procesar la operación';
                            if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;

                            $('#alertModalDecision')
                                .removeClass('alert-info alert-success')
                                .addClass('alert-danger')
                                .html('<i class="fas fa-exclamation-triangle"></i> ' + msg);

                            // Rehabilitar botones
                            $('#modalDecision .modal-footer button').prop('disabled', false);
                        }
                    });

                    return;
                }

                // 🔹 VIENE DE ASIGNAR
                $('#accion_item_anterior').val('eliminar');
                $('#inventario_reemplazado_id').val(contextoDecision.itemReemplazadoId);

                const form = contextoDecision.formOriginal;
                const formData = form.serialize();

                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        // Mostrar mensaje de éxito en el modal
                        $('#alertModalDecision')
                            .removeClass('alert-info alert-danger')
                            .addClass('alert-success')
                            .html('<i class="fas fa-check-circle"></i> ' + (response.message ||
                                'Item asignado correctamente'));

                        // Recargar después de 2 segundos
                        setTimeout(() => location.reload(), 2000);
                    },
                    error: function(xhr) {
                        // Mostrar error en el modal
                        let msg = 'Error al procesar la asignación';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;

                        $('#alertModalDecision')
                            .removeClass('alert-info alert-success')
                            .addClass('alert-danger')
                            .html('<i class="fas fa-exclamation-triangle"></i> ' + msg);

                        // Rehabilitar botones
                        $('#modalDecision .modal-footer button').prop('disabled', false);
                    }
                });
            });

            // También puedes limpiar la alerta cuando se cierra el modal
            $('#modalDecision').on('hidden.bs.modal', function() {
                $('#alertModalDecision').addClass('d-none').removeClass(
                    'alert-success alert-danger alert-info').html('');
                $('#modalDecision .modal-footer button').prop('disabled', false);
            });


            // ========================================
            // MODAL DE REUBICACIÓN
            // ========================================

            function abrirModalReubicacion(data) {
                const inventarioId = data.id || $(data).data('id');
                const itemNombre = data.item ?
                    `${data.item.codigo} - ${data.item.nombre}` :
                    $(data).data('item');

                const bodegaId = data.bodega_id || $(data).data('bodega');
                const ubicacionId = data.ubicacion_id || $(data).data('ubicacion');
                const subdivisionPerchaId = data.subdivision_percha_id || $(data).data('subdivision-percha');
                const filaId = data.fila_id || $(data).data('fila');
                const cajonId = data.cajon_id || $(data).data('cajon');
                const subdivision = data.subdivision || $(data).data('subdivision');
                const bodegaNombre = data.bodega_nombre || $(data).data('bodega-nombre');

                $('#formReubicar')[0].reset();
                $('#alertReubicacion').addClass('d-none').removeClass('alert-success alert-danger').html('');

                $('#r_inventario_id').val(inventarioId);
                $('#r_item_nombre').text(itemNombre);
                $('#r_bodega').val(bodegaId);
                $('#r_bodega_nombre').val(
                    data.bodega ? data.bodega.nombre : bodegaNombre
                );


                $('#formReubicar').attr('action', `{{ url('admin/inventarios/reubicar') }}/${inventarioId}`);

                $('#r_ubicacion').prop('disabled', true).html('<option value="">Cargando ubicaciones...</option>');
                $('#r_subdivision_percha').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Ubicación --</option>');
                $('#r_fila').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Subdivisión --</option>');
                $('#r_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#r_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Cajón --</option>');

                if (bodegaId) {
                    $.getJSON(`{{ url('admin/inventarios/api/ubicaciones') }}/${bodegaId}`, function(ubicaciones) {
                        $('#r_ubicacion').html('<option value="">-- Seleccione una Ubicación --</option>');

                        if (Array.isArray(ubicaciones) && ubicaciones.length > 0) {
                            $('#r_ubicacion').prop('disabled', false);
                            ubicaciones.forEach(ub => {
                                $('#r_ubicacion').append(
                                    `<option value="${ub.id}">${ub.label}</option>`);
                            });

                            if (ubicacionId) {
                                $('#r_ubicacion').val(ubicacionId);
                                cargarSubdivisionesModal(ubicacionId, subdivisionPerchaId, filaId, cajonId,
                                    subdivision);
                            }
                        } else {
                            $('#r_ubicacion').html(
                                '<option value="">No hay ubicaciones disponibles</option>');
                        }
                    }).fail(function(xhr) {
                        console.error('❌ Error al cargar ubicaciones:', xhr.responseText);
                        $('#r_ubicacion').html('<option value="">Error al cargar ubicaciones</option>');
                    });
                }

                $('#modalReubicar').modal('show');
            }

            $(document).on('click', '.btn-reubicar', function() {
                abrirModalReubicacion(this);
            });

            // Funciones auxiliares de carga para modal
            function cargarSubdivisionesModal(ubicacionId, subdivisionPerchaId, filaId, cajonId, subdivision) {
                $.getJSON(`{{ url('admin/inventarios/api/subdivisiones_por_fila') }}/${ubicacionId}`, function(
                    subdivisiones) {
                    $('#r_subdivision_percha').html('<option value="">-- Seleccione --</option>');

                    if (Array.isArray(subdivisiones) && subdivisiones.length > 0) {
                        $('#r_subdivision_percha').prop('disabled', false);
                        subdivisiones.forEach(sub => {
                            $('#r_subdivision_percha').append(
                                `<option value="${sub.id}">${sub.nombre}</option>`);
                        });

                        if (subdivisionPerchaId) {
                            $('#r_subdivision_percha').val(subdivisionPerchaId);
                            cargarFilasModal(subdivisionPerchaId, filaId, ubicacionId, cajonId,
                                subdivision);
                        }
                    }
                });
            }

            function cargarFilasModal(subdivisionPerchaId, filaId, ubicacionId, cajonId, subdivision) {
                $.getJSON(`{{ url('admin/inventarios/api/filas_por_sub_percha') }}/${subdivisionPerchaId}`,
                    function(filas) {
                        $('#r_fila').html('<option value="">-- Seleccione --</option>');

                        if (Array.isArray(filas) && filas.length > 0) {
                            $('#r_fila').prop('disabled', false);
                            filas.forEach(fila => {
                                $('#r_fila').append(
                                    `<option value="${fila.id}">${fila.nombre}</option>`);
                            });

                            if (filaId) {
                                $('#r_fila').val(filaId);
                                cargarCajonesModal(ubicacionId, filaId, cajonId, subdivision);
                            }
                        }
                    });
            }

            function cargarCajonesModal(ubicacionId, filaId, cajonId, subdivision) {
                $.getJSON(`{{ url('admin/inventarios/api/cajones') }}/${ubicacionId}/${filaId}`, function(
                    cajones) {
                    $('#r_cajon').html('<option value="">-- Seleccione --</option>');

                    if (Array.isArray(cajones) && cajones.length > 0) {
                        $('#r_cajon').prop('disabled', false);
                        cajones.forEach(cajon => {
                            $('#r_cajon').append(
                                `<option value="${cajon.id}">${cajon.nombre}</option>`);
                        });

                        if (cajonId) {
                            $('#r_cajon').val(cajonId);
                            cargarSubdivisionesDeCajonModal(cajonId, subdivision);
                        }
                    }
                });
            }

            function cargarSubdivisionesDeCajonModal(cajonId, subdivision) {
                $.getJSON(`{{ url('admin/inventarios/api/subdivisiones') }}/${cajonId}`, function(subs) {
                    $('#r_subdivision').html('<option value="">-- Seleccione --</option>');

                    if (Array.isArray(subs) && subs.length > 0) {
                        $('#r_subdivision').prop('disabled', false);
                        subs.forEach(sub => {
                            $('#r_subdivision').append(
                                `<option value="${sub.id}">${sub.nombre}</option>`);
                        });

                        if (subdivision) {
                            $('#r_subdivision').val(subdivision);
                        }
                    }
                });
            }

            // Eventos cascada modal reubicación
            $('#r_ubicacion').on('change', function() {
                const ubicacionId = $(this).val();

                $('#r_subdivision_percha').prop('disabled', true).html(
                    '<option value="">Cargando...</option>');
                $('#r_fila').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Subdivisión --</option>');
                $('#r_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#r_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Cajón --</option>');

                if (ubicacionId) {
                    $.getJSON(`{{ url('admin/inventarios/api/subdivisiones_por_fila') }}/${ubicacionId}`,
                        function(data) {
                            $('#r_subdivision_percha').html(
                                '<option value="">-- Seleccione --</option>');
                            if (Array.isArray(data) && data.length > 0) {
                                $('#r_subdivision_percha').prop('disabled', false);
                                data.forEach(fila => {
                                    $('#r_subdivision_percha').append(
                                        `<option value="${fila.id}">${fila.nombre}</option>`
                                    );
                                });
                            }
                        });
                }
            });

            $('#r_subdivision_percha').on('change', function() {
                const perchaFilaId = $(this).val();

                $('#r_fila').prop('disabled', true).html('<option value="">Cargando...</option>');
                $('#r_cajon').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Fila --</option>');
                $('#r_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Cajón --</option>');

                if (perchaFilaId) {
                    $.getJSON(`{{ url('admin/inventarios/api/filas_por_sub_percha') }}/${perchaFilaId}`,
                        function(data) {
                            $('#r_fila').html('<option value="">-- Seleccione --</option>');
                            if (Array.isArray(data) && data.length > 0) {
                                $('#r_fila').prop('disabled', false);
                                data.forEach(fila => {
                                    $('#r_fila').append(
                                        `<option value="${fila.id}">${fila.nombre}</option>`
                                    );
                                });
                            }
                        });
                }
            });

            $('#r_fila').on('change', function() {
                const filaNumero = $(this).val();
                const ubicacionId = $('#r_ubicacion').val();

                $('#r_cajon').prop('disabled', true).html('<option value="">Cargando...</option>');
                $('#r_subdivision').prop('disabled', true).html(
                    '<option value="">-- Primero seleccione Cajón --</option>');

                if (filaNumero && ubicacionId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/cajones') }}/${ubicacionId}/${filaNumero}`,
                        $('#r_cajon'),
                        '-- Seleccione un Cajón --'
                    );
                }
            });

            $('#r_cajon').on('change', function() {
                const cajonId = $(this).val();

                $('#r_subdivision').prop('disabled', true).html('<option value="">Cargando...</option>');

                if (cajonId) {
                    cargarOpciones(
                        `{{ url('admin/inventarios/api/subdivisiones') }}/${cajonId}`,
                        $('#r_subdivision'),
                        '-- Seleccione una Subdivisión --'
                    );
                }
            });

            // Submit formulario reubicación
            $('#btnReubicar').on('click', function() {
                const form = $('#formReubicar');

                if (!form[0].checkValidity()) {
                    form[0].reportValidity();
                    return;
                }

                const url = form.attr('action');
                const formData = form.serialize();

                console.log('📤 Enviando reubicación AJAX:', formData);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log(' Reubicación exitosa:', response);

                        $('#alertReubicacion')
                            .removeClass('d-none alert-danger')
                            .addClass('alert-success')
                            .html('<i class="fas fa-check-circle"></i> ' + response.message);

                        setTimeout(() => location.reload(), 2000);
                    },
                    error: function(xhr) {
                        console.log('⚠️ Error / decisión:', xhr);

                        // 👇 CLAVE: MISMA LÓGICA QUE ASIGNAR
                        if (xhr.status === 409 && xhr.responseJSON?.status ===
                            'decision_required') {

                            contextoDecision = {
                                tipo: xhr.responseJSON.tipo,
                                itemReemplazadoId: xhr.responseJSON
                                    .inventario_reemplazado_id,
                                itemReemplazadoInfo: xhr.responseJSON.item,
                                datosOriginales: form.serializeArray(),
                                formOriginal: form
                            };

                            $('#itemAnteriorInfo').html(
                                `<strong>Código:</strong> ${xhr.responseJSON.item.codigo}<br>` +
                                `<strong>Nombre:</strong> ${xhr.responseJSON.item.nombre}<br>` +
                                `<strong>Stock:</strong> 0`
                            );

                            $('#modalReubicar').modal('hide');
                            $('#modalDecision').modal('show');
                            return;
                        }

                        let msg = 'Error al reubicar el item';
                        if (xhr.responseJSON?.message) msg = xhr.responseJSON.message;

                        $('#alertReubicacion')
                            .removeClass('d-none alert-success')
                            .addClass('alert-danger')
                            .html('<i class="fas fa-exclamation-triangle"></i> ' + msg);
                    }
                });
            });

            $('#btnVerResumen').on('click', function() {
                window.location.href = '{{ route('admin.inventarios.resumen') }}';
            });

        });
    </script>
@endsection
