{{-- resources/views/admin/item/create.blade.php --}}
@extends('adminlte::page')

@section('title', 'Crear Item')

@section('content_header')
    <h1><b>Crear Nuevo Item</b></h1>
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

    <div class="card card-outline card-primary">
        <div class="card-header bg-primary text-white">
            <h4 class="card-title mb-0">
                <i class="fas fa-calendar-plus"></i> Formulario de Registro de Items
            </h4>
        </div>

        <form action="{{ route('admin.Item.store') }}" method="POST" id="formItem">
            @csrf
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
                                <input type="text" name="codigo"
                                    class="form-control @error('codigo') is-invalid @enderror"
                                    value="{{ $proximoId ?? 'Auto' }}" readonly>
                            </div>
                            @error('codigo')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Categoría <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select name="categoria_id" class="form-control @error('categoria_id') is-invalid @enderror"
                                    required>
                                    <option value="">-- Seleccione la categoría --</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}"
                                            {{ old('categoria_id') == $categoria->id ? 'selected' : '' }}>
                                            {{ $categoria->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('categoria_id')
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
                                    placeholder="Nombre del producto" value="{{ old('nombre') }}" required maxlength="255">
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
                                <select name="marca_id" class="form-control @error('marca_id') is-invalid @enderror"
                                    required>
                                    <option value="">-- Seleccione la marca --</option>
                                    @foreach ($marcas as $marca)
                                        <option value="{{ $marca->id }}"
                                            {{ old('marca_id') == $marca->id ? 'selected' : '' }}>
                                            {{ $marca->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('marca_id')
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
                                    placeholder="Serie del producto" value="{{ old('serie') }}" required maxlength="50">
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
                                    placeholder="Modelo del producto" value="{{ old('modelo') }}" required maxlength="255">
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
                                    class="form-control @error('cantidad') is-invalid @enderror" min="0"
                                    max="999999" value="{{ old('cantidad', 0) }}" required>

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
                                            {{ old('unidad_medida_id') == $unidad->id ? 'selected' : '' }}>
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
                                    class="form-control @error('precio') is-invalid @enderror" placeholder="0.00"
                                    min="0" max="9999999.99" value="{{ old('precio') }}" required>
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
                                    <option value="1" {{ old('estado') == '1' ? 'selected' : '' }}>Activo</option>
                                    <option value="0" {{ old('estado') == '0' ? 'selected' : '' }}>Inactivo</option>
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
                                    value="{{ $bodegas->where('id', 1)->first()->nombre ?? 'N/A' }}" readonly>
                                <input type="hidden" name="bodegas_id" value="1">
                            </div>
                        </div>
                    </div>

                    {{-- Devolución y Autorización --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Opciones</label>

                            <div class="d-flex justify-content-between mt-2">

                                {{-- Devolución --}}
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="devolucion"
                                        name="devolucion" value="1" {{ old('devolucion') ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="devolucion">
                                        <i class="fas fa-undo-alt text-primary"></i>
                                        Devolución
                                    </label>
                                </div>

                                {{-- Autorización --}}
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="autorizaciones"
                                        name="autorizaciones" value="1"
                                        {{ old('autorizaciones') ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="autorizaciones">
                                        <i class="fas fa-user-shield text-success"></i>
                                        Autorización
                                    </label>
                                </div>

                            </div>
                        </div>
                    </div>

                </div>

                {{-- Descripción --}}
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Descripción</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-align-left"></i></span>
                                </div>
                                <textarea name="descripcion" class="form-control @error('descripcion') is-invalid @enderror" rows="3"
                                    placeholder="Descripción del producto" maxlength="1000">{{ old('descripcion') }}</textarea>
                            </div>
                            @error('descripcion')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

            </div>

            <div class="card-footer">
                <a href="{{ route('admin.Item.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </form>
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
            $('select[name="categoria_id"]').select2({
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
            $('select[name="marca_id"]').select2({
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
            $('#formItem').on('submit', function(e) {
                e.preventDefault(); // detenemos envío

                let valid = true;
                const form = this;
                const requiredFields = $(this).find('[required]');

                requiredFields.each(function() {
                    if (!$(this).val()) {
                        $(this).addClass('is-invalid');
                        valid = false;
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });

                if (!valid) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campos incompletos',
                        text: 'Por favor, complete todos los campos obligatorios.',
                    });
                    return;
                }

                // 👉 CONFIRMACIÓN PROFESIONAL
                Swal.fire({
                    title: '¿Deseas guardar el item?',
                    text: 'Verifica que la información sea correcta',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, guardar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit(); // se guarda
                    }
                });
            });

            // Remover clase is-invalid al escribir
            $('input, select, textarea').on('input change', function() {
                $(this).removeClass('is-invalid');
            });

            // Confirmar si checkbox de devolución está marcado
            $('#devolucion').on('change', function() {
                if ($(this).is(':checked')) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Item marcado como devolución',
                        text: 'Este item será registrado como una devolución.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            });
        });
    </script>
@stop
