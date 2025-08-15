<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\Codigoqr;
use App\Models\Asistencia;
use App\Models\User;
use Carbon\Carbon;

class AsistenciaController extends Controller
{
    /**
     * Procesar QR escaneado - Punto de entrada principal
     * Ruta: /login-qr/{token}
     */
    public function procesarQr($token)
    {
        Log::info('🔍 Iniciando procesamiento de QR', ['token' => $token]);

        try {
            // ✅ PASO 1: Verificar que el usuario esté autenticado
            if (!Auth::check()) {
            Log::warning('❌ Usuario no autenticado intentando acceder al QR');

            // ✅ GUARDAR TOKEN PARA PROCESAR DESPUÉS DEL LOGIN
            session(['qr_token_pendiente' => $token]);
            Log::info('💾 Token QR guardado en session para procesar después del login', ['token' => $token]);

            return redirect('/auth/google')
                ->with('info', 'Debes iniciar sesión para registrar tu asistencia');
            }

            $user = Auth::user();
            Log::info('✅ Usuario autenticado', [
                'user_id' => $user->id,
                'user_tipo' => $user->tipo,
                'user_email' => $user->email
            ]);

            // ✅ PASO 2: Verificar que el usuario pueda registrar asistencia
            if (!in_array($user->tipo, [1, 2])) {
                Log::warning('❌ Usuario no autorizado para registrar asistencia', [
                    'user_tipo' => $user->tipo
                ]);
                return redirect()->route('dashboard')
                    ->with('error', 'No tienes permisos para registrar asistencia');
            }

            // ✅ PASO 3: Buscar y validar el QR
            $codigoQr = Codigoqr::where('token', $token)
                ->where('activo', true)
                ->first();

            if (!$codigoQr) {
                Log::error('❌ QR no encontrado o inactivo', ['token' => $token]);
                return redirect()->route('dashboard')
                    ->with('error', 'Código QR no válido o inactivo');
            }

            // ✅ PASO 4: Verificar que el QR no haya expirado
            if (!$this->qrEstaVigente($codigoQr)) {
                Log::error('❌ QR expirado', [
                    'token' => $token,
                    'expira_at' => $codigoQr->expira_at,
                    'now' => Carbon::now()
                ]);
                return redirect()->route('dashboard')
                    ->with('error', 'El código QR ha expirado');
            }

            // ✅ PASO 5: Validar reglas de doble marcado
            $validacionMarcado = $this->validarDoubleMarcado($user, $codigoQr);
            if (!$validacionMarcado['valido']) {
                Log::warning('❌ Violación de regla de doble marcado', [
                    'user_id' => $user->id,
                    'qr_id' => $codigoQr->id,
                    'tipo_qr' => $codigoQr->tipo_qr,
                    'razon' => $validacionMarcado['mensaje']
                ]);
                return redirect()->route('dashboard')
                    ->with('error', $validacionMarcado['mensaje']);
            }

            // ✅ PASO 6: Registrar la asistencia
            $asistencia = $this->registrarAsistencia($user, $codigoQr);

            Log::info('✅ Asistencia registrada exitosamente', [
                'asistencia_id' => $asistencia->id,
                'user_id' => $user->id,
                'qr_id' => $codigoQr->id,
                'tipo_marcado' => $asistencia->tipo_marcado,
                'timestamp' => $asistencia->marcado
            ]);

            // ✅ PASO 7: Redireccionar con mensaje de éxito
            $tipoTexto = $codigoQr->tipo_qr == 1 ? 'ENTRADA' : 'SALIDA';
            return redirect()->route('dashboard')
                ->with('success', "¡{$tipoTexto} registrada exitosamente! Hora: " . $asistencia->marcado->format('H:i:s'));

        } catch (\Exception $e) {
            Log::error('❌ Error inesperado procesando QR', [
                'token' => $token,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('dashboard')
                ->with('error', 'Error interno del sistema. Intenta nuevamente.');
        }
    }



    /**
     * Verificar si el QR está vigente (no expirado)
     */
    private function qrEstaVigente(CodigoQr $codigoQr): bool
    {
        return $codigoQr->expira_at > Carbon::now();
    }

    /**
     * Validar reglas de doble marcado
     * Reglas:
     * - No puede registrar 2 ENTRADAS con el mismo QR
     * - No puede registrar 2 SALIDAS con el mismo QR
     * - SÍ puede registrar 1 entrada + 1 salida (con QRs diferentes)
     */
    private function validarDoubleMarcado(User $user, CodigoQr $codigoQr): array
    {
        Log::info('🔍 Validando reglas de doble marcado', [
            'user_id' => $user->id,
            'qr_id' => $codigoQr->id,
            'tipo_qr' => $codigoQr->tipo_qr
        ]);

        // Buscar si ya existe un registro de este usuario con este QR específico
        $asistenciaExistente = Asistencia::where('id_user', $user->id)
            ->where('id_codigoqr', $codigoQr->id)
            ->where('tipo_marcado', $codigoQr->tipo_qr)
            ->where('estado', 1) // Solo asistencias válidas
            ->first();

        if ($asistenciaExistente) {
            $tipoTexto = $codigoQr->tipo_qr == 1 ? 'ENTRADA' : 'SALIDA';

            Log::warning('❌ Doble marcado detectado', [
                'asistencia_existente_id' => $asistenciaExistente->id,
                'timestamp_anterior' => $asistenciaExistente->marcado
            ]);

            return [
                'valido' => false,
                'mensaje' => "Ya tienes una {$tipoTexto} registrada con este código QR (registrada el " .
                           $asistenciaExistente->marcado->format('d/m/Y H:i:s') . ")"
            ];
        }

        Log::info('✅ Validación de doble marcado pasada');

        return [
            'valido' => true,
            'mensaje' => 'Puede registrar asistencia'
        ];
    }

    /**
     * Registrar la asistencia en la base de datos
     */
    private function registrarAsistencia(User $user, CodigoQr $codigoQr): Asistencia
    {
        Log::info('💾 Registrando asistencia en base de datos');

        $asistencia = Asistencia::create([
            'id_user' => $user->id,
            'id_codigoqr' => $codigoQr->id,
            'marcado' => Carbon::now(),
            'tipo_marcado' => $codigoQr->tipo_qr, // Heredar el tipo del QR
            'estado' => 1 // Válido por defecto
        ]);

        Log::info('✅ Asistencia creada', [
            'id' => $asistencia->id,
            'marcado' => $asistencia->marcado,
            'tipo_marcado' => $asistencia->tipo_marcado
        ]);

        return $asistencia;
    }

    /**
     * Método para registrar asistencia directamente (API si es necesario)
     */
    public function registrar(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string'
        ]);

        return $this->procesarQr($validated['token']);
    }


}
