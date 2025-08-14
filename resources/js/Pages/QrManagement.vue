<!-- QrManagement.vue -->
<!-- <template>
  <div class="space-y-6">

    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
      <div class="p-6">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-medium text-gray-900">Generar Nuevo Código QR</h3>
        </div>

        <form @submit.prevent="generarQr" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            <div>
              <label class="block text-sm font-medium text-gray-700">Tipo de QR</label>
              <select
                v-model="form.tipo_qr"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
              >
                <option value="">Seleccionar tipo</option>
                <option value="1">Entrada</option>
                <option value="2">Salida</option>
              </select>
              <span v-if="errors.tipo_qr" class="text-red-500 text-sm">{{ errors.tipo_qr }}</span>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Duración (minutos)</label>
              <input
                v-model.number="form.duracion_minutos"
                type="number"
                min="1"
                max="1440"
                placeholder="60"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
              />
              <span v-if="errors.duracion_minutos" class="text-red-500 text-sm">{{ errors.duracion_minutos }}</span>
            </div>

            <div class="flex items-end">
              <button
                type="submit"
                :disabled="generando"
                class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
              >
                <span v-if="generando">Generando...</span>
                <span v-else>Generar QR</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
      <div class="p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">
          Códigos QR Activos ({{ qrsActivos.length }})
        </h3>

        <div v-if="qrsActivos.length === 0" class="text-center py-8 text-gray-500">
          No hay códigos QR activos
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="qr in qrsActivos"
            :key="qr.id"
            class="border rounded-lg p-4 hover:shadow-md transition-shadow"
          >
            <div class="flex justify-between items-start mb-2">
              <span
                class="text-sm font-medium px-2 py-1 rounded"
                :class="qr.tipo_qr === 1 ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'"
              >
                {{ qr.tipo_qr === 1 ? 'Entrada' : 'Salida' }}
              </span>
              <span class="text-xs text-gray-500">
                {{ formatearTiempoRestante(qr.expira_at) }}
              </span>
            </div>

            <div class="space-y-2 text-sm text-gray-600">
              <p><strong>Duración:</strong> {{ qr.duracion_minutos }} min</p>
              <p><strong>Expira:</strong> {{ formatearFecha(qr.expira_at) }}</p>
              <p><strong>Asistencias:</strong> {{ qr.asistencias_count || 0 }}</p>
            </div>

            <div class="mt-4 flex space-x-2">
              <button
                @click="verQr(qr.id)"
                class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-xs py-2 px-3 rounded"
              >
                Ver QR
              </button>
              <button
                @click="desactivarQr(qr.id)"
                class="bg-red-600 hover:bg-red-700 text-white text-xs py-2 px-3 rounded"
              >
                Desactivar
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
      <div class="p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">
          Códigos QR Expirados (Últimos 10)
        </h3>

        <div v-if="qrsExpirados.length === 0" class="text-center py-8 text-gray-500">
          No hay códigos QR expirados
        </div>

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Generado</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiró</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Asistencias</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="qr in qrsExpirados" :key="qr.id">
                <td class="px-6 py-4 whitespace-nowrap">
                  <span
                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                    :class="qr.tipo_qr === 1 ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'"
                  >
                    {{ qr.tipo_qr === 1 ? 'Entrada' : 'Salida' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatearFecha(qr.generado_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatearFecha(qr.expira_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ qr.asistencias_count || 0 }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div
      v-if="qrModal.visible"
      class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
    >
      <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Código QR</h3>
          <div v-if="qrModal.qr_svg" v-html="qrModal.qr_svg" class="mb-4"></div>
          <div class="text-sm text-gray-600 mb-4">
            <p><strong>Tipo:</strong> {{ qrModal.tipo_texto }}</p>
            <p><strong>Expira:</strong> {{ formatearFecha(qrModal.expira_at) }}</p>
            <p><strong>Tiempo restante:</strong> {{ qrModal.tiempo_restante }} min</p>
          </div>
          <button
            @click="cerrarModal"
            class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
          >
            Cerrar
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3';
import { ref, reactive } from 'vue';

const props = defineProps({
  qrsActivos: { type: Array, default: () => [] },
  qrsExpirados: { type: Array, default: () => [] },
  errors: { type: Object, default: () => ({}) }
});

const emit = defineEmits(['qr-generado', 'qr-desactivado', 'ver-qr']);

const generando = ref(false);
const form = reactive({ tipo_qr: '', duracion_minutos: 60 });
const qrModal = reactive({
  visible: false,
  qr_svg: '',
  tipo_texto: '',
  expira_at: '',
  tiempo_restante: 0
});

const generarQr = async () => {
  if (!form.tipo_qr || !form.duracion_minutos) {
    alert('Por favor completa todos los campos');
    return;
  }
  generando.value = true;

  router.post('/qr/generar', form, {
    onSuccess: (page) => {
      console.log('✅ QR generado exitosamente');
      form.tipo_qr = '';
      form.duracion_minutos = 60;
      emit('qr-generado', page.props.qrGenerado);

      if (page.props.qrGenerado) {
        Object.assign(qrModal, {
          visible: true,
          qr_svg: page.props.qrGenerado.qr_svg,
          tipo_texto: page.props.qrGenerado.tipo_texto,
          expira_at: page.props.qrGenerado.expira_at,
          tiempo_restante: page.props.qrGenerado.tiempo_restante
        });
      }
    },
    onError: (errors) => {
      console.error('❌ Error al generar QR:', errors);
      alert(typeof errors === 'string' ? 'Error: ' + errors : errors.message || 'Error al generar el código QR');
    },
    onFinish: () => { generando.value = false; }
  });
};

const verQr = (id) => emit('ver-qr', id);

const desactivarQr = (id) => {
  if (!confirm('¿Estás seguro de desactivar este código QR?')) return;
  router.post(`/qr/desactivar/${id}`, {}, {
    onSuccess: () => {
      console.log('✅ QR desactivado exitosamente');
      emit('qr-desactivado', id);
    },
    onError: (errors) => {
      console.error('❌ Error al desactivar QR:', errors);
      alert('Error al desactivar el código QR');
    }
  });
};

const cerrarModal = () => {
  Object.assign(qrModal, { visible: false, qr_svg: '', tipo_texto: '', expira_at: '', tiempo_restante: 0 });
};

const formatearFecha = (fecha) => fecha ? new Date(fecha).toLocaleString('es-ES') : 'N/A';

const formatearTiempoRestante = (expiraAt) => {
  if (!expiraAt) return 'N/A';
  const diff = new Date(expiraAt) - new Date();
  if (diff <= 0) return 'Expirado';
  const minutos = Math.floor(diff / 60000);
  return minutos < 60 ? `${minutos}m restantes` : `${Math.floor(minutos / 60)}h ${minutos % 60}m restantes`;
};
</script>
 -->
<!-- QrManagement.vue -->
<!-- QrManagement.vue -->
<template>
  <div class="space-y-6">
    <!-- Botón para generar nuevo QR -->
    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
      <div class="p-6">
        <div class="flex justify-between items-center mb-4">
          <h3 class="text-lg font-medium text-gray-900">Generar Nuevo Código QR</h3>
        </div>

        <form @submit.prevent="generarQr" class="space-y-4">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Tipo de QR -->
            <div>
              <label class="block text-sm font-medium text-gray-700">Tipo de QR</label>
              <select
                v-model="form.tipo_qr"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
              >
                <option value="">Seleccionar tipo</option>
                <option value="1">Entrada</option>
                <option value="2">Salida</option>
              </select>
              <span v-if="errors.tipo_qr" class="text-red-500 text-sm">{{ errors.tipo_qr }}</span>
            </div>

            <!-- Duración -->
            <div>
              <label class="block text-sm font-medium text-gray-700">Duración (minutos)</label>
              <input
                v-model.number="form.duracion_minutos"
                type="number"
                min="1"
                max="1440"
                placeholder="60"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
              />
              <span v-if="errors.duracion_minutos" class="text-red-500 text-sm">{{ errors.duracion_minutos }}</span>
            </div>

            <!-- Botón generar -->
            <div class="flex items-end">
              <button
                type="submit"
                :disabled="generando"
                class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline transition-colors"
              >
                <span v-if="generando">Generando...</span>
                <span v-else>Generar QR</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- QRs Activos -->
    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
      <div class="p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">
          Códigos QR Activos ({{ qrsActivos.length }})
        </h3>

        <div v-if="qrsActivos.length === 0" class="text-center py-8 text-gray-500">
          No hay códigos QR activos
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="qr in qrsActivos"
            :key="qr.id"
            class="border rounded-lg p-4 hover:shadow-md transition-shadow"
          >
            <div class="flex justify-between items-start mb-2">
              <span
                class="text-sm font-medium px-2 py-1 rounded"
                :class="qr.tipo_qr === 1 ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'"
              >
                {{ qr.tipo_qr === 1 ? 'Entrada' : 'Salida' }}
              </span>
              <span class="text-xs text-gray-500">
                {{ formatearTiempoRestante(qr.expira_at) }}
              </span>
            </div>

            <div class="space-y-2 text-sm text-gray-600">
              <p><strong>Duración:</strong> {{ qr.duracion_minutos }} min</p>
              <p><strong>Expira:</strong> {{ formatearFecha(qr.expira_at) }}</p>
              <p><strong>Asistencias:</strong> {{ qr.asistencias_count || 0 }}</p>
            </div>

            <div class="mt-4 flex space-x-2">
              <button
                @click="verQr(qr.id)"
                class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-xs py-2 px-3 rounded transition-colors"
              >
                Ver QR
              </button>
              <button
                @click="desactivarQr(qr.id)"
                class="bg-red-600 hover:bg-red-700 text-white text-xs py-2 px-3 rounded transition-colors"
              >
                Desactivar
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- QRs Expirados -->
    <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
      <div class="p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">
          Códigos QR Expirados (Últimos 10)
        </h3>

        <div v-if="qrsExpirados.length === 0" class="text-center py-8 text-gray-500">
          No hay códigos QR expirados
        </div>

        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Generado</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiró</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Asistencias</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="qr in qrsExpirados" :key="qr.id">
                <td class="px-6 py-4 whitespace-nowrap">
                  <span
                    class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                    :class="qr.tipo_qr === 1 ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'"
                  >
                    {{ qr.tipo_qr === 1 ? 'Entrada' : 'Salida' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatearFecha(qr.generado_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatearFecha(qr.expira_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ qr.asistencias_count || 0 }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <button
                    @click="verQr(qr.id)"
                    class="text-indigo-600 hover:text-indigo-900 transition-colors"
                  >
                    Ver
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ✅ MODAL QrShow -->
    <QrShow
      :visible="modalVisible"
      :qr-id="qrSeleccionado"
      @close="cerrarModal"
      @qr-desactivado="onQrDesactivado"
    />
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3';
import { ref, reactive } from 'vue';
import QrShow from './QrShow.vue';

const props = defineProps({
  qrsActivos: { type: Array, default: () => [] },
  qrsExpirados: { type: Array, default: () => [] },
  errors: { type: Object, default: () => ({}) }
});

const emit = defineEmits(['qr-generado', 'qr-desactivado']);

// Estados del componente
const generando = ref(false);
const form = reactive({ tipo_qr: '', duracion_minutos: 60 });

// Estados para el modal
const modalVisible = ref(false);
const qrSeleccionado = ref(null);

const generarQr = async () => {
  if (!form.tipo_qr || !form.duracion_minutos) {
    alert('Por favor completa todos los campos');
    return;
  }

  generando.value = true;

  router.post('/qr/generar', form, {
    onSuccess: (page) => {
      console.log('✅ QR generado exitosamente');

      // Limpiar formulario
      form.tipo_qr = '';
      form.duracion_minutos = 60;

      emit('qr-generado');

      // Si hay datos del QR generado, mostrar en modal
      if (page.props.qrGenerado) {
        qrSeleccionado.value = page.props.qrGenerado.id;
        modalVisible.value = true;
      }
    },
    onError: (errors) => {
      console.error('❌ Error al generar QR:', errors);
      alert('Error al generar el código QR');
    },
    onFinish: () => {
      generando.value = false;
    }
  });
};

// Función para abrir modal con QR
const verQr = (id) => {
  console.log('🔍 Abriendo QR en modal:', id);
  qrSeleccionado.value = id;
  modalVisible.value = true;
};

const desactivarQr = (id) => {
  if (!confirm('¿Estás seguro de desactivar este código QR?')) return;

  router.post(`/qr/desactivar/${id}`, {}, {
    onSuccess: () => {
      console.log('✅ QR desactivado exitosamente');
      emit('qr-desactivado');
    },
    onError: (errors) => {
      console.error('❌ Error al desactivar QR:', errors);
      alert('Error al desactivar el código QR');
    }
  });
};

// Métodos para el modal
const cerrarModal = () => {
  modalVisible.value = false;
  qrSeleccionado.value = null;
};

const onQrDesactivado = () => {
  emit('qr-desactivado');
  // El modal se cerrará automáticamente desde QrShow
};

// Utilidades de formato
const formatearFecha = (fecha) => fecha ? new Date(fecha).toLocaleString('es-ES') : 'N/A';

const formatearTiempoRestante = (expiraAt) => {
  if (!expiraAt) return 'N/A';
  const diff = new Date(expiraAt) - new Date();
  if (diff <= 0) return 'Expirado';
  const minutos = Math.floor(diff / 60000);
  return minutos < 60 ? `${minutos}m restantes` : `${Math.floor(minutos / 60)}h ${minutos % 60}m restantes`;
};
</script>
