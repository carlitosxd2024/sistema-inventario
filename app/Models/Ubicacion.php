<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ubicacion extends Model
{
    use HasFactory;

    protected $fillable = [
        'bodega_id',
        'nombre_principal',
        'descripcion',
        'tipo',
        'capacidad_maxima',
        'estado',
        'id_auditoria'
    ];

    /**
     * Relación: Una Ubicación pertenece a una Bodega.
     */
    public function bodega()
    {
        return $this->belongsTo(Bodega::class);
    }

    // Una ubicación (percha) tiene muchos detalles de filas
    public function subdivisiones()
    {
        return $this->hasMany(PerchaFila::class, 'ubicacion_id');
    }

    public function inventario()
    {
        return $this->hasMany(Inventario::class, 'ubicaciones_id');
    }
}
