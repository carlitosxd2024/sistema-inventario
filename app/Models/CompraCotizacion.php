<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompraCotizacion extends Model
{
    use HasFactory;

    protected $table = 'compra_cotizaciones';

    protected $fillable = [
        'solicitud_id',
        'item_id',
        'proveedor_id',
        'cantidad_comprada',
        'precio_unitario',
        'valor_total',
        'auditoria_id'
    ];

    public function solicitud()
    {
        return $this->belongsTo(SolicitudCompra::class, 'solicitud_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function auditor()
    {
        return $this->belongsTo(User::class, 'auditoria_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
