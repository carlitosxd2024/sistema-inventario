<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SolicitudTemporal extends Model
{
    use HasFactory;

    protected $table = 'solicitud_temporals';

    protected $fillable = [
        'codigo',
        'user_id',
        'bodega_id',
        'fecha_inicio',
        'fecha_fin',
        'descripcion',
        'estado',
        'id_auditoria'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bodega()
    {
        return $this->belongsTo(Bodega::class, 'bodega_id');
    }
}
