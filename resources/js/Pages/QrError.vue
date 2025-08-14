<!-- COMPONENTE QrError.vue CORREGIDO -->
<template>
  <div class="min-h-screen bg-gradient-to-br from-red-400 to-pink-600 flex items-center justify-center p-4">
    <div class="max-w-md w-full">
      <div class="bg-white rounded-xl shadow-2xl p-8 text-center">
        <!-- Icono de error -->
        <div class="mb-6">
          <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
            <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </div>
        </div>

        <!-- Título -->
        <h1 class="text-2xl font-bold text-gray-900 mb-2">
          ¡Oops! Algo salió mal
        </h1>

        <!-- Mensaje de error -->
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
          <p class="text-red-800 font-medium">{{ mensaje }}</p>
        </div>

        <!-- Posibles causas -->
        <div class="bg-gray-50 rounded-lg p-4 mb-6 text-left">
          <h3 class="font-medium text-gray-900 mb-2">Posibles causas:</h3>
          <ul class="text-sm text-gray-600 space-y-1">
            <li v-if="!usuario_autenticado">• No has iniciado sesión</li>
            <li>• El código QR ha expirado</li>
            <li>• El código QR no es válido</li>
            <li>• No tienes permisos para registrar asistencia</li>
            <li>• Error temporal del sistema</li>
          </ul>
        </div>

        <!-- Acciones recomendadas -->
        <div class="space-y-3">
          <!-- Si no está autenticado -->
          <div v-if="!usuario_autenticado">
            <button @click="iniciarSesion"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-colors">
              🔐 Iniciar Sesión
            </button>
          </div>

          <!-- Si está autenticado -->
          <div v-else>
            <button v-if="puede_reintentar"
                    @click="reintentar"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg transition-colors">
              🔄 Reintentar
            </button>

            <button @click="irADashboard"
                    class="w-full bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-lg transition-colors">
              🏠 Ir al Dashboard
            </button>
          </div>

          <!-- Contactar soporte -->
          <button @click="contactarSoporte"
                  class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-3 px-4 rounded-lg transition-colors">
            📞 Contactar Soporte
          </button>
        </div>

        <!-- Información de ayuda -->
        <div class="mt-6 p-4 bg-blue-50 rounded-lg">
          <h4 class="font-medium text-blue-900 mb-2">💡 ¿Qué hacer ahora?</h4>
          <div class="text-sm text-blue-800 text-left space-y-1">
            <p>1. Verifica que el código QR esté activo</p>
            <p>2. Asegúrate de haber iniciado sesión</p>
            <p>3. Solicita un nuevo código al encargado</p>
            <p>4. Si el problema persiste, contacta soporte</p>
          </div>
        </div>

        <!-- Información técnica (solo en desarrollo) -->
        <div v-if="mostrarInfoTecnica" class="mt-4 p-3 bg-gray-100 rounded text-left">
          <details>
            <summary class="text-sm font-medium text-gray-700 cursor-pointer">
              Información técnica
            </summary>
            <div class="mt-2 text-xs text-gray-600">
              <p><strong>Usuario autenticado:</strong> {{ usuario_autenticado ? 'Sí' : 'No' }}</p>
              <p><strong>Puede reintentar:</strong> {{ puede_reintentar ? 'Sí' : 'No' }}</p>
              <p><strong>Timestamp:</strong> {{ new Date().toISOString() }}</p>
              <p><strong>URL actual:</strong> {{ urlActual }}</p>
            </div>
          </details>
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

<script setup>
import { router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

// Props
const props = defineProps({
  mensaje: {
    type: String,
    default: 'Ha ocurrido un error inesperado'
  },
  usuario_autenticado: {
    type: Boolean,
    default: false
  },
  puede_reintentar: {
    type: Boolean,
    default: true
  }
});

// Variables reactivas
const mostrarInfoTecnica = ref(false);
const urlActual = ref('');

// Al montar el componente, verificar si estamos en desarrollo
onMounted(() => {
  // Solo mostrar info técnica en desarrollo
  mostrarInfoTecnica.value = import.meta.env.DEV || false;

  // Obtener URL actual de forma segura
  if (typeof window !== 'undefined') {
    urlActual.value = window.location.href;
  }
});

// Funciones
const iniciarSesion = () => {
  router.get('/login');
};

const reintentar = () => {
  // Recargar la página para intentar de nuevo
  if (typeof window !== 'undefined') {
    window.location.reload();
  } else {
    router.reload();
  }
};

const irADashboard = () => {
  router.get('/dashboard');
};

const contactarSoporte = () => {
  const asunto = encodeURIComponent('Error en Sistema de Asistencias QR');
  const cuerpo = encodeURIComponent(`
Hola,

Tuve un problema al intentar registrar mi asistencia:

Error: ${props.mensaje}
Fecha: ${new Date().toLocaleString()}
URL: ${urlActual.value}

Por favor, ayúdame a resolverlo.

Gracias.
  `);

  // Cambiar por el email de soporte real
  const emailSoporte = 'soporte@tudominio.com';

  if (typeof window !== 'undefined') {
    window.location.href = `mailto:${emailSoporte}?subject=${asunto}&body=${cuerpo}`;
  }
};
</script>
