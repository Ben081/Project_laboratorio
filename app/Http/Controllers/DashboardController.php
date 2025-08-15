<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Codigoqr;
use App\Models\Asistencia;
use Carbon\Carbon;

use SimpleSoftwareIO\QrCode\Facades\QrCode;
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        Log::info('🔍 Dashboard cargado');
        Log::info('🔍 Session mostrar_modal_externo: ' . (session('mostrar_modal_externo') ? 'TRUE' : 'FALSE'));
        Log::info('🔍 Session mostrar_modal_encargado: ' . (session('mostrar_modal_encargado') ? 'TRUE' : 'FALSE'));

        // Obtener el usuario autenticado
        $user = auth()->user();
        Log::info('🔍 Usuario tipo: ' . ($user->tipo ?? 'No definido'));


        // Datos base que siempre se necesitan
        $data = [
            'user' => $user,
            'mostrarModalExterno' => session('mostrar_modal_externo', false),
            'mostrarModalEncargado' => session('mostrar_modal_encargado', false),
            'estadisticas' => $this->getEstadisticasGenerales($user),
        ];

        // Cargar datos específicos según el tipo de usuario y sección solicitada
        $seccion = $request->get('seccion', 'dashboard');
        Log::info("🔍 Sección solicitada: {$seccion}");

        switch ($seccion) {
            case 'usuarios':
                if ($user->tipo === 0 || $user->tipo === 3) { // Admin o encargado
                    $data['usuarios'] = $this->getUsuarios();
                    Log::info('📊 Datos de usuarios cargados');
                }
                break;

            case 'qr-management':
                if ($user->tipo === 3) { // Solo encargados
                    $data['datosQr'] = $this->getDatosQr($user);
                    Log::info('📊 Datos de QR cargados');
                }
                break;

            case 'mis-asistencias':
                if (in_array($user->tipo, [1, 2])) { // Estudiantes y externos
                    $data['datosAsistencias'] = $this->getDatosAsistencias($user, $request);
                    Log::info('📊 Datos de asistencias cargadas');
                }
                break;
                /* case 'mis-asistencias':
                if (in_array($user->tipo, [1, 2])) { // Estudiantes y externos
                    $datosAsistencias = $this->getDatosAsistencias($user, $request);
                    $data['asistencias'] = $datosAsistencias['asistencias'];     // ← Componente espera 'asistencias'
                    $data['estadisticas'] = $datosAsistencias['estadisticas'];   // ← Componente espera 'estadisticas'
                    $data['pagination'] = $datosAsistencias['pagination'];       // ← Componente espera 'pagination'
                    Log::info('📊 Datos de asistencias cargadas');
                }
                break; */
        }

        // Si hay datos específicos en la URL, los incluimos (para casos como ver QR específico)
        if ($request->has('qr_data')) {
            $data['qrSeleccionado'] = $request->get('qr_data');
            Log::info('📊 Datos específicos de QR incluidos');
        }

        Log::info('👤 Pasando usuario al frontend:', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'tipo' => $user->tipo
        ]);

        return Inertia::render('Dashboard', $data);
    }

    // Método para usuarios (admin y encargados)
    public function usuarios()
    {
        $user = auth()->user();

        if (!in_array($user->tipo, [0, 3])) { // Admin o encargado
            return redirect()->route('dashboard')->with('error', 'No tienes permisos para acceder a esta sección');
        }

        return $this->index(request()->merge(['seccion' => 'usuarios']));
    }

    // Método para gestión de QR (solo encargados)
    public function qrManagement()
    {
        $user = auth()->user();

        if ($user->tipo !== 3) {
            return redirect()->route('dashboard')->with('error', 'No tienes permisos para acceder a esta sección');
        }

        return $this->index(request()->merge(['seccion' => 'qr-management']));
    }

    // Método para mis asistencias (estudiantes y externos)
    public function misAsistencias(Request $request)
    {
        $user = auth()->user();

        if (!in_array($user->tipo, [1, 2])) {
            return redirect()->route('dashboard')->with('error', 'No tienes permisos para acceder a esta sección');
        }

        return $this->index($request->merge(['seccion' => 'mis-asistencias']));
    }

    // Método para mostrar QR específico
    /* public function mostrarQr($id)
    {
        $user = auth()->user();

        if ($user->tipo !== 3) {
            return redirect()->route('dashboard')->with('error', 'No tienes permisos para ver este QR');
        }

        $qr = CodigoQr::with(['asistencias.user'])
            ->where('id', $id)
            ->where('id_encargado', $user->id)
            ->first();

        if (!$qr) {
            return redirect()->route('dashboard.qr-management')->with('error', 'QR no encontrado');
        }

        $qrData = [
            'qr' => [
                'id' => $qr->id,
                'tipo_qr' => $qr->tipo_qr,
                'tipo_texto' => $qr->tipo_qr == 1 ? 'Entrada' : 'Salida',
                'qr_svg' => $qr->qr_svg,
                'duracion_minutos' => $qr->duracion_minutos,
                'generado_at' => $qr->created_at,
                'expira_at' => $qr->expira_at,
                'activo' => $qr->activo,
                'asistencias_count' => $qr->asistencias->count(),
            ],
            'asistencias' => $qr->asistencias->map(function ($asistencia) {
                return [
                    'id' => $asistencia->id,
                    'user_id' => $asistencia->user_id,
                    'user_name' => $asistencia->user->name,
                    'user_email' => $asistencia->user->email,
                    'tipo_usuario' => $asistencia->user->tipo,
                    'tipo_usuario_texto' => $this->getTipoUsuarioTexto($asistencia->user->tipo),
                    'timestamp' => $asistencia->created_at,
                    'timestamp_formatted' => $asistencia->created_at->format('d/m/Y H:i:s'),
                ];
            })->toArray()
        ];

        return response()->json($qrData);
    } */
   public function mostrarQr($id)
    {
        $user = auth()->user();

        if ($user->tipo !== 3) {
            return response()->json(['error' => 'No tienes permisos para ver este QR'], 403);
        }

        $qr = CodigoQr::with(['asistencias.user'])
            ->where('id', $id)
            ->where('id_encargado', $user->id)
            ->first();

        if (!$qr) {
            return response()->json(['error' => 'QR no encontrado'], 404);
        }

        // ✅ GENERAR QR SVG SI NO EXISTE O ESTÁ VACÍO
        $qrSvg = $qr->qr_svg;
        if (empty($qrSvg)) {
            Log::info('🎨 Generando QR SVG porque está vacío para QR ID: ' . $id);
            $qrSvg = $this->generarQrSvg($qr->url_qr);

            // Guardar el SVG generado en la base de datos
            $qr->update(['qr_svg' => $qrSvg]);
        }

        $qrData = [
            'qr' => [
                'id' => $qr->id,
                'token' => $qr->token,
                'tipo_qr' => $qr->tipo_qr,
                'tipo_texto' => $qr->tipo_qr == 1 ? 'Entrada' : 'Salida',
                'qr_svg' => $qrSvg, // ✅ Ahora garantizamos que tenga contenido
                'duracion_minutos' => $qr->duracion_minutos,
                'generado_at' => $qr->generado_at->format('Y-m-d H:i:s'),
                'expira_at' => $qr->expira_at->format('Y-m-d H:i:s'),
                'activo' => $qr->activo,
                'esta_vigente' => $qr->estaVigente(),
                'url_qr' => $qr->url_qr,
                'asistencias_count' => $qr->asistencias->count(),
            ],
            'asistencias' => $qr->asistencias->map(function ($asistencia) {
                return [
                    'id' => $asistencia->id,
                    'user_id' => $asistencia->user_id,
                    'user_name' => $asistencia->user->name . ' ' .
                                $asistencia->user->apellido_paterno,
                    'user_email' => $asistencia->user->email,
                    'tipo_usuario' => $asistencia->user->tipo,
                    'tipo_usuario_texto' => $this->getTipoUsuarioTexto($asistencia->user->tipo),
                    'timestamp' => $asistencia->created_at->format('Y-m-d H:i:s'),
                    'timestamp_formatted' => $asistencia->created_at->format('d/m/Y H:i:s'),
                ];
            })->toArray()
        ];

        Log::info('✅ QR data preparado para enviar:', [
            'qr_id' => $qr->id,
            'qr_svg' => $qr->qr_svg,
            'qr_svg_length' => strlen($qrSvg),
            'asistencias_count' => count($qrData['asistencias'])
        ]);

        // ✅ RETORNAR JSON (ya lo cambiaste correctamente)
        Log::info('🔍 SVG Content: ' . substr($qr->qr_svg, 0, 100) . '...');
        return response()->json($qrData);
    }

    // Método para generar QR
    /* public function generarQr(Request $request)
    {
        $user = auth()->user();

        if ($user->tipo !== 3) {
            return response()->json(['error' => 'No tienes permisos'], 403);
        }

        $validated = $request->validate([
            'tipo_qr' => 'required|in:1,2',
            'duracion_minutos' => 'required|integer|min:1|max:1440',
        ]);

        try {
            Log::info('🔄 Generando nuevo QR', $validated);

            // Crear el código QR
            $qr = CodigoQr::create([
                'codigo' => $this->generarCodigoUnico(),
                'tipo_qr' => $validated['tipo_qr'],
                'duracion_minutos' => $validated['duracion_minutos'],
                'generado_por' => $user->id,
                'expira_at' => Carbon::now()->addMinutes($validated['duracion_minutos']),
                'activo' => true,
            ]);

            // Generar el SVG del QR
            $qrSvg = $this->generarQrSvg($qr->codigo);
            $qr->update(['qr_svg' => $qrSvg]);

            Log::info('✅ QR generado exitosamente', ['id' => $qr->id, 'codigo' => $qr->codigo]);

            return redirect()->route('dashboard.qr-management')->with('success', 'QR generado exitosamente');

        } catch (\Exception $e) {
            Log::error('❌ Error al generar QR: ' . $e->getMessage());
            return redirect()->route('dashboard.qr-management')->with('error', 'Error al generar el QR: ' . $e->getMessage());
        }
    }
 */
    public function generarQr(Request $request)
    {
        $user = auth()->user();

        if ($user->tipo !== 3) {
            return response()->json(['error' => 'No tienes permisos'], 403);
        }

        $validated = $request->validate([
            'tipo_qr' => 'required|in:1,2',
            'duracion_minutos' => 'required|integer|min:1|max:1440',
        ]);

        try {
            Log::info('🔄 Generando nuevo QR', $validated);

            $qr = CodigoQr::create([
                'token' => $this->generarCodigoUnico(), // Cambié 'codigo' por 'token'
                'tipo_qr' => $validated['tipo_qr'],
                'duracion_minutos' => $validated['duracion_minutos'],
                'id_encargado' => $user->id, // ← CAMBIO: usar id_encargado
                'expira_at' => Carbon::now()->addMinutes($validated['duracion_minutos']),
                'generado_at' => Carbon::now(), // Agregar generado_at
                'activo' => true,
            ]);

            // Generar el SVG del QR - usar token en lugar de codigo
            $qrSvg = $this->generarQrSvg($qr->token);
            $qr->update(['qr_svg' => $qrSvg]);

            Log::info('✅ QR generado exitosamente', ['id' => $qr->id, 'token' => $qr->token]);

            return redirect()->route('dashboard.qr-management')->with('success', 'QR generado exitosamente');

        } catch (\Exception $e) {
            Log::error('❌ Error al generar QR: ' . $e->getMessage());
            return redirect()->route('dashboard.qr-management')->with('error', 'Error al generar el QR: ' . $e->getMessage());
        }
    }

    // Método para desactivar QR
    public function desactivarQr($id)
    {
        $user = auth()->user();

        if ($user->tipo !== 3) {
            return response()->json(['error' => 'No tienes permisos'], 403);
        }

        $qr = CodigoQr::where('id', $id)
            ->where('id_encargado', $user->id)
            ->where('activo', true)
            ->first();

        if (!$qr) {
            return redirect()->route('dashboard.qr-management')->with('error', 'QR no encontrado o ya desactivado');
        }

        $qr->update(['activo' => false]);

        Log::info('✅ QR desactivado exitosamente', ['id' => $qr->id]);

        return redirect()->route('dashboard.qr-management')->with('success', 'QR desactivado exitosamente');
    }

    /**
     * Completar datos de usuario externo
     */
    public function completarDatosExterno(Request $request)
    {
        try {
            Log::info('🔄 Iniciando completar datos externo');

            $validated = $request->validate([
                'tipo' => 'required|string|in:bachiller,titulado,magister,doctor',
                'cargo' => 'required|string|max:255',
                'institucion' => 'required|string|max:255',
            ]);

            $user = auth()->user();
            Log::info("📝 Completando datos para usuario ID: {$user->id}");

            // Actualizar datos del externo
            $externo = $user->externo;
            if ($externo) {
                $externo->update([
                    'tipo' => $validated['tipo'],
                    'cargo' => $validated['cargo'],
                    'institucion' => $validated['institucion'],
                ]);
                Log::info('✅ Datos de externo actualizados');
            } else {
                Log::error('❌ No se encontró registro de externo para el usuario');
                return back()->withErrors(['error' => 'No se encontró el registro de externo']);
            }

            // Limpiar la sesión del modal
            session()->forget('mostrar_modal_externo');
            Log::info('🔄 Session mostrar_modal_externo eliminada');

            return redirect()->route('dashboard')->with('success', '¡Datos completados exitosamente!');

        } catch (\Exception $e) {
            Log::error('❌ Error completando datos externo: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Error al guardar los datos']);
        }
    }

    /**
     * Completar datos de encargado
     */
    public function completarDatosEncargado(Request $request)
    {
        try {
            Log::info('👔 Iniciando completar datos encargado');

            $validated = $request->validate([
                'area' => 'required|string|max:255',
                'cargo' => 'required|string|max:255',
            ]);

            $user = auth()->user();
            Log::info("📝 Completando datos para encargado - Usuario ID: {$user->id}");

            // Buscar el registro del encargado
            $encargado = $user->encargado;
            if ($encargado) {
                // Actualizar datos existentes
                $encargado->update([
                    'area' => $validated['area'],
                    'cargo' => $validated['cargo'],
                ]);
                Log::info('✅ Datos de encargado actualizados exitosamente');
                Log::info("📊 Área: {$validated['area']}, Cargo: {$validated['cargo']}");
            } else {
                Log::error('❌ No se encontró registro de encargado para el usuario');
                return back()->withErrors(['error' => 'No se encontró el registro de encargado']);
            }

            // Limpiar la sesión del modal
            session()->forget('mostrar_modal_encargado');
            Log::info('🔄 Session mostrar_modal_encargado eliminada');

            return redirect()->route('dashboard')->with('success', '¡Datos de encargado completados exitosamente!');

        } catch (\Exception $e) {
            Log::error('❌ Error completando datos encargado: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return back()->withErrors(['error' => 'Error al guardar los datos: ' . $e->getMessage()]);
        }
    }

    // Métodos auxiliares privados
    private function getEstadisticasGenerales($user)
    {
        $estadisticas = [];

        if ($user->tipo === 3) { // Encargado
            $estadisticas['asistencias_hoy'] = Asistencia::whereDate('created_at', Carbon::today())->count();
            $estadisticas['qrs_activos'] = CodigoQr::where('activo', true)
                ->where('expira_at', '>', Carbon::now())
                ->count();
            $estadisticas['total_usuarios'] = User::count();
        }

        return $estadisticas;
    }

    private function getUsuarios()
    {
        $usuarios = User::with(['estudiante', 'externo', 'encargado'])
            ->orderBy('created_at', 'desc')
            ->get();

        return $usuarios->map(function ($usuario) {
            return [
                'id' => $usuario->id,
                'name' => $usuario->name,
                //ESTOY AGREGANDO :
                'apellido_paterno' => $usuario->apellido_paterno,
                'apellido_materno' => $usuario->apellido_materno,
                'nombre_completo' => trim($usuario->name . ' ' . $usuario->apellido_paterno . ' ' . $usuario->apellido_materno),

                'activo' => $usuario->activo == '1' || $usuario->activo === true, // Convertir string '1' a boolean
                'created_at_formatted' => $usuario->created_at->format('d/m/Y'), // Fecha solo

                //
                'email' => $usuario->email,
                'tipo' => $usuario->tipo,
                'tipo_texto' => $this->getTipoUsuarioTexto($usuario->tipo),
                'created_at' => $usuario->created_at,
                'updated_at' => $usuario->updated_at,
                // Incluir datos específicos según el tipo
                'estudiante' => $usuario->estudiante,
                'externo' => $usuario->externo,
                'encargado' => $usuario->encargado,
            ];
        })->toArray();
    }

    private function getDatosQr($user)
    {
        $qrsActivos = CodigoQr::with('asistencias')
            ->where('id_encargado', $user->id) // ← CAMBIO: usar id_encargado
            ->where('activo', true)
            ->where('expira_at', '>', Carbon::now())
            ->orderBy('created_at', 'desc')
            ->get();

        $qrsExpirados = CodigoQr::with('asistencias')
            ->where('id_encargado', $user->id) // ← CAMBIO: usar id_encargado
            ->where(function ($query) {
                $query->where('activo', false)
                    ->orWhere('expira_at', '<=', Carbon::now());
            })
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return [
            'qrsActivos' => $qrsActivos->map(function ($qr) {
                return [
                    'id' => $qr->id,
                    'tipo_qr' => $qr->tipo_qr,
                    'duracion_minutos' => $qr->duracion_minutos,
                    'expira_at' => $qr->expira_at,
                    'activo' => $qr->activo,
                    'asistencias_count' => $qr->asistencias->count(),
                ];
            })->toArray(),
            'qrsExpirados' => $qrsExpirados->map(function ($qr) {
                return [
                    'id' => $qr->id,
                    'tipo_qr' => $qr->tipo_qr,
                    'duracion_minutos' => $qr->duracion_minutos,
                    'generado_at' => $qr->generado_at, // Usar generado_at
                    'expira_at' => $qr->expira_at,
                    'asistencias_count' => $qr->asistencias->count(),
                ];
            })->toArray(),
            'errors' => []
        ];
    }

    /* private function getDatosQr($user)
    {
        $qrsActivos = CodigoQr::with('asistencias')
            ->where('id_encargado', $user->id)
            ->where('activo', true)
            ->where('expira_at', '>', Carbon::now())
            ->orderBy('created_at', 'desc')
            ->get();

        $qrsExpirados = CodigoQr::with('asistencias')
            ->where('id_encargado', $user->id)
            ->where(function ($query) {
                $query->where('activo', false)
                      ->orWhere('expira_at', '<=', Carbon::now());
            })
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return [
            'qrsActivos' => $qrsActivos->map(function ($qr) {
                return [
                    'id' => $qr->id,
                    'tipo_qr' => $qr->tipo_qr,
                    'duracion_minutos' => $qr->duracion_minutos,
                    'expira_at' => $qr->expira_at,
                    'activo' => $qr->activo,
                    'asistencias_count' => $qr->asistencias->count(),
                ];
            })->toArray(),
            'qrsExpirados' => $qrsExpirados->map(function ($qr) {
                return [
                    'id' => $qr->id,
                    'tipo_qr' => $qr->tipo_qr,
                    'duracion_minutos' => $qr->duracion_minutos,
                    'generado_at' => $qr->generado_at,
                    'expira_at' => $qr->expira_at,
                    'asistencias_count' => $qr->asistencias->count(),
                ];
            })->toArray(),
            'errors' => []
        ];
    } */

    private function getDatosAsistencias($user, $request)
{
    $perPage = 10;

    // Obtener asistencias paginadas con relaciones
    $asistencias = Asistencia::with(['codigoQr.encargado']) // ← CORRECCIÓN: usar 'encargado'
        ->where('id_user', $user->id)
        ->orderBy('marcado', 'desc')
        ->paginate($perPage);

    // Calcular estadísticas
    $estadisticas = [
        'total_asistencias' => Asistencia::where('id_user', $user->id)->count(),
        'entradas' => Asistencia::where('id_user', $user->id)->where('tipo_marcado', 1)->count(),
        'salidas' => Asistencia::where('id_user', $user->id)->where('tipo_marcado', 2)->count(),
        'este_mes' => Asistencia::where('id_user', $user->id)->delMesActual()->count(),
    ];

    // Formatear datos para el componente Vue
    $asistencias->getCollection()->transform(function ($asistencia) {
        return [
            'id' => $asistencia->id,
            'fecha' => $asistencia->fecha,
            'hora' => $asistencia->hora,
            'tipo_texto' => $asistencia->tipo_marcado_texto,
            'estado_texto' => $asistencia->estado_texto,
            'encargado' => $asistencia->codigoQr->encargado->name ?? 'No disponible', // ← CORRECCIÓN: codigoQr y encargado
        ];
    });

    return [
        'asistencias' => $asistencias,
        'estadisticas' => $estadisticas,
        'pagination' => [
            'current_page' => $asistencias->currentPage(),
            'last_page' => $asistencias->lastPage(),
            'per_page' => $asistencias->perPage(),
            'total' => $asistencias->total(),
        ]
    ];
}

    /* private function getDatosAsistencias($user, $request)
    {
        $perPage = 10;
        $page = $request->get('page', 1);

        $asistencias = Asistencia::with(['codigoQr'])
            ->where('id_user', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // Estadísticas del usuario
        $estadisticas = [
            'total_asistencias' => Asistencia::where('id_user', $user->id)->count(),
            'asistencias_este_mes' => Asistencia::where('id_user', $user->id)
                ->whereMonth('created_at', Carbon::now()->month)
                ->whereYear('created_at', Carbon::now()->year)
                ->count(),
            'asistencias_hoy' => Asistencia::where('id_user', $user->id)
                ->whereDate('created_at', Carbon::today())
                ->count(),
        ];

        return [
            'data' => $asistencias->items(),
            'estadisticas' => $estadisticas,
            'pagination' => [
                'current_page' => $asistencias->currentPage(),
                'last_page' => $asistencias->lastPage(),
                'per_page' => $asistencias->perPage(),
                'total' => $asistencias->total(),
                'from' => $asistencias->firstItem(),
                'to' => $asistencias->lastItem(),
            ]
        ];
    } */

    private function getTipoUsuarioTexto($tipo)
    {
        $tipos = [
            0 => 'Administrador',
            1 => 'Estudiante',
            2 => 'Externo',
            3 => 'Encargado'
        ];
        return $tipos[$tipo] ?? 'Desconocido';
    }

    private function generarCodigoUnico()
    {
        do {
        $codigo = 'QR_' . strtoupper(uniqid());
        } while (CodigoQr::where('token', $codigo)->exists()); // ← CAMBIO: usar token

        return $codigo;
    }

    /* private function generarQrSvg($url)
    {
        try {
            Log::info('🎨 Generando QR SVG para URL: ' . $url);


            $qrSvg = $this->generarQrSvgFallback($url);

            // Asegurar que sea string
            $qrString = (string) $qrSvg;

            Log::info('✅ QR SVG generado - Longitud: ' . strlen($qrString));

            return $qrString;

        } catch (\Exception $e) {
            Log::error('❌ Error generando QR SVG: ' . $e->getMessage());

            // SVG de error funcional
            return $this->generarQrSvgError($url);
        }
    } */
   private function generarQrSvg($url)
    {
        try {
            Log::info('🎨 Generando QR SVG para URL: ' . $url);

            // ✅ CAMBIAR LA URL DEL QR: En lugar de /qr/token, usar /login-qr/token
            $qrUrl = url('/login-qr/' . basename($url)); // Extraer solo el token

            $qrSvg = QrCode::format('svg')
                        ->size(300)
                        ->generate($qrUrl); // ← USAR NUEVA URL

            $qrString = (string) $qrSvg;
            Log::info('✅ QR SVG real generado - URL: ' . $qrUrl);

            return $qrString;

        } catch (\Exception $e) {
            Log::error('❌ Error generando QR SVG: ' . $e->getMessage());
            try {
                $fallbackQr = QrCode::format('svg')->size(300)->generate($qrUrl);
                return (string) $fallbackQr;
            } catch (\Exception $fallbackError) {
                return '<svg width="300" height="300"><text x="150" y="150" text-anchor="middle">Error generando QR</text></svg>';
            }
        }
    }

    private function generarQrSvgFallback($url)
    {
        $token = basename($url); // Extraer el token de la URL

        return '<svg width="300" height="300" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
            <rect width="300" height="300" fill="white" stroke="#333" stroke-width="2"/>

            <!-- Simulación de patrón QR -->
            <rect x="20" y="20" width="40" height="40" fill="black"/>
            <rect x="80" y="20" width="20" height="20" fill="black"/>
            <rect x="120" y="20" width="20" height="20" fill="black"/>
            <rect x="160" y="20" width="20" height="20" fill="black"/>
            <rect x="240" y="20" width="40" height="40" fill="black"/>

            <rect x="20" y="80" width="20" height="20" fill="black"/>
            <rect x="60" y="80" width="20" height="20" fill="black"/>
            <rect x="100" y="80" width="20" height="20" fill="black"/>
            <rect x="140" y="80" width="20" height="20" fill="black"/>
            <rect x="180" y="80" width="20" height="20" fill="black"/>
            <rect x="220" y="80" width="20" height="20" fill="black"/>
            <rect x="260" y="80" width="20" height="20" fill="black"/>

            <!-- Más patrones simulados -->
            <rect x="20" y="140" width="20" height="20" fill="black"/>
            <rect x="80" y="140" width="60" height="20" fill="black"/>
            <rect x="180" y="140" width="40" height="20" fill="black"/>
            <rect x="260" y="140" width="20" height="20" fill="black"/>

            <rect x="40" y="180" width="20" height="20" fill="black"/>
            <rect x="100" y="180" width="20" height="20" fill="black"/>
            <rect x="160" y="180" width="20" height="20" fill="black"/>
            <rect x="200" y="180" width="20" height="20" fill="black"/>

            <rect x="20" y="240" width="40" height="40" fill="black"/>
            <rect x="80" y="240" width="20" height="20" fill="black"/>
            <rect x="120" y="240" width="40" height="40" fill="black"/>
            <rect x="180" y="240" width="20" height="20" fill="black"/>
            <rect x="240" y="240" width="40" height="40" fill="black"/>

            <!-- Texto informativo -->
            <text x="150" y="120" text-anchor="middle" font-family="Arial" font-size="10" fill="#666">
                QR Code
            </text>
            <text x="150" y="135" text-anchor="middle" font-family="Arial" font-size="8" fill="#999">
                ' . substr($token, 0, 20) . '...
            </text>
        </svg>';
    }

    // SVG de error
    private function generarQrSvgError($url)
    {
        return '<svg width="300" height="300" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
            <rect width="300" height="300" fill="#fee2e2" stroke="#dc2626" stroke-width="2"/>
            <text x="150" y="140" text-anchor="middle" font-family="Arial" font-size="16" fill="#dc2626">
                ⚠️ Error generando QR
            </text>
            <text x="150" y="160" text-anchor="middle" font-family="Arial" font-size="12" fill="#991b1b">
                URL: ' . substr($url, 0, 30) . '...
            </text>
        </svg>';
    }
}
/* EN ANTERIOR ERA DE 14Y PICO(UNO ANTES PARA REGRESRA AL ORIGINAL) */
