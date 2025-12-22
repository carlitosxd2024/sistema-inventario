<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudAutorizacion extends Model
{
    protected $table = 'solicitudes_autorizacion';

    const ESTADO_PENDIENTE = 'PENDIENTE';
    const ESTADO_APROBADO = 'APROBADO';
    const ESTADO_RECHAZADO = 'RECHAZADO';

    protected $fillable = [
        'item_id',
        'user_id',
        'observacion',
        'estado',
        'aprobado_por',
        'fecha_aprobacion'
    ];

    protected $casts = [
        'fecha_aprobacion' => 'datetime'
    ];

    protected $attributes = [
        'estado' => self::ESTADO_PENDIENTE
    ];

    // Relaciones
    public function item()
    {
        return $this->belongsTo(\App\Models\Item::class);
    }

    public function usuario()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function aprobador()
    {
        return $this->belongsTo(\App\Models\User::class, 'aprobado_por');
    }

    // Scopes útiles
    public function scopePendientes($query)
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    public function scopeAprobadas($query)
    {
        return $query->where('estado', self::ESTADO_APROBADO);
    }
}