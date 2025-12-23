@extends('adminlte::page')

@section('title', 'Solicitud de autorización')

@section('content')
    <div class="modal fade" id="modalSolicitud" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-user-shield"></i> Solicitud de autorización para editar el item
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body">
                    <h6><b>Item</b></h6>
                    <p><b>Código:</b> {{ $solicitud->item->codigo }}</p>
                    <p><b>Categoria:</b> {{ $solicitud->item->categoria->nombre }}</p>
                    <p><b>Nombre:</b> {{ $solicitud->item->nombre }}</p>
                    <p><b>Marca:</b> {{ $solicitud->item->marca->nombre }}</p>
                    <p><b>Modelo:</b> {{ $solicitud->item->modelo }}</p>
                    <p><b>Cantidad:</b> {{ $solicitud->item->cantidad }}</p>


                    <hr>

                    <h6><b>Observación</b></h6>
                    <textarea class="form-control" rows="4" readonly>
{{ $solicitud->observacion }}
                </textarea>
                </div>

                <div class="modal-footer">
                    <form method="POST" action="{{ route('admin.solicitudes.aprobar', $solicitud->id) }}">
                        @csrf
                        @if ($solicitud->estado === 'APROBADO')
                            <button class="btn btn-secondary" disabled>
                                <i class="fas fa-check-circle"></i> Ya aprobado
                            </button>
                        @else
                            <form method="POST" action="{{ route('admin.solicitudes.aprobar', $solicitud) }}">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> Aprobar
                                </button>
                            </form>
                        @endif
                    </form>
                </div>


            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            $('#modalSolicitud').modal('show');
        });
    </script>
@endsection
