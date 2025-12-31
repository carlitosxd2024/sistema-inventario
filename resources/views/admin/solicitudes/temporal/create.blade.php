@extends('adminlte::page')

@section('content_header')
    <h1><b>Nueva Solicitud de Bodega Temporal</b></h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-11">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Creación del formulario</h3>
                </div>

                <div class="card-body">
                    <form action="{{ route('admin.temporal.store') }}" method="POST">
                        @csrf
                        {{-- Fila 1: Usuario y Departamento --}}
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Persona Responsable</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    </div>
                                    <input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Departamento</label>
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-building"></i></span>
                                    </div>
                                    <input type="text" class="form-control"
                                        value="{{ auth()->user()->departamento->nombre ?? 'Sin departamento asignado' }}"
                                        readonly>
                                </div>
                            </div>
                        </div>

                        {{-- Fila 2: Bodega, Fecha Inicio, Fecha Fin --}}
                        <div class="row mt-3">
                            <div class="col-md-4 form-group">
                                <label>Bodega Destino <span class="text-danger">*</span></label>
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                                    </div>
                                    <select name="bodega_id" class="form-control @error('bodega_id') is-invalid @enderror"
                                        required>
                                        <option value="">Seleccione una bodega...</option>
                                        @foreach ($bodegas as $bodega)
                                            <option value="{{ $bodega->id }}"
                                                {{ old('bodega_id') == $bodega->id ? 'selected' : '' }}>
                                                {{ $bodega->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('bodega_id')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Fecha Inicio <span class="text-danger">*</span></label>
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                                    </div>
                                    <input type="date" name="fecha_inicio"
                                        class="form-control @error('fecha_inicio') is-invalid @enderror"
                                        value="{{ old('fecha_inicio', $fecha_hoy) }}" min="{{ $fecha_hoy }}" required>
                                </div>
                                @error('fecha_inicio')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Fecha Fin <span class="text-danger">*</span></label>
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-calendar-check"></i></span>
                                    </div>
                                    <input type="date" name="fecha_fin"
                                        class="form-control @error('fecha_fin') is-invalid @enderror"
                                        value="{{ old('fecha_fin', $fecha_hoy) }}" min="{{ $fecha_hoy }}" required>
                                </div>
                                @error('fecha_fin')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        {{-- Fila 3: Descripción --}}
                        <div class="row mt-3">
                            <div class="col-md-12 form-group">
                                <label>Descripción del Motivo</label>
                                <textarea name="descripcion" class="form-control" rows="3" style="resize: none;"
                                    placeholder="Explique brevemente el uso de la bodega temporal..." required></textarea>
                                @error('descripcion')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="card-footer mt-4">
                            <button type="button" id="btn-guardar" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Solicitud
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('css')
@stop


@section('js')
    <script>
        $('#btn-guardar').click(function(e) {
            e.preventDefault();
            var formulario = $(this).closest('form');

            // Validar manualmente antes de mostrar la alerta
            if (!formulario[0].checkValidity()) {
                formulario[0].reportValidity();
                return;
            }

            var descripcion = $('textarea[name="descripcion"]').val();
            if (descripcion.length < 10) {
                Swal.fire({
                    title: 'Error en el formulario',
                    text: 'La descripción debe tener al menos 10 caracteres.',
                    icon: 'error'
                });
                return; // Detiene la ejecución aquí
            }

            Swal.fire({
                title: '¿Confirmar Solicitud?',
                text: "Se guardará el registro y se descargará el comprobante.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, guardar',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    // Envío por AJAX
                    return $.ajax({
                        url: formulario.attr('action'),
                        type: 'POST',
                        data: formulario.serialize(),
                        dataType: 'json'
                    }).catch(error => {
                        let msg = error.responseJSON ? error.responseJSON.text :
                            'Error interno del servidor';
                        Swal.showValidationMessage(`Error: ${msg}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    const response = result.value;

                    // Descarga forzada del PDF ---
                    const linkSource = `data:application/pdf;base64,${response.pdf_base64}`;
                    const downloadLink = document.createElement("a");
                    downloadLink.href = linkSource;
                    downloadLink.download = response.filename;
                    downloadLink.click();

                    // Mensaje de éxito final
                    Swal.fire({
                        title: response.title,
                        text: response.text,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // Redireccionamos al listado de solicitudes temporales
                        window.location.href = "{{ route('admin.temporal.create') }}";
                    });
                }
            });
        });
    </script>
@stop
