<!-- dashboard.vue -->
<template>
  <!-- Modales existentes... -->
  <div v-if="mostrarModalExterno" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white p-4 sm:p-6 rounded-lg shadow-xl max-w-md w-full mx-2 sm:mx-4">
      <h3 class="text-lg font-semibold mb-4">Completar datos de perfil</h3>
      <form @submit.prevent="completarDatosExterno">
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Tipo</label>
            <select v-model="datosExterno.tipo" required class="mt-1 block w-full border rounded-md px-3 py-2">
              <option value="">Seleccionar...</option>
              <option value="bachiller">Bachiller</option>
              <option value="titulado">Titulado</option>
              <option value="magister">Magíster</option>
              <option value="doctor">Doctor</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Cargo</label>
            <input type="text" v-model="datosExterno.cargo" required class="mt-1 block w-full border rounded-md px-3 py-2">
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Institución</label>
            <input type="text" v-model="datosExterno.institucion" required class="mt-1 block w-full border rounded-md px-3 py-2">
          </div>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-3">
          <button type="button" @click="cerrarModalExterno" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
            Cancelar
          </button>
          <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
            Guardar
          </button>
        </div>
      </form>
    </div>
  </div>

  <div v-if="mostrarModalEncargado" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white p-4 sm:p-6 rounded-lg shadow-xl max-w-md w-full mx-2 sm:mx-4">
      <h3 class="text-lg font-semibold mb-4">Completar datos de perfil</h3>
      <form @submit.prevent="completarDatosEncargado">
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Área de trabajo</label>
            <input
              type="text"
              v-model="datosEncargado.area"
              required
              placeholder="Ej: Recursos Humanos, Sistemas, Académica..."
              class="mt-1 block w-full border rounded-md px-3 py-2 focus:ring-orange-500 focus:border-orange-500">
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700">Cargo</label>
            <input
              type="text"
              v-model="datosEncargado.cargo"
              required
              placeholder="Ej: Jefe de Área, Coordinador, Director..."
              class="mt-1 block w-full border rounded-md px-3 py-2 focus:ring-orange-500 focus:border-orange-500">
          </div>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row justify-end space-y-2 sm:space-y-0 sm:space-x-3">
          <button type="button" @click="cerrarModalEncargado" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
            Cancelar
          </button>
          <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-orange-700 flex items-center justify-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            Guardar
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de Instrucciones QR para Estudiantes/Externos -->
  <div v-if="mostrarModalInstrucciones" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white p-4 sm:p-6 rounded-lg shadow-xl max-w-md w-full mx-2 sm:mx-4">
      <h3 class="text-lg font-semibold mb-4 flex items-center">
        <svg class="w-6 h-6 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
        </svg>
        ¿Cómo registrar tu asistencia?
      </h3>

      <div class="space-y-4">
        <div class="bg-blue-50 p-4 rounded-lg">
          <h4 class="font-semibold text-blue-800 mb-2">Paso 1: Solicita el QR</h4>
          <p class="text-blue-700 text-sm">Pide al encargado que genere un código QR para la sesión actual.</p>
        </div>

        <div class="bg-green-50 p-4 rounded-lg">
          <h4 class="font-semibold text-green-800 mb-2">Paso 2: Escanea el QR</h4>
          <p class="text-green-700 text-sm">Usa la cámara de tu celular para escanear el código QR mostrado por el encargado.</p>
        </div>

        <div class="bg-purple-50 p-4 rounded-lg">
          <h4 class="font-semibold text-purple-800 mb-2">Paso 3: Confirma tu asistencia</h4>
          <p class="text-purple-700 text-sm">El sistema registrará automáticamente tu entrada o salida según corresponda.</p>
        </div>
      </div>

      <div class="mt-6 flex justify-end">
        <button
          @click="cerrarModalInstrucciones"
          class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700"
        >
          ¡Entendido!
        </button>
      </div>
    </div>
  </div>

  <!-- Notificación de Asistencia Registrada -->
  <div v-if="mostrarNotificacionAsistencia"
       class="fixed top-2 right-2 sm:top-4 sm:right-4 bg-green-500 text-white p-3 sm:p-4 rounded-lg shadow-lg z-50 max-w-xs sm:max-w-sm animate-pulse">
    <div class="flex items-center">
      <div class="flex-shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
      </div>
      <div class="ml-3">
        <p class="font-semibold text-sm sm:text-base">¡Asistencia Registrada!</p>
        <p class="text-xs sm:text-sm opacity-90">
          {{ datosAsistencia.tipo || 'Entrada' }} - {{ getCurrentTime() }}
        </p>
      </div>
      <button @click="cerrarNotificacionAsistencia" class="ml-4 text-white hover:text-gray-200">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
      </button>
    </div>
  </div>

  <div class="flex h-screen bg-gray-100 relative">

    <!-- Overlay para cerrar sidebar en móvil -->
    <div
      v-if="menuMobilVisible"
      @click="toggleMenuMovil"
      class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden"
    ></div>

    <!-- Sidebar -->
    <div :class="[
      'fixed lg:static inset-y-0 left-0 z-50 w-64 bg-gray-800 text-white flex flex-col transform transition-transform duration-300 ease-in-out lg:translate-x-0',
      menuMobilVisible ? 'translate-x-0' : '-translate-x-full'
    ]">
      <!-- Logo/Header -->
      <div class="p-4 lg:p-6 border-b border-gray-700 flex justify-between items-center">
        <h2 class="text-lg lg:text-xl font-bold">Mi Aplicación</h2>
        <!-- Botón cerrar para móvil -->
        <button
          @click="toggleMenuMovil"
          class="lg:hidden text-white focus:outline-none hover:text-gray-300"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>

      <!-- Navigation Menu -->
      <nav class="flex-1 p-4 overflow-y-auto">
        <ul class="space-y-2">
          <!-- Dashboard Home -->
          <li>
            <button
              @click="cambiarSeccion('dashboard')"
              :class="[
                'w-full text-left px-4 py-3 rounded-lg transition-colors duration-200 flex items-center space-x-3',
                activeSection === 'dashboard'
                  ? 'bg-blue-600 text-white'
                  : 'text-gray-300 hover:bg-gray-700 hover:text-white'
              ]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v6H8V5z"></path>
              </svg>
              <span>Dashboard</span>
            </button>
          </li>

          <!-- Usuarios (solo para encargados) -->
          <li v-if="user && user.tipo === 3">
            <button
              @click="cambiarSeccion('usuarios')"
              :class="[
                'w-full text-left px-4 py-3 rounded-lg transition-colors duration-200 flex items-center space-x-3',
                activeSection === 'usuarios'
                  ? 'bg-blue-600 text-white'
                  : 'text-gray-300 hover:bg-gray-700 hover:text-white'
              ]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
              </svg>
              <span>Usuarios</span>
            </button>
          </li>

          <!-- QR Management (solo para encargados) -->
          <li v-if="user && user.tipo === 3">
            <button
              @click="cambiarSeccion('qr-management')"
              :class="[
                'w-full text-left px-4 py-3 rounded-lg transition-colors duration-200 flex items-center space-x-3',
                activeSection === 'qr-management'
                  ? 'bg-blue-600 text-white'
                  : 'text-gray-300 hover:bg-gray-700 hover:text-white'
              ]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
              </svg>
              <span>Gestión QR</span>
            </button>
          </li>

          <!-- Mis Asistencias (para estudiantes y externos) -->
          <li v-if="user && (user.tipo === 1 || user.tipo === 2)">
            <button
              @click="cambiarSeccion('mis-asistencias')"
              :class="[
                'w-full text-left px-4 py-3 rounded-lg transition-colors duration-200 flex items-center space-x-3',
                activeSection === 'mis-asistencias'
                  ? 'bg-blue-600 text-white'
                  : 'text-gray-300 hover:bg-gray-700 hover:text-white'
              ]"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
              </svg>
              <span>Mis Asistencias</span>
            </button>
          </li>
        </ul>
      </nav>

      <!-- User info & Logout -->
      <div class="p-4 border-t border-gray-700">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-3">
            <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center">
              <span class="text-sm font-semibold">
                {{ user ? user.name.charAt(0).toUpperCase() : 'U' }}
              </span>
            </div>
            <div class="flex flex-col">
              <span class="text-sm font-medium">{{ user ? user.name : 'Usuario' }}</span>
              <span class="text-xs text-gray-400">{{ getTipoUsuarioTexto() }}</span>
            </div>
          </div>
          <button
            @click="logout"
            class="text-gray-300 hover:text-red-400 transition-colors duration-200"
            title="Cerrar sesión"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden lg:ml-0">
      <!-- Top Header -->
      <header class="bg-white shadow-sm border-b border-gray-200 p-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
          <!-- Botón hamburguesa y título -->
          <div class="flex items-center gap-3">
            <!-- Botón hamburguesa para móvil -->
            <button
              @click="toggleMenuMovil"
              class="lg:hidden text-gray-600 hover:text-gray-800 focus:outline-none"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
              </svg>
            </button>

            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">
              {{ getSectionTitle() }}
            </h1>
          </div>
          <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full sm:w-auto">
            <!-- Fecha -->
            <div class="text-sm text-gray-500 order-2 sm:order-1">
              {{ getCurrentDate() }}
            </div>

            <!-- Botones según tipo de usuario y sección -->
            <div class="flex flex-col sm:flex-row gap-2 sm:gap-3 w-full sm:w-auto order-1 sm:order-2">
              <!-- Botón para ENCARGADOS -->
              <button
                v-if="user && user.tipo === 3"
                @click="cambiarSeccion('qr-management')"
                class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg shadow-md transition-all duration-200 flex items-center justify-center space-x-2 font-medium text-sm sm:text-base"
              >
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                </svg>
                <span class="hidden sm:inline">HABILITAR ASISTENCIA</span>
                <span class="sm:hidden">HABILITAR QR</span>
              </button>

              <!-- Botón para ESTUDIANTES y EXTERNOS -->
              <button
                v-else-if="user && (user.tipo === 1 || user.tipo === 2)"
                @click="mostrarInstruccionesQR"
                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow-md transition-all duration-200 flex items-center justify-center space-x-2 font-medium text-sm sm:text-base"
              >
                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                </svg>
                <span class="hidden sm:inline">REGISTRAR ASISTENCIA</span>
                <span class="sm:hidden">REGISTRAR</span>
              </button>
            </div>
          </div>
        </div>
      </header>

      <!-- Content Area - Aquí se renderizan los componentes -->
      <main class="flex-1 p-4 sm:p-6 overflow-y-auto">

        <!-- Loading State -->
        <div v-if="loading" class="flex justify-center items-center h-64">
          <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
        </div>

        <!-- Dashboard Home -->
        <div v-else-if="activeSection === 'dashboard'" class="space-y-4 sm:space-y-6">
          <!-- Welcome Message -->
          <div class="bg-white p-4 sm:p-6 rounded-lg shadow">
            <h2 class="text-lg sm:text-xl font-semibold mb-4">
              ¡Bienvenido, {{ user ? user.name : 'Usuario' }}!
            </h2>
            <p class="text-gray-600 mb-4 text-sm sm:text-base">
              {{ getMensajeBienvenida() }}
            </p>

            <!-- Instrucciones según tipo de usuario -->
            <div class="mt-4 p-4 rounded-lg" :class="getClaseInstrucciones()">
              <h3 class="font-semibold mb-2 flex items-center text-sm sm:text-base">
                <span class="mr-2">{{ getIconoTipoUsuario() }}</span>
                {{ getTituloInstrucciones() }}
              </h3>
              <p class="text-sm">
                {{ getInstruccionesTexto() }}
              </p>
            </div>
          </div>

          <!-- Estadísticas rápidas (si es encargado) -->
          <div v-if="user && user.tipo === 3" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            <div class="bg-white p-4 sm:p-6 rounded-lg shadow">
              <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                  <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                  </svg>
                </div>
                <div>
                  <p class="text-xs sm:text-sm text-gray-600">Total Usuarios</p>
                  <p class="text-xl sm:text-2xl font-bold text-gray-800">{{ usuarios ? usuarios.length : 0 }}</p>
                </div>
              </div>
            </div>

            <div class="bg-white p-4 sm:p-6 rounded-lg shadow">
              <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                  <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                  </svg>
                </div>
                <div>
                  <p class="text-xs sm:text-sm text-gray-600">Asistencias Hoy</p>
                  <p class="text-xl sm:text-2xl font-bold text-gray-800">{{ estadisticas?.asistencias_hoy || 0 }}</p>
                </div>
              </div>
            </div>

            <div class="bg-white p-4 sm:p-6 rounded-lg shadow col-span-1 sm:col-span-2 lg:col-span-1">
              <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                  <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                  </svg>
                </div>
                <div>
                  <p class="text-xs sm:text-sm text-gray-600">QR Activos</p>
                  <p class="text-xl sm:text-2xl font-bold text-gray-800">{{ datosQr?.qrsActivos?.length || 0 }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Usuarios Section -->
        <div v-else-if="activeSection === 'usuarios'">
          <Usuarios
            v-if="usuarios"
            :usuarios="usuarios"
          />
          <div v-else class="bg-white p-4 sm:p-6 rounded-lg shadow">
            <p class="text-gray-600">Cargando usuarios...</p>
          </div>
        </div>

        <!-- QR Management Section -->
        <div v-else-if="activeSection === 'qr-management'">
          <QrManagement
            :qrs-activos="datosQr.qrsActivos || []"
            :qrs-expirados="datosQr.qrsExpirados || []"
            :errors="datosQr.errors || {}"
            @qr-generado="onQrGenerado"
            @qr-desactivado="onQrDesactivado"
          />
        </div>

        <!-- Mis Asistencias Section -->
        <div v-else-if="activeSection === 'mis-asistencias'">
          <MisAsistencias
            :asistencias="datosAsistencias.data || []"
            :estadisticas="datosAsistencias.estadisticas || {}"
            :pagination="datosAsistencias.pagination || {}"
          />
        </div>

      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import Usuarios from './Usuarios.vue'
import QrManagement from './QrManagement.vue'
import MisAsistencias from './MisAsistencias.vue'
import { router } from '@inertiajs/vue3'

// Props que recibe el componente
const props = defineProps({
  usuarios: {
    type: Array,
    default: () => []
  },
  user: {
    type: Object,
    default: null
  },
  mostrarModalExterno: {
    type: Boolean,
    default: false
  },
  mostrarModalEncargado: {
    type: Boolean,
    default: false
  },
  // Nuevas props para los datos de los componentes
  datosQr: {
    type: Object,
    default: () => ({
      qrsActivos: [],
      qrsExpirados: [],
      errors: {}
    })
  },
  datosAsistencias: {
    type: Object,
    default: () => ({
      data: [],
      estadisticas: {},
      pagination: {}
    })
  },
  estadisticas: {
    type: Object,
    default: () => ({})
  }
})

// Estado reactivo local
const activeSection = ref('dashboard')
const loading = ref(false)

// ✅ NUEVO: Estado para menú móvil
const menuMobilVisible = ref(false)

// ✅ NUEVO: Función para toggle del menú móvil
const toggleMenuMovil = () => {
  menuMobilVisible.value = !menuMobilVisible.value
}

// Datos reactivos para los formularios
const datosExterno = ref({
  tipo: '',
  cargo: '',
  institucion: ''
})

const datosEncargado = ref({
  area: '',
  cargo: ''
})

// Estados para modales y notificaciones
const mostrarNotificacionAsistencia = ref(false)
const datosAsistencia = ref({
  tipo: ''
})
const mostrarModalInstrucciones = ref(false)

// Computed properties para manejar los modales
const mostrarModalExterno = computed(() => props.mostrarModalExterno)
const mostrarModalEncargado = computed(() => props.mostrarModalEncargado)

// Watch para cambios de sección
watch(activeSection, (newSection) => {
  console.log(`🔄 Cambiando a sección: ${newSection}`)
  cargarDatosSeccion(newSection)
  // ✅ NUEVO: Cerrar menú móvil al cambiar sección
  menuMobilVisible.value = false
})

onMounted(() => {
  console.log('🔍 Dashboard Vue montado')
  console.log('🔍 Props recibidas:', props)
  console.log('🔍 Usuario:', props.user)

  // Cargar datos iniciales
  cargarDatosSeccion('dashboard')
})

// Función para cambiar de sección y cargar datos
const cambiarSeccion = (seccion) => {
  if (activeSection.value !== seccion) {
    activeSection.value = seccion
  }
}

// Función para cargar datos específicos de cada sección
const cargarDatosSeccion = async (seccion) => {
  if (seccion === 'dashboard') {
    // No necesita cargar datos adicionales
    return
  }

  loading.value = true

  try {
    if (seccion === 'qr-management') {
      // Usar la ruta específica del dashboard para cargar datos de QR
      await cargarDatosQR()
    } else if (seccion === 'mis-asistencias') {
      // Cargar datos de asistencias del usuario actual
      await cargarDatosAsistencias()
    } else if (seccion === 'usuarios') {
      // Los usuarios ya vienen en props, pero podríamos recargar si es necesario
      await cargarDatosUsuarios()
    }
  } catch (error) {
    console.error(`❌ Error cargando datos de ${seccion}:`, error)
  } finally {
    loading.value = false
  }
}

// ✅ FUNCIONES CORREGIDAS - Usar las rutas del dashboard unificado
const cargarDatosQR = async () => {
  try {
    // Usar la ruta del dashboard unificado
    router.get('/dashboard', { seccion: 'qr-management' }, {
      preserveState: true,
      preserveScroll: true,
      only: ['datosQr'], // Solo cargar datos específicos
      onSuccess: (page) => {
        console.log('✅ Datos de QR cargados desde dashboard')
      },
      onError: (errors) => {
        console.error('❌ Error cargando QRs:', errors)
      }
    })
  } catch (error) {
    console.error('❌ Error en cargarDatosQR:', error)
  }
}

const cargarDatosAsistencias = async () => {
  try {
    // Usar la ruta del dashboard unificado
    router.get('/dashboard', { seccion: 'mis-asistencias' }, {
      preserveState: true,
      preserveScroll: true,
      only: ['datosAsistencias'], // Solo cargar datos específicos
      onSuccess: (page) => {
        console.log('✅ Datos de asistencias cargados desde dashboard')
      },
      onError: (errors) => {
        console.error('❌ Error cargando asistencias:', errors)
      }
    })
  } catch (error) {
    console.error('❌ Error en cargarDatosAsistencias:', error)
  }
}

const cargarDatosUsuarios = async () => {
  try {
    // Usar la ruta del dashboard unificado
    if (props.user && props.user.tipo === 3) {
      router.get('/dashboard', { seccion: 'usuarios' }, {
        preserveState: true,
        preserveScroll: true,
        only: ['usuarios'], // Solo cargar datos específicos
        onSuccess: () => {
          console.log('✅ Datos de usuarios cargados desde dashboard')
        },
        onError: (errors) => {
          console.error('❌ Error cargando usuarios:', errors)
        }
      })
    }
  } catch (error) {
    console.error('❌ Error en cargarDatosUsuarios:', error)
  }
}

// ✅ EVENT HANDLERS SIMPLIFICADOS - Sin la función onVerQr que causaba problemas
const onQrGenerado = (qr) => {
  console.log('✅ QR generado:', qr)
  // Recargar datos de QR
  cargarDatosQR()
}

const onQrDesactivado = (qrId) => {
  console.log('✅ QR desactivado:', qrId)
  // Recargar datos de QR
  cargarDatosQR()
}

// Funciones existentes del modal y utilidades
const cerrarModalExterno = () => {
  router.visit('/dashboard')
}

const cerrarModalEncargado = () => {
  router.visit('/dashboard')
}

const completarDatosExterno = async () => {
  try {
    console.log('📤 Enviando datos de externo:', datosExterno.value)
    router.post('/completar-datos-externo', datosExterno.value, {
      onSuccess: () => {
        console.log('✅ Datos de externo guardados')
        datosExterno.value = {
          tipo: '',
          cargo: '',
          institucion: ''
        }
      },
      onError: (errors) => {
        console.error('❌ Error guardando datos de externo:', errors)
      }
    })
  } catch (error) {
    console.error('❌ Error al completar datos de externo:', error)
  }
}

const completarDatosEncargado = async () => {
  try {
    console.log('📤 Enviando datos de encargado:', datosEncargado.value)
    router.post('/completar-datos-encargado', datosEncargado.value, {
      onSuccess: () => {
        console.log('✅ Datos de encargado guardados')
        datosEncargado.value = {
          area: '',
          cargo: ''
        }
      },
      onError: (errors) => {
        console.error('❌ Error guardando datos de encargado:', errors)
      }
    })
  } catch (error) {
    console.error('❌ Error al completar datos de encargado:', error)
  }
}

const logout = async () => {
  try {
    router.post('/logout', {}, {
      onFinish: () => {
        router.visit('/')
      }
    })
  } catch (error) {
    console.error('Error al cerrar sesión:', error)
  }
}

// Funciones de utilidad existentes
const getSectionTitle = () => {
  const titles = {
    dashboard: 'Dashboard',
    usuarios: 'Gestión de Usuarios',
    'qr-management': 'Gestión de Códigos QR',
    'mis-asistencias': 'Mis Asistencias'
  }
  return titles[activeSection.value] || 'Dashboard'
}

const getCurrentDate = () => {
  return new Date().toLocaleDateString('es-ES', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const getTipoUsuarioTexto = () => {
  if (!props.user) return 'Usuario'

  const tipos = {
    1: 'Estudiante',
    2: 'Externo',
    3: 'Encargado'
  }
  return tipos[props.user.tipo] || 'Usuario'
}

const getMensajeBienvenida = () => {
  if (!props.user) return 'Utiliza el menú de la izquierda para navegar entre las diferentes secciones.'

  const mensajes = {
    1: 'Como estudiante, puedes registrar tu asistencia escaneando códigos QR y consultar tu historial.',
    2: 'Como usuario externo, puedes registrar tu asistencia escaneando códigos QR y consultar tu historial.',
    3: 'Como encargado, puedes gestionar códigos QR, usuarios y consultar estadísticas de asistencia.'
  }

  return mensajes[props.user.tipo] || 'Utiliza el menú de la izquierda para navegar entre las diferentes secciones.'
}

const getClaseInstrucciones = () => {
  if (!props.user) return 'bg-gray-50 border border-gray-200'

  const clases = {
    1: 'bg-blue-50 border border-blue-200',
    2: 'bg-green-50 border border-green-200',
    3: 'bg-orange-50 border border-orange-200'
  }

  return clases[props.user.tipo] || 'bg-gray-50 border border-gray-200'
}

const getIconoTipoUsuario = () => {
  if (!props.user) return '👤'

  const iconos = {
    1: '🎓', // Estudiante
    2: '👥', // Externo
    3: '👔'  // Encargado
  }

  return iconos[props.user.tipo] || '👤'
}

const getTituloInstrucciones = () => {
  if (!props.user) return 'Instrucciones'

  const titulos = {
    1: 'Instrucciones para Estudiantes',
    2: 'Instrucciones para Usuario Externo',
    3: 'Instrucciones para Encargado'
  }

  return titulos[props.user.tipo] || 'Instrucciones'
}

const getInstruccionesTexto = () => {
  if (!props.user) return 'Selecciona una opción del menú lateral para comenzar.'

  const instrucciones = {
    1: 'Para registrar tu asistencia, haz clic en "REGISTRAR ASISTENCIA" y escanea el código QR proporcionado por el encargado. Puedes consultar tu historial en "Mis Asistencias".',
    2: 'Para registrar tu asistencia, haz clic en "REGISTRAR ASISTENCIA" y escanea el código QR proporcionado por el encargado. Puedes consultar tu historial en "Mis Asistencias".',
    3: 'Como encargado, puedes generar códigos QR para las sesiones, gestionar usuarios registrados y consultar estadísticas de asistencia. Utiliza "HABILITAR ASISTENCIA" para crear nuevos códigos QR.'
  }

  return instrucciones[props.user.tipo] || 'Selecciona una opción del menú lateral para comenzar.'
}

// ✅ NUEVAS FUNCIONES para modales y notificaciones
const mostrarInstruccionesQR = () => {
  mostrarModalInstrucciones.value = true
}

const cerrarModalInstrucciones = () => {
  mostrarModalInstrucciones.value = false
}

const getCurrentTime = () => {
  return new Date().toLocaleTimeString('es-ES', {
    hour: '2-digit',
    minute: '2-digit'
  })
}

const cerrarNotificacionAsistencia = () => {
  mostrarNotificacionAsistencia.value = false
}

// Función para mostrar notificación (llamar cuando se registre asistencia)
const mostrarNotificacion = (tipoMarcado) => {
  datosAsistencia.value.tipo = tipoMarcado === 1 ? 'Entrada' : 'Salida'
  mostrarNotificacionAsistencia.value = true

  // Auto-ocultar después de 4 segundos
  setTimeout(() => {
    mostrarNotificacionAsistencia.value = false
  }, 4000)
}

</script>
