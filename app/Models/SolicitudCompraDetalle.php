<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudCompraDetalle extends Model
{
    use HasFactory;

    protected $table = 'solicitud_compra_detalles';

    protected $fillable = [
        'solicitud_id',
        'item_id',
        'cantidad',
        'cantidad_comprada',
        'bodega_id'
    ];

    // Relación con la cabecera
    public function solicitud()
    {
        return $this->belongsTo(SolicitudCompra::class, 'solicitud_id');
    }

    // Relación con el producto/item
    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    // ✅ Relación con bodega
    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'bodega_id');
    }
}