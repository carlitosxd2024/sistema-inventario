<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerchaFila extends Model
{
    use HasFactory;

    protected $fillable = [
        'ubicacion_id',
        'nombre',
        'descripcion',
        'fila_inicio',
        'fila_fin',
        'estado',
        'id_auditoria'
    ];

    // Relación con la Ubicación Padre (Percha)
    public function percha()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    // Una sub-ubicación puede tener muchos cajones en sus filas
    public function cajones()
    {
        return $this->hasMany(PerchaCajon::class, 'percha_fila_id');
    }
    public function inventario()
    {
        return $this->hasMany(Inventario::class, 'fila_id');
    }
}
