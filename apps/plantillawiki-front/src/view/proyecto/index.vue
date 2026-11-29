<template>
<section class="academic pcatalog"><header><div><h1>Proyectos</h1><p>Repositorio de iniciativas estudiantiles, entregas para FESOL 2026 y cola de aprobación.</p></div><v-btn v-if="canCreate" color="primary" prepend-icon="mdi-plus" to="/proyecto/nuevo">Nuevo proyecto</v-btn></header>
<div class="project-filters"><div class="segments"><button v-for="tab in tabs" :key="tab" :aria-pressed="selected===tab" @click="selected=tab">{{tab}} ({{projects.filter(p=>matches(p,tab)).length}})</button></div>
<input v-model="query" type="search" placeholder="Buscar proyecto, equipo o tags…" aria-label="Buscar proyecto, equipo o tags"><select v-model="career" aria-label="Carrera"><option value="">Todas las carreras</option><option v-for="c in careers" :value="c.id" :key="c.id">{{c.name}}</option></select></div>
<v-alert v-if="error" type="warning">No se pudo cargar el catálogo. <button @click="load">Reintentar</button></v-alert>
<div class="panel scroll"><table><thead><tr><th v-for="h in ['Proyecto','Equipo','Carrera','Evento','Estado','Acciones']" :key="h">{{h}}</th></tr></thead>
<tbody><tr v-for="p in visible" :key="p.id"><td><button class="career-link" @click="detail=p">{{p.title}}</button><small>{{p.stack}}</small></td><td>{{p.team || p.event_subject?.subject_name || '—'}}</td><td>{{careers.find(c=>c.id===p.carrera_id)?.name || p.event_subject?.carrera?.name || '—'}}</td>
<td>{{editions.find(e=>e.id===p.event_id)?.cicle_name || p.event_subject?.event?.cicle_name || 'Anual'}}</td><td><span class="pill" :class="{muted:label(p.status)!=='Publicado'}">{{label(p.status)}}</span></td>
<td class="actions-cell"><v-btn v-if="/^https?:\/\//i.test(p.repository_url)" :href="p.repository_url" target="_blank" rel="noopener noreferrer" aria-label="Abrir repositorio" icon="mdi-open-in-new" size="small" variant="text"/><v-btn v-if="p.editable" :to="'/proyecto/'+p.id+'/editar'" icon="mdi-pencil-outline" :aria-label="'Editar '+p.title" size="small" variant="text"/></td></tr>
<tr v-if="!visible.length"><td colspan="6" class="empty">{{loading?'Cargando proyectos…':error?'Catálogo no disponible.':'No se encontraron proyectos.'}}</td></tr></tbody></table></div>
<footer><small>Mostrando {{visible.length}} de {{filtered.length}} proyectos</small><div><v-btn variant="outlined" :disabled="page===1" @click="page--">Anterior</v-btn> <v-btn variant="outlined" :disabled="page*5>=filtered.length" @click="page++">Siguiente</v-btn></div></footer>
<v-dialog :model-value="!!detail" max-width="550" @update:model-value="detail=null"><v-card v-if="detail" :title="detail.title" :subtitle="detail.team"><v-card-text><p>{{detail.description || 'Sin descripción registrada.'}}</p><p>{{detail.stack}}</p><button v-for="f in detail.files" :key="f.id" @click="downloadFile(detail.id,f)">{{f.original_name}}</button></v-card-text><v-card-actions><v-btn @click="detail=null">Cerrar</v-btn></v-card-actions></v-card></v-dialog></section>
</template>
<script setup>
import {ref,computed,watch,onMounted} from 'vue';
import {getStoredList} from '../../utils/access';
import {label,loadCatalog,downloadFile} from './catalog';
const canCreate=getStoredList('roles').some(r=>['admin','coordinador','teacher'].includes(r));
const tabs=['Todos','Pendientes','Publicados'],selected=ref('Todos'),query=ref(''),career=ref(''),projects=ref([]),careers=ref([]),editions=ref([]),page=ref(1),detail=ref(null),loading=ref(true),error=ref(false);
const matches=(p,t)=>t==='Todos'||label(p.status)===(t==='Pendientes'?'En revisión':'Publicado');
const filtered=computed(()=>projects.value.filter(p=>matches(p,selected.value)&&(!career.value||(p.carrera_id??p.event_subject?.carrera_id)===career.value)&&[p.title,p.team??p.event_subject?.subject_name,p.stack].join(' ').toLowerCase().includes(query.value.trim().toLowerCase())));
const visible=computed(()=>filtered.value.slice((page.value-1)*5,page.value*5));watch([query,career,selected],()=>page.value=1);
async function load(){loading.value=true;error.value=false;try{const d=await loadCatalog();projects.value=d.projects;careers.value=d.careers;editions.value=d.editions;}catch{error.value=true;}finally{loading.value=false;}}
onMounted(load);
</script>
<style src="../carrera/academic.css"></style>
<style scoped>
.project-filters,.segments{display:flex;align-items:center;gap:10px}.project-filters{flex-wrap:wrap;margin-bottom:20px}.segments{background:#f1eff6;border:1px solid #d8d6e1;padding:4px;border-radius:7px;margin-right:auto;gap:2px}.segments button{padding:5px 10px;font-size:.85rem}.segments [aria-pressed=true]{background:white;border-radius:5px;box-shadow:0 1px 4px #0002}.project-filters input{max-width:290px}.project-filters select{width:auto}.actions-cell{white-space:nowrap}
</style>
