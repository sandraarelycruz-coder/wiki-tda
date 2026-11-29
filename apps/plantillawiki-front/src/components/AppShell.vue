<template>
  <div v-if="isLoginPage" class="login-viewport">
    <router-view />
  </div>

  <template v-else>
    <AppBar
      :name-button="pageTitle"
      @toggle-drawer="toggleDrawer"
    />

    <MenuLateral
      v-model:drawer="drawer"
      :permanent="!mobile && !reviewMode"
      :rail="!mobile && rail"
      @navigate="closeMobileDrawer"
    />

    <v-main class="app-shell__main">
      <v-container fluid class="app-shell__content">
        <router-view />
      </v-container>
    </v-main>

    <v-footer
      v-if="showFooter"
      app
      class="app-shell__footer"
      color="surface"
      height="60"
    >
      <div class="w-100 text-center">
        &copy; 2026 Wiki TDA. Todos los derechos reservados.
      </div>
    </v-footer>
  </template>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useDisplay } from 'vuetify';
import { useRoute } from 'vue-router';
import AppBar from './AppBar.vue';
import MenuLateral from './MenuLateral.vue';

defineProps({
  showFooter: {
    type: Boolean,
    default: false,
  },
});

const route = useRoute();
const { mobile } = useDisplay();
const drawer = ref(!mobile.value);
const rail = ref(false);
const isLoginPage = computed(() => route.name === 'Login');
const reviewMode = computed(() => route.name === 'ProjectReview');
watch(reviewMode, (review) => { drawer.value = !mobile.value && !review; }, { immediate: true });

const pageTitle = computed(() => {
  const titles = {
    Home: 'Inicio',
    Dashboard: 'Dashboard',
    ProjectReview: 'Revisión',
    'Nueva carrera': 'Nueva carrera',
    'Editar carrera': 'Editar carrera',
    'Nuevo evento': 'Nuevo evento',
    'Nuevo proyecto': 'Nuevo proyecto',
    'Nuevo artículo': 'Nuevo artículo',
    'Editar artículo': 'Editar artículo',
    'Leer artículo': 'Wiki',
    'Editar proyecto': 'Editar proyecto',
    'Editar evento': 'Editar evento',
    '/carrera': 'Carreras',
    '/evento': 'Eventos',
    '/proyecto': 'Proyectos',
    '/wiki': 'Wiki',
    Usuarios: 'Administración', 'Invitar colaborador': 'Invitar colaborador',
    Configuracion: 'Configuración',
    Login: 'Iniciar sesión',
  };

  return titles[route.name] ?? 'Wiki TDA';
});

const toggleDrawer = () => {
  if (mobile.value || reviewMode.value) {
    drawer.value = !drawer.value;
    return;
  }

  rail.value = !rail.value;
};

const closeMobileDrawer = () => {
  if (mobile.value) {
    drawer.value = false;
  }
};

watch(mobile, (isMobile) => {
  drawer.value = !isMobile;
  rail.value = false;
});
</script>

<style scoped>
.login-viewport {
  min-height: 100vh;
  width: 100%;
}

.app-shell__main {
  background: #faf9fd;
  min-height: calc(100vh - 64px);
}

.app-shell__content {
  padding: 33px 34px;
}

.app-shell__footer {
  border-top: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  color: rgb(var(--v-theme-on-surface-variant));
}

@media (max-width: 600px) {
  .app-shell__content {
    padding: 16px;
  }
}
</style>
