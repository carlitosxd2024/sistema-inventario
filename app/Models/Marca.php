<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Marca extends Model
{
    use HasFactory;

    protected $table = 'marcas';

    protected $fillable = [
        'nombre',
        'estado',
        'id_auditoria'
    ];

    // Relación con Items
    public function items()
    {
        return $this->hasMany(Item::class, 'marca_id');
    }

    // Relación con Usuario de Auditoría
    public function auditoriaUsuario()
    {
        return $this->belongsTo(User::class, 'id_auditoria');
    }
}