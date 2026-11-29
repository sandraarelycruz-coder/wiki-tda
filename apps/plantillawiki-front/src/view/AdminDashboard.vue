<template>
  <section class="fesol-dashboard" aria-labelledby="dashboard-title">
    <header class="dashboard-heading">
      <div class="dashboard-heading__copy">
        <h1 id="dashboard-title">Resumen general</h1>
        <p>Actividad reciente y métricas clave de Wiki TDA para la edición FESOL 2026.</p>
      </div>
      <div class="dashboard-heading__actions">
        <v-btn class="action-outline" variant="outlined" color="primary" @click="openProjects">
          Revisar proyectos
        </v-btn>
      </div>
    </header>

    <v-alert v-if="loadError" type="warning" variant="tonal" class="dashboard-alert" closable>
      No fue posible cargar el resumen de la base de datos.
      <template #append>
        <v-btn size="small" variant="text" @click="loadSummary">Reintentar</v-btn>
      </template>
    </v-alert>

    <div class="metrics-grid" aria-label="Indicadores generales">
      <button class="metric-card" type="button" @click="router.push('/carrera')">
        <div class="metric-card__detail">
          <span class="metric-card__label">Carreras</span>
          <strong class="metric-card__value">{{ displayNumber(summary.careers) }}</strong>
        </div>
        <span class="metric-card__icon"><v-icon icon="mdi-school-outline" size="23" /></span>
        <small class="metric-card__note">Carreras activas registradas</small>
      </button>

      <button class="metric-card" type="button" @click="router.push('/evento')">
        <div class="metric-card__detail">
          <span class="metric-card__label">Próximo evento</span>
          <strong class="metric-card__value metric-card__value--event">{{ summary.next_event?.name || 'Sin evento' }}</strong>
        </div>
        <span class="metric-card__icon"><v-icon icon="mdi-calendar-month-outline" size="22" /></span>
        <small class="metric-card__note">
          {{ summary.next_event ? eventNote(summary.next_event) : 'No hay eventos programados' }}
        </small>
      </button>

      <button class="metric-card" type="button" @click="openProjects">
        <div class="metric-card__detail">
          <span class="metric-card__label">Proyectos</span>
          <strong class="metric-card__value">{{ displayNumber(summary.projects) }}</strong>
        </div>
        <span class="metric-card__icon"><v-icon icon="mdi-folder-outline" size="22" /></span>
        <small class="metric-card__note">{{ displayNumber(summary.projects_pending) }} {{ summary.projects_pending === 1 ? 'pendiente' : 'pendientes' }} de revisión</small>
      </button>

      <button class="metric-card" type="button" @click="router.push('/wiki')">
        <div class="metric-card__detail">
          <span class="metric-card__label">Artículos wiki</span>
          <strong class="metric-card__value">{{ displayNumber(summary.articles) }}</strong>
        </div>
        <span class="metric-card__icon"><v-icon icon="mdi-book-open-page-variant-outline" size="22" /></span>
        <small class="metric-card__note">{{ displayNumber(summary.articles_draft) }} {{ summary.articles_draft === 1 ? 'borrador' : 'borradores' }} en edición</small>
      </button>
    </div>

    <section class="recent-section" aria-labelledby="activity-title">
      <div class="recent-section__header">
        <h2 id="activity-title">Actividad reciente</h2>
        <button class="history-link" type="button" :disabled="!summary.activity.length" @click="showAll = !showAll">
          {{ showAll ? 'Ver menos' : 'Ver historial' }}
        </button>
      </div>
      <div class="recent-table-wrap">
        <table class="recent-table">
          <thead>
            <tr>
              <th scope="col" class="recent-table__main">Elemento</th>
              <th scope="col">Sección</th>
              <th scope="col">Autor</th>
              <th scope="col">Estado</th>
              <th scope="col">Fecha</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="5" class="table-placeholder">Cargando actividad reciente…</td>
            </tr>
            <tr v-else-if="!summary.activity.length">
              <td colspan="5" class="table-placeholder">Todavía no hay actividad registrada.</td>
            </tr>
            <tr v-for="item in visibleActivity" :key="item.id" class="recent-table__row" @click="router.push(item.route)" @keydown.enter="router.push(item.route)" tabindex="0" :aria-label="`Abrir ${item.section}: ${item.title}`">
              <td class="recent-table__title" :title="item.title">{{ item.title }}</td>
              <td>{{ item.section }}</td>
              <td>{{ item.author }}</td>
              <td><span class="status-pill" :class="statusClass(item.status)">{{ item.status }}</span></td>
              <td>{{ formatDate(item.updated_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="showAll && summary.activity.length === 30" class="history-note">Se muestran las últimas 30 actualizaciones.</p>
    </section>

    <v-dialog v-model="articleDialog" max-width="620" persistent scrollable>
      <v-card class="dashboard-dialog" rounded="lg">
        <v-card-title class="dialog-title">
          <span>Nuevo artículo wiki</span>
          <v-btn icon="mdi-close" variant="text" :disabled="saving" aria-label="Cerrar" @click="articleDialog = false" />
        </v-card-title>
        <v-card-subtitle>Redacta y guarda un nuevo artículo en Wiki TDA.</v-card-subtitle>
        <v-card-text>
          <v-alert v-if="articleError" type="error" variant="tonal" density="compact" class="mb-4">{{ articleError }}</v-alert>
          <v-form ref="articleForm" @submit.prevent="saveArticle">
            <v-text-field v-model.trim="article.title" label="Título del artículo" variant="outlined" density="comfortable" maxlength="255" counter :rules="[required]" class="mb-2" />
            <v-select
              v-model="article.category_id"
              :items="categories"
              item-title="name"
              item-value="id"
              label="Categoría"
              variant="outlined"
              density="comfortable"
              :loading="loadingCategories"
              :rules="[required]"
              :no-data-text="'No hay categorías activas disponibles'"
              class="mb-2"
            />
            <v-textarea v-model.trim="article.content" label="Contenido del artículo" variant="outlined" rows="6" auto-grow :rules="[required]" class="mb-1" />
            <v-switch v-model="article.is_published" color="primary" label="Publicar artículo ahora" hide-details inset />
          </v-form>
        </v-card-text>
        <v-card-actions class="dialog-actions">
          <v-spacer />
          <v-btn variant="text" :disabled="saving" @click="articleDialog = false">Cancelar</v-btn>
          <v-btn color="primary" :loading="saving" :disabled="!categories.length" @click="saveArticle">
            {{ article.is_published ? 'Publicar artículo' : 'Guardar borrador' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <v-snackbar v-model="successVisible" color="success" timeout="3500">Artículo guardado correctamente.</v-snackbar>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../utils/axios';

const router = useRouter();
const loading = ref(true);
const loadError = ref(false);
const showAll = ref(false);

const articleDialog = ref(false);
const articleForm = ref(null);
const saving = ref(false);
const loadingCategories = ref(false);
const articleError = ref('');
const successVisible = ref(false);
const categories = ref([]);
const blankSummary = () => ({
  careers: null,
  next_event: null,
  projects: null,
  projects_pending: null,
  articles: null,
  articles_draft: null,
  activity: [],
  recent_projects: [],
});
const summary = ref(blankSummary());
const article = reactive({ title: '', category_id: null, content: '', is_published: false });
const required = (value) => (value !== null && String(value).trim().length > 0) || 'Este campo es obligatorio';
const visibleActivity = computed(() => showAll.value ? summary.value.activity : summary.value.activity.slice(0, 5));

function displayNumber(value) {
  return value === null || value === undefined ? '—' : new Intl.NumberFormat('es-SV').format(value);
}

function formatDate(value) {
  if (!value) return '—';
  const parsed = new Date(value);
  if (Number.isNaN(parsed.getTime())) return '—';
  return new Intl.DateTimeFormat('es-SV', { day: '2-digit', month: 'short' }).format(parsed);
}

function eventNote(event) {
  if (!event?.date) return 'Fecha no disponible';
  const [year, month, day] = event.date.split('-').map(Number);
  if (!year || !month || !day) return 'Fecha no disponible';
  const date = new Date(year, month - 1, day);
  const formatted = new Intl.DateTimeFormat('es-SV', { day: 'numeric', month: 'short' }).format(date);
  return `${formatted} · ${event.active ? 'Evento activo' : 'Próximamente'}`;
}

function statusClass(status) {
  const value = String(status || '').toLowerCase();
  if (['publicado', 'aprobado', 'confirmado', 'actualizada', 'activo'].includes(value)) return 'status-pill--success';
  if (['borrador', 'pendiente', 'en revisión', 'registrado'].includes(value)) return 'status-pill--warning';
  if (['rechazado', 'eliminado'].includes(value)) return 'status-pill--danger';
  return 'status-pill--neutral';
}

async function loadSummary() {
  loading.value = true;
  loadError.value = false;
  try {
    const response = await api.get('/dashboard/summary');
    summary.value = { ...blankSummary(), ...(response.data?.data ?? {}) };
  } catch (error) {
    loadError.value = true;
    console.error('No se pudo cargar el dashboard:', error);
  } finally {
    loading.value = false;
  }
}

function openProjects() { router.push({ name: 'ProjectReview' }); }

async function openArticle() {
  article.title = '';
  article.category_id = null;
  article.content = '';
  article.is_published = false;
  articleError.value = '';
  articleDialog.value = true;
  loadingCategories.value = true;
  try {
    const response = await api.get('/wiki/categories', { params: { estado: 1 } });
    categories.value = Array.isArray(response.data) ? response.data : [];
    if (!categories.value.length) articleError.value = 'Primero debes registrar una categoría wiki activa.';
  } catch (error) {
    categories.value = [];
    articleError.value = 'No fue posible cargar las categorías wiki.';
  } finally {
    loadingCategories.value = false;
  }
}

async function saveArticle() {
  if (saving.value) return;
  const result = await articleForm.value?.validate();
  if (!result?.valid) return;
  saving.value = true;
  articleError.value = '';
  try {
    await api.post('/wiki/articles', {
      title: article.title,
      category_id: article.category_id,
      content: article.content,
      is_published: article.is_published,
    });
    articleDialog.value = false;
    successVisible.value = true;
    await loadSummary();
  } catch (error) {
    articleError.value = error.response?.data?.message || 'No se pudo guardar el artículo. Verifica tu sesión e inténtalo nuevamente.';
  } finally {
    saving.value = false;
  }
}

onMounted(loadSummary);
</script>

<style scoped>
.fesol-dashboard {
  width: 100%;
  color: #20243a;
  max-width: 1510px;
  margin: 0 auto;
}
.dashboard-heading { display: flex; justify-content: space-between; align-items: center; gap: 22px; margin-bottom: 29px; }
.dashboard-heading__copy h1 { font-size: 24px; line-height: 1.3; letter-spacing: -.6px; font-weight: 700; margin: 0 0 4px; }
.dashboard-heading__copy p { color: #777987; font-size: 13px; line-height: 1.6; margin: 0; }
.dashboard-heading__actions { display: flex; gap: 10px; flex: none; }
.dashboard-heading__actions :deep(.v-btn) { height: 39px; letter-spacing: 0; border-radius: 8px; font-size: 12px; font-weight: 650; text-transform: none; padding: 0 18px; box-shadow: none; }
.action-outline { border-color: #d5d5df !important; background: #fff; }
.action-primary { background: #202956 !important; }
.dashboard-alert { margin-bottom: 15px; }
.metrics-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 17px; }
.metric-card { font: inherit; min-width: 0; min-height: 143px; position: relative; display: flex; flex-direction: column; text-align: left; padding: 20px 18px 18px; border: 1px solid #d9d9e1; border-radius: 10px; background: #fff; color: #1c2237; transition: border-color .16s, box-shadow .16s, transform .16s; cursor: pointer; }
.metric-card:hover, .metric-card:focus-visible { border-color: #a6aace; box-shadow: 0 5px 18px #22274d14; transform: translateY(-1px); outline: none; }
.metric-card__detail { max-width: calc(100% - 51px); display: flex; flex-direction: column; gap: 7px; }
.metric-card__label { font-size: 12px; color: #373b4d; font-weight: 500; }
.metric-card__value { font-size: 27px; font-weight: 700; line-height: 1.05; color: #181d30; letter-spacing: -.6px; }
.metric-card__value--event { font-size: 20px; font-weight: 650; line-height: 1.2; overflow-wrap: anywhere; }
.metric-card__icon { position: absolute; right: 18px; top: 23px; height: 43px; width: 43px; display: grid; place-items: center; background: #e4e5f6; color: #202956; border-radius: 9px; }
.metric-card__note { margin-top: auto; font-size: 11px; font-weight: 400; color: #777987; padding-top: 16px; line-height: 1.4; }
.recent-section { margin-top: 30px; }
.recent-section__header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.recent-section__header h2 { font-size: 21px; font-weight: 650; letter-spacing: -.35px; line-height: 1.35; margin: 0; }
.history-link { border: 0; background: transparent; color: #202956; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; padding: 6px 1px; }
.history-link:not(:disabled):hover { text-decoration: underline; }
.history-link:disabled { opacity: .4; cursor: default; }
.recent-table-wrap { background: #fff; border: 1px solid #d9d9e1; border-radius: 10px; overflow: auto; }
.recent-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; table-layout: fixed; }
.recent-table thead { background: #f6f5fa; color: #4e5161; }
.recent-table th { font-size: 11px; font-weight: 650; padding: 14px 17px; }
.recent-table th:nth-child(1) { width: 35%; }
.recent-table th:nth-child(2) { width: 16%; }
.recent-table th:nth-child(3) { width: 21%; }
.recent-table th:nth-child(4) { width: 17%; }
.recent-table th:nth-child(5) { width: 11%; }
.recent-table td { padding: 13px 17px; border-top: 1px solid #e8e8ee; line-height: 1.4; color: #3b3e4f; }
.recent-table__title { font-weight: 500; color: #24283d !important; overflow-wrap: anywhere; }
.recent-table__row { cursor: pointer; }
.recent-table__row:hover, .recent-table__row:focus-visible { background: #f7f7fd; outline: none; }
.status-pill { font-size: 11px; font-weight: 600; border-radius: 12px; padding: 5px 9px; white-space: nowrap; display: inline-block; line-height: 1.2; }
.status-pill--success { background: #d9f9dc; color: #277436; }
.status-pill--warning { background: #fff0e6; color: #9a5a31; }
.status-pill--danger { background: #fde6e6; color: #a12a2a; }
.status-pill--neutral { background: #e9eaf2; color: #50577b; }
.table-placeholder { text-align: center; color: #818395 !important; padding: 40px 16px !important; }
.history-note { color: #828393; font-size: 12px; text-align: right; margin: 10px 0 0; }
.dashboard-dialog { padding: 7px 8px; }
.dialog-title { display: flex; justify-content: space-between; align-items: center; font-weight: 700; }
.dialog-actions { padding: 10px 20px 16px; }
.dialog-empty { text-align: center; padding: 36px 10px; color: #73778a; }
.project-preview { display: flex; gap: 20px; justify-content: space-between; align-items: center; border-bottom: 1px solid #ecedf2; padding: 16px 4px; }
.project-preview__name { font-size: 14px; }
@media (max-width: 1100px) { .metrics-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 680px) {
  .dashboard-heading { align-items: start; flex-direction: column; gap: 17px; }
  .dashboard-heading__actions { width: 100%; }
  .dashboard-heading__actions :deep(.v-btn) { flex: 1; padding: 0 8px; }
  .dashboard-heading__copy h1 { font-size: 23px; }
  .metrics-grid { gap: 10px; }
  .metric-card { min-height: 132px; padding: 16px 12px; }
  .metric-card__icon { width: 35px; height: 35px; right: 10px; top: 13px; }
  .metric-card__detail { max-width: calc(100% - 33px); }
  .metric-card__value { font-size: 24px; }
  .metric-card__value--event { font-size: 16px; }
  .metric-card__note { font-size: 10px; }
  .recent-table { min-width: 700px; }
  .recent-section__header h2 { font-size: 20px; }
}
</style>
