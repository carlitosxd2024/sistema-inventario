@extends('adminlte::page')

@section('title', 'Editar Unidad de medida')

@section('content_header')
    <h1 class="">
        <i class="fas fa-edit"></i> <b>Editar Marca</b>
    </h1>
    <hr>
@stop

@section('content')
    <div class="container">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-success text-white">
                <h3 class="card-title mb-0">
                    <i class="fas fa-calendar-alt"></i> Información de la Marca
                </h3>
            </div>

            <form action="{{ route('admin.marcas.update', $marca) }}" method="POST" autocomplete="off" novalidate>
                @csrf
                @method('PUT')

                <div class="card-body">
                    <div class="row">
                        {{-- Columna Izquierda --}}
                        <div class="col-md-6">
                            <div class="form-group mb-4">
                                <label for="nombre" class="form-label fw-bold">
                                    <i class="fas fa-university text-primary"></i> Marca <span
                                        class="text-danger">*</span>
                                </label>
                                <input type="text" name="nombre" id="nombre"
                                    class="form-control  uppercase-save @error('nombre') is-invalid @enderror"
                                    value="{{ old('nombre', $marca->nombre) }}" placeholder="Ej: GENIUS"
                                    required>
                                @error('nombre')
                                    <span class="invalid-feedback"><i class="fas fa-exclamation-circle"></i>
                                        {{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Columna Derecha --}}
                        <div class="col-md-6">
                            <div class="form-group mb-4">
                                <label for="estado" class="form-label fw-bold">
                                    <i class="fas fa-toggle-on text-primary"></i> Estado <span class="text-danger">*</span>
                                </label>
                                <select name="estado" id="estado"
                                    class="form-control @error('estado') is-invalid @enderror" required>
                                    <option value="">-- Seleccione el estado --</option>
                                    <option value="1"
                                        {{ old('estado', $marca->estado) == 1 ? 'selected' : '' }}>Activo
                                    </option>
                                    <option value="0"
                                        {{ old('estado', $marca->estado) == 0 ? 'selected' : '' }}>
                                        Inactivo</option>
                                </select>
                                @error('estado')
                                    <span class="invalid-feedback"><i class="fas fa-exclamation-circle"></i>
                                        {{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer con botones --}}
                <div class="card-footer bg-light">
                    <a href="{{ route('admin.marcas.index') }}" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Actualizar
                    </button>
                </div>

        </div>
        </form>
    </div>
    </div>
@stop

@section('css')

@stop
@section('js')
   
@stop
