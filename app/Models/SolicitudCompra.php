<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudCompra extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo', 
        'user_id', 
        'item_id', 
        'cantidad', 
        'fecha_solicitud',
        'descripcion',
        'estado',
        'estado_impresion',
        'observacion_revision'
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
