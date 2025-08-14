<template>
  <div class="p-4">
    <h1 class="text-xl font-bold mb-4">Lista de Usuarios</h1>

    <table class="w-full border">
      <thead>
        <tr class="bg-gray-200">
          <th class="p-2">ID</th>
          <th class="p-2">Nombre</th>
          <th class="p-2">Email</th>
          <th class="p-2">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="user in usuarios" :key="user.id" class="border-t">
          <td class="p-2">{{ user.id }}</td>
          <td class="p-2">
            <input v-model="user.name" class="border px-2 py-1" />
          </td>
          <td class="p-2">
            <input v-model="user.email" class="border px-2 py-1" />
          </td>
          <td class="p-2">
            <button @click="updateUser(user)" class="bg-yellow-500 text-white px-3 py-1 rounded">Editar</button>
            <button @click="deleteUser(user.id)" class="bg-red-600 text-white px-3 py-1 rounded ml-2">Eliminar</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import { defineProps } from 'vue'

const props = defineProps({
  usuarios: Array
})

function deleteUser(id) {
  if (confirm('¿Estás seguro de eliminar este usuario?')) {
    router.delete(`/usuarios/${id}`)
  }
}

function updateUser(user) {
  router.put(`/usuarios/${user.id}`, {
    name: user.name,
    email: user.email
  })
}
</script>
