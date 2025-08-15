<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    protected $table = 'users';

    protected $fillable = [
        'name',
        'apellido_paterno',
        'apellido_materno',
        'email',
        'avatar', //FOTO EXTRAIDA DE GOOGLE
        'google_id',// Para almacenar el ID de Google
        'tipo',
        'activo',//boleas(true=activo y False=inactivo)
    ];

    public function estudiante()
        {
            return $this->hasOne(Estudiante::class, 'id_user');
        }

    public function esEstudiante()
        {
            return $this->tipo === 1;
        }

    public function externo()
    {
        return $this->hasOne(Externo::class, 'id_user');
    }

    public function esExterno()
    {
        return $this->tipo === 2;
    }

    public function encargado()
    {
        return $this->hasOne(Encargado::class, 'id_user');
    }

    public function esEncargado()
    {
        return $this->tipo === 3;
    }

    public function getTipoTextoAttribute()
    {
        return match($this->tipo) {
            1 => 'Estudiante',
            2 => 'Externo',
            3 => 'Encargado',
            default => 'No definido'
        };
    }

    public function puedeGenerarQr()
    {
        return $this->tipo === 3;
    }

    public function puedeMarcarAsistencia()
    {
        return in_array($this->tipo, [1, 2]); // Estudiantes y externos
    }


}
