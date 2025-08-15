<!-- COMPONENTE QrShow.vue -->
<!-- <template>
  <div class="min-h-screen bg-gray-100">
    <header class="bg-white shadow">
      <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center">
          <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Código QR - {{ qr.tipo_texto }}
          </h2>
          <button @click="$inertia.get(route('qr.index'))"
                  class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
            Volver
          </button>
        </div>
      </div>
    </header>

    <div class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-6">
              <div class="text-center mb-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Código QR</h3>

                <div class="mb-4">
                  <span v-if="qr.esta_vigente"
                        class="px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                    🟢 Activo
                  </span>
                  <span v-else
                        class="px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                    🔴 Expirado/Inactivo
                  </span>
                </div>

                <div v-if="qr.qr_svg"
                     v-html="qr.qr_svg"
                     class="mb-6 flex justify-center">
                </div>

                <div class="bg-gray-50 p-3 rounded-lg mb-4">
                  <p class="text-sm text-gray-600 mb-2">URL para escanear:</p>
                  <div class="flex items-center space-x-2">
                    <input :value="qr.url_qr"
                           readonly
                           class="flex-1 text-xs bg-white border rounded px-2 py-1 text-gray-700">
                    <button @click="copiarUrl"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs px-3 py-1 rounded">
                      Copiar
                    </button>
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-4 text-sm">
                  <div class="bg-gray-50 p-3 rounded">
                    <p class="font-medium text-gray-900">Tipo</p>
                    <p class="text-gray-600">{{ qr.tipo_texto }}</p>
                  </div>
                  <div class="bg-gray-50 p-3 rounded">
                    <p class="font-medium text-gray-900">Duración</p>
                    <p class="text-gray-600">{{ qr.duracion_minutos }} min</p>
                  </div>
                  <div class="bg-gray-50 p-3 rounded">
                    <p class="font-medium text-gray-900">Generado</p>
                    <p class="text-gray-600">{{ qr.generado_at }}</p>
                  </div>
                  <div class="bg-gray-50 p-3 rounded">
                    <p class="font-medium text-gray-900">Expira</p>
                    <p class="text-gray-600">{{ qr.expira_at }}</p>
                  </div>
                </div>

                <div v-if="qr.esta_vigente" class="mt-4">
                  <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                    <p class="text-sm font-medium text-blue-900">⏰ Tiempo restante</p>
                    <p class="text-lg font-bold text-blue-700">{{ tiempoRestanteFormateado }}</p>
                  </div>
                </div>

                <div class="mt-6">
                  <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4">
                    <p class="text-sm font-medium text-indigo-900 mb-2">📊 Estadísticas</p>
                    <div class="grid grid-cols-1 gap-2">
                      <p class="text-indigo-700">
                        <strong>{{ qr.total_asistencias }}</strong> asistencias registradas
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">
                Asistencias Registradas ({{ asistencias.length }})
              </h3>

              <div v-if="asistencias.length === 0"
                   class="text-center py-8 text-gray-500">
                <div class="text-4xl mb-2">📋</div>
                <p>No hay asistencias registradas aún</p>
              </div>

              <div v-else class="space-y-4 max-h-96 overflow-y-auto">
                <div v-for="asistencia in asistencias"
                     :key="asistencia.id"
                     class="border rounded-lg p-4 hover:bg-gray-50">

                  <div class="flex justify-between items-start mb-2">
                    <div class="font-medium text-gray-900">
                      {{ asistencia.usuario_nombre }}
                    </div>
                    <span class="text-xs px-2 py-1 rounded"
                          :class="asistencia.tipo_texto === 'Entrada'
                            ? 'bg-green-100 text-green-800'
                            : 'bg-blue-100 text-blue-800'">
                      {{ asistencia.tipo_texto }}
                    </span>
                  </div>

                  <div class="text-sm text-gray-600 space-y-1">
                    <p>
                      <span class="inline-flex items-center">
                        📧 {{ asistencia.usuario_email }}
                      </span>
                    </p>
                    <p>
                      <span class="inline-flex items-center">
                        🕒 {{ asistencia.marcado }}
                      </span>
                    </p>
                    <p>
                      <span class="inline-flex items-center">
                        <span :class="asistencia.estado_texto === 'Válido'
                          ? 'text-green-600'
                          : 'text-red-600'">
                          {{ asistencia.estado_texto === 'Válido' ? '✅' : '❌' }}
                          {{ asistencia.estado_texto }}
                        </span>
                      </span>
                    </p>
                  </div>
                </div>
              </div>
              <div v-if="qr.esta_vigente" class="mt-4 text-center">
                <button @click="actualizarAsistencias"
                        :disabled="actualizando"
                        class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 text-white text-sm py-2 px-4 rounded">
                  <span v-if="actualizando">🔄 Actualizando...</span>
                  <span v-else>🔄 Actualizar</span>
                </button>
                <p class="text-xs text-gray-500 mt-1">
                  Última actualización: {{ ultimaActualizacion }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { router } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

export default {
  props: {
    qr: Object,
    asistencias: Array,
  },

  setup(props) {
    const actualizando = ref(false);
    const ultimaActualizacion = ref('');
    const tiempoRestante = ref(props.qr.tiempo_restante);
    let intervalo = null;

    const tiempoRestanteFormateado = computed(() => {
      if (tiempoRestante.value <= 0) return 'Expirado';

      const horas = Math.floor(tiempoRestante.value / 60);
      const minutos = tiempoRestante.value % 60;

      if (horas > 0) {
        return `${horas}h ${minutos}m`;
      }
      return `${minutos}m`;
    });

    const actualizarTiempo = () => {
      if (tiempoRestante.value > 0) {
        tiempoRestante.value--;
      }
    };

    const copiarUrl = async () => {
      try {
        await navigator.clipboard.writeText(props.qr.url_qr);
        alert('URL copiada al portapapeles');
      } catch (error) {
        console.error('Error al copiar:', error);
        const textArea = document.createElement('textarea');
        textArea.value = props.qr.url_qr;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        alert('URL copiada al portapapeles');
      }
    };

    const actualizarAsistencias = () => {
      actualizando.value = true;
      router.reload({
        only: ['asistencias', 'qr'],
        onFinish: () => {
          actualizando.value = false;
          ultimaActualizacion.value = new Date().toLocaleTimeString('es-ES');
        }
      });
    };

    onMounted(() => {
      ultimaActualizacion.value = new Date().toLocaleTimeString('es-ES');

      if (props.qr.esta_vigente) {
        intervalo = setInterval(actualizarTiempo, 60000);
      }
    });

    onUnmounted(() => {
      if (intervalo) {
        clearInterval(intervalo);
      }
    });

    return {
      actualizando,
      ultimaActualizacion,
      tiempoRestanteFormateado,
      copiarUrl,
      actualizarAsistencias
    };
  }
};
</script> -->

<template>
  <!-- QrShow -->
  <Teleport to="body">
    <div
      v-if="visible"
      class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4"
      @click.self="cerrarModal"
    >
      <div class="relative bg-white rounded-lg shadow-xl max-w-6xl w-full max-h-[90vh] overflow-hidden">

        <!-- Header del Modal -->
        <div class="bg-white border-b px-6 py-4 flex justify-between items-center">
          <h2 class="text-xl font-semibold text-gray-800">
            Código QR - {{ qr?.tipo_texto || 'Cargando...' }}
          </h2>
          <button
            @click="cerrarModal"
            class="text-gray-400 hover:text-gray-600 text-2xl font-bold transition-colors"
          >
            ×
          </button>
        </div>

        <!-- Contenido del Modal -->
        <div class="p-6 overflow-y-auto max-h-[80vh]">

          <!-- Debug info (solo para desarrollo) -->
          <div v-if="showDebug" class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-4">
            <h3 class="font-bold text-yellow-800">Debug Info:</h3>
            <pre class="text-xs text-yellow-700 mt-2">{{ JSON.stringify({ qr, asistencias }, null, 2) }}</pre>
          </div>

          <!-- Loading State -->
          <div v-if="cargando" class="text-center py-12">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600 mx-auto mb-4"></div>
            <p class="text-gray-600">Cargando código QR...</p>
          </div>

          <!-- Error State -->
          <div v-else-if="error" class="text-center py-12">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
              ❌
            </div>
            <p class="text-gray-500 text-lg mb-4">{{ error }}</p>
            <button @click="reintentar" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
              Reintentar
            </button>
          </div>

          <!-- Sin datos -->
          <div v-else-if="!qr" class="text-center py-12">
            <div class="mx-auto w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
              ❌
            </div>
            <p class="text-gray-500 text-lg mb-4">No se pudieron cargar los datos del código QR</p>
          </div>

          <!-- Contenido Principal -->
          <div v-else class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Panel del Código QR -->
            <div class="bg-gray-50 rounded-lg p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-6 text-center">Código QR</h3>

              <!-- Estado del QR -->
              <div class="flex justify-center mb-4">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                      :class="estaVigente ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'">
                  <div class="w-2 h-2 rounded-full mr-2"
                       :class="estaVigente ? 'bg-green-400' : 'bg-red-400'"></div>
                  {{ estaVigente ? 'Activo' : 'Expirado' }}
                </span>
              </div>

              <!-- QR Code Visual -->
              <div class="flex justify-center mb-6">
                <div class="p-4 bg-white border-2 border-gray-200 rounded-lg shadow-inner">
                  <!-- Debug del QR SVG -->
                  <div v-if="!qr.qr_svg" class="w-72 h-72 bg-red-100 flex items-center justify-center rounded border-2 border-red-300">
                    <div class="text-center">
                      <p class="text-red-600 font-bold">❌ No QR SVG</p>
                      <p class="text-red-500 text-sm">qr_svg está vacío o undefined</p>
                    </div>
                  </div>

                  <div v-else-if="typeof qr.qr_svg !== 'string'" class="w-72 h-72 bg-yellow-100 flex items-center justify-center rounded border-2 border-yellow-300">
                    <div class="text-center">
                      <p class="text-yellow-600 font-bold">⚠️ Tipo incorrecto</p>
                      <p class="text-yellow-500 text-sm">qr_svg no es string: {{ typeof qr.qr_svg }}</p>
                    </div>
                  </div>

                  <div v-else>
                    <div v-html="qr.qr_svg" class="qr-code"></div>
                  </div>
                </div>
              </div>

              <!-- URL para escanear -->
              <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">URL para escanear:</label>
                <div class="flex">
                  <input :value="qr.url_qr || generateQrUrl(qr.token || qr.id)"
                         readonly
                         class="flex-1 border-gray-300 rounded-l-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-gray-50">
                  <button @click="copiarUrl"
                          class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-r-md text-sm font-medium transition-colors">
                    {{ urlCopiada ? '✓ Copiado' : 'Copiar' }}
                  </button>
                </div>
              </div>

              <!-- Información del QR -->
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="font-medium text-gray-700">Tipo:</span>
                  <p class="text-gray-900">{{ qr.tipo_texto || (qr.tipo_qr === 1 ? 'Entrada' : 'Salida') }}</p>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Duración:</span>
                  <p class="text-gray-900">{{ qr.duracion_minutos || 'N/A' }} minutos</p>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Generado:</span>
                  <p class="text-gray-900">{{ formatearFecha(qr.generado_at) }}</p>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Expira:</span>
                  <p class="text-gray-900">{{ formatearFecha(qr.expira_at) }}</p>
                </div>
              </div>

              <!-- Botón de debug -->
              <!-- <div class="mt-4 text-center">
                <button @click="toggleDebug"
                        class="text-xs bg-yellow-500 hover:bg-yellow-600 text-white px-2 py-1 rounded transition-colors">
                  {{ showDebug ? 'Ocultar' : 'Mostrar' }} Debug
                </button>
              </div> -->
            </div>

            <!-- Panel de Asistencias -->
            <div class="bg-gray-50 rounded-lg p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">
                Asistencias Registradas ({{ asistencias?.length || 0 }})
              </h3>

              <div v-if="!asistencias || asistencias.length === 0" class="text-center py-12">
                <div class="mx-auto w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                  📋
                </div>
                <p class="text-gray-500 text-lg">No hay asistencias registradas aún</p>
              </div>

              <div v-else class="space-y-4 max-h-96 overflow-y-auto">
                <div v-for="asistencia in asistencias" :key="asistencia.id"
                     class="border rounded-lg p-4 bg-white hover:bg-gray-50 transition-colors">

                  <div class="flex justify-between items-start mb-2">
                    <h4 class="font-medium text-gray-900">
                      {{ asistencia.user_name || asistencia.usuario_nombre }}
                    </h4>
                    <span class="text-xs text-gray-500">
                      {{ asistencia.timestamp_formatted || asistencia.marcado || formatearFecha(asistencia.timestamp || asistencia.created_at) }}
                    </span>
                  </div>

                  <div class="flex justify-between items-center">
                    <p class="text-sm text-gray-600">
                      {{ asistencia.user_email || asistencia.usuario_email }}
                    </p>
                    <div class="flex items-center space-x-2">
                      <span class="px-2 py-1 text-xs rounded-full"
                            :class="getTipoAsistenciaClass(asistencia)">
                        {{ asistencia.tipo_usuario_texto || asistencia.tipo_texto || getTipoUsuarioTexto(asistencia.tipo_usuario) }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer del Modal -->
        <div class="bg-gray-50 px-6 py-4 flex justify-between items-center border-t">
          <div class="flex space-x-3">
            <button
              v-if="qr && qr.activo && estaVigente"
              @click="desactivarQr"
              class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded transition-colors"
            >
              Desactivar QR
            </button>
          </div>

          <button
            @click="cerrarModal"
            class="bg-gray-600 hover:bg-gray-700 text-white font-medium py-2 px-4 rounded transition-colors"
          >
            Cerrar
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';

// Props
const props = defineProps({
  visible: { type: Boolean, default: false },
  qrId: { type: [String, Number], default: null }
});

// Emits
const emit = defineEmits(['close', 'qr-desactivado']);

// Estado reactivo
const urlCopiada = ref(false);
const showDebug = ref(false);
const cargando = ref(false);
const error = ref(null);
const qrData = ref(null);
const asistenciasData = ref([]);

// Computed
const qr = computed(() => qrData.value);
const asistencias = computed(() => asistenciasData.value);

const estaVigente = computed(() => {
  if (!qr.value) return false;
  const ahora = new Date();
  const expira = new Date(qr.value.expira_at);
  return qr.value.activo && expira > ahora;
});

// Watchers
watch(() => props.visible, (newVal) => {
  if (newVal && props.qrId) {
    cargarDatosQr(props.qrId);
  }
});

// Función para obtener el token CSRF
const getCsrfToken = () => {
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  return token;
};

// Métodos
const cargarDatosQr = async (id) => {
  if (!id) return;

  console.log('🔍 Cargando datos del QR:', id);
  cargando.value = true;
  error.value = null;
  qrData.value = null;
  asistenciasData.value = [];

  try {
    const token = getCsrfToken();
    let response;
    let data;

    // Headers comunes para todas las peticiones
    const headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    };

    // Agregar CSRF token si está disponible
    if (token) {
      headers['X-CSRF-TOKEN'] = token;
    }

    // Intento 1: Ruta API estándar
    try {
      console.log('Intentando /api/qrs/' + id);
      response = await fetch(`/api/qrs/${id}`, {
        method: 'GET',
        headers,
        credentials: 'same-origin'
      });

      if (response.ok) {
        data = await response.json();
        console.log('✅ Datos cargados desde /api/qrs:', data);

        // Procesar los datos según la estructura de respuesta
        if (data.qr) {
          qrData.value = data.qr;
          asistenciasData.value = data.asistencias || [];
        } else if (data.data) {
          qrData.value = data.data;
          asistenciasData.value = data.asistencias || [];
        } else {
          qrData.value = data;
          asistenciasData.value = [];
        }
        return;
      }
    } catch (e) {
      console.log('❌ Ruta /api/qrs no disponible:', e.message);
    }

    // Intento 2: Ruta web estándar con JSON
    try {
      console.log('Intentando /qrs/' + id);
      response = await fetch(`/qrs/${id}`, {
        method: 'GET',
        headers,
        credentials: 'same-origin'
      });

      if (response.ok) {
        data = await response.json();
        console.log('✅ Datos cargados desde /qrs:', data);

        if (data.qr) {
          qrData.value = data.qr;
          asistenciasData.value = data.asistencias || [];
        } else {
          qrData.value = data;
          asistenciasData.value = [];
        }
        return;
      }
    } catch (e) {
      console.log('❌ Ruta /qrs no disponible:', e.message);
    }

    // Intento 3: Ruta original con JSON
    try {
      console.log('Intentando /qr/mostrar/' + id);
      response = await fetch(`/qr/mostrar/${id}`, {
        method: 'GET',
        headers,
        credentials: 'same-origin'
      });

      if (response.ok) {
        data = await response.json();
        console.log('✅ Datos cargados desde /qr/mostrar:', data);

        // Esta ruta probablemente devuelve la estructura esperada
        if (data.qrSeleccionado) {
          qrData.value = data.qrSeleccionado.qr;
          asistenciasData.value = data.qrSeleccionado.asistencias || [];
        } else if (data.qr) {
          qrData.value = data.qr;
          asistenciasData.value = data.asistencias || [];
        } else {
          qrData.value = data;
          asistenciasData.value = [];
        }
        return;
      }
    } catch (e) {
      console.log('❌ Ruta /qr/mostrar no disponible:', e.message);
    }

    // Si llegamos aquí, ninguna ruta funcionó
    throw new Error(`No se pudo cargar el QR ${id}. Código de respuesta: ${response?.status || 'desconocido'}`);

  } catch (err) {
    console.error('❌ Error cargando QR:', err);
    error.value = err.message || 'Error al cargar los datos del código QR';
    qrData.value = null;
    asistenciasData.value = [];
  } finally {
    cargando.value = false;
  }
};

const reintentar = () => {
  if (props.qrId) {
    cargarDatosQr(props.qrId);
  }
};

const cerrarModal = () => {
  emit('close');
  // Limpiar datos al cerrar
  qrData.value = null;
  asistenciasData.value = [];
  error.value = null;
};

const desactivarQr = async () => {
  if (!qr.value || !confirm('¿Estás seguro de desactivar este código QR?')) return;

  try {
    const token = getCsrfToken();
    const headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    };

    if (token) {
      headers['X-CSRF-TOKEN'] = token;
    }

    const response = await fetch(`/qr/desactivar/${qr.value.id}`, {
      method: 'POST',
      headers,
      credentials: 'same-origin',
      body: JSON.stringify({})
    });

    if (response.ok) {
      console.log('✅ QR desactivado exitosamente');
      emit('qr-desactivado', qr.value.id);
      cerrarModal();
    } else {
      throw new Error(`Error ${response.status}: ${response.statusText}`);
    }
  } catch (err) {
    console.error('❌ Error al desactivar QR:', err);
    alert('Error al desactivar el código QR: ' + err.message);
  }
};

const copiarUrl = async () => {
  const url = qr.value?.url_qr || generateQrUrl(qr.value?.token || qr.value?.id);
  if (!url) return;

  try {
    await navigator.clipboard.writeText(url);
    urlCopiada.value = true;
    setTimeout(() => {
      urlCopiada.value = false;
    }, 2000);
  } catch (err) {
    console.error('Error copiando URL:', err);
  }
};

const toggleDebug = () => {
  showDebug.value = !showDebug.value;
};

const generateQrUrl = (token) => {
  if (!token) return 'URL no disponible';
  return `${window.location.origin}/qr/${token}`;
};

const formatearFecha = (fecha) => {
  if (!fecha) return 'N/A';
  return new Date(fecha).toLocaleString('es-ES');
};

const getTipoAsistenciaClass = (asistencia) => {
  const tipo = asistencia.tipo_usuario || asistencia.tipo_texto;
  if (tipo === 'Entrada' || tipo === 'entrada') return 'bg-green-100 text-green-800';
  if (tipo === 'Salida' || tipo === 'salida') return 'bg-blue-100 text-blue-800';
  if (tipo === 'Estudiante' || tipo === 'estudiante') return 'bg-blue-100 text-blue-800';
  if (tipo === 'Externo' || tipo === 'externo') return 'bg-purple-100 text-purple-800';
  return 'bg-gray-100 text-gray-800';
};

const getTipoUsuarioTexto = (tipo) => {
  const tipos = {
    0: 'Administrador',
    1: 'Estudiante',
    2: 'Externo',
    3: 'Encargado'
  };
  return tipos[tipo] || 'Desconocido';
};

// Debug al montar
onMounted(() => {
  console.log('🔍 QrShow Modal mounted');
});
</script>

<style scoped>
.qr-code :deep(svg) {
  max-width: 300px;
  max-height: 300px;
  width: 100%;
  height: auto;
}

/* Animaciones del modal */
.modal-enter-active, .modal-leave-active {
  transition: opacity 0.3s ease;
}
.modal-enter-from, .modal-leave-to {
  opacity: 0;
}
</style>
