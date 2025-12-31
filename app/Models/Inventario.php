<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    use HasFactory;

    protected $fillable = [
        'bodega_id',
        'item_id',
        'ubicacion_id',
        'subdivision_percha_id',
        'fila_id',
        'cajon_id',
        'subdivision',
        'stock',
        'id_auditoria',
        'estado'
    ];

    protected $casts = [
        'estado' => 'boolean',
    ];

    // Relaciones
    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'bodega_id');
    }

    public function auditor()
    {
        return $this->belongsTo(User::class, 'id_auditoria');
    }

    public function ubicacion()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function cajon()
    {
        return $this->belongsTo(PerchaCajon::class, 'cajon_id');
    }
    public function fila()
    {
        return $this->belongsTo(PerchaFila::class, 'fila_id');
    }

    public function getStockBadgeClassAttribute()
    {
        if ($this->stock <= 0) {
            return 'badge-danger';
        }

        if ($this->stock <= 10) {
            return 'badge-warning';
        }

        return 'badge-success';
    }
    public function subdivisionPercha()
    {
        return $this->belongsTo(PerchaFila::class, 'subdivision_percha_id');
    }

}

