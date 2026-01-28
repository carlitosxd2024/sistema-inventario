<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    use HasFactory;

    protected $fillable = [
        'ruc',
        'nombre',
        'email',
        'telefono',
        'direccion',
        'estado'
    ];

    public function cotizaciones()
    {
        return $this->hasMany(CompraCotizacion::class, 'proveedor_id');
    }

    public function items()
    {
        return $this->hasMany(Item::class, 'proveedor_id');
    }
}
