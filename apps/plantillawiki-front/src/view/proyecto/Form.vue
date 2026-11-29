<template><form class="academic project-form" @submit.prevent="save"><router-link to="/proyecto">← Volver a proyectos</router-link><header><h1>{{editing?'Editar proyecto':'Nuevo proyecto'}}</h1><div><v-btn variant="outlined" to="/proyecto">Cancelar</v-btn> <v-btn color="primary" type="submit" prepend-icon="mdi-rocket-launch-outline" :disabled="!ready" :loading="saving">{{editing?'Guardar cambios':'Registrar proyecto'}}</v-btn></div></header>
<v-alert v-if="error" type="error">{{error}}</v-alert><div class="form-grid"><div><section class="panel group"><h2>Información del proyecto</h2>
<label>Nombre del proyecto<input v-model.trim="form.title" required maxlength="200"></label>
<div class="pair"><label>Equipo o autor<input v-model.trim="form.team" required maxlength="150"></label><label>Integrantes<input type="number" min="1" max="1000" v-model="form.team_size" required></label></div>
<label>Descripción<textarea rows="4" maxlength="10000" v-model="form.description"/></label>
<div class="pair"><label>Enlace al repositorio<input type="url" placeholder="https://" v-model.trim="form.repository_url"></label><label>Tecnologías (stack)<input v-model.trim="form.stack" maxlength="500"></label></div></section>
<section class="panel group"><header><h2>Archivos del proyecto</h2><small>{{files.length+saved.length}} archivos</small></header><p>Sube la memoria técnica, capturas de pantalla o el paquete de entrega.</p>
<label class="upload" @dragover.prevent @drop.prevent="pick($event.dataTransfer.files)"><v-icon icon="mdi-file-document-outline"/>Arrastra archivos aquí o explora en tu equipo<small>PDF, ZIP, PNG, JPG o Markdown · Máximo 50 MB por archivo</small><input type="file" multiple accept=".pdf,.zip,.png,.jpg,.jpeg,.md" aria-label="Archivos del proyecto" @change="pick($event.target.files);$event.target.value=''"></label>
<div v-for="f in saved" :key="f.id" class="file"><button type="button" @click="downloadFile(route.params.id,f)">{{f.original_name}}</button><button type="button" :aria-label="'Quitar '+f.original_name" @click="removed.push(f.id);saved=saved.filter(x=>x.id!==f.id)">×</button></div>
<div v-for="(f,i) in files" :key="i" class="file"><span>{{f.name}} · {{Math.ceil(f.size/1024)}} KB</span><button type="button" :aria-label="'Quitar '+f.name" @click="files.splice(i,1)">×</button></div></section></div>
<aside class="panel group"><header><h2>Clasificación</h2><span class="pill" :class="{muted:displayStatus!=='Publicado'}">{{displayStatus}}</span></header>
<label>Carrera asociada<select v-model="form.carrera_id"><option value="">Sin carrera asociada</option><option v-for="c in careers" :value="c.id" :key="c.id">{{c.name}}</option></select></label>
<label>Edición o convocatoria<select v-model="form.event_id"><option value="">Anual</option><option v-for="e in editions" :value="e.id" :key="e.id">{{e.cicle_name}}</option></select></label>
<label>Licencia<select v-model="form.license"><option value="">Sin especificar</option><option v-for="l in licenses" :key="l">{{l}}</option></select></label>
<label class="toggle"><span>Código abierto<small>Identifica el proyecto como código abierto.</small></span><input type="checkbox" v-model="form.open_source"></label><label class="toggle"><span>Evaluación FESOL<small>Enviar a revisión del jurado.</small></span><input type="checkbox" v-model="form.evaluation"></label></aside></div></form></template>
<script setup>
import {ref,reactive,computed,onMounted} from 'vue';
import {useRoute,useRouter} from 'vue-router';
import api from '../../utils/axios';
import {loadCatalog,label,downloadFile} from './catalog';
const route=useRoute(),router=useRouter(),editing=!!route.params.id;
const form=reactive({title:'',team:'',team_size:1,description:'',repository_url:'',stack:'',carrera_id:'',event_id:'',license:'MIT',open_source:true,evaluation:true});
const licenses=['MIT','Apache-2.0','GPL-3.0','BSD-3-Clause','CC BY 4.0','Privativa','Otra'];
const careers=ref([]),editions=ref([]),files=ref([]),saved=ref([]),removed=ref([]),ready=ref(false),error=ref(''),saving=ref(false),current=ref('draft');
const displayStatus=computed(()=>['En revisión','Borrador'].includes(label(current.value))?(form.evaluation?'En revisión':'Borrador'):label(current.value));
onMounted(async()=>{try{const d=await loadCatalog();careers.value=d.careers;editions.value=d.editions;
if(editing){const p=d.projects.find(x=>String(x.id)===route.params.id);if(!p?.editable)throw Error();for(const k of Object.keys(form))if(p[k]!=null)form[k]=p[k];form.team=p.team??p.event_subject?.subject_name??'';form.team_size=p.team_size??(p.members_count||1);form.carrera_id=p.carrera_id??p.event_subject?.carrera_id??'';form.event_id=p.event_id??p.event_subject?.event_id??'';saved.value=p.files;current.value=p.status;}ready.value=true;}catch{error.value='No se pudo abrir el formulario con esta cuenta.';}});
function pick(list){const incoming=Array.from(list);if(incoming.some(f=>! /\.(pdf|zip|png|jpe?g|md)$/i.test(f.name)||f.size>50*1024*1024)){error.value='Revisa el formato y el tamaño de los archivos.';return;}files.value.push(...incoming);error.value='';}
async function save(){if(!ready.value||saving.value)return;saving.value=true;error.value='';try{const body=new FormData();for(const [k,v] of Object.entries(form))body.append(k,typeof v==='boolean'?Number(v):v);files.value.forEach(f=>body.append('attachments[]',f));removed.value.forEach(id=>body.append('removed[]',id));await api.post('/proyectos/catalogo'+(editing?'/'+route.params.id:''),body,{headers:{'Content-Type':'multipart/form-data'}});await router.push('/proyecto');}catch(e){error.value=Object.values(e.response?.data?.errors??{}).flat().join(' ')||'No se pudo guardar el proyecto.';}finally{saving.value=false;}}
</script>
<style src="../carrera/academic.css"></style><style scoped>.file{display:flex;align-items:center;justify-content:space-between;padding:10px;border:1px solid #d8d6df;border-radius:6px;margin-top:8px}.file button:last-child{padding:0 8px;font-size:1.25rem}</style>
