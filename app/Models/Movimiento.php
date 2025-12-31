<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Movimiento extends Model
{
    use HasFactory;

    protected $fillable = [
        'inventario_id',
        'item_id',
        'usuario_id',
        'bodega_origen_id',
        'ubicacion_origen_id',
        'subdivision_percha_origen_id',
        'fila_origen_id',
        'cajon_origen_id',
        'subdivision_origen',
        'bodega_destino_id',
        'ubicacion_destino_id',
        'subdivision_percha_destino_id',
        'fila_destino_id',
        'cajon_destino_id',
        'subdivision_destino',
        'cantidad',
        'observaciones',
        'tipo_movimiento',
    ];

    // Relaciones
    public function inventario()
    {
        return $this->belongsTo(Inventario::class, 'inventario_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // Origen
    public function bodegaOrigen()
    {
        return $this->belongsTo(Bodega::class, 'bodega_origen_id');
    }

    public function ubicacionOrigen()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_origen_id');
    }

    public function subdivisionPerchaOrigen()
    {
        return $this->belongsTo(PerchaFila::class, 'subdivision_percha_origen_id');
    }

    public function cajonOrigen()
    {
        return $this->belongsTo(PerchaCajon::class, 'cajon_origen_id');
    }

    // Destino
    public function bodegaDestino()
    {
        return $this->belongsTo(Bodega::class, 'bodega_destino_id');
    }

    public function ubicacionDestino()
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_destino_id');
    }

    public function subdivisionPerchaDestino()
    {
        return $this->belongsTo(PerchaFila::class, 'subdivision_percha_destino_id');
    }

    public function cajonDestino()
    {
        return $this->belongsTo(PerchaCajon::class, 'cajon_destino_id');
    }

    /**
     * Obtener la ubicación origen formateada
     */
    public function getUbicacionOrigenFormateadaAttribute()
    {
        $partes = [];

        if ($this->bodegaOrigen) {
            $partes[] = $this->bodegaOrigen->nombre;
        }

        if ($this->ubicacionOrigen) {
            $partes[] = $this->ubicacionOrigen->tipo . '-' . $this->ubicacionOrigen->nombre_principal;
        }

        if ($this->subdivisionPerchaOrigen) {
            $partes[] = 'Sub-Percha: ' . $this->subdivisionPerchaOrigen->nombre;
        }

        if ($this->fila_origen_id) {
            $partes[] = 'Fila: ' . $this->fila_origen_id;
        }

        if ($this->cajonOrigen) {
            $partes[] = 'Cajón: ' . $this->cajonOrigen->nombre_cajon;
        }

        if ($this->subdivision_origen) {
            $partes[] = 'Subdivisión: ' . $this->subdivision_origen;
        }

        return implode(' > ', $partes) ?: 'Sin ubicación';
    }

    /**
     * Obtener la ubicación destino formateada
     */
    public function getUbicacionDestinoFormateadaAttribute()
    {
        $partes = [];

        if ($this->bodegaDestino) {
            $partes[] = $this->bodegaDestino->nombre;
        }

        if ($this->ubicacionDestino) {
            $partes[] = $this->ubicacionDestino->tipo . '-' . $this->ubicacionDestino->nombre_principal;
        }

        if ($this->subdivisionPerchaDestino) {
            $partes[] = 'Sub-Percha: ' . $this->subdivisionPerchaDestino->nombre;
        }

        if ($this->fila_destino_id) {
            $partes[] = 'Fila: ' . $this->fila_destino_id;
        }

        if ($this->cajonDestino) {
            $partes[] = 'Cajón: ' . $this->cajonDestino->nombre_cajon;
        }

        if ($this->subdivision_destino) {
            $partes[] = 'Subdivisión: ' . $this->subdivision_destino;
        }

        return implode(' > ', $partes) ?: 'Sin ubicación';
    }
}