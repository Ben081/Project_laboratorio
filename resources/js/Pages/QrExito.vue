<!-- COMPONENTE QrExito.vue -->
<template>
  <div class="min-h-screen bg-gradient-to-br from-green-400 to-blue-600 flex items-center justify-center p-4">
    <div class="max-w-md w-full">
      <div class="bg-white rounded-xl shadow-2xl p-8 text-center">
        <!-- Icono de éxito -->
        <div class="mb-6">
          <div class="mx-auto w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
          </div>
        </div>

        <!-- Título -->
        <h1 class="text-2xl font-bold text-gray-900 mb-2">
          {{ yaRegistrado ? '¡Ya Registrado!' : '¡Asistencia Registrada!' }}
        </h1>

        <!-- Mensaje -->
        <p class="text-gray-600 mb-6">{{ mensaje }}</p>

        <!-- Información del usuario -->
        <div class="bg-gray-50 rounded-lg p-4 mb-6">
          <div class="space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="font-medium text-gray-700">Usuario:</span>
              <span class="text-gray-900">{{ usuario.nombre }}</span>
            </div>
            <div class="flex justify-between">
              <span class="font-medium text-gray-700">Tipo:</span>
              <span class="text-gray-900">{{ usuario.tipo }}</span>
            </div>
            <div class="flex justify-between">
              <span class="font-medium text-gray-700">Email:</span>
              <span class="text-gray-900">{{ usuario.email }}</span>
            </div>
          </div>
        </div>

        <!-- Información del QR -->
        <div class="bg-blue-50 rounded-lg p-4 mb-6">
          <div class="space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="font-medium text-blue-700">Tipo de marcado:</span>
              <span class="font-semibold"
                    :class="qr.tipo_texto === 'Entrada' ? 'text-green-600' : 'text-blue-600'">
                {{ qr.tipo_texto }}
              </span>
            </div>
            <div class="flex justify-between">
              <span class="font-medium text-blue-700">Encargado:</span>
              <span class="text-blue-900">{{ qr.encargado }}</span>
            </div>
          </div>
        </div>

        <!-- Información de la asistencia (si es nueva) -->
        <div v-if="asistencia && !yaRegistrado" class="bg-green-50 rounded-lg p-4 mb-6">
          <h3 class="font-medium text-green-800 mb-2">Detalles de la asistencia:</h3>
          <div class="space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="font-medium text-green-700">ID:</span>
              <span class="text-green-900">#{{ asistencia.id }}</span>
            </div>
            <div class="flex justify-between">
              <span class="font-medium text-green-700">Tipo:</span>
              <span class="text-green-900">{{ asistencia.tipo_texto }}</span>
            </div>
            <div class="flex justify-between">
              <span class="font-medium text-green-700">Fecha:</span>
              <span class="text-green-900">{{ asistencia.fecha_formateada }}</span>
            </div>
            <div class="flex justify-between">
              <span class="font-medium text-green-700">Hora:</span>
              <span class="text-green-900">{{ asistencia.hora }}</span>
            </div>
          </div>
        </div>

        <!-- Botones de acción -->
        <div class="space-y-3">
          <button @click="irADashboard"
                  class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg transition-colors">
            🏠 Ir al Dashboard
          </button>

          <button @click="verMisAsistencias"
                  class="w-full bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-lg transition-colors">
            📋 Ver Mis Asistencias
          </button>
        </div>

        <!-- Información adicional -->
        <div class="mt-6 p-4 bg-yellow-50 rounded-lg">
          <p class="text-xs text-yellow-800">
            💡 <strong>Tip:</strong> Guarda este enlace si necesitas volver a escanearlo más tarde.
          </p>
        </div>
      </div>

      <!-- Footer -->
      <div class="mt-6 text-center">
        <p class="text-white text-sm opacity-75">
          Sistema de Asistencias QR
        </p>
      </div>
    </div>
  </div>
</template>

<script>
import { router } from '@inertiajs/vue3';

export default {
  props: {
    mensaje: String,
    yaRegistrado: Boolean,
    qr: Object,
    usuario: Object,
    asistencia: Object,
  },

  setup() {
    const irADashboard = () => {
      router.get(route('dashboard'));
    };

    const verMisAsistencias = () => {
      router.get(route('asistencias.mis'));
    };

    return {
      irADashboard,
      verMisAsistencias
    };
  }
};
</script>
