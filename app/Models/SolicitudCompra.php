<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudCompra extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'user_id',
        'compania_id',
        'fecha_solicitud',
        'descripcion',
        'estado',
        'estado_impresion',
        'observacion_revision'
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    //Una solicitud tiene muchos detalles
    public function detalles()
    {
        return $this->hasMany(SolicitudCompraDetalle::class, 'solicitud_id');
    }

    public function cotizaciones()
    {
        return $this->hasMany(CompraCotizacion::class, 'solicitud_id');
    }

    public function compania()
    {
        return $this->belongsTo(Compania::class, 'compania_id');
    }
}
