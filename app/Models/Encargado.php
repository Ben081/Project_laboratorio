<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Encargado extends Model
{
    use HasFactory;

    protected $table = 'encargados';

    protected $fillable = [
        'id_user',
        'area',
        'cargo'
    ];


    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }


    public function datosCompletos()
    {
        return !is_null($this->area) && !is_null($this->cargo);
    }

    /**
     * Scope para encargados con datos completos
     */
    public function scopeConDatosCompletos($query)
    {
        return $query->whereNotNull('area')->whereNotNull('cargo');
    }

    /**
     * Scope para encargados con datos incompletos
     */
    public function scopeConDatosIncompletos($query)
    {
        return $query->where(function($query) {
            $query->whereNull('area')->orWhereNull('cargo');
        });
    }

    public function tieneDataCompleta()
    {
        return $this->datosCompletos();
    }
}
