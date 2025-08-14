<!-- COMPONENTE MIS ASISTENCIAS -->
<template>
  <div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="py-6">
          <h1 class="text-3xl font-bold text-gray-900">
            Mis Asistencias
          </h1>
          <p class="mt-1 text-sm text-gray-600">
            Mi Historial de Asistencias
          </p>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="py-12">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

        <!-- Estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center">
                  <span class="text-white text-sm font-bold">📊</span>
                </div>
              </div>
              <div class="ml-4">
                <dt class="text-sm font-medium text-gray-500 truncate">Total</dt>
                <dd class="text-lg font-medium text-gray-900">{{ estadisticas.total_asistencias }}</dd>
              </div>
            </div>
          </div>

          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                  <span class="text-white text-sm font-bold">📥</span>
                </div>
              </div>
              <div class="ml-4">
                <dt class="text-sm font-medium text-gray-500 truncate">Entradas</dt>
                <dd class="text-lg font-medium text-gray-900">{{ estadisticas.entradas }}</dd>
              </div>
            </div>
          </div>

          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                  <span class="text-white text-sm font-bold">📤</span>
                </div>
              </div>
              <div class="ml-4">
                <dt class="text-sm font-medium text-gray-500 truncate">Salidas</dt>
                <dd class="text-lg font-medium text-gray-900">{{ estadisticas.salidas }}</dd>
              </div>
            </div>
          </div>

          <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center">
                  <span class="text-white text-sm font-bold">📅</span>
                </div>
              </div>
              <div class="ml-4">
                <dt class="text-sm font-medium text-gray-500 truncate">Este Mes</dt>
                <dd class="text-lg font-medium text-gray-900">{{ estadisticas.este_mes }}</dd>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla de Asistencias -->
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
          <div class="p-6">
            <div class="flex justify-between items-center mb-4">
              <h3 class="text-lg font-medium text-gray-900">
                Historial Detallado
              </h3>

              <!-- Filtros -->
              <div class="flex space-x-2">
                <select v-model="filtroTipo"
                        @change="aplicarFiltros"
                        class="text-sm border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
                  <option value="">Todos los tipos</option>
                  <option value="Entrada">Solo Entradas</option>
                  <option value="Salida">Solo Salidas</option>
                </select>

                <button @click="exportarCSV"
                        class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded">
                  📊 Exportar CSV
                </button>
              </div>
            </div>

            <!-- Lista de asistencias -->
            <div v-if="asistenciasFiltradas.length === 0"
                 class="text-center py-12">
              <div class="text-gray-400 text-6xl mb-4">📋</div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">No hay asistencias</h3>
              <p class="text-gray-500">
                {{ filtroTipo ? 'No se encontraron asistencias con los filtros aplicados.' : 'Aún no has registrado ninguna asistencia.' }}
              </p>
            </div>

            <div v-else class="overflow-hidden">
              <!-- Vista de escritorio -->
              <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                  <thead class="bg-gray-50">
                    <tr>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Fecha y Hora
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Tipo
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Encargado
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Estado
                      </th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="asistencia in asistenciasFiltradas"
                        :key="asistencia.id"
                        class="hover:bg-gray-50">
                      <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">{{ asistencia.fecha }}</div>
                        <div class="text-sm text-gray-500">{{ asistencia.hora }}</div>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                              :class="asistencia.tipo_texto === 'Entrada'
                                ? 'bg-green-100 text-green-800'
                                : 'bg-blue-100 text-blue-800'">
                          {{ asistencia.tipo_texto === 'Entrada' ? '📥 Entrada' : '📤 Salida' }}
                        </span>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ asistencia.encargado }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                              :class="asistencia.estado_texto === 'Válido'
                                ? 'bg-green-100 text-green-800'
                                : 'bg-red-100 text-red-800'">
                          {{ asistencia.estado_texto === 'Válido' ? '✅ Válido' : '❌ Inválido' }}
                        </span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- Vista móvil -->
              <div class="md:hidden space-y-4">
                <div v-for="asistencia in asistenciasFiltradas"
                     :key="asistencia.id"
                     class="border rounded-lg p-4 hover:bg-gray-50">
                  <div class="flex justify-between items-start mb-2">
                    <span class="px-2 py-1 text-xs font-semibold rounded-full"
                          :class="asistencia.tipo_texto === 'Entrada'
                            ? 'bg-green-100 text-green-800'
                            : 'bg-blue-100 text-blue-800'">
                      {{ asistencia.tipo_texto === 'Entrada' ? '📥 Entrada' : '📤 Salida' }}
                    </span>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full"
                          :class="asistencia.estado_texto === 'Válido'
                            ? 'bg-green-100 text-green-800'
                            : 'bg-red-100 text-red-800'">
                      {{ asistencia.estado_texto === 'Válido' ? '✅' : '❌' }}
                    </span>
                  </div>

                  <div class="space-y-1 text-sm">
                    <p class="font-medium text-gray-900">
                      📅 {{ asistencia.fecha }} - {{ asistencia.hora }}
                    </p>
                    <p class="text-gray-600">
                      👤 {{ asistencia.encargado }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Paginación -->
            <div v-if="pagination.last_page > 1" class="mt-6 flex items-center justify-between">
              <div class="text-sm text-gray-700">
                Mostrando página {{ pagination.current_page }} de {{ pagination.last_page }}
                ({{ pagination.total }} registros total)
              </div>

              <div class="flex space-x-2">
                <button @click="irAPagina(pagination.current_page - 1)"
                        :disabled="pagination.current_page <= 1"
                        class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                  Anterior
                </button>

                <span class="px-3 py-2 text-sm bg-indigo-600 text-white rounded-md">
                  {{ pagination.current_page }}
                </span>

                <button @click="irAPagina(pagination.current_page + 1)"
                        :disabled="pagination.current_page >= pagination.last_page"
                        class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:cursor-not-allowed">
                  Siguiente
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script>
import { router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

export default {
  props: {
    asistencias: Object, // Datos paginados
    estadisticas: Object,
    pagination: Object,
  },

  setup(props) {
    const filtroTipo = ref('');
    const asistenciasData = ref(props.asistencias.data || []);

    const asistenciasFiltradas = computed(() => {
      if (!filtroTipo.value) {
        return asistenciasData.value;
      }
      return asistenciasData.value.filter(asistencia =>
        asistencia.tipo_texto === filtroTipo.value
      );
    });

    const aplicarFiltros = () => {
      // Los filtros se aplican en tiempo real mediante computed
    };

    const irAPagina = (pagina) => {
      if (pagina < 1 || pagina > props.pagination.last_page) return;

      router.get(route('asistencias.mis'), {
        page: pagina
      }, {
        preserveState: true,
        preserveScroll: true
      });
    };

    const exportarCSV = () => {
      const datos = asistenciasFiltradas.value;

      if (datos.length === 0) {
        alert('No hay datos para exportar');
        return;
      }

      const headers = ['Fecha', 'Hora', 'Tipo', 'Encargado', 'Estado'];
      const csvContent = [
        headers.join(','),
        ...datos.map(row => [
          `"${row.fecha}"`,
          `"${row.hora}"`,
          `"${row.tipo_texto}"`,
          `"${row.encargado}"`,
          `"${row.estado_texto}"`
        ].join(','))
      ].join('\n');

      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement('a');
      const url = URL.createObjectURL(blob);
      link.setAttribute('href', url);
      link.setAttribute('download', `mis_asistencias_${new Date().toISOString().split('T')[0]}.csv`);
      link.style.visibility = 'hidden';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    };

    return {
      filtroTipo,
      asistenciasFiltradas,
      aplicarFiltros,
      irAPagina,
      exportarCSV
    };
  }
};
</script>
