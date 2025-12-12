@extends('adminlte::page')

@section('content_header')
    <h1><b>Registro de un nuevo permiso</b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-5">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Creación del formulario</h3>
                </div>
                <div class="card-body">
                    <form action="{{ url('/admin/permisos/create') }}" method="post">
                        @csrf
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="name">Nombre del Permiso <span class="text-danger">*</span></label>
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">
                                                <i class="fas fa-user-shield"></i>
                                            </span>
                                        </div>
                                        <input type="text" class="form-control"
                                            value="{{ old('name') }}" name="name" placeholder="Escriba aquí..."
                                            required>
                                    </div>

                                    @error('name')
                                        <small style="color: red">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <a href="{{ url('admin/permisos') }}" class="btn btn-secondary">Volver</a>
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i>
                                        Registrar</button>
                                </div>
                            </div>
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

@stop
