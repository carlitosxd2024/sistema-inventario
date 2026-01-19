@extends('adminlte::page')

@section('title', 'Devoluciones')

@section('content_header')
    <h1><i class="fas fa-undo-alt"></i> Gestión de Devoluciones</h1>
@stop

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Listado de Devoluciones</h3>
            <div class="card-tools">
                <a href="{{ route('admin.devoluciones.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle"></i> Nueva Devolución
                </a>
            </div>
        </div>
        <div class="card-body">
            <table id="tablaDevoluciones" class="table table-striped table-hover table-sm">
                <thead class="bg-primary">
                    <tr>
                        <th>Código</th>
                        <th>REQI</th>
                        <th>Usuario</th>
                        <th>Departamento</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Items</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($devoluciones as $devolucion)
                        <tr>
                            <td><strong>{{ $devolucion->codigo }}</strong></td>
                            <td>
                                <span class="badge badge-info">
                                    {{ $devolucion->solicitudSuministro->codigo }}
                                </span>
                            </td>
                            <td>{{ $devolucion->usuario->name }}</td>
                            <td>{{ $devolucion->usuario->departamento->nombre ?? 'N/A' }}</td>
                            <td>{{ $devolucion->fecha_devolucion->format('d/m/Y') }}</td>
                            <td>
                                @if ($devolucion->estado == 'En Revisión')
                                    <span class="badge badge-secondary">
                                        <i class="fas fa-clock"></i> En Revisión
                                    </span>
                                @elseif($devolucion->estado == 'Procesado')
                                    <span class="badge badge-success">
                                        <i class="fas fa-check-circle"></i> Procesado
                                    </span>
                                @else
                                    <span class="badge badge-danger">
                                        <i class="fas fa-times-circle"></i> No Procesado
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-primary">
                                    {{ $devolucion->detalles->count() }} ítem(s)
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="{{ route('admin.devoluciones.show', $devolucion->id) }}"
                                        class="btn btn-info btn-sm" title="Ver detalle">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @if ($devolucion->estado == 'En Revisión' && auth()->user()->hasRole('BODEGA'))
                                        <a href="{{ route('admin.devoluciones.revisar', $devolucion->id) }}"
                                            class="btn btn-warning btn-sm" title="Revisar">
                                            <i class="fas fa-tasks"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
@stop

@section('js')
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            $('#tablaDevoluciones').DataTable({
                responsive: true,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json'
                },
                order: [
                    [0, 'desc']
                ]
            });
        });

        @if (session('mensaje'))
            Swal.fire({
                icon: '{{ session('icono') }}',
                title: '{{ session('mensaje') }}',
                showConfirmButton: true,
                timer: 3000
            });
        @endif
    </script>
@stop
