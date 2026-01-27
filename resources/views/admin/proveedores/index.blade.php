@extends('adminlte::page')

@section('title', 'Listado de Proveedores')

@section('content_header')
    <h1><b>Listado de Proveedores</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary shadow">
                <div class="card-header">
                    <h3 class="card-title">Proveedores registrados</h3>
                    <div class="card-tools">
                        <a href="{{ route('admin.proveedores.create') }}" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Crear Nuevo
                        </a>
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <table id="example1" class="table table-striped table-bordered table-hover table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th scope="col">Nro</th>
                                <th scope="col">RUC</th>
                                <th scope="col">Nombre / Razón Social</th>
                                <th scope="col">Teléfono</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $contador = 1; @endphp
                            @foreach ($proveedores as $proveedor)
                                <tr>
                                    <td>{{ $contador++ }}</td>
                                    <td>{{ $proveedor->ruc }}</td>
                                    <td>{{ $proveedor->nombre }}</td>
                                    <td>{{ $proveedor->telefono ?? 'N/A' }}</td>
                                    <td>
                                        @if ($proveedor->estado == 1)
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('admin.proveedores.edit', $proveedor->id) }}"
                                                class="btn btn-success btn-sm" title="Editar">
                                                <i class="fas fa-pencil"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
    <style>
        #example1_wrapper .dt-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        #example1_wrapper .btn {
            color: #fff;
            border-radius: 4px;
            padding: 5px 15px;
            font-size: 14px;
        }
    </style>
@stop

@section('js')
    <script>
        $(function() {
            $('#example1').DataTable({
                "ordering": false,
                "pageLength": 10,
                "language": {
                    "search": "Buscador:",
                    "lengthMenu": "Mostrar _MENU_ Proveedores",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Proveedores",
                    "paginate": {
                        "next": "Siguiente",
                        "previous": "Anterior"
                    },
                    "zeroRecords": "Sin resultados encontrados",
                },
                "responsive": true,
                "lengthChange": true,
                "autoWidth": false,
                buttons: [{
                        extend: 'pdf',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger',
                        filename: 'ReporteProveedores',
                        title: 'Listado de Proveedores',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel"></i> EXCEL',
                        className: 'btn btn-success',
                        filename: 'ReporteProveedores',
                        title: 'Listado de Proveedores',
                        exportOptions: {
                            columns: ':not(:last-child)'
                        }
                    }
                ]
            }).buttons().container().appendTo('#example1_wrapper .row:eq(0)');

            // Centrado automático de celdas
            $('#example1 thead th, #example1 tbody td').css('text-align', 'center');
        });
    </script>
@stop
