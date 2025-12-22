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
        'serie',
        'descripcion',
        'precio',
        'cantidad',
        'devolucion',
        'autorizaciones',
        'unidad_medida_id',
        'estado',
        'bodegas_id',
        'id_auditoria'

    ];
    public function unidad_medida()
    {
        return $this->belongsTo(Unidad_medida::class, 'unidad_medida_id');
    }
    public function bodegas()
    {
        return $this->belongsTo(Bodega::class, 'bodegas_id');
    }
    public function SolicitudAutorizacion()
    {
        return $this->belongsTo(SolicitudAutorizacion::class);
    }
    public function solicitudesCompra()
    {
        return $this->hasMany(SolicitudCompra::class);
    }
}
