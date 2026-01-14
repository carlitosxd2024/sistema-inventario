<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReporteMovimientoItem extends Model
{
    use HasFactory;

    protected $table = 'reporte_movimientos_items';

    protected $fillable = [
        'item_id',
        'tipo_movimiento',
        'documento_referencia',
        'bodega_origen_id',
        'bodega_destino_id',
        'cantidad',
        'stock_anterior',
        'stock_nuevo',
        'user_id',
        'observaciones',
        'fecha_movimiento'
    ];

    protected $casts = [
        'fecha_movimiento' => 'datetime',
        'cantidad' => 'decimal:2',
        'stock_anterior' => 'decimal:2',
        'stock_nuevo' => 'decimal:2'
    ];

    // Relaciones
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function bodegaOrigen()
    {
        return $this->belongsTo(Bodega::class, 'bodega_origen_id');
    }

    public function bodegaDestino()
    {
        return $this->belongsTo(Bodega::class, 'bodega_destino_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Scopes
    public function scopePorItem($query, $itemId)
    {
        return $query->where('item_id', $itemId);
    }

    public function scopePorTipoMovimiento($query, $tipo)
    {
        return $query->where('tipo_movimiento', $tipo);
    }

    public function scopeEntreFechas($query, $desde, $hasta)
    {
        return $query->whereBetween('fecha_movimiento', [$desde, $hasta]);
    }

    public function scopePorBodega($query, $bodegaId)
    {
        return $query->where(function ($q) use ($bodegaId) {
            $q->where('bodega_origen_id', $bodegaId)
                ->orWhere('bodega_destino_id', $bodegaId);
        });
    }
}