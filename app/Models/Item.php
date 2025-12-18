<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;
    protected $table = 'items';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria',
        'modelo',
        'marca',
        'proveedor',
        'descripcion',
        'precio',
        'cantidad',
        'unidad_medida_id',
        'estado'

    ];
    public function unidadMedida()
    {
        return $this->belongsTo(Unidad_medida::class, 'unidad_medida_id');
    }
    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'bodega_id');
    }


}
