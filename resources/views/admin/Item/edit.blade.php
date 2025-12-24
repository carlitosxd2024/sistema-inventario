{{-- resources/views/admin/item/edit.blade.php --}}
@extends('adminlte::page')

@section('title', 'Editar Item')

@section('content_header')
    <h1><i class="fas fa-edit"></i> <b>Editar Item</b></h1>
    <hr>
@stop

@section('content')
    @if (session('mensaje'))
        <div class="alert alert-{{ session('icono') }} alert-dismissible fade show" role="alert">
            <strong>{{ session('mensaje') }}</strong>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="card card-outline card-success">
        <div class="card-header bg-success text-white">
            <h4 class="card-title mb-0">
                Formulario de Edición de Items
            </h4>
        </div>

        <form action="{{ route('admin.Item.update', $item->id) }}" method="POST" id="formItemEdit">
            @csrf
            @method('PUT')

            <div class="card-body">

                {{-- Datos generales --}}
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Código <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-hashtag"></i></span>
                                </div>
                                <input type="text" name="codigo" class="form-control" value="{{ $item->codigo }}"
                                    readonly>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Categoría <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="categoria_id" class="form-control @error('categoria') is-invalid @enderror"
                                    required>
                                    <option value="">-- Seleccione la categoría --</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}"
                                            {{ old('categoria_id', $item->categoria_id) == $categoria->id ? 'selected' : '' }}>
                                            {{ $categoria->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('categoria')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nombre <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                </div>
                                <input type="text" name="nombre"
                                    class="form-control @error('nombre') is-invalid @enderror"
                                    value="{{ old('nombre', $item->nombre) }}" required maxlength="255">

                            </div>
                            @error('nombre')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Marca, Modelo y Serie --}}
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Marca <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="marca_id" class="form-control @error('marca') is-invalid @enderror" required>
                                    <option value="">-- Seleccione la marca --</option>
                                    @foreach ($marcas as $marca)
                                        <option value="{{ $marca->id }}"
                                            {{ old('marca_id', $item->marca_id) == $marca->id ? 'selected' : '' }}>
                                            {{ $marca->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('marca')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Serie <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                </div>
                                <input type="text" name="serie"
                                    class="form-control @error('serie') is-invalid @enderror"
                                    value="{{ old('serie', $item->serie) }}" required maxlength="50">
                            </div>
                            @error('serie')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Modelo <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-cube"></i></span>
                                </div>
                                <input type="text" name="modelo"
                                    class="form-control @error('modelo') is-invalid @enderror"
                                    value="{{ old('modelo', $item->modelo) }}" required maxlength="255">
                            </div>
                            @error('modelo')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Cantidad, Unidad de medida y Precio --}}
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Cantidad <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-boxes"></i></span>
                                </div>
                                <input type="number" name="cantidad"
                                    class="form-control @error('cantidad') is-invalid @enderror"
                                    value="{{ old('cantidad', $item->cantidad) }}" min="0" max="999999" required>
                            </div>
                            @error('cantidad')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Unidad de medida <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="unidad_medida_id"
                                    class="form-control @error('unidad_medida_id') is-invalid @enderror" required>
                                    <option value="">-- Seleccione la unidad de medida --</option>
                                    @foreach ($unidad_medida as $unidad)
                                        <option value="{{ $unidad->id }}"
                                            {{ old('unidad_medida_id', $item->unidad_medida_id) == $unidad->id ? 'selected' : '' }}>
                                            {{ $unidad->nombre }} ({{ $unidad->abreviatura }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('unidad_medida_id')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- Precio --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Precio <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                                </div>
                                <input type="number" step="0.01" name="precio"
                                    class="form-control @error('precio') is-invalid @enderror"
                                    value="{{ old('precio', $item->precio) }}" min="0" max="9999999.99" required
                                    readonly>
                            </div>
                            @error('precio')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Estado, Bodega y Devolución --}}
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Estado <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-toggle-on"></i></span>
                                </div>
                                <select name="estado" class="form-control @error('estado') is-invalid @enderror"
                                    required>
                                    <option value="">-- Seleccione el estado --</option>
                                    <option value="1" {{ old('estado', $item->estado) == 1 ? 'selected' : '' }}>
                                        Activo</option>
                                    <option value="0" {{ old('estado', $item->estado) == 0 ? 'selected' : '' }}>
                                        Inactivo</option>
                                </select>
                            </div>
                            @error('estado')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- Bodega --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Bodega <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                                </div>
                                <input class="form-control"
                                    value="{{ $bodegas->where('id', $item->bodegas_id)->first()->nombre ?? 'N/A' }}"
                                    readonly>
                                <input type="hidden" name="bodegas_id" value="{{ $item->bodegas_id }}">
                            </div>
                        </div>
                    </div>

                    {{-- Devolución --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Devolución</label>
                            <div class="input-group d-flex justify-content-between">

                                {{-- Checkbox Devolución --}}
                                <div class="custom-control custom-checkbox ml-3 mt-2">
                                    <input type="checkbox" class="custom-control-input" id="devolucion"
                                        name="devolucion" value="1"
                                        {{ old('devolucion', $item->devolucion) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="devolucion">
                                        <i class="fas fa-undo-alt text-success"></i>
                                        Devolución
                                    </label>
                                </div>

                                {{-- Checkbox Autorización --}}
                                <div class="custom-control custom-checkbox ml-3 mt-2">
                                    <input type="checkbox" class="custom-control-input" id="autorizaciones"
                                        name="autorizaciones" value="1"
                                        {{ old('autorizacion', $item->autorizaciones ?? false) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="autorizaciones">
                                        <i class="fas fa-user-shield text-primary"></i>
                                        Autorización
                                    </label>
                                </div>

                            </div>

                            @error('devolucion')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                </div>

                {{-- Descripción --}}
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>Descripción</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-align-left"></i></span>
                                </div>
                                <textarea name="descripcion" class="form-control @error('descripcion') is-invalid @enderror" rows="3"
                                    maxlength="1000">{{ old('descripcion', $item->descripcion) }}</textarea>
                            </div>
                            @error('descripcion')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    {{-- Botón pedir autorización --}}

                    <div class="col-md-3 d-flex align-items-start">
                        <button type="button" id="btnPedirAutorizacion" class="btn btn-primary mt-4 w-100"
                            data-toggle="modal" data-target="#modalAutorizacion"
                            @if ($pendiente || $autorizado) disabled @endif>
                            <i class="fas fa-user-shield"></i>
                            @if ($autorizado)
                                Autorizado
                            @elseif($pendiente)
                                Solicitud en espera
                            @else
                                Pedir autorización
                            @endif
                        </button>
                    </div>

                </div>

            </div>

            <div class="card-footer">
                <a href="{{ route('admin.Item.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                @if ($autorizado)
                    <button class="btn btn-primary">Actualizar</button>
                @else
                    <div class="alert alert-warning">
                        Este item requiere autorización del Supervisor.
                    </div>
                @endif

            </div>
        </form>
    </div>
    {{-- Modal Pedir Autorización --}}
    <div class="modal fade" id="modalAutorizacion" tabindex="-1" role="dialog"
        aria-labelledby="modalAutorizacionLabel" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered" role="document">
            <div class="modal-content">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalAutorizacionLabel">
                        <i class="fas fa-user-shield"></i> Solicitud de autorización
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <form id="formAutorizacion">
                    <div class="modal-body">

                        <div class="form-group">
                            <label>Observación <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="observacion" id="observacion" rows="4" style="resize: none;"
                                placeholder="Ingrese el motivo de la solicitud..." required></textarea>
                            <small class="text-muted">
                                Este campo es obligatorio para solicitar autorización.
                            </small>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Enviar petición
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

@stop

@section('css')
    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css"
        rel="stylesheet" />

    <style>
        .select2-results__options {
            max-height: 200px !important;
        }

        .custom-control-label {
            cursor: pointer;
            user-select: none;
        }

        .is-invalid {
            border-color: #dc3545 !important;
        }
    </style>
@stop

@section('js')
    {{-- Select2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Select2 para categoría
            $('select[name="categoria"]').select2({
                theme: 'bootstrap4',
                placeholder: '-- Seleccione la categoría --',
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });

            // Select2 para marca
            $('select[name="marca"]').select2({
                theme: 'bootstrap4',
                placeholder: '-- Seleccione la marca --',
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });

            // Select2 para unidad de medida
            $('select[name="unidad_medida_id"]').select2({
                theme: 'bootstrap4',
                placeholder: '-- Seleccione la unidad de medida --',
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });

            // Validación del formulario
            let autorizado = @json($autorizado);

            if (!autorizado) {
                // Si NO está autorizado → bloquear formulario
                $('#formItemEdit')
                    .find('input, select, textarea, button[type="submit"]')
                    .prop('disabled', true);

               
            } else {
                // Si está autorizado → habilitar todo
                $('#formItemEdit')
                    .find('input, select, textarea, button[type="submit"]')
                    .prop('disabled', false);

               
            }

            // Validación solicitud de autorización
            $('#formAutorizacion').on('submit', function(e) {
                e.preventDefault();

                let observacion = $('#observacion').val().trim();

                if (!observacion) {
                    Swal.fire('Error', 'La observación es obligatoria', 'warning');
                    return;
                }

                $.ajax({
                    url: "{{ route('admin.Item.solicitar.autorizacion', $item->id) }}",
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        observacion: observacion
                    },
                    success: function(response) {
                        Swal.fire('Éxito', response.message, 'success');

                        //  Bloquear botón y cambiar texto
                        $('#btnPedirAutorizacion')
                            .prop('disabled', true)
                            .html('<i class="fas fa-clock"></i> Solicitud en espera');

                        $('#modalAutorizacion').modal('hide');
                        $('#observacion').val('');
                    },
                    error: function(xhr) {
                        let msg = 'No se pudo enviar la solicitud';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }

                        Swal.fire('Atención', msg, 'warning');
                    }
                });
            });


        });


        // Confirmación al actualizar item (solo si está autorizado)
        $('#formItemEdit').on('submit', function(e) {
            e.preventDefault(); // detener envío

            Swal.fire({
                title: '¿Deseas actualizar el item?',
                text: 'Los cambios serán guardados',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#007bff',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, actualizar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit(); // enviar formulario
                }
            });
        });
    </script>
@stop
