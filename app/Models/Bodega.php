<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bodega extends Model
{
    use HasFactory;

    protected $table = 'bodegas';

    protected $fillable = [
        'nombre',
        'direccion',
        'numero_perchas',
        'numero_zonas',
        'estado',
    ];

    public function ubicaciones()
    {
        return $this->hasMany(Ubicacion::class);
    }
    public function items()
    {
        return $this->hasMany(Item::class, 'bodegas_id');
    }
    public function solicitudesTemporales()
    {
        return $this->hasMany(SolicitudTemporal::class, 'bodega_id');
    }
    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'bodega_id');
    }
    public function detallesSuministros()
    {
        return $this->hasMany(SolicitudSuministroDetalle::class, 'bodega_id');
    }
}
