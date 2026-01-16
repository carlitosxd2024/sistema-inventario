@extends('adminlte::page')

@section('content_header')
    <h1><b>Listado de Compañías</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-outline card-primary shadow">
                <div class="card-header">
                    <h3 class="card-title">Compañías registradas</h3>
                    <div class="card-tools">
                        <a href="{{ url('/admin/companias/create') }}" class="btn btn-primary shadow-sm">
                            <i class="fa fa-plus"></i> Crear Nueva
                        </a>
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <table id="example1" class="table table-striped table-bordered table-hover table-sm w-100">
                        <thead class="bg-light">
                            <tr>
                                <th style="text-align: center">Nro</th>
                                <th style="text-align: center">Logo</th>
                                <th style="text-align: center">RUC</th>
                                <th style="text-align: center">Nombre</th>
                                <th style="text-align: center">Correo</th>
                                <th style="text-align: center">Estado</th>
                                <th style="text-align: center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($companias as $key => $compania)
                                <tr>
                                    <td style="text-align: center">{{ $key + 1 }}</td>
                                    <td style="text-align: center">
                                        @if ($compania->logo)
                                            <img src="{{ asset('storage/' . $compania->logo) }}" width="100px"
                                                alt="logo">
                                        @else
                                            <i class="fas fa-image text-muted"></i>
                                        @endif
                                    </td>
                                    <td>{{ $compania->ruc }}</td>
                                    <td>{{ $compania->nombre }}</td>
                                    <td>{{ $compania->correo }}</td>
                                    <td style="text-align: center">
                                        @if ($compania->estado == 1)
                                            <span class="badge badge-success">Activo</span>
                                        @else
                                            <span class="badge badge-danger">Inactivo</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center">
                                        <div class="btn-group" role="group">
                                            <a href="{{ url('/admin/companias/' . $compania->id . '/edit') }}"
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
        #example1 tbody td {
            vertical-align: middle !important;
        }

        #example1_wrapper .dt-buttons {
            background-color: transparent;
            box-shadow: none;
            border: none;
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
            let table = $('#example1').DataTable({
                "ordering": false,
                "pageLength": 10,
                "language": {
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Compañías",
                    "infoEmpty": "Mostrando 0 a 0 de 0 Compañías",
                    "infoFiltered": "(Filtrado de _MAX_ total Compañías)",
                    "lengthMenu": "Mostrar _MENU_ Compañías",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscador:",
                    "zeroRecords": "Sin resultados encontrados",
                    "paginate": {
                        "first": "Primero",
                        "last": "Ultimo",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                },
                "responsive": true,
                "lengthChange": true,
                "autoWidth": false,
                buttons: [{
                        extend: 'pdf',
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        className: 'btn btn-danger',
                        filename: 'Reporte_Companias',
                        title: 'Listado de Compañías',
                        exportOptions: {
                            columns: [0, 2, 3, 4, 5]
                        }
                    },
                    {
                        extend: 'excel',
                        text: '<i class="fas fa-file-excel"></i> EXCEL',
                        className: 'btn btn-success',
                        filename: 'Reporte_Companias',
                        title: 'Listado de Compañías',
                        exportOptions: {
                            columns: [0, 2, 3, 4, 5]
                        }
                    }
                ]
            });
            table.buttons().container().appendTo('#example1_wrapper .row:eq(0)');
            $('#example1 thead th, #example1 tbody td').css('text-align', 'center');
        });
    </script>
@stop
