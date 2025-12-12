@extends('adminlte::page')

@section('content_header')
    <h1><b>Asignar permisos al rol: {{ $rol->name }} </b></h1>
    <hr>
@stop

@section('content')
    <div class="row">
        <div class="col-md-8">
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">Permisos registrados</h3>
                </div>
                <div class="card-body">
                    <form action="{{ url('/admin/roles/asignar', $rol->id) }}" method="post">
                        @csrf
                        @method('PUT')
                            <div class="col-md-4">
                                @foreach ($permisos as $permiso)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permisos[]"
                                            value="{{ $permiso->id }}"
                                            {{ $rol->hasPermissionTo($permiso->name) ? 'checked' : '' }}>
                                        <label for="" class="form-check-label">{{ $permiso->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        <hr>
                        <a href="{{ url('admin/roles') }}" class="btn btn-secondary">Volver</a>
                        <button type="submit" class="btn btn-primary">Guardar</button>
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
