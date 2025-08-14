<template>
  <div class="max-w-md mx-auto mt-10">
    <h1 class="text-xl font-bold mb-4">Registro de Usuario</h1>

    <form @submit.prevent="submit">
      <input
        v-model="form.name"
        placeholder="Nombre"
        class="input"
        required
      />
      <input
        v-model="form.apellido_paterno"
        placeholder="Apellido paterno"
        class="input"
      />
      <input
        v-model="form.apellido_materno"
        placeholder="Apellido materno"
        class="input"
      />
      <input
        v-model="form.email"
        placeholder="Correo electrónico"
        type="email"
        class="input"
        required
      />
      <button type="submit" class="btn" :disabled="form.processing">
        {{ form.processing ? 'Registrando...' : 'Registrar' }}
      </button>
    </form>

    <hr class="my-4" />

    <p class="text-center text-gray-600 mb-2">¿Ya tienes cuenta?</p>
    <a href="/" class="btn bg-gray-500 text-white w-full text-center block mb-2">
      Iniciar Sesión
    </a>

    <a href="/auth/google" class="btn bg-red-500 text-white w-full text-center block">
      Registrarse con Google
    </a>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'

// Usar useForm de Inertia para mejor manejo de formularios
const form = useForm({
  name: '',
  apellido_paterno: '',
  apellido_materno: '',
  email: '',
})

const submit = () => {
  form.post('/users', {
    onSuccess: () => {
      // Opcional: hacer algo cuando sea exitoso
      console.log('Usuario registrado exitosamente')
    },
    onError: (errors) => {
      // Opcional: manejar errores
      console.log('Errores:', errors)
    }
  })
}
</script>

<style scoped>
.input {
  @apply w-full mb-2 px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500;
}
.btn {
  @apply px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors;
}
</style>
