<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerchaCajon extends Model
{
    use HasFactory;

    protected $table = 'percha_cajons';

    protected $fillable = [
        'percha_fila_id',
        'fila_numero',
        'nombre_cajon',
        'numero_subdivisiones',
        'nombres_subdivisiones',
        'estado',
        'id_auditoria'
    ];

    //Convierte el JSON de la base de datos en un Array de PHP automáticamente
    protected $casts = [
        'nombres_subdivisiones' => 'array',
    ];

    // Pertenece a una sub-ubicación
    public function subUbicacion()
    {
        return $this->belongsTo(PerchaFila::class, 'percha_fila_id');
    }

    // Relación con el usuario que lo creó (Auditoría)
    public function auditor()
    {
        return $this->belongsTo(User::class, 'id_auditoria');
    }
    public function inventario()
    {
        return $this->hasMany(Inventario::class, 'cajon_id');
    }

}
