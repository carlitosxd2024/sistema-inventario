<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudSuministroDetalle extends Model
{
    protected $fillable = ['solicitud_id', 'item_id', 'bodega_id', 'cantidad'];

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function solicitud()
    {
        return $this->belongsTo(SolicitudSuministro::class, 'solicitud_id');
    }

    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'bodega_id');
    }
}
