{{-- resources/views/admin/reportes/items/vista_previa.blade.php --}}

{{-- Buscador en la parte superior derecha --}}
<div class="row mb-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                    </div>
                    <input type="text" id="buscar-tabla" class="form-control" placeholder="Buscar en la tabla..."
                        autocomplete="off">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tabla de Movimientos --}}
<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover table-sm" id="tabla-movimientos">
        <thead class="bg-dark">
            <tr>
                <th class="text-center">Fecha</th>
                <th class="text-center">Tipo Doc.</th>
                <th class="text-center">Nro. Documento</th>
                <th class="text-center">Item</th>
                <th class="text-center">Categoría</th>
                <th class="text-center">Marca</th>
                <th class="text-center">Cantidad</th>
                <th class="text-center">Stock Anterior</th>
                <th class="text-center">Stock Actual</th>
                <th class="text-center">Bodega</th>
                <th class="text-center">Departamento</th>
                <th class="text-center">Usuario</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movimientosAgrupados as $grupo)
                @php
                    $mov = $grupo->first();
                    $esOP = $mov['tipo_documento'] === 'OP';
                    $esTRF = $mov['tipo_documento'] === 'TRF';
                    $mostrarStock = $mov['tipo_documento'] !== 'TEMP';
                    $codigoOperacion = $mov['codigo_operacion'] ?? null;
                @endphp

                <tr class="fila-movimiento">
                    {{-- Fecha --}}
                    <td class="text-nowrap">
                        {{ \Carbon\Carbon::parse($mov['fecha_movimiento'])->format('d/m/Y H:i') }}
                    </td>

                    {{-- Tipo Doc --}}
                    <td class="text-center">
                        @if ($esOP)
                            <button type="button" class="btn btn-xs btn-outline-primary toggle-op mr-1"
                                data-op="OP-{{ $mov['numero_documento'] }}">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        @endif

                        @php
                            $tipoDocClass = match ($mov['tipo_documento']) {
                                'REQC' => 'badge-info',
                                'REQI' => 'badge-info',
                                'TRF' => 'badge-info',
                                'TEMP' => 'badge-secondary',
                                'OP' => 'badge-primary',
                                default => 'badge-dark',
                            };
                        @endphp

                        <span class="badge {{ $tipoDocClass }}">
                            {{ $mov['tipo_documento'] }}
                        </span>

                        @if ($esOP)
                            <br><strong>{{ $codigoOperacion }}</strong><br>
                        @endif
                    </td>

                    {{-- Documento --}}
                    <td class="font-weight-bold">
                        {{ $mov['numero_documento'] }}
                    </td>

                    {{-- Item --}}
                    <td>
                        @if ($esOP && $codigoOperacion)
                          
                            <small class="text-muted">
                                {{ $grupo->count() }} ítems asociados
                            </small>
                        @elseif ($esOP)
                            <strong class="text-warning">SIN CÓDIGO OP</strong><br>
                            <small class="text-muted">
                                {{ $grupo->count() }} ítems asociados
                            </small>
                        @else
                            <strong>{{ $mov['item_codigo'] }}</strong><br>
                            <small class="text-muted">{{ Str::limit($mov['item_nombre'], 30) }}</small>
                        @endif
                    </td>

                    {{-- Categoría --}}
                    <td>{{ $mov['categoria'] }}</td>

                    {{-- Marca --}}
                    <td>{{ $mov['marca'] }}</td>

                    {{-- Cantidad --}}
                    <td class="text-center">
                        @php
                            $cantidad = (int) $mov['cantidad'];
                            $esEntrada = $mov['tipo_movimiento'] === 'ENTRADA';
                        @endphp

                        @if ($cantidad === 0)
                            <span class="text-info font-weight-bold">
                                ↔ {{ $cantidad }}
                            </span>
                        @elseif ($esEntrada)
                            <span class="text-success font-weight-bold">
                                ↓ {{ $cantidad }}
                            </span>
                        @else
                            <span class="text-danger font-weight-bold">
                                ↑ {{ $cantidad }}
                            </span>
                        @endif
                    </td>


                    {{-- Stock Anterior --}}
                    <td class="text-center">
                        @if ($mostrarStock && isset($mov['stock_anterior']))
                            <span class="badge badge-light">
                                {{ number_format($mov['stock_anterior'], 0) }}
                            </span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>

                    {{-- Stock Actual --}}
                    <td class="text-center">
                        @if ($mostrarStock && isset($mov['stock_actual']))
                            @php
                                $stockClass =
                                    $mov['stock_actual'] <= 0
                                        ? 'badge-danger'
                                        : ($mov['stock_actual'] < 10
                                            ? 'badge-warning'
                                            : 'badge-success');
                            @endphp

                            <span class="badge {{ $stockClass }}">
                                {{ number_format($mov['stock_actual'], 0) }}
                            </span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>

                    {{-- Bodega --}}
                    <td>
                        <strong>{{ $mov['bodega'] }}</strong>

                        @if ($esTRF && isset($mov['bodega_destino']))
                            <br>
                            <small class="text-primary">
                                <i class="fas fa-arrow-right"></i> {{ $mov['bodega_destino'] }}
                            </small>
                        @endif
                    </td>

                    {{-- Departamento --}}
                    <td>{{ $mov['departamento'] }}</td>

                    {{-- Usuario --}}
                    <td>{{ $mov['usuario'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="14" class="text-center">
                        <i class="fas fa-inbox"></i> No hay movimientos para mostrar
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot class="bg-light font-weight-bold">
            <tr>
                <th colspan="6" class="text-right">TOTALES:</th>
                <th class="text-center">
                    <span class="text-success">↓ {{ number_format($totales['total_entradas'], 0) }}</span>
                    /
                    <span class="text-danger">↑ {{ number_format($totales['total_salidas'], 0) }}</span>
                </th>
                <th colspan="2" class="text-right">
                    <span class="text-success">${{ number_format($totales['valor_entradas'], 2) }}</span>
                    /
                    <span class="text-danger">${{ number_format($totales['valor_salidas'], 2) }}</span>
                </th>
                <th colspan="5"></th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="alert alert-info mt-3">
    <i class="fas fa-info-circle"></i>
    <strong>Total de registros encontrados:</strong> <span
        id="total-registros">{{ $movimientosAgrupados->count() }}</span>
</div>

{{-- Modal para detalle de OP --}}
<div class="modal fade" id="modalOP" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalle Orden de Producción</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <table class="table table-sm table-bordered">
                    <thead class="bg-light">
                        <tr>
                            <th>Item</th>
                            <th>Categoría</th>
                            <th>Marca</th>
                            <th>Cantidad</th>
                            <th>Precio Unit.</th>
                            <th>Subtotal</th>
                            <th>Stock Ant.</th>
                            <th>Stock Act.</th>
                        </tr>
                    </thead>
                    <tbody id="detalle-op-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const movimientosData = @json($movimientos);

        // Convertir a objeto con claves OP para acceso rápido
        const movimientosOP = {};
        movimientosData.forEach(mov => {
            if (mov.tipo_documento === 'OP') {
                const key = 'OP-' + mov.numero_documento;
                if (!movimientosOP[key]) {
                    movimientosOP[key] = [];
                }
                movimientosOP[key].push(mov);
            }
        });

        // 🔥 FUNCIÓN DE BÚSQUEDA MEJORADA
        function realizarBusqueda() {
            const value = $('#buscar-tabla').val().toLowerCase().trim();
            let visibleRows = 0;

            if (value === '') {
                $('.fila-movimiento').show();
                visibleRows = $('.fila-movimiento').length;
            } else {
                $('.fila-movimiento').each(function() {
                    const textoFila = $(this).text().toLowerCase();
                    const coincide = textoFila.indexOf(value) > -1;

                    $(this).toggle(coincide);

                    if (coincide) {
                        visibleRows++;
                    }
                });
            }

            $('#total-registros').text(visibleRows);
        }

        // 🔥 PREVENIR SUBMIT AL PRESIONAR ENTER
        $('#buscar-tabla').on('keydown', function(e) {
            if (e.key === 'Enter' || e.keyCode === 13) {
                e.preventDefault();
                e.stopPropagation();
                realizarBusqueda();
                return false;
            }
        });

        // 🔥 BÚSQUEDA EN TIEMPO REAL
        $('#buscar-tabla').on('input', function() {
            realizarBusqueda();
        });

        // 🔥 LIMPIAR BÚSQUEDA AL HACER CLIC
        $('#buscar-tabla').on('focus', function() {
            $(this).select();
        });

        // Modal OP
        $(document).on('click', '.toggle-op', function() {
            const op = $(this).data('op');
            const items = movimientosOP[op];

            let html = '';

            if (items && items.length > 0) {
                items.forEach(item => {
                    html += `
                        <tr>
                            <td><strong>${item.item_codigo}</strong> - ${item.item_nombre}</td>
                            <td>${item.categoria}</td>
                            <td>${item.marca}</td>
                            <td class="text-center">${item.cantidad}</td>
                            <td class="text-right">$${parseFloat(item.precio_unitario || 0).toFixed(2)}</td>
                            <td class="text-right"><strong>$${parseFloat(item.subtotal || 0).toFixed(2)}</strong></td>
                            <td class="text-center">${item.stock_anterior ?? '-'}</td>
                            <td class="text-center">${item.stock_actual ?? '-'}</td>
                        </tr>
                    `;
                });
            } else {
                html = '<tr><td colspan="8" class="text-center">No se encontraron detalles</td></tr>';
            }

            $('#detalle-op-body').html(html);
            $('#modalOP').modal('show');
        });
    });
</script>
