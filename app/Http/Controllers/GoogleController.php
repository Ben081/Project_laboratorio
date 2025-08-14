<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Estudiante;
use App\Models\Externo;
use App\Models\Encargado;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class GoogleController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            $nombreCompleto = $this->extractApellidos($googleUser->name);
            $codigoEstudiante = $this->extraerCodigoDelEmail($googleUser->email);
            $datosEstudiante = null;
            $esEstudiante = false;
            $esEncargado = false;

            Log::info('=== INICIO PROCESO OAUTH ===');
            Log::info('Email recibido: ' . $googleUser->email);
            Log::info('Código extraído: ' . ($codigoEstudiante ?? 'NULL'));

            // Normalizar email antes de hacer cualquier búsqueda
            $emailNormalizado = strtolower(trim($googleUser->email));

            // 🔥 PRIMERO: VERIFICAR SI ES UN ENCARGADO PRE-EXISTENTE (PRIORIDAD MÁXIMA)
            $usuarioEncargado = User::where('email', $emailNormalizado)
                                  ->where('tipo', 3)
                                  ->first();

            if ($usuarioEncargado) {
                Log::info('👔 *** USUARIO ES ENCARGADO PRE-EXISTENTE ***');
                Log::info('ID del encargado: ' . $usuarioEncargado->id);
                Log::info('Tipo actual en BD: ' . $usuarioEncargado->tipo);
                $esEncargado = true;

                // Si tiene código institucional, consultar API para actualizar datos
                if ($codigoEstudiante) {
                    Log::info('🔍 Encargado tiene email institucional, consultando API...');
                    $datosEstudiante = $this->consultarAPIEstudiante($codigoEstudiante);

                    if ($datosEstudiante) {
                        Log::info('📊 API devolvió datos para encargado: ' . json_encode($datosEstudiante));
                        $nombreCompleto = [
                            'nombre' => $datosEstudiante['stu_nombres'],
                            'apellido_paterno' => $datosEstudiante['stu_apellido_paterno'],
                            'apellido_materno' => $datosEstudiante['stu_apellido_materno']
                        ];
                    } else {
                        Log::info('⚠️ API no devolvió datos, usando datos de Google');
                    }
                } else {
                    Log::info('ℹ️ Encargado sin email institucional, usando datos de Google');
                }

                Log::info('👔 *** PROCESANDO COMO ENCARGADO - SALTANDO LÓGICA DE ESTUDIANTE/EXTERNO ***');
            } else {
                Log::info('ℹ️ No es un encargado pre-existente, continuando con lógica normal...');

                // Determinar si es estudiante por email institucional
                if ($codigoEstudiante) {
                    Log::info('EMAIL ES INSTITUCIONAL - Marcando como estudiante');
                    $esEstudiante = true;

                    // Consultar API para obtener datos oficiales
                    Log::info('Consultando API para código: ' . $codigoEstudiante);
                    $datosEstudiante = $this->consultarAPIEstudiante($codigoEstudiante);

                    if ($datosEstudiante) {
                        Log::info('API devolvió datos válidos: ' . json_encode($datosEstudiante));

                        // Usar datos oficiales de la API
                        $nombreCompleto = [
                            'nombre' => $datosEstudiante['stu_nombres'],
                            'apellido_paterno' => $datosEstudiante['stu_apellido_paterno'],
                            'apellido_materno' => $datosEstudiante['stu_apellido_materno']
                        ];
                    } else {
                        Log::warning('API no devolvió datos, pero sigue siendo estudiante por email institucional');
                    }
                } else {
                    Log::info('Email NO es institucional - Usuario externo');
                }
            }

            Log::info('DECISIÓN FINAL: esEstudiante = ' . ($esEstudiante ? 'TRUE' : 'FALSE'));
            Log::info('DECISIÓN FINAL: esEncargado = ' . ($esEncargado ? 'TRUE' : 'FALSE'));

            // Usar transacción para asegurar consistencia
            DB::beginTransaction();

            // Determinar tipo de usuario
            if ($esEncargado) {
                $tipoUsuario = 3; // Mantener como encargado
                Log::info('👔 *** MANTENIENDO COMO ENCARGADO - TIPO 3 ***');
            } elseif ($esEstudiante) {
                $tipoUsuario = 1; // Estudiante
                Log::info('🎓 Tipo usuario ESTUDIANTE: ' . $tipoUsuario);
            } else {
                $tipoUsuario = 2; // Externo
                Log::info('👤 Tipo usuario EXTERNO: ' . $tipoUsuario);
            }

            Log::info('Google ID recibido: ' . $googleUser->getId());

            // VERIFICAR SI USUARIO YA EXISTE (incluyendo encargados)
            Log::info('🔍 === BUSCANDO USUARIO EXISTENTE ===');

            $usuarioExistente = User::where('email', $emailNormalizado)
                                   ->orWhere('google_id', $googleUser->getId())
                                   ->first();

            if ($usuarioExistente) {
                Log::info('✅ USUARIO EXISTENTE ENCONTRADO');
                Log::info('📊 Datos del usuario existente:');
                Log::info('   - ID: ' . $usuarioExistente->id);
                Log::info('   - Email: ' . $usuarioExistente->email);
                Log::info('   - Google ID: ' . $usuarioExistente->google_id);
                Log::info('   - Tipo: ' . $usuarioExistente->tipo);
                Log::info('   - Creado: ' . $usuarioExistente->created_at);
                Log::info('   - Actualizado: ' . $usuarioExistente->updated_at);

                // Para encargados, SIEMPRE mantener tipo 3
                if ($usuarioExistente->tipo == 3 || $esEncargado) {
                    Log::info('👔 *** FORZANDO TIPO ENCARGADO (3) - NO SE CAMBIARÁ ***');
                    $tipoUsuario = 3;
                } else {
                    // Verificar si necesita actualizar tipo de usuario (solo para no-encargados)
                    if ($usuarioExistente->tipo != $tipoUsuario) {
                        Log::info('⚠️ CAMBIANDO TIPO DE USUARIO: ' . $usuarioExistente->tipo . ' → ' . $tipoUsuario);
                    } else {
                        Log::info('✅ Tipo de usuario correcto, no hay cambios');
                    }
                }

                // Actualizar datos del usuario existente
                $usuarioExistente->update([
                    'name' => $nombreCompleto['nombre'],
                    'apellido_paterno' => $nombreCompleto['apellido_paterno'],
                    'apellido_materno' => $nombreCompleto['apellido_materno'],
                    'email' => $emailNormalizado,
                    'avatar' => $googleUser->getAvatar(),
                    'google_id' => $googleUser->getId(),
                    'tipo' => $tipoUsuario,
                    'activo' => true,
                ]);

                Log::info('🔄 Usuario existente ACTUALIZADO');
                $user = $usuarioExistente;

            } else {
                Log::info('🆕 USUARIO NO ENCONTRADO - CREANDO NUEVO');
                Log::info('🔍 Búsqueda realizada por:');
                Log::info('   - Email: ' . $emailNormalizado);
                Log::info('   - Google ID: ' . $googleUser->getId());

                // Crear nuevo usuario
                $user = User::create([
                    'name' => $nombreCompleto['nombre'],
                    'apellido_paterno' => $nombreCompleto['apellido_paterno'],
                    'apellido_materno' => $nombreCompleto['apellido_materno'],
                    'email' => $emailNormalizado,
                    'avatar' => $googleUser->getAvatar(),
                    'google_id' => $googleUser->getId(),
                    'tipo' => $tipoUsuario,
                    'activo' => true,
                ]);

                Log::info('✅ NUEVO USUARIO CREADO con ID: ' . $user->id);
            }

            $user->refresh();
            Log::info('Usuario guardado con ID: ' . $user->id . ', Tipo en BD: ' . $user->tipo);

            // CREAR REGISTRO ESPECÍFICO SEGÚN EL TIPO DE USUARIO
            if ($user->tipo == 3) {
                Log::info('👔 Procesando como ENCARGADO...');
                $mostrarModal = $this->crearRegistroEncargado($user);

                // Marcar para mostrar modal si es necesario
                if ($mostrarModal) {
                    session(['mostrar_modal_encargado' => true]);
                    Log::info('📋 Modal activado para encargado nuevo/incompleto');
                } else {
                    Log::info('📋 Encargado ya tiene datos completos, no se mostrará modal');
                    session()->forget('mostrar_modal_encargado');
                    Log::info('🗑️ Session de modal eliminada para encargado completo');
                }

                // ASEGURAR que no se active el modal de externo
                session()->forget('mostrar_modal_externo');

            } elseif ($user->tipo == 1) {
                Log::info('🎓 Procesando como ESTUDIANTE...');
                Log::info('🚫 ESTUDIANTES NO DEBEN VER MODAL - Saltando lógica de modal');
                $this->crearRegistroEstudiante($user, $datosEstudiante, $codigoEstudiante);

                // ASEGURAR que no se active el modal para estudiantes
                session()->forget('mostrar_modal_externo');
                Log::info('🗑️ Session de modal eliminada para estudiante');

            } else {
                Log::info('👤 Procesando como EXTERNO...');
                $mostrarModal = $this->crearRegistroExterno($user);

                // Solo marcar para mostrar modal si es necesario
                if ($mostrarModal) {
                    session(['mostrar_modal_externo' => true]);
                    Log::info('📋 Modal activado para usuario externo nuevo/incompleto');
                } else {
                    Log::info('📋 Usuario externo ya tiene datos completos, no se mostrará modal');
                    session()->forget('mostrar_modal_externo');
                    Log::info('🗑️ Session de modal eliminada para externo completo');
                }
            }

            DB::commit();
            Log::info('=== PROCESO COMPLETADO EXITOSAMENTE ===');

            // LOG FINAL DEL ESTADO DE LA SESSION
            $modalSessionExterno = session('mostrar_modal_externo');
            $modalSessionEncargado = session('mostrar_modal_encargado');
            Log::info('🔍 Estado final de session[mostrar_modal_externo]: ' . ($modalSessionExterno ? 'TRUE' : 'FALSE/NULL'));
            Log::info('🔍 Estado final de session[mostrar_modal_encargado]: ' . ($modalSessionEncargado ? 'TRUE' : 'FALSE/NULL'));
            Log::info('🔍 Tipo de usuario final: ' . $this->getTipoUsuarioTexto($user->tipo));

            Auth::login($user);

            // ✅ VERIFICAR SI HAY QR PENDIENTE DESPUÉS DEL LOGIN
            if (session('qr_token_pendiente')) {
                $tokenPendiente = session('qr_token_pendiente');
                Log::info('🔄 Procesando QR pendiente después del login', ['token' => $tokenPendiente]);

                // Limpiar la session
                session()->forget('qr_token_pendiente');

                // Redirigir al procesamiento del QR
                return redirect()->route('qr.procesar', ['token' => $tokenPendiente]);
            }

            return redirect('/dashboard');

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('ERROR EN GOOGLE OAUTH: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return redirect('/login')->with('error', 'Error al procesar el login con Google: ' . $e->getMessage());
        }
    }

    private function getTipoUsuarioTexto($tipo)
    {
        switch ($tipo) {
            case 1: return 'ESTUDIANTE';
            case 2: return 'EXTERNO';
            case 3: return 'ENCARGADO';
            default: return 'DESCONOCIDO';
        }
    }

    /**
     * Crear registro de encargado en la base de datos
     * @return bool $mostrarModal - true si necesita completar datos, false si ya están completos
     */
    private function crearRegistroEncargado($user)
    {
        Log::info('🔄 Iniciando creación de registro encargado...');
        Log::info('ID de usuario a procesar: ' . $user->id);

        try {
            // Verificar si ya existe un registro
            $encargadoExistente = \App\Models\Encargado::where('id_user', $user->id)->first();

            if ($encargadoExistente) {
                Log::info('📋 Ya existe registro de encargado');
                Log::info('📊 Datos actuales: area=' . ($encargadoExistente->area ?? 'NULL') .
                         ', cargo=' . ($encargadoExistente->cargo ?? 'NULL'));

                // Verificar si los datos ya están completos
                $datosCompletos = !is_null($encargadoExistente->area) &&
                                !is_null($encargadoExistente->cargo);

                if ($datosCompletos) {
                    Log::info('✅ Encargado ya tiene datos completos, no necesita modal');
                    return false; // No mostrar modal
                } else {
                    Log::info('⚠️ Encargado existe pero datos incompletos, necesita completar');
                    return true; // Mostrar modal
                }
            } else {
                Log::info('📝 Creando nuevo registro de encargado...');

                $encargado = \App\Models\Encargado::create([
                    'id_user' => $user->id,
                    'area' => null,       // Por definir
                    'cargo' => null,      // Por definir
                ]);

                // Verificar que se guardó correctamente
                if ($encargado && $encargado->id) {
                    Log::info('✅ Nuevo encargado creado exitosamente');
                    Log::info('📊 Datos guardados: ID=' . $encargado->id . ', User_ID=' . $encargado->id_user);
                    return true; // Mostrar modal para nuevo encargado
                } else {
                    Log::error('❌ No se pudo crear el registro encargado');
                    throw new \Exception('No se pudo crear el registro en la tabla encargados');
                }
            }

        } catch (\Exception $e) {
            Log::error('❌ Error al procesar registro de encargado: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            throw $e; // Re-lanzar para que la transacción haga rollback
        }
    }

    /**
     * Crear registro de estudiante en la base de datos
     */
    private function crearRegistroEstudiante($user, $datosEstudiante, $codigoEstudiante)
    {
        Log::info('Creando registro de estudiante...');

        if ($datosEstudiante) {
            // Con datos de la API
            $estudiante = Estudiante::updateOrCreate(
                ['id_user' => $user->id],
                [
                    'codigo' => $datosEstudiante['stu_codigo'],
                    'programa_academico' => $datosEstudiante['stu_programa'],
                    'facultad' => $datosEstudiante['stu_facultad'],
                    'ciclo' => $datosEstudiante['stu_ciclo']
                ]
            );
            Log::info('✅ Estudiante creado con datos API - Código: ' . $estudiante->codigo);
        } else {
            // Sin datos de API, usar valores por defecto
            $estudiante = Estudiante::updateOrCreate(
                ['id_user' => $user->id],
                [
                    'codigo' => $codigoEstudiante,
                    'programa_academico' => 'Por definir',
                    'facultad' => 'Por definir',
                    'ciclo' => 1
                ]
            );
            Log::info('⚠️ Estudiante creado con datos por defecto - Código: ' . $estudiante->codigo);
        }
    }

    /**
     * Crear registro de usuario externo en la base de datos
     * @return bool $mostrarModal - true si necesita completar datos, false si ya están completos
     */
    private function crearRegistroExterno($user)
    {
        Log::info('🔄 Iniciando creación de registro externo...');
        Log::info('ID de usuario a procesar: ' . $user->id);

        try {
            // Verificar si ya existe un registro
            $externoExistente = Externo::where('id_user', $user->id)->first();

            if ($externoExistente) {
                Log::info('📋 Ya existe registro de externo');
                Log::info('📊 Datos actuales: tipo=' . ($externoExistente->tipo ?? 'NULL') .
                         ', cargo=' . ($externoExistente->cargo ?? 'NULL') .
                         ', institucion=' . ($externoExistente->institucion ?? 'NULL'));

                // Verificar si los datos ya están completos
                $datosCompletos = !is_null($externoExistente->tipo) &&
                                !is_null($externoExistente->cargo) &&
                                !is_null($externoExistente->institucion);

                if ($datosCompletos) {
                    Log::info('✅ Usuario externo ya tiene datos completos, no necesita modal');
                    return false; // No mostrar modal
                } else {
                    Log::info('⚠️ Usuario externo existe pero datos incompletos, necesita completar');
                    return true; // Mostrar modal
                }
            } else {
                Log::info('📝 Creando nuevo registro de externo...');

                $externo = Externo::create([
                    'id_user' => $user->id,
                    'tipo' => null,        // Por definir (bachiller, título, etc.)
                    'cargo' => null,       // Por definir
                    'institucion' => null  // Por definir
                ]);

                // Verificar que se guardó correctamente
                if ($externo && $externo->id) {
                    Log::info('✅ Nuevo usuario externo creado exitosamente');
                    Log::info('📊 Datos guardados: ID=' . $externo->id . ', User_ID=' . $externo->id_user);
                    return true; // Mostrar modal para nuevo usuario
                } else {
                    Log::error('❌ No se pudo crear el registro externo');
                    throw new \Exception('No se pudo crear el registro en la tabla externos');
                }
            }

        } catch (\Exception $e) {
            Log::error('❌ Error al procesar registro de usuario externo: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            throw $e; // Re-lanzar para que la transacción haga rollback
        }
    }

    /**
     * Consultar API de UDH para obtener datos del estudiante
     */
    private function consultarAPIEstudiante($codigo)
    {
        try {
            $baseUrl = 'http://www.udh.edu.pe/websauh/secretaria_general/gradosytitulos/datos_estudiante_json.aspx';
            $urlCompleta = $baseUrl . '?_c_3456=' . $codigo;

            Log::info('=== CONSULTANDO API UDH ===');
            Log::info('URL completa: ' . $urlCompleta);
            Log::info('Código de estudiante: ' . $codigo);

            // Método 1: Laravel HTTP Client
            Log::info('--- Probando con Laravel HTTP Client ---');
            try {
                $response = Http::timeout(30)
                    ->withOptions([
                        'verify' => false,
                        'allow_redirects' => true,
                    ])
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                        'Accept' => 'application/json, text/plain, */*',
                        'Accept-Language' => 'es-ES,es;q=0.9',
                        'Cache-Control' => 'no-cache',
                    ])
                    ->get($baseUrl, ['_c_3456' => $codigo]);

                Log::info('HTTP Client - Status: ' . $response->status());
                Log::info('HTTP Client - Body: ' . substr($response->body(), 0, 500));

                if ($response->successful() && !empty(trim($response->body()))) {
                    return $this->procesarRespuestaAPI($response->body(), $codigo);
                }
            } catch (\Exception $e) {
                Log::warning('HTTP Client falló: ' . $e->getMessage());
            }

            // Método 2: cURL como respaldo
            Log::info('--- Probando con cURL ---');
            return $this->consultarConCurl($urlCompleta, $codigo);

        } catch (\Exception $e) {
            Log::error('❌ Error general al consultar API UDH: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Consultar usando cURL como método alternativo
     */
    private function consultarConCurl($urlCompleta, $codigo)
    {
        try {
            $ch = curl_init();

            curl_setopt_array($ch, [
                CURLOPT_URL => $urlCompleta,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json, text/plain, */*',
                    'Accept-Language: es-ES,es;q=0.9',
                    'Cache-Control: no-cache'
                ]
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            Log::info('cURL - Status: ' . $httpCode);
            Log::info('cURL - Error: ' . ($error ?: 'Ninguno'));
            Log::info('cURL - Response: ' . substr($response, 0, 500));

            if ($httpCode == 200 && !empty($response) && empty($error)) {
                return $this->procesarRespuestaAPI($response, $codigo);
            } else {
                Log::error('cURL falló - HTTP: ' . $httpCode . ', Error: ' . $error);
                return null;
            }

        } catch (\Exception $e) {
            Log::error('❌ Error con cURL: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Procesar la respuesta de la API independientemente del método usado
     */
    private function procesarRespuestaAPI($responseBody, $codigoEsperado)
    {
        try {
            $trimmedBody = trim($responseBody);

            Log::info('=== PROCESANDO RESPUESTA ===');
            Log::info('Longitud: ' . strlen($trimmedBody));
            Log::info('Primeros 100 caracteres: ' . substr($trimmedBody, 0, 100));
            Log::info('Últimos 50 caracteres: ' . substr($trimmedBody, -50));

            // Verificaciones básicas
            if (empty($trimmedBody)) {
                Log::warning('Respuesta vacía de la API');
                return null;
            }

            if (strpos($trimmedBody, '<html') !== false || strpos($trimmedBody, '<!DOCTYPE') !== false) {
                Log::warning('API devolvió HTML - posible error del servidor');
                return null;
            }

            // Detectar tipo de JSON
            $esArray = str_starts_with($trimmedBody, '[');
            $esObjeto = str_starts_with($trimmedBody, '{');

            if (!$esArray && !$esObjeto) {
                Log::warning('Respuesta no es JSON válido. Empieza con: ' . substr($trimmedBody, 0, 20));
                return null;
            }

            Log::info('Tipo de JSON detectado: ' . ($esArray ? 'ARRAY' : 'OBJETO'));

            // Decodificar JSON
            $data = json_decode($trimmedBody, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Error JSON: ' . json_last_error_msg());
                return null;
            }

            Log::info('JSON decodificado exitosamente');

            return $this->validarYExtraerDatosEstudiante($data, $codigoEsperado);

        } catch (\Exception $e) {
            Log::error('❌ Error procesando respuesta: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Validar y extraer datos del estudiante de la respuesta
     */
    private function validarYExtraerDatosEstudiante($data, $codigoEsperado)
    {
        // Si es un array, tomar el primer elemento
        if (is_array($data) && isset($data[0]) && is_array($data[0])) {
            Log::info('Detectado array de estudiantes, tomando el primero');
            $estudiante = $data[0];
            Log::info('Datos del estudiante: ' . json_encode($estudiante, JSON_PRETTY_PRINT));

            if (isset($estudiante['stu_nombres']) && !empty($estudiante['stu_nombres'])) {
                if (isset($estudiante['stu_codigo']) && $estudiante['stu_codigo'] != $codigoEsperado) {
                    Log::warning('Código en respuesta (' . $estudiante['stu_codigo'] . ') no coincide con esperado (' . $codigoEsperado . ')');
                }

                Log::info('✅ Estudiante encontrado: ' . $estudiante['stu_nombres'] . ' ' . $estudiante['stu_apellido_paterno']);
                return $estudiante;
            } else {
                Log::warning('❌ El primer elemento del array no tiene estructura válida de estudiante');
                return null;
            }
        }
        // Si es un objeto directo
        elseif (is_array($data) && isset($data['stu_nombres']) && !empty($data['stu_nombres'])) {
            Log::info('Detectado objeto de estudiante directo');
            Log::info('Datos: ' . json_encode($data, JSON_PRETTY_PRINT));

            if (isset($data['stu_codigo']) && $data['stu_codigo'] != $codigoEsperado) {
                Log::warning('Código en respuesta no coincide');
            }

            Log::info('✅ Estudiante encontrado: ' . $data['stu_nombres']);
            return $data;
        }
        // Estructura no reconocida
        else {
            Log::warning('❌ Estructura de datos no reconocida');
            Log::warning('Tipo: ' . gettype($data));
            if (is_array($data)) {
                Log::warning('Array keys: ' . json_encode(array_keys($data)));
            }
            return null;
        }
    }

    /**
     * Extraer código de estudiante del email institucional
     */
    private function extraerCodigoDelEmail($email)
    {
        if (!str_ends_with(strtolower($email), '@udh.edu.pe')) {
            return null;
        }

        $partes = explode('@', $email);
        $codigo = $partes[0];

        if (preg_match('/^\d{8,12}$/', $codigo)) {
            return $codigo;
        }

        return null;
    }

    /**
     * Extraer nombres y apellidos del nombre completo de Google
     */
    private function extractApellidos($fullName)
    {
        $parts = explode(' ', trim($fullName));
        $totalParts = count($parts);

        $result = [
            'nombre' => '',
            'apellido_paterno' => '',
            'apellido_materno' => ''
        ];

        switch ($totalParts) {
            case 1:
                $result['nombre'] = $parts[0];
                break;

            case 2:
                $result['nombre'] = $parts[0];
                $result['apellido_paterno'] = $parts[1];
                break;

            case 3:
                $result['nombre'] = $parts[0];
                $result['apellido_paterno'] = $parts[1];
                $result['apellido_materno'] = $parts[2];
                break;

            case 4:
                $result['nombre'] = $parts[0] . ' ' . $parts[1];
                $result['apellido_paterno'] = $parts[2];
                $result['apellido_materno'] = $parts[3];
                break;

            default:
                if ($totalParts > 4) {
                    $apellidos_count = 2;
                    $nombres = array_slice($parts, 0, -$apellidos_count);
                    $apellidos_arr = array_slice($parts, -$apellidos_count);

                    $result['nombre'] = implode(' ', $nombres);
                    $result['apellido_paterno'] = $apellidos_arr[0] ?? '';
                    $result['apellido_materno'] = $apellidos_arr[1] ?? '';
                }
                break;
        }

        return $result;
    }

    public function completarDatosExterno(Request $request)
    {
        $request->validate([
            'tipo' => 'required|string',
            'cargo' => 'required|string',
            'institucion' => 'required|string',
        ]);

        Externo::where('id_user', Auth::id())->update([
            'tipo' => $request->tipo,
            'cargo' => $request->cargo,
            'institucion' => $request->institucion,
        ]);

        return redirect('/dashboard')->with('success', 'Datos completados correctamente');
    }


    public function completarDatosEncargado(Request $request)
{
    $request->validate([
        'area' => 'required|string',
        'cargo' => 'required|string',
    ]);

    \App\Models\Encargado::updateOrCreate(
        ['id_user' => Auth::id()],
        [
            'area' => $request->area,
            'cargo' => $request->cargo,
        ]
    );

    return redirect('/dashboard')->with('success', 'Datos de encargado completados correctamente');
}
}
