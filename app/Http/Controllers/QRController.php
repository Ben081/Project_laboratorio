<?php

namespace App\Http\Controllers;

use App\Models\CodigoQr;
use App\Models\Asistencia;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrController extends Controller
{
    /**
     * Mostrar la página de gestión de QRs (solo para encargados)
     */
    public function index()
    {
        // Verificar que el usuario sea encargado
        if (!Auth::user()->puedeGenerarQr()) {
            Log::warning('🚫 Usuario no autorizado intentó acceder a QRs: ' . Auth::id());
            return redirect()->route('dashboard')
                ->withErrors(['error' => 'No tienes permisos para generar códigos QR']);
        }

        Log::info('📋 Cargando gestión de QRs para encargado: ' . Auth::id());

        // Obtener QRs del encargado actual
        $qrsActivos = CodigoQr::porEncargado(Auth::id())
            ->vigentes()
            ->withCount('asistencias')
            ->orderBy('generado_at', 'desc')
            ->get();

        $qrsExpirados = CodigoQr::porEncargado(Auth::id())
            ->expirados()
            ->withCount('asistencias')
            ->orderBy('generado_at', 'desc')
            ->limit(10)
            ->get();

        return Inertia::render('QrManagement', [
            'qrsActivos' => $qrsActivos,
            'qrsExpirados' => $qrsExpirados,
        ]);
    }

    /**
     * Generar un nuevo código QR
     */
    /* public function generar(Request $request)
    {
        try {
            Log::info('🎯 === GENERANDO NUEVO CÓDIGO QR ===');
            Log::info('Encargado ID: ' . Auth::id());
            Log::info('Datos recibidos: ' . json_encode($request->all()));

            // Verificar permisos
            if (!Auth::user()->puedeGenerarQr()) {
                Log::error('🚫 Usuario sin permisos: ' . Auth::id());
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permisos para generar códigos QR'
                ], 403);
            }

            // Validar datos
            $request->validate([
                'tipo_qr' => 'required|integer|in:1,2',
                'duracion_minutos' => 'required|integer|min:1|max:1440', // Máximo 24 horas
            ], [
                'tipo_qr.required' => 'El tipo de QR es obligatorio',
                'tipo_qr.in' => 'El tipo de QR debe ser entrada (1) o salida (2)',
                'duracion_minutos.required' => 'La duración es obligatoria',
                'duracion_minutos.min' => 'La duración mínima es 1 minuto',
                'duracion_minutos.max' => 'La duración máxima es 1440 minutos (24 horas)',
            ]);

            DB::beginTransaction();

            // Crear el código QR
            $codigoQr = CodigoQr::crear(
                Auth::id(),
                $request->tipo_qr,
                $request->duracion_minutos
            );

            Log::info('✅ Código QR creado exitosamente');
            Log::info('📊 Datos del QR:');
            Log::info('   - ID: ' . $codigoQr->id);
            Log::info('   - Token: ' . substr($codigoQr->token, 0, 10) . '...');
            Log::info('   - Tipo: ' . $codigoQr->tipo_texto);
            Log::info('   - Expira: ' . $codigoQr->expira_at);
            Log::info('   - URL: ' . $codigoQr->url_qr);

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Código QR generado exitosamente',
                    'data' => [
                        'id' => $codigoQr->id,

                        'token' => $codigoQr->token,
                        'tipo_texto' => $codigoQr->tipo_texto,
                        'duracion_minutos' => $codigoQr->duracion_minutos,
                        'expira_at' => $codigoQr->expira_at->format('d/m/Y H:i:s'),
                        'tiempo_restante' => $codigoQr->tiempo_restante,
                        'url_qr' => $codigoQr->url_qr,
                        'qr_svg' => $this->generarQrSvg($codigoQr->url_qr),
                    ]
                ]);
            }

            return redirect()->route('qr.index')
                ->with('success', 'Código QR generado exitosamente');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error generando código QR: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al generar el código QR: ' . $e->getMessage()
                ], 500);
            }

            return back()->withErrors(['error' => 'Error al generar el código QR']);
        }
    } */

    /**
     * Generar un nuevo código QR
     */
    public function generar(Request $request)
    {
        try {
            Log::info('🎯 === GENERANDO NUEVO CÓDIGO QR ===');
            Log::info('Encargado ID: ' . Auth::id());
            Log::info('Datos recibidos: ' . json_encode($request->all()));

            // Verificar permisos
            if (!Auth::user()->puedeGenerarQr()) {
                Log::error('🚫 Usuario sin permisos: ' . Auth::id());
                return back()->withErrors(['error' => 'No tienes permisos para generar códigos QR']);
            }

            // Validar datos
            $request->validate([
                'tipo_qr' => 'required|integer|in:1,2',
                'duracion_minutos' => 'required|integer|min:1|max:1440',
            ], [
                'tipo_qr.required' => 'El tipo de QR es obligatorio',
                'tipo_qr.in' => 'El tipo de QR debe ser entrada (1) o salida (2)',
                'duracion_minutos.required' => 'La duración es obligatoria',
                'duracion_minutos.min' => 'La duración mínima es 1 minuto',
                'duracion_minutos.max' => 'La duración máxima es 1440 minutos (24 horas)',
            ]);

            DB::beginTransaction();

            // Crear el código QR
            $codigoQr = CodigoQr::crear(
                Auth::id(),
                $request->tipo_qr,
                $request->duracion_minutos
            );

            Log::info('✅ Código QR creado exitosamente');
            Log::info('📊 Datos del QR:');
            Log::info('   - ID: ' . $codigoQr->id);
            Log::info('   - Token: ' . substr($codigoQr->token, 0, 10) . '...');
            Log::info('   - Tipo: ' . $codigoQr->tipo_texto);
            Log::info('   - URL: ' . $codigoQr->url_qr);

            // Generar el SVG y verificar que sea string
            $qrSvg = $this->generarQrSvg($codigoQr->url_qr);

            Log::info('🔍 QR SVG generado - Tipo: ' . gettype($qrSvg) . ', Preview: ' . substr($qrSvg, 0, 50) . '...');

            DB::commit();

            // Obtener QRs actualizados
            $qrsActivos = CodigoQr::porEncargado(Auth::id())
                ->vigentes()
                ->withCount('asistencias')
                ->orderBy('generado_at', 'desc')
                ->get();

            $qrsExpirados = CodigoQr::porEncargado(Auth::id())
                ->expirados()
                ->withCount('asistencias')
                ->orderBy('generado_at', 'desc')
                ->limit(10)
                ->get();

            // Asegurarse de que todos los datos sean serializables
            $qrGeneradoData = [
                'id' => $codigoQr->id,
                'token' => $codigoQr->token,
                'tipo_texto' => $codigoQr->tipo_texto,
                'duracion_minutos' => $codigoQr->duracion_minutos,
                'expira_at' => $codigoQr->expira_at->format('Y-m-d H:i:s'),
                'tiempo_restante' => $codigoQr->tiempo_restante,
                'url_qr' => $codigoQr->url_qr,
                'qr_svg' => $qrSvg, // Ya es string
            ];

            Log::info('📤 Enviando datos al frontend: ' . json_encode(array_merge($qrGeneradoData, ['qr_svg' => 'SVG_DATA_' . strlen($qrSvg) . '_CHARS'])));

            return Inertia::render('QrManagement', [
                'qrsActivos' => $qrsActivos,
                'qrsExpirados' => $qrsExpirados,
                'qrGenerado' => $qrGeneradoData
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Error generando código QR: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return back()->withErrors(['error' => 'Error al generar el código QR: ' . $e->getMessage()]);
        }
    }

    /**
     * Mostrar un código QR específico con su SVG
     */
    public function mostrar($id)
    {
        try {
            $codigoQr = CodigoQr::porEncargado(Auth::id())->findOrFail($id);

            Log::info('👀 Mostrando QR ID: ' . $id);

            // Generar el SVG y asegurarse de que sea string
            $qrSvg = $this->generarQrSvg($codigoQr->url_qr);

            Log::info('🔍 QR SVG para mostrar - Tipo: ' . gettype($qrSvg) . ', Longitud: ' . strlen($qrSvg));

            $qrData = [
                'id' => $codigoQr->id,
                'token' => $codigoQr->token,
                'tipo_texto' => $codigoQr->tipo_texto,
                'duracion_minutos' => $codigoQr->duracion_minutos,
                'generado_at' => $codigoQr->generado_at->format('d/m/Y H:i:s'),
                'expira_at' => $codigoQr->expira_at->format('d/m/Y H:i:s'),
                'tiempo_restante' => $codigoQr->tiempo_restante,
                'esta_vigente' => $codigoQr->estaVigente(),
                'url_qr' => $codigoQr->url_qr,
                'qr_svg' => $qrSvg, // Ya es string
                'total_asistencias' => $codigoQr->asistencias()->count(),
            ];

            $asistenciasData = $codigoQr->asistencias()
                ->with('usuario:id,name,apellido_paterno,apellido_materno,email')
                ->orderBy('marcado', 'desc')
                ->get()
                ->map(function ($asistencia) {
                    return [
                        'id' => $asistencia->id,
                        'usuario_nombre' => $asistencia->usuario->name . ' ' .
                                         $asistencia->usuario->apellido_paterno,
                        'usuario_email' => $asistencia->usuario->email,
                        'marcado' => $asistencia->fecha_formateada,
                        'tipo_texto' => $asistencia->tipo_texto,
                        'estado_texto' => $asistencia->estado_texto,
                    ];
                });

            return Inertia::render('QrShow', [
                'qr' => $qrData,
                'asistencias' => $asistenciasData
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error mostrando QR: ' . $e->getMessage());
            return redirect()->route('qr.index')
                ->withErrors(['error' => 'No se pudo mostrar el código QR']);
        }
    }

    /**
     * Desactivar un código QR
     */
    public function desactivar($id)
    {
        try {
            $codigoQr = CodigoQr::porEncargado(Auth::id())->findOrFail($id);

            Log::info('🛑 Desactivando QR ID: ' . $id);

            $codigoQr->desactivar();

            Log::info('✅ QR desactivado exitosamente');

            return response()->json([
                'success' => true,
                'message' => 'Código QR desactivado exitosamente'
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error desactivando QR: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al desactivar el código QR'
            ], 500);
        }
    }

    /**
     * Generar el SVG del código QR
     */
    private function generarQrSvg($url)
    {
        try {
            Log::info('🎨 Generando QR SVG para URL: ' . $url);

            $qrSvg = QrCode::size(300)
                ->style('round')
                ->eye('circle')
                ->gradient(0, 0, 255, 0, 128, 0, 'diagonal')
                ->generate($url);

            // Convertir explícitamente a string
            $qrString = (string) $qrSvg;

            Log::info('✅ QR SVG generado - Tipo: ' . gettype($qrString) . ', Longitud: ' . strlen($qrString));

            return $qrString;

        } catch (\Exception $e) {
            Log::error('❌ Error generando QR SVG: ' . $e->getMessage());

            // Fallback a QR simple y también convertir a string
            try {
                $fallbackQr = QrCode::size(300)->generate($url);
                return (string) $fallbackQr;
            } catch (\Exception $fallbackError) {
                Log::error('❌ Error en fallback QR: ' . $fallbackError->getMessage());
                return '<svg width="300" height="300"><text x="150" y="150" text-anchor="middle">Error generando QR</text></svg>';
            }
        }
    }

    /**
     * Obtener estadísticas de QRs (para dashboard)
     */
    public function estadisticas()
    {
        try {
            if (!Auth::user()->puedeGenerarQr()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sin permisos'
                ], 403);
            }

            $estadisticas = [
                'qrs_activos' => CodigoQr::porEncargado(Auth::id())->vigentes()->count(),
                'qrs_expirados' => CodigoQr::porEncargado(Auth::id())->expirados()->count(),
                'total_asistencias_hoy' => Asistencia::whereHas('codigoQr', function($query) {
                    $query->where('id_encargado', Auth::id());
                })->hoy()->count(),
                'total_asistencias' => Asistencia::whereHas('codigoQr', function($query) {
                    $query->where('id_encargado', Auth::id());
                })->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $estadisticas
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error obteniendo estadísticas QR: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas'
            ], 500);
        }
    }
}
