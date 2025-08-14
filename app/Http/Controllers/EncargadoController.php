<?php

namespace App\Http\Controllers;

use App\Models\Encargado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EncargadoController extends Controller
{
    /**
     * Verificar si el encargado necesita completar sus datos
     * Esta función se usa en el dashboard para decidir si mostrar el modal
     * @return bool
     */
    public function necesitaCompletarDatos()
    {
        $user = Auth::user();

        // Solo para usuarios tipo 3 (encargados)
        if ($user->tipo !== 3) {
            Log::info('🚫 Usuario no es encargado, tipo: ' . $user->tipo);
            return false;
        }

        Log::info('🔍 Verificando datos de encargado para usuario ID: ' . $user->id);

        // 🔥 BUSCAR EN LA TABLA ENCARGADOS
        $encargado = Encargado::where('id_user', $user->id)->first();

        if (!$encargado) {
            Log::info('📝 Encargado no existe en tabla encargados, necesita crear registro');
            return true; // Necesita completar datos
        }

        // Si existe, verificar si tiene datos completos
        $datosCompletos = $encargado->tieneDataCompleta();
        Log::info('📊 Datos completos: ' . ($datosCompletos ? 'SÍ' : 'NO'));
        Log::info('   - Area: ' . ($encargado->area ?? 'NULL'));
        Log::info('   - Cargo: ' . ($encargado->cargo ?? 'NULL'));

        return !$datosCompletos; // true si necesita completar, false si ya está completo
    }

    /**
     * 🔥 FUNCIÓN PRINCIPAL - Crear/Completar datos del encargado
     * Esta es la función que se llama cuando el usuario envía el modal
     */
    public function completarDatos(Request $request)
{
    Log::info('📋 === COMPLETANDO DATOS DE ENCARGADO ===');
    Log::info('Usuario ID: ' . Auth::id());
    Log::info('Datos recibidos: ' . json_encode($request->all()));

    try {
        // Validar datos
        $this->validarDatosEncargado($request);

        DB::beginTransaction();

        // Verificar que el usuario sea tipo encargado
        $user = Auth::user();
        if ($user->tipo !== 3) {
            Log::error('❌ Usuario no es encargado, tipo: ' . $user->tipo);
            return redirect()->back()->withErrors(['error' => 'Usuario no autorizado para esta operación']);
        }

        // 🔥 **CREAR EL REGISTRO EN LA TABLA ENCARGADOS**
        $encargado = Encargado::updateOrCreate(
            ['id_user' => $user->id],
            [
                'area' => trim($request->area),
                'cargo' => trim($request->cargo),
            ]
        );

        Log::info('✅ Encargado creado/actualizado exitosamente');
        Log::info('📊 Datos guardados:');
        Log::info('   - ID: ' . $encargado->id);
        Log::info('   - User_ID: ' . $encargado->id_user);
        Log::info('   - Area: ' . $encargado->area);
        Log::info('   - Cargo: ' . $encargado->cargo);
        Log::info('   - Datos completos: ' . ($encargado->tieneDataCompleta() ? 'SÍ' : 'NO'));

        DB::commit();

        // 🔥 LIMPIAR SESSIONS DEL MODAL
        session()->forget(['mostrar_modal_encargado', 'encargado_datos_incompletos']);
        Log::info('🗑️ Sessions de modal eliminadas');

        // ❌ ELIMINAR ESTA PARTE - NO USAR JSON CON INERTIA:
        /*
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Datos de encargado completados correctamente',
                'data' => [...]
            ]);
        }
        */

        // ✅ SIEMPRE USAR REDIRECT CON INERTIA:
        return redirect()->route('dashboard')->with('success', 'Datos de encargado completados correctamente');

    } catch (ValidationException $e) {
        Log::warning('⚠️ Error de validación: ' . json_encode($e->errors()));

        // ❌ NO USAR JSON:
        // return response()->json(['success' => false, ...], 422);

        // ✅ USAR REDIRECT:
        return redirect()->back()->withErrors($e->errors())->withInput();

    } catch (\Exception $e) {
        DB::rollback();
        Log::error('❌ Error al completar datos de encargado: ' . $e->getMessage());
        Log::error('Stack trace: ' . $e->getTraceAsString());

        // ❌ NO USAR JSON:
        // return response()->json(['success' => false, ...], 500);

        // ✅ USAR REDIRECT:
        return redirect()->back()
            ->withErrors(['error' => 'Error al guardar los datos: ' . $e->getMessage()])
            ->withInput();
    }
}

    /**
     * Validar datos del encargado con reglas más estrictas
     */
    private function validarDatosEncargado(Request $request)
    {
        $request->validate([
            'area' => [
                'required',
                'string',
                'min:2',
                'max:255',
                'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\-\.]+$/'
            ],
            'cargo' => [
                'required',
                'string',
                'min:2',
                'max:255',
                'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\-\.]+$/'
            ],
        ], [
            'area.required' => 'El área es obligatoria',
            'area.string' => 'El área debe ser texto válido',
            'area.min' => 'El área debe tener al menos 2 caracteres',
            'area.max' => 'El área no puede exceder 255 caracteres',
            'area.regex' => 'El área solo puede contener letras, espacios, guiones y puntos',

            'cargo.required' => 'El cargo es obligatorio',
            'cargo.string' => 'El cargo debe ser texto válido',
            'cargo.min' => 'El cargo debe tener al menos 2 caracteres',
            'cargo.max' => 'El cargo no puede exceder 255 caracteres',
            'cargo.regex' => 'El cargo solo puede contener letras, espacios, guiones y puntos',
        ]);
    }

    /**
     * Obtener datos del encargado actual
     */
    public function obtenerDatos()
    {
        try {
            $user = Auth::user();

            if ($user->tipo !== 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no es encargado'
                ], 403);
            }

            $encargado = Encargado::where('id_user', $user->id)->first();

            return response()->json([
                'success' => true,
                'data' => $encargado ? [
                    'id' => $encargado->id,
                    'area' => $encargado->area,
                    'cargo' => $encargado->cargo,
                    'datos_completos' => $encargado->tieneDataCompleta(),
                    'created_at' => $encargado->created_at,
                    'updated_at' => $encargado->updated_at
                ] : null
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error al obtener datos de encargado: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los datos'
            ], 500);
        }
    }

    /**
     * Verificar estado de completitud de datos (para AJAX)
     */
    public function verificarCompletitud()
    {
        try {
            $user = Auth::user();

            if ($user->tipo !== 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no es encargado',
                    'es_encargado' => false
                ]);
            }

            $necesitaCompletar = $this->necesitaCompletarDatos();

            return response()->json([
                'success' => true,
                'es_encargado' => true,
                'necesita_completar' => $necesitaCompletar,
                'datos_completos' => !$necesitaCompletar
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error al verificar completitud: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al verificar el estado'
            ], 500);
        }
    }

    /**
     * Listar todos los encargados (para administración)
     */
    /* public function index()
    {
        try {
            Log::info('📋 Listando encargados...');

            $encargados = Encargado::with('user:id,name,apellido_paterno,apellido_materno,email')
                                  ->get()
                                  ->map(function ($encargado) {
                                      return [
                                          'id' => $encargado->id,
                                          'area' => $encargado->area,
                                          'cargo' => $encargado->cargo,
                                          'datos_completos' => $encargado->tieneDataCompleta(),
                                          'created_at' => $encargado->created_at,
                                          'updated_at' => $encargado->updated_at,
                                          'usuario' => [
                                              'id' => $encargado->user->id,
                                              'nombre_completo' => trim($encargado->user->name . ' ' .
                                                                       $encargado->user->apellido_paterno . ' ' .
                                                                       $encargado->user->apellido_materno),
                                              'email' => $encargado->user->email,
                                          ]
                                      ];
                                  });

            return response()->json([
                'success' => true,
                'data' => $encargados
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error al listar encargados: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener la lista'
            ], 500);
        }
    }
 */


    /**
     * Eliminar registro de encargado (solo para admin)
     */
    /* public function destroy($id)
    {
        try {
            $encargado = Encargado::findOrFail($id);

            Log::info('🗑️ Eliminando encargado ID: ' . $id);
            Log::info('📊 Datos: Area=' . $encargado->area . ', Cargo=' . $encargado->cargo);

            $encargado->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro de encargado eliminado correctamente'
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error al eliminar encargado: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el registro'
            ], 500);
        }
    } */
}
