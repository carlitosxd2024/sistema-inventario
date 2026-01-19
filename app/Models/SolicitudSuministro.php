<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudSuministro extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'user_id',
        'responsable_id',
        'fecha_solicitud',
        'descripcion',
        'codigo_operacion',
        'observacion_despacho',
        'estado'
    ];
    protected $casts = [
        'fecha_solicitud' => 'datetime',
    ];
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles()
    {
        return $this->hasMany(SolicitudSuministroDetalle::class, 'solicitud_id');
    }
}
