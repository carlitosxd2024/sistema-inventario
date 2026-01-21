<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compania extends Model
{
    use HasFactory;

    protected $table = 'companias';

    protected $fillable = [
        'nombre',
        'ruc',
        'direccion',
        'correo',
        'logo',
        'estado',
        'auditoria_id'
    ];

    public function auditor()
    {
        return $this->belongsTo(User::class, 'auditoria_id');
    }

    public function solicitudes()
    {
        return $this->hasMany(SolicitudCompra::class, 'compania_id');
    }
}
