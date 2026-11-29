<template>
  <div>
    <v-alert v-if="error" type="error" closable @click:close="error = ''">{{ error }}</v-alert>
    <div class="settings-grid"><section class="group panel"><h2>Parámetros de FESOL 2026</h2><label v-for="s in switches" :key="s.key" class="toggle"><span>{{s.name}}<small>{{s.note}}</small></span><input type="checkbox" :checked="settings[s.key]" :disabled="loading||busy||!Object.hasOwn(settings,s.key)" @change="toggle(s.key,$event)"></label></section>
<section class="group panel"><h2>Respaldo y auditoría</h2><p>Descarga una copia de las carreras, la agenda, los proyectos y los artículos con sus archivos.</p><small>{{backup?'Último respaldo: '+date(backup.created_at)+' · '+Math.ceil(backup.bytes/1024)+' KB':'Aún no hay respaldos registrados.'}}</small><div class="backup-actions"><v-btn variant="outlined" :disabled="busy" @click="createBackup">Generar respaldo ahora</v-btn><v-btn v-if="backup" variant="text" @click="downloadBackup">Descargar ZIP</v-btn><v-btn variant="outlined" @click="audit">Ver registro de actividad</v-btn></div></section></div>
    <v-dialog v-model="showLog" max-width="680"><v-card title="Registro de actividad"><v-card-text><p v-if="!log.length">Aún no hay actividad administrativa registrada.</p><p v-for="l in log" :key="l.id">{{date(l.created_at)}} · {{l.actor}} · {{l.action}}</p></v-card-text><v-card-actions><v-btn @click="showLog=false">Cerrar</v-btn></v-card-actions></v-card></v-dialog>
    <v-snackbar v-model="noticeOpen">{{ notice }}</v-snackbar>
  </div>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import api from '../../utils/axios';
import { date, explain } from '../users/administracion';

const props = defineProps({ initial: Object });
const settings = ref(props.initial?.settings || {});
const backup = ref(props.initial?.backup || null);
const loading = ref(!props.initial);
const busy = ref(false);
const error = ref('');
const notice = ref('');
const noticeOpen = ref(false);
const showLog = ref(false);
const log = ref([]);
const switches = [
  { key: 'registration', name: 'Registro de proyectos', note: 'Permite postular nuevos proyectos a FESOL.' },
  { key: 'review', name: 'Revisión obligatoria', note: 'Envía los proyectos nuevos a revisión antes de su aprobación.' },
  { key: 'attachments', name: 'Adjuntos en la wiki', note: 'Permite subir archivos al crear o editar artículos.' }
];
onMounted(async () => {
  if (props.initial) return;
  try {
    const { data } = await api.get('/administracion');
    settings.value = data.settings;
    backup.value = data.backup;
  } catch (e) { error.value = explain(e); }
  finally { loading.value = false; }
});
async function changeSetting(key, value) {
  busy.value = true;
  error.value = '';
  try {
    await api.patch('/administracion/parametros', { [key]: value });
    settings.value[key] = value;
    notify('Parámetro actualizado.');
  } catch (e) { error.value = explain(e); }
  finally { busy.value = false; }
}
function notify(message) { notice.value = message; noticeOpen.value = true; }
async function createBackup() {
  busy.value = true;
  try {
    await api.post('/administracion/respaldos');
    backup.value = (await api.get('/administracion')).data.backup;
    notify('Respaldo generado.');
  } catch (e) { error.value = explain(e); }
  finally { busy.value = false; }
}
function toggle(key, event) {
  const requested = event.target.checked;
  event.target.checked = Boolean(settings.value[key]);
  changeSetting(key, requested);
}
async function downloadBackup(){try{const {data}=await api.get('/administracion/respaldos/'+backup.value.id,{responseType:'blob'});const a=document.createElement('a');a.href=URL.createObjectURL(data);a.download='FESOL-respaldo-'+backup.value.id+'.zip';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);}catch(e){error.value=explain(e);}}
async function audit(){try{log.value=(await api.get('/administracion/actividad')).data;showLog.value=true;}catch(e){error.value=explain(e);}}
</script>
<style scoped>
.settings-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 20px; margin-top: 20px; }
.backup-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; }
@media (max-width: 800px) { .settings-grid { grid-template-columns: 1fr; } }
</style>