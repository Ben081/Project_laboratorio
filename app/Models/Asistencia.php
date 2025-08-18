<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class Asistencia extends Model
{
    use HasFactory;

    /**
     * Nombre de la tabla en la base de datos
     */
    protected $table = 'asistencias';

    /**
     * Campos que pueden ser asignados masivamente
     */
    protected $fillable = [
        'id_user',
        'id_codigoqr',
        'marcado',
        'tipo_marcado',
        'estado'
    ];

    /**
     * Campos que deben ser tratados como fechas
     */
    protected $dates = [
        'marcado',
        'created_at',
        'updated_at'
    ];

    /**
     * Casting de atributos a tipos específicos
     */
    protected $casts = [
        'marcado' => 'datetime',
        'tipo_marcado' => 'integer',
        'estado' => 'integer',
        'id_user' => 'integer',
        'id_codigoqr' => 'integer'
    ];

    // ==================== RELACIONES ====================

    /**
     * Relación con el modelo User
     * Una asistencia pertenece a un usuario
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Relación con el modelo CodigoQr
     * Una asistencia pertenece a un código QR
     */
    public function codigoqr(): BelongsTo
    {
        return $this->belongsTo(CodigoQr::class, 'id_codigoqr');
    }

    // ==================== SCOPES ====================

    /**
     * Scope para obtener solo asistencias válidas
     */
    public function scopeValidas($query)
    {
        return $query->where('estado', 1);
    }

    /**
     * Scope para obtener asistencias inválidas
     */
    public function scopeInvalidas($query)
    {
        return $query->where('estado', 2);
    }

    /**
     * Scope para obtener asistencias de entrada
     */
    public function scopeEntradas($query)
    {
        return $query->where('tipo_marcado', 1);
    }

    /**
     * Scope para obtener asistencias de salida
     */
    public function scopeSalidas($query)
    {
        return $query->where('tipo_marcado', 2);
    }

    /**
     * Scope para obtener asistencias de un usuario específico
     */
    public function scopeDelUsuario($query, $userId)
    {
        return $query->where('id_user', $userId);
    }

    /**
     * Scope para obtener asistencias de una fecha específica
     */
    public function scopeDelDia($query, $fecha = null)
    {
        $fecha = $fecha ?? Carbon::today();
        return $query->whereDate('marcado', $fecha);
    }

    /**
     * Scope para obtener asistencias del mes actual
     */
    public function scopeDelMesActual($query)
    {
        return $query->whereMonth('marcado', Carbon::now()->month)
                    ->whereYear('marcado', Carbon::now()->year);
    }

    /**
     * Scope para obtener asistencias de un QR específico
     */
    public function scopeDelQr($query, $qrId)
    {
        return $query->where('id_codigoqr', $qrId);
    }

    // ==================== ACCESSORS (GETTERS) ====================

    /**
     * Obtener el texto del tipo de marcado
     */
    public function getTipoMarcadoTextoAttribute(): string
    {
        return $this->tipo_marcado == 1 ? 'Entrada' : 'Salida';
    }

    /**
     * Obtener el texto del estado
     */
    public function getEstadoTextoAttribute(): string
    {
        return $this->estado == 1 ? 'Válido' : 'Inválido';
    }

    /**
     * Obtener la fecha y hora formateada
     */
    public function getMarcadoFormateadoAttribute(): string
    {
        return $this->marcado->format('d/m/Y H:i:s');
    }

    /**
     * Obtener solo la fecha
     */
    public function getFechaAttribute(): string
    {
        return $this->marcado->format('d/m/Y');
    }

    /**
     * Obtener solo la hora
     */
    public function getHoraAttribute(): string
    {
        return $this->marcado->format('H:i:s');
    }

    /**
     * Obtener el nombre completo del usuario
     */
    public function getNombreUsuarioAttribute(): string
    {
        return $this->user ?
            trim($this->user->name . ' ' . $this->user->apellido_paterno . ' ' . $this->user->apellido_materno) :
            'Usuario no encontrado';
    }

    // ==================== MÉTODOS DE UTILIDAD ====================

    /**
     * Verificar si la asistencia es válida
     */
    public function esValida(): bool
    {
        return $this->estado == 1;
    }

    /**
     * Verificar si la asistencia es inválida
     */
    public function esInvalida(): bool
    {
        return $this->estado == 2;
    }

    /**
     * Verificar si es una entrada
     */
    public function esEntrada(): bool
    {
        return $this->tipo_marcado == 1;
    }

    /**
     * Verificar si es una salida
     */
    public function esSalida(): bool
    {
        return $this->tipo_marcado == 2;
    }

    /**
     * Marcar como inválida
     */
    public function marcarComoInvalida(): bool
    {
        return $this->update(['estado' => 2]);
    }

    /**
     * Marcar como válida
     */
    public function marcarComoValida(): bool
    {
        return $this->update(['estado' => 1]);
    }

    /**
     * Obtener el tiempo transcurrido desde el marcado
     */
    public function tiempoTranscurrido(): string
    {
        return $this->marcado->diffForHumans();
    }

    // ==================== MÉTODOS ESTÁTICOS ====================

    /**
     * Verificar si un usuario ya tiene una asistencia registrada con un QR específico
     */
    public static function usuarioTieneAsistenciaConQr($userId, $qrId, $tipoMarcado): bool
    {
        return self::where('id_user', $userId)
                  ->where('id_codigoqr', $qrId)
                  ->where('tipo_marcado', $tipoMarcado)
                  ->validas()
                  ->exists();
    }


    protected static function boot()
    {
        parent::boot();

        // Evento que se ejecuta al crear una nueva asistencia
        static::created(function ($asistencia) {
            Log::info('✅ Nueva asistencia creada', [
                'id' => $asistencia->id,
                'user_id' => $asistencia->id_user,
                'tipo' => $asistencia->tipo_marcado_texto,
                'fecha' => $asistencia->marcado_formateado
            ]);
        });

        // Evento que se ejecuta al actualizar una asistencia
        static::updated(function ($asistencia) {
            Log::info('🔄 Asistencia actualizada', [
                'id' => $asistencia->id,
                'cambios' => $asistencia->getChanges()
            ]);
        });

        // Evento que se ejecuta al eliminar una asistencia
        static::deleted(function ($asistencia) {
            Log::info('🗑️ Asistencia eliminada', [
                'id' => $asistencia->id,
                'user_id' => $asistencia->id_user
            ]);
        });
    }
}
