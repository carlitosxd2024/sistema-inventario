<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'departamentos_id');
    }

    public function solicitudesTemporales()
    {
        return $this->hasMany(SolicitudTemporal::class);
    }

    public function SolicitudAutorizacion()
    {
        return $this->belongsTo(SolicitudAutorizacion::class);
    }

    public function solicitudesCompras()
    {
        return $this->hasMany(SolicitudCompra::class);
    }

    public function solicitudesItems()
    {
        return $this->hasMany(SolicitudSuministro::class);
    }
    public function companias()
    {
        return $this->hasMany(Compania::class, 'auditoria_id');
    }
}
