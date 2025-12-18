@extends('adminlte::page')

@section('title', 'Editar Item')

@section('content_header')
    <h1>Editar Item</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Formulario de Edición</h3>
        </div>
        <form action="{{ route('items.update', $item->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="codigo">Código <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('codigo') is-invalid @enderror" id="codigo"
                                name="codigo" value="{{ old('codigo', $item->codigo) }}" required>
                            @error('codigo')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="nombre">Nombre <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nombre') is-invalid @enderror" id="nombre"
                                name="nombre" value="{{ old('nombre', $item->nombre) }}" required>
                            @error('nombre')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="categoria">Categoría <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('categoria') is-invalid @enderror"
                                id="categoria" name="categoria" value="{{ old('categoria', $item->categoria) }}" required>
                            @error('categoria')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="modelo">Modelo <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('modelo') is-invalid @enderror" id="modelo"
                                name="modelo" value="{{ old('modelo', $item->modelo) }}" required>
                            @error('modelo')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="marca">Marca <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('marca') is-invalid @enderror" id="marca"
                                name="marca" value="{{ old('marca', $item->marca) }}" required>
                            @error('marca')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="proveedor">Proveedor <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('proveedor') is-invalid @enderror"
                                id="proveedor" name="proveedor" value="{{ old('proveedor', $item->proveedor) }}" required>
                            @error('proveedor')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="precio">Precio <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control @error('precio') is-invalid @enderror"
                                id="precio" name="precio" value="{{ old('precio', $item->precio) }}" required>
                            @error('precio')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="cantidad">Cantidad <span class="text-danger">*</span></label>
                            <input type="number" class="form-control @error('cantidad') is-invalid @enderror"
                                id="cantidad" name="cantidad" value="{{ old('cantidad', $item->cantidad) }}" required>
                            @error('cantidad')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="unidad_medida_id">Unidad de Medida</label>
                            <select class="form-control @error('unidad_medida_id') is-invalid @enderror"
                                id="unidad_medida_id" name="unidad_medida_id">
                                <option value="">Seleccione...</option>
                                @foreach ($unidades_medida as $unidad)
                                    <option value="{{ $unidad->id }}"
                                        {{ old('unidad_medida_id', $item->unidad_medida_id) == $unidad->id ? 'selected' : '' }}>
                                        {{ $unidad->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            @error('unidad_medida_id')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('descripcion') is-invalid @enderror" id="descripcion" name="descripcion"
                        rows="3" required>{{ old('descripcion', $item->descripcion) }}</textarea>
                    @error('descripcion')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="estado" name="estado"
                            value="1" {{ old('estado', $item->estado) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="estado">Estado (Activo/Inactivo)</label>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Actualizar
                </button>
                <a href="{{ route('items.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancelar
                </a>
            </div>
        </form>
    </div>
@stop
