<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;
    protected $table = 'items';
    protected $appends = ['stock_general'];

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria_id',
        'modelo',
        'marca_id',
        'serie',
        'descripcion',
        'precio',
        'ruc_proveedor',
        'nombre_proveedor',
        'cantidad',
        'devolucion',
        'autorizaciones',
        'unidad_medida_id',
        'estado',
        'bodegas_id',
        'id_auditoria'
    ];

    // Relación con Unidad de Medida
    public function unidadMedida()
    {
        return $this->belongsTo(Unidad_medida::class, 'unidad_medida_id');
    }

    // Relación con Bodega
    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'bodegas_id');
    }

    // Relación con Categoría
    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    // Relación con Marca
    public function marca()
    {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    // Relación con Solicitud de Autorización
    public function solicitudAutorizacion()
    {
        return $this->hasOne(\App\Models\SolicitudAutorizacion::class);
    }

    // Relación con Usuario de Auditoría
    public function auditoriaUsuario()
    {
        return $this->belongsTo(User::class, 'id_auditoria');
    }

    public function getStockGeneralAttribute()
    {
        // Suma el campo 'stock' de la relación inventarios
        return $this->inventarios()->sum('stock') ?? 0;
    }

    // Relación con inventarios
    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'item_id');
    }

    public function detallesSolicitud()
    {
        return $this->hasMany(SolicitudCompraDetalle::class, 'item_id');
    }

    public function detallesSolicitudItem()
    {
        return $this->hasMany(SolicitudSuministroDetalle::class, 'item_id');
    }

    public function historialCompras()
    {
        return $this->hasMany(CompraCotizacion::class, 'item_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}