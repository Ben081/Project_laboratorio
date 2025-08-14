<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Estudiante extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_user',
        'codigo',
        'programa_academico',
        'facultad',
        'ciclo'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
