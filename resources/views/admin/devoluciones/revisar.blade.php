@extends('adminlte::page')

@section('title', 'Revisar Devolución')

@section('content_header')
    <h1><i class="fas fa-tasks"></i> Revisar Devolución</h1>
@stop
@section('content')
    {{--  MODAL DE AVISO ZONA MERMA --}}
    @if (session('aviso_zona_merma'))
        <div class="modal fade" id="modalZonaMerma" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content border-warning shadow-lg">
                    <div class="modal-header bg-warning text-dark">
                        <h4 class="modal-title">
                            <i class="fas fa-exclamation-triangle fa-lg"></i>
                            <strong>Zona de Merma No Encontrada</strong>
                        </h4>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-left-warning mb-4" style="border-left: 5px solid #ffc107;">
                            <h5 class="alert-heading">
                                <i class="fas fa-info-circle"></i> Configuración Requerida
                            </h5>
                            <p class="mb-2">
                                Para completar esta ejecución, es necesario crear
                                una ubicación especial llamada <strong class="text-danger">ZONA DE MERMA</strong>
                                en la <strong>Bodega Matriz</strong>.
                            </p>
                        </div>

                        <div class="card">
                            <div class="card-header bg-light">
                                <strong><i class="fas fa-list-ol"></i> Pasos para Configurar:</strong>
                            </div>
                            <div class="card-body">
                                <ol class="mb-0 pl-4">
                                    <li class="mb-2">
                                        <strong>Ir</strong> a la opción de <strong>Bodegas</strong>.
                                    </li>
                                    <li class="mb-2">
                                        <strong>Elegir</strong> <strong class="text-primary">Bodega Matriz</strong> luego
                                        <strong>click</strong> en → <i class="btn btn-info btn-sm"><i
                                                class="fas fa-sitemap"></i></i>
                                    </li>
                                    <li class="mb-2">
                                        Crear una <strong>nueva ubicación</strong> con tipo: <span
                                            class="badge badge-info">ZONA</span>
                                    </li>
                                    <li class="mb-0">
                                        Nombrarla exactamente como:
                                        <strong class="bg-light p-1 border">ZONA DE MERMA</strong>
                                    </li>
                                </ol>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3 mb-0">
                            <i class="fas fa-lightbulb"></i>
                            <strong>Nota:</strong> Esta zona se utilizará para almacenar todos los items
                            de devoluciones que no tengan arreglo o sean de daño permanente.
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-primary" onclick="recargarPagina()">
                            <i class="fas fa-check"></i> Entendido
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif


@section('content')
    <div class="row">
        <!-- Información de la devolución -->
        <div class="col-md-12">
            <div class="card card-outline card-warning">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle"></i> Información de la Devolución
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Código:</strong><br>
                            <span class="badge badge-primary badge-lg">{{ $devolucion->codigo }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>Código de requirimiento Asociado:</strong><br>
                            <span class="badge badge-info badge-lg">
                                {{ $devolucion->solicitudSuministro->codigo }}
                            </span>
                        </div>
                        <div class="col-md-3">
                            <strong>Fecha Devolución:</strong><br>
                            {{ $devolucion->fecha_devolucion->format('d/m/Y') }}
                        </div>
                        <div class="col-md-3">
                            <strong>Estado:</strong><br>
                            <span class="badge badge-secondary badge-lg">
                                <i class="fas fa-clock"></i> {{ $devolucion->estado }}
                            </span>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <strong>Usuario que Devuelve:</strong><br>
                            {{ $devolucion->usuario->name }}
                        </div>
                        <div class="col-md-6">
                            <strong>Departamento:</strong><br>
                            {{ $devolucion->usuario->departamento->nombre ?? 'N/A' }}
                        </div>
                    </div>

                    @if ($devolucion->observacion)
                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <strong>Observaciones Generales:</strong><br>
                                <p class="text-muted">{{ $devolucion->observacion }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Detalles de los items -->
        <div class="col-md-12">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-boxes"></i> Ítems de la Devolución
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="bg-primary">
                                <tr>
                                    <th>Código</th>
                                    <th>Ítem</th>
                                    <th>Marca</th>
                                    <th>Unidad de medida</th>
                                    <th>Bodega Origen</th>
                                    <th>Cant. Solicitada</th>
                                    <th>Cant. Devuelta</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($devolucion->detalles as $detalle)
                                    <tr>
                                        <td>{{ $detalle->item->codigo }}</td>
                                        <td>{{ $detalle->item->nombre }}</td>
                                        <td>{{ $detalle->item->marca->nombre ?? 'N/A' }}</td>
                                        <td>{{ $detalle->item->unidadMedida->nombre ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge badge-primary">
                                                {{ $detalle->bodegaOrigen->nombre }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <strong>{{ $detalle->cantidad_solicitada }}</strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-lg">
                                                {{ $detalle->cantidad_devuelta }}
                                            </span>
                                        </td>
                                        <td>
                                            <small>{{ $detalle->motivo }}</small>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Acciones del bodeguero -->
        <div class="col-md-12">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clipboard-check"></i> Decisión del Bodeguero
                    </h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> Instrucciones:</h5>
                        <ul class="mb-0">
                            <li><strong>PROCESAR:</strong> La devolución es válida, los ítems procederan a gestionarse.</li>
                            <li><strong>Mover a Devoluciones:</strong> La devolución no es válida, los ítems se mueven a
                                ZONA DE MERMA.</li>
                        </ul>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6 text-center">
                            <button type="button" class="btn btn-success btn-lg btn-block" onclick="procesarDevolucion()">
                                <i class="fas fa-check-circle"></i><br>
                                PROCESAR
                            </button>
                            <small class="text-muted">Los ítems se los gestionan</small>
                        </div>
                        <div class="col-md-6 text-center">
                            <button type="button" class="btn btn-warning btn-lg btn-block"
                                onclick="noProcesarDevolucion()">
                                <i class="fas fa-warning"></i><br>
                                Mover a Devoluciones
                            </button>
                            <small class="text-muted">Los ítems se mueven a ZONA DE MERMA</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('admin.devoluciones.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver al Listado
                    </a>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <script>
        function procesarDevolucion() {
            Swal.fire({
                title: '¿Marcar como PROCESADO?',
                html: `
        <div class="text-left mb-3">
            <p>Al confirmar esta acción:</p>
            <ul>
                <li>La devolución se marcará como <strong>PROCESADO</strong>.</li>
                <li>Los ítems <strong>se van a gestionar</strong>.</li>
           
            </ul>
        </div>
        <div class="form-group text-left">
            <label for="observacion_procesado">Observaciones <span class="text-danger">*</span></label>
            <textarea id="observacion_procesado" class="form-control" rows="3"
                placeholder="Observaciones adicionales sobre la devolución..." required></textarea>
            <small class="text-danger" id="error_procesado" style="display:none;">Este campo es obligatorio</small>
        </div>
        `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check"></i> Sí, Procesar',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const observacion = document.getElementById('observacion_procesado').value.trim();
                    if (!observacion) {
                        document.getElementById('error_procesado').style.display = 'block';
                        Swal.showValidationMessage('Debe ingresar una observación');
                        return false;
                    }
                    return observacion;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Crear formulario para enviar la observación
                    const form = document.createElement('form');
                    form.method = 'GET';
                    form.action = '{{ route('admin.devoluciones.procesar', $devolucion->id) }}';

                    const observacionInput = document.createElement('input');
                    observacionInput.type = 'hidden';
                    observacionInput.name = 'observacion';
                    observacionInput.value = result.value;

                    form.appendChild(observacionInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        function noProcesarDevolucion() {
            Swal.fire({
                title: '¿Marcar producto como DEVUELTO POR DAÑO PERMANENTE?',
                html: `
        <div class="text-left mb-3">
            <p>Al confirmar esta acción:</p>
            <ul>
                <li>Los items se <strong>marcaran</strong> como <strong>DEVUELTO(DAÑO PERMANENTE)</strong>.</li>
                <li>Los ítems serán <strong>trasladados</strong> a <strong>ZONA DE MERMA</strong>.</li>
             
            </ul>
        </div>
        <div class="form-group text-left">
            <label for="observacion_no_procesado">Observaciones <span class="text-danger">*</span></label>
            <textarea id="observacion_no_procesado" class="form-control" rows="3"
                placeholder="Observaciones adicionales sobre la devolución..." required></textarea>
            <small class="text-danger" id="error_no_procesado" style="display:none;">Este campo es obligatorio</small>
        </div>
        `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-warning"></i> Mover a Devoluciones',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const observacion = document.getElementById('observacion_no_procesado').value.trim();
                    if (!observacion) {
                        document.getElementById('error_no_procesado').style.display = 'block';
                        Swal.showValidationMessage('Debe ingresar una observación');
                        return false;
                    }
                    return observacion;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Crear formulario para enviar la observación
                    const form = document.createElement('form');
                    form.method = 'GET';
                    form.action = '{{ route('admin.devoluciones.no-procesar', $devolucion->id) }}';

                    const observacionInput = document.createElement('input');
                    observacionInput.type = 'hidden';
                    observacionInput.name = 'observacion';
                    observacionInput.value = result.value;

                    form.appendChild(observacionInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        function recargarPagina() {
            window.location.href = '{{ route('admin.devoluciones.revisar', $devolucion->id) }}';
        }

        // Mostrar modal automáticamente si existe la sesión
        $(document).ready(function() {
            @if (session('aviso_zona_merma'))
                $('#modalZonaMerma').modal('show');
            @endif
        });
    </script>
@stop
