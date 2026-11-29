<template>
  <section class="review">
    <router-link to="/admin" class="back">← Volver al dashboard</router-link>
    <h1>Revisar proyectos</h1>
    <p aria-live="polite">{{ subtitle }}</p>
    <v-alert v-if="error" type="warning" variant="tonal">
      {{ error }} <v-btn variant="text" @click="load(page)">Reintentar</v-btn>
    </v-alert>
    <div v-if="projects.length" class="grid">
      <article v-for="project in projects" :key="project.id">
        <header><h2>{{ project.title }}</h2><span class="badge">En revisión</span></header>
        <small>{{ project.team || project.event_subject?.subject_name }} · {{ (project.team_size ?? project.members_count) }} {{ (project.team_size ?? project.members_count) === 1 ? 'integrante' : 'integrantes' }}</small>
        <p>{{ project.description }}</p>
        <div class="details">
          <span><v-icon icon="mdi-school-outline" size="16" /> {{ project.career_name || project.event_subject?.carrera?.name || 'Sin carrera' }}</span>
          <span><v-icon icon="mdi-calendar-outline" size="16" /> {{ project.edition_name || project.event_subject?.event?.cicle_name || 'Anual' }} · {{ formatDate(project.created_at) }}</span>
        </div>
        <small v-if="project.stack">{{ project.stack }}</small>
        <footer>
          <a v-if="/^https?:\/\//i.test(project.repository_url)" :href="project.repository_url" target="_blank" rel="noopener noreferrer"><v-icon icon="mdi-open-in-new" size="15" /> Ver repositorio</a>
          <small v-else>Sin repositorio</small>
          <v-btn color="primary" prepend-icon="mdi-check" :disabled="busy || approving !== null" :loading="approving === project.id" @click="approve(project)">Aprobar</v-btn>
        </footer>
      </article>
    </div>
    <div v-else-if="!busy && !error" class="empty">
      <v-icon icon="mdi-folder-check-outline" size="32" />
      <h2>No hay proyectos pendientes de revisión</h2>
      <p>Los proyectos postulados aparecerán aquí para que puedas revisarlos.</p>
    </div>
    <v-pagination v-if="pages > 1" :model-value="page" :length="pages" :disabled="busy" @update:model-value="load" />
    <v-snackbar v-model="approved" timeout="3500">Proyecto aprobado.</v-snackbar>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../utils/axios';

const projects = ref([]);
const page = ref(1);
const pages = ref(1);
const total = ref(0);
const busy = ref(true);
const error = ref('');
const approving = ref(null);
const approved = ref(false);
const subtitle = computed(() => busy.value ? 'Cargando proyectos…' :
  total.value === 1 ? '1 proyecto postulado espera validación antes de publicarse.' :
  total.value + ' proyectos postulados esperan validación antes de publicarse.');
const formatDate = value => value ? new Intl.DateTimeFormat('es-SV', { day: 'numeric', month: 'short' }).format(new Date(value)) : '';

async function load(number = 1) {
  busy.value = true;
  error.value = '';
  try {
    const { data } = await api.get('/dashboard/project-reviews', { params: { page: number } });
    if (number > data.last_page) return await load(data.last_page);
    projects.value = data.data;
    page.value = data.current_page;
    pages.value = data.last_page;
    total.value = data.total;
  } catch {
    error.value = 'No se pudo cargar la lista de proyectos.';
  } finally {
    busy.value = false;
  }
}
async function approve(project) {
  approving.value = project.id;
  try {
    await api.patch('/dashboard/project-reviews/' + project.id + '/approve');
    approved.value = true;
    await load(page.value);
  } catch {
    error.value = 'No se pudo confirmar la aprobación. Actualiza la lista para revisar el estado.';
  } finally {
    approving.value = null;
  }
}
onMounted(() => load());
</script>

<style scoped>
.review { max-width: 1250px; margin: 0 auto; color: #181b2e; }
.back, footer a { color: #242e58; font-size: .87rem; text-decoration: none; }
.back:hover, footer a:hover { text-decoration: underline; }
h1 { font-size: 1.65rem; margin: 6px 0 2px; }
h2 { font-size: 1.05rem; line-height: 1.4; }
p, small, .details { color: #555768; }
.review > p { margin-bottom: 24px; }
.grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 22px; }
article, .empty { border: 1px solid #d8d8e1; border-radius: 12px; background: white; padding: 24px; }
article { display: flex; flex-direction: column; overflow-wrap: anywhere; }
header, footer, .details { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.badge { flex-shrink: 0; background: #ffddc4; border-radius: 20px; padding: 3px 10px; font-size: .78rem; }
article p { margin: 18px 0; white-space: pre-line; }
.details { flex-wrap: wrap; justify-content: flex-start; font-size: .87rem; padding-bottom: 20px; }
footer { border-top: 1px solid #dedee6; padding-top: 15px; margin-top: auto; }
.empty { text-align: center; padding: 42px 20px; }
.empty h2 { margin: 10px 0 4px; }
@media(max-width: 700px) { .grid { grid-template-columns: 1fr; } }
</style>
