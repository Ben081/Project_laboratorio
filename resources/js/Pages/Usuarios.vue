<template>
  <div class="p-4">
    <h1 class="text-xl md:text-2xl font-bold mb-4">Lista de Usuarios</h1>

    <!-- Tabla Desktop -->
    <div class="hidden md:block overflow-x-auto bg-white rounded-lg shadow">
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 border-b">
            <th class="p-3 text-left text-sm font-semibold text-gray-700">Nombre Completo</th>
            <th class="p-3 text-left text-sm font-semibold text-gray-700">Email</th>
            <th class="p-3 text-left text-sm font-semibold text-gray-700">Tipo de Usuario</th>
            <th class="p-3 text-left text-sm font-semibold text-gray-700">Estado</th>
            <th class="p-3 text-left text-sm font-semibold text-gray-700">Fecha de Registro</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in usuarios" :key="user.id" class="border-b hover:bg-gray-50">
            <td class="p-3 text-sm text-gray-900">{{ user.nombre_completo }}</td>
            <td class="p-3 text-sm text-gray-700">{{ user.email }}</td>
            <td class="p-3 text-sm text-gray-700">{{ user.tipo_texto }}</td>
            <td class="p-3">
              <span v-if="user.activo" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                Activo
              </span>
              <span v-else class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                Inactivo
              </span>
            </td>
            <td class="p-3 text-sm text-gray-700">{{ user.created_at_formatted }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Vista Mobile - Cards -->
    <div class="md:hidden space-y-4">
      <div v-for="user in usuarios" :key="user.id" class="bg-white rounded-lg shadow p-4 border">
        <!-- Nombre y Estado -->
        <div class="flex justify-between items-start mb-3">
          <div class="flex-1">
            <h3 class="text-sm font-semibold text-gray-900">{{ user.nombre_completo }}</h3>
            <p class="text-xs text-gray-600 mt-1">{{ user.tipo_texto }}</p>
          </div>
          <div class="ml-3">
            <span v-if="user.activo" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
              Activo
            </span>
            <span v-else class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
              Inactivo
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Mensaje cuando no hay usuarios -->
    <div v-if="!usuarios || usuarios.length === 0" class="text-center py-8">
      <p class="text-gray-500">No hay usuarios para mostrar</p>
    </div>
  </div>
</template>

<script setup>
import { defineProps } from 'vue'

const props = defineProps({
  usuarios: {
    type: Array,
    default: () => []
  }
})
</script>
