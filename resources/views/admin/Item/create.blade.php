{{-- resources/views/admin/item/create.blade.php --}}
@extends('adminlte::page')

@section('title', 'Crear Item')

@section('content_header')
    <h1><b>Crear Nuevo Item</b></h1>
    <hr>
@stop

@section('content')
    <div class="card card-outline card-primary">
        <div class="card-header bg-primary text-white">
            <h4 class="card-title mb-0">
                <i class="fas fa-calendar-plus"></i> Formulario de Registro de Items
            </h4>
        </div>

        <form action="{{ route('admin.Item.store') }}" method="POST">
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
                                <input type="text" class="form-control" value="{{ $proximoId ?? 'Auto' }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Nombre <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                </div>
                                <input type="text" name="nombre" class="form-control" placeholder="Nombre del producto"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Categoría <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-folder"></i></span>
                                </div>
                                <input type="text" name="categoria" class="form-control" placeholder="Categoría"
                                    required>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Marca y modelo --}}
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Marca <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-copyright"></i></span>
                                </div>
                                <input type="text" name="marca" class="form-control" placeholder="Marca del producto"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Modelo <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-cube"></i></span>
                                </div>
                                <input type="text" name="modelo" class="form-control" placeholder="Modelo del producto"
                                    required>
                            </div>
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
                                <input type="number" name="cantidad" class="form-control" min="0" required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Unidad de medida <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-ruler"></i></span>
                                </div>
                                <select name="unidad_medida_id" class="form-control" required>
                                    <option value="">-- Seleccione la unidad de medida --</option>
                                    @foreach ($unidades_medida as $unidades_medida)
                                        <option value="{{ $unidades_medida->id }}">{{ $unidades_medida->nombre }}
                                            ({{ $unidades_medida->abreviatura }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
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
                                <input type="number" step="0.01" name="precio" class="form-control" placeholder="0.00"
                                    required>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Estado --}}
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Estado <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-toggle-on"></i></span>
                                </div>
                                <select name="estado" class="form-control" required>
                                    <option value="">-- Seleccione el estado --</option>
                                    <option value="1">Activo</option>
                                    <option value="0">Inactivo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    {{-- Bodegas --}}
                    <div class="form-group">
                        <label>Bodega<span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                            </div>
                            <input name="bodega_nombre" class="form-control"
                                value="{{ $bodegas->where('id', 1)->first()->nombre ?? 'N/A' }}" readonly>
                            <input type="hidden" name="bodega_id" value="1">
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
                                <input type="text" name="descripcion" class="form-control"
                                    placeholder="Descripción del producto">

                            </div>
                        </div>
                    </div>
                </div>









            </div>

            <div class="row">
                <div class="col-md-12">
                    <a href="{{ route('admin.Item.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </div>
        </form>
    </div>


@section('css')
    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css"
        rel="stylesheet" />

    <style>
        /* Limitar altura del dropdown */
        .select2-results__options {
            max-height: 200px !important;
        }
    </style>
@stop
@section('js')
    {{-- Select2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Aplicar Select2 al campo de unidad de medida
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
        });
    </script>
@stop
@stop
