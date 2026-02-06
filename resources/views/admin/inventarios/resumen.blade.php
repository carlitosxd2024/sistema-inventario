@extends('adminlte::page')

@section('title', 'Resumen General de Inventario')

@section('content_header')
    <h1><i class="fas fa-chart-bar"></i> <b>Resumen General de Inventario</b></h1>
@stop

@section('content')
    {{-- BOTÓN VOLVER --}}
    <div class="row mb-3">
        <div class="col-12">
            <a href="{{ route('admin.inventarios.ubicacion') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver al Inventario
            </a>
        </div>
    </div>

    {{-- PANEL DE FILTROS --}}
    <div class="card">
        <div class="card-header bg-primary">
            <h3 class="card-title mb-0">
                <i class="fas fa-filter"></i> <b>Filtros de Búsqueda</b>
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                {{-- FILTRO PRINCIPAL: ITEM CON SELECT2 --}}
                <div class="col-md-6">
                    <div class="form-group">
                        <label><i class="fas fa-box"></i> Producto / Item <span class="text-danger">*</span></label>
                        <select id="filtroItem" class="form-control select2" style="width: 100%;">
                            <option value="">Busque y seleccione un producto...</option>
                            <option value="ALL" data-categoria="" data-marca="">-- Todos los items --</option>
                            @foreach (\App\Models\Item::where('estado', 1)->orderBy('codigo')->get() as $item)
                                <option value="{{ $item->id }}" data-categoria="{{ $item->categoria_id }}"
                                    data-marca="{{ $item->marca_id }}">
                                    {{ $item->codigo }} - {{ $item->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- FILTRO BODEGA --}}
                <div class="col-md-2">
                    <div class="form-group">
                        <label><i class="fas fa-warehouse"></i> Bodega</label>
                        <select id="filtroBodega" class="form-control form-control-sm">
                            <option value="">-- Todas --</option>
                            @foreach ($bodegas as $bodega)
                                <option value="{{ $bodega->id }}">{{ $bodega->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- FILTRO CATEGORÍA --}}
                <div class="col-md-2">
                    <div class="form-group">
                        <label><i class="fas fa-tags"></i> Categoría</label>
                        <select id="filtroCategoria" class="form-control form-control-sm">
                            <option value="">-- Todas --</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- FILTRO MARCA --}}
                <div class="col-md-2">
                    <div class="form-group">
                        <label><i class="fas fa-bookmark"></i> Marca</label>
                        <select id="filtroMarca" class="form-control form-control-sm">
                            <option value="">-- Todas --</option>
                            @foreach ($marcas as $marca)
                                <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12 text-right">
                    <button type="button" class="btn btn-primary btn-sm" id="btnAplicarFiltros">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" id="btnLimpiarFiltros">
                        <i class="fas fa-eraser"></i> Limpiar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- TABLA DE RESUMEN POR ITEM --}}
    <div class="card">
        <div class="card-header bg-primary">
            <h3 class="card-title mb-0">
                <i class="fas fa-table"></i> <b>Resumen de Inventario</b>
            </h3>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-hover table-sm" id="tablaResumen">
                <thead class="bg-primary">
                    <tr>
                        <th class="text-center">Item</th>
                        <th class="text-center" style="width: 400px;">Bodegas (Stock)</th>
                        <th class="text-center" style="width: 20px;">Stock Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="3" class="text-center text-muted py-5">
                            <i class="fas fa-search fa-3x mb-3 d-block"></i>
                            <p>Seleccione los filtros y presione "Buscar" para ver el inventario</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap4.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css"
        rel="stylesheet" />
    <style>
        /* Select2 */
        .select2-container--bootstrap4 .select2-selection--single {
            height: calc(2.25rem + 2px) !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 !important;
        }

        .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
            line-height: normal !important;
            padding: 0 12px !important;
            display: flex !important;
            align-items: center !important;
            height: 100% !important;
        }

        .select2-container--bootstrap4 .select2-selection--single .select2-selection__placeholder {
            color: #6c757d !important;
            line-height: normal !important;
        }

        .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
            height: 100% !important;
            display: flex !important;
            align-items: center !important;
            right: 12px !important;
        }

        .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b {
            margin-top: 0 !important;
        }

        .small-box {
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .card {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .form-control-sm {
            height: calc(1.5em + .5rem + 2px) !important;
            padding: .25rem .5rem !important;
            font-size: .875rem !important;
        }

        /* Badges para bodegas - NO CLICKEABLES */
        .badge-bodega {
            display: inline-block;
            margin: 2px;
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 4px;
            background-color: #17a2b8;
            color: white;
            cursor: default;
            user-select: none;
        }

        /* Stock Total */
        .badge-stock-alto {
            background-color: #28a745 !important;
            font-size: 12px;

            color: white;
            cursor: default;
        }

        .badge-stock-medio {
            background-color: #ffc107 !important;
            font-size: 12px;
            cursor: default;
        }

        .badge-stock-bajo {
            background-color: #dc3545 !important;
            font-size: 12px;
            color: white;
            cursor: default;
        }

        /* Stock Total CLICKEABLE cuando hay devolución */
        .badge-stock-clickeable {
            cursor: pointer !important;
            transition: all 0.2s;
        }

        .badge-stock-clickeable:hover {
            opacity: 0.8;
            transform: scale(1.05);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .select2-results__options {
            max-height: 300px;
        }

        #tablaResumen thead th {
            white-space: nowrap;
            vertical-align: middle;
        }

        #tablaResumen tbody td {
            vertical-align: middle;
        }

        .table-responsive {
            overflow-x: auto;
        }

        /* Contenedor de bodegas */
        .bodegas-container {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            align-items: center;
        }
    </style>
@stop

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
        //  FUNCIÓN GLOBAL - Mostrar detalle del Stock Total con devolución
        function mostrarDetalleStockTotal(itemNombre, stockNormal, stockDevolucion, stockTotal) {
            const contenidoModal = `
                <div class="card">
                    <div class="card-body">
                        <h5 class="text-center mb-3"><i class="fas fa-box"></i> ${itemNombre}</h5>
                        <table class="table table-bordered table-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center">Tipo de Stock</th>
                                    <th class="text-center">Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><i class="fas fa-box text-primary"></i> Stock Normal</td>
                                    <td class="text-center"><strong>${stockNormal}</strong></td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-undo text-warning"></i> Stock en Devolución</td>
                                    <td class="text-center"><strong>${stockDevolucion}</strong></td>
                                </tr>
                                <tr class="bg-light">
                                    <td><strong><i class="fas fa-calculator text-success"></i> Total</strong></td>
                                    <td class="text-center"><strong class="text-success">${stockTotal}</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            `;

            Swal.fire({
                title: '<strong>📊 Detalle de Stock Total</strong>',
                html: contenidoModal,
                icon: 'info',
                width: '500px',
                confirmButtonText: 'Cerrar',
                confirmButtonColor: '#3085d6'
            });
        }

        $(document).ready(function() {
            // Inicializar Select2
            $('#filtroItem').select2({
                theme: 'bootstrap4',
                placeholder: 'Seleccione un item',
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron productos";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });

            let table = null;

            // Auto-completar filtros
            $('#filtroItem').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                const categoriaId = selectedOption.data('categoria');
                const marcaId = selectedOption.data('marca');

                if (categoriaId) {
                    $('#filtroCategoria').val(categoriaId);
                }
                if (marcaId) {
                    $('#filtroMarca').val(marcaId);
                }
            });

            // Aplicar filtros
            $('#btnAplicarFiltros').on('click', function() {
                const itemId = $('#filtroItem').val();

                if (!itemId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Selección Requerida',
                        text: 'Debe seleccionar "TODOS" o un ITEM específico para consultar',
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }

                cargarResumen();
            });

            // Limpiar filtros
            $('#btnLimpiarFiltros').on('click', function() {
                $('#filtroItem').val('').trigger('change');
                $('#filtroBodega').val('');
                $('#filtroCategoria').val('');
                $('#filtroMarca').val('');

                if (table) {
                    table.destroy();
                    $('#tablaResumen tbody').html(`
                        <tr>
                            <td colspan="3" class="text-center text-muted py-5">
                                <i class="fas fa-search fa-3x mb-3 d-block"></i>
                                <p>Seleccione los filtros y presione "Buscar" para ver el inventario</p>
                            </td>
                        </tr>
                    `);
                    table = null;
                }
            });

            // Función cargar resumen
            function cargarResumen() {
                const filtros = {
                    item_id: $('#filtroItem').val(),
                    bodega_id: $('#filtroBodega').val(),
                    categoria_id: $('#filtroCategoria').val(),
                    marca_id: $('#filtroMarca').val()
                };

                Swal.fire({
                    title: 'Cargando...',
                    html: 'Consultando inventario',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '{{ route('admin.inventarios.resumen.datos') }}',
                    type: 'GET',
                    data: filtros,
                    dataType: 'json',
                    success: function(response) {
                        Swal.close();

                        if (!response.data || response.data.length === 0) {
                            Swal.fire({
                                icon: 'info',
                                title: 'Sin Resultados',
                                text: 'No se encontró stock para los filtros seleccionados',
                                confirmButtonColor: '#3085d6'
                            });
                            return;
                        }

                        //  AGRUPAR DATOS POR ITEM
                        const datosAgrupados = agruparPorItem(response.data);

                        if (table) {
                            table.destroy();
                        }

                        crearTabla(datosAgrupados);
                    },
                    error: function(xhr) {
                        Swal.close();
                        console.error('Error al cargar resumen:', xhr);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al cargar el resumen. Por favor, intente nuevamente.',
                            confirmButtonColor: '#d33'
                        });
                    }
                });
            }

            //  FUNCIÓN PARA AGRUPAR DATOS POR ITEM
            function agruparPorItem(data) {
                const agrupado = {};

                data.forEach(item => {
                    const key = item.item_id;

                    if (!agrupado[key]) {
                        agrupado[key] = {
                            //  COMBINAR CÓDIGO + NOMBRE
                            item_completo: item.codigo + ' - ' + item.nombre,
                            item_id: item.item_id,
                            bodegas: [],
                            stock_normal_total: 0,
                            stock_devolucion_total: 0,
                            stock_total_general: 0
                        };
                    }

                    //  SOLO STOCK NORMAL (sin sumar devolución en paréntesis)
                    const stockNormal = parseInt(item.stock || 0);
                    const stockDevolucion = parseInt(item.stock_devolucion || 0);

                    agrupado[key].bodegas.push({
                        bodega_id: item.bodega_id,
                        bodega_nombre: item.bodega_nombre,
                        stock_normal: stockNormal // Solo normal para mostrar en paréntesis
                    });

                    //  SUMAR TOTALES (normal + devolución)
                    agrupado[key].stock_normal_total += stockNormal;
                    agrupado[key].stock_devolucion_total += stockDevolucion;
                    agrupado[key].stock_total_general += (stockNormal + stockDevolucion);
                });

                return Object.values(agrupado);
            }

            // Crear tabla
            function crearTabla(data) {
                const columns = [
                    //  ITEM (código + nombre)
                    {
                        data: 'item_completo',
                        className: 'text-left font-weight-bold',
                        width: '250px'
                    },
                    //  BODEGAS (NO CLICKEABLES, solo stock_normal en paréntesis)
                    {
                        data: null,
                        className: 'text-left',
                        width: '400px',
                        render: function(data, type, row) {
                            if (type === 'export') {
                                // Para exportación: formato compacto sin espacios extras
                                return data.bodegas.map(b =>
                                    `${b.bodega_nombre}(${b.stock_normal})`
                                ).join(', ');
                            }

                            //  BADGES NO CLICKEABLES
                            let html = '<div class="bodegas-container">';
                            data.bodegas.forEach(bodega => {
                                html += `<span class="badge badge-bodega">
                                    ${bodega.bodega_nombre} (${bodega.stock_normal})
                                </span>`;
                            });
                            html += '</div>';
                            return html;
                        }
                    },
                    //  STOCK TOTAL (normal + devolución, clickeable solo si hay devolución)
                    {
                        data: null,
                        className: 'text-center',
                        width: '20px',
                        render: function(data, type, row) {
                            if (type === 'export') {
                                return data.stock_total_general;
                            }

                            let badgeClass = 'badge-stock-bajo';
                            if (data.stock_total_general > 10) {
                                badgeClass = 'badge-stock-alto';
                            } else if (data.stock_total_general > 5) {
                                badgeClass = 'badge-stock-medio';
                            }

                            //  CLICKEABLE SOLO SI HAY DEVOLUCIÓN
                            const tieneDevolucion = data.stock_devolucion_total > 0;
                            const clickeableClass = tieneDevolucion ? 'badge-stock-clickeable' : '';
                            const onclick = tieneDevolucion ?
                                `onclick="mostrarDetalleStockTotal('${data.item_completo}', ${data.stock_normal_total}, ${data.stock_devolucion_total}, ${data.stock_total_general})"` :
                                '';

                            return `<span class="badge ${badgeClass} ${clickeableClass}" ${onclick}>
                                ${data.stock_total_general}
                            </span>`;
                        }
                    }
                ];

                table = $('#tablaResumen').DataTable({
                    data: data,
                    columns: columns,
                    language: {
                        emptyTable: "No hay datos disponibles",
                        info: "Mostrando _START_ a _END_ de _TOTAL_ items",
                        infoEmpty: "Mostrando 0 a 0 de 0 items",
                        lengthMenu: "Mostrar _MENU_ items",
                        search: "Buscar:",
                        zeroRecords: "No se encontraron items",
                        paginate: {
                            first: "Primero",
                            last: "Último",
                            next: "Siguiente",
                            previous: "Anterior"
                        }
                    },
                    pageLength: 25,
                    dom: "<'row mb-2'<'col-md-6'B><'col-md-6'f>>rtip",
                    buttons: [{
                            extend: 'excelHtml5',
                            text: '<i class="fas fa-file-excel"></i> Exportar Excel',
                            className: 'btn btn-success btn-sm',
                            filename: 'Resumen_Inventario_' + new Date().toISOString().slice(0, 10),
                            title: 'Resumen General de Inventario',
                            exportOptions: {
                                columns: ':visible',
                                orthogonal: 'export'
                            },
                            customize: function(xlsx) {
                                // Obtener la hoja de trabajo
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];

                                // Configurar anchos de columnas
                                $('col', sheet).each(function(index) {
                                    if (index === 0) {
                                        // Columna ITEM - ancho 40
                                        $(this).attr('width', 40);
                                    } else if (index === 1) {
                                        // Columna BODEGAS - ancho 60 (más ancha)
                                        $(this).attr('width', 60);
                                    } else if (index === 2) {
                                        // Columna STOCK TOTAL - ancho 15
                                        $(this).attr('width', 15);
                                    }
                                });

                                // Aplicar estilo a las celdas de bodegas para mejor legibilidad
                                $('row c[r^="B"]', sheet).each(function(index) {
                                    if (index > 0) { // Saltar encabezado
                                        $(this).attr('s', '55'); // Estilo de texto ajustado
                                    }
                                });
                            }
                        },
                        {
                            extend: 'pdfHtml5',
                            text: '<i class="fas fa-file-pdf"></i> Exportar PDF',
                            className: 'btn btn-danger btn-sm',
                            filename: 'Resumen_Inventario_' + new Date().toISOString().slice(0, 10),
                            title: 'Resumen General de Inventario',
                            orientation: 'landscape',
                            pageSize: 'A4',
                            exportOptions: {
                                columns: ':visible',
                                orthogonal: 'export'
                            },
                            customize: function(doc) {
                                // Ajustar anchos de columnas
                                doc.content[1].table.widths = ['35%', '50%', '15%'];

                                // Aplicar estilos a la tabla
                                doc.content[1].table.body.forEach(function(row, rowIndex) {
                                    row.forEach(function(cell, cellIndex) {
                                        // Estilo del encabezado
                                        if (rowIndex === 0) {
                                            cell.fillColor = '#007bff';
                                            cell.color = 'white';
                                            cell.bold = true;
                                            cell.alignment = 'center';
                                        } else {
                                            // Columna de bodegas (índice 1)
                                            if (cellIndex === 1) {
                                                cell.fontSize = 9;
                                                cell.alignment = 'left';
                                                // Reducir espaciado entre bodegas
                                                if (cell.text) {
                                                    cell.text = cell.text.replace(
                                                        /,\s+/g, ', ');
                                                }
                                            }
                                            // Columna ITEM
                                            if (cellIndex === 0) {
                                                cell.bold = true;
                                                cell.alignment = 'left';
                                            }
                                            // Columna STOCK TOTAL
                                            if (cellIndex === 2) {
                                                cell.alignment = 'center';
                                                cell.bold = true;
                                            }
                                        }
                                    });
                                });

                                // Estilos generales del documento
                                doc.styles.tableHeader = {
                                    fontSize: 11,
                                    bold: true,
                                    alignment: 'center',
                                    fillColor: '#007bff',
                                    color: 'white'
                                };

                                // Márgenes del documento
                                doc.pageMargins = [20, 60, 20, 40];
                            }
                        }
                    ],
                    order: [
                        [0, 'asc']
                    ],
                    autoWidth: false,
                    responsive: true
                });
            }
        });
    </script>
@stop
