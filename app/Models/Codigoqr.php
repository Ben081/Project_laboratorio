<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CodigoQr extends Model
{
    use HasFactory;

    protected $table = 'codigoqrs';

    protected $fillable = [
        'id_encargado',
        'token',
        'generado_at',
        'expira_at',
        'duracion_minutos',
        'activo',
        'tipo_qr',
        'qr_svg',
    ];

    protected $casts = [
        'generado_at' => 'datetime',
        'expira_at' => 'datetime',
        'activo' => 'boolean',
    ];

    /**
     * Relación con el encargado (usuario)
     */
    public function encargado()
    {
        return $this->belongsTo(User::class, 'id_encargado');
    }

    /**
     * Relación con las asistencias registradas con este QR
     */
    public function asistencias()
    {
        return $this->hasMany(Asistencia::class, 'id_codigoqr');
    }

    /**
     * Generar un token único para el QR
     */
    public static function generarToken()
    {
        do {
            $token = Str::random(32) . time(); // 32 caracteres + timestamp
            $token = hash('sha256', $token); // Hash SHA-256
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /**
     * Crear un nuevo código QR
     */
    public static function crear($idEncargado, $tipoQr, $duracionMinutos = 60)
    {
        $ahora = now();

        return self::create([
            'id_encargado' => $idEncargado,
            'token' => self::generarToken(),
            'generado_at' => $ahora,
            'expira_at' => $ahora->copy()->addMinutes($duracionMinutos),
            'duracion_minutos' => $duracionMinutos,
            'tipo_qr' => $tipoQr,
            'activo' => true,
        ]);
    }

    /**
     * Verificar si el QR está vigente
     */
    public function estaVigente()
    {
        return $this->activo &&
               $this->expira_at > now() &&
               $this->generado_at <= now();
    }

    /**
     * Verificar si el QR ha expirado
     */
    public function haExpirado()
    {
        return !$this->estaVigente();
    }

    /**
     * Desactivar el QR
     */
    public function desactivar()
    {
        $this->update(['activo' => false]);
    }

    public function getTipoTextoAttribute()
    {
        return $this->tipo_qr === 1 ? 'Entrada' : 'Salida';
    }


    public function getTiempoRestanteAttribute()
    {
        if ($this->haExpirado()) {
            return 0;
        }

        return now()->diffInMinutes($this->expira_at);
    }

    public function getUrlQrAttribute()
    {
        return url("/qr/{$this->token}");
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeVigentes($query)
    {
        return $query->where('activo', true)
                    ->where('expira_at', '>', now())
                    ->where('generado_at', '<=', now());
    }

    public function scopeExpirados($query)
    {
        return $query->where(function($query) {
            $query->where('activo', false)
                  ->orWhere('expira_at', '<=', now());
        });
    }

    public function scopePorTipo($query, $tipo)
    {
        return $query->where('tipo_qr', $tipo);
    }

    public function scopePorEncargado($query, $idEncargado)
    {
        return $query->where('id_encargado', $idEncargado);
    }
}
