<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    use HasFactory;

    protected $fillable = [
        'bodega_id',
        'item_id',
        'id_auditoria',
        'estado'
    ];

    protected $casts = [
        'estado' => 'boolean',
    ];

    // Relaciones
    public function bodega()
    {
        return $this->belongsTo(Bodega::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function auditor()
    {
        return $this->belongsTo(User::class, 'id_auditoria');
    }
}
