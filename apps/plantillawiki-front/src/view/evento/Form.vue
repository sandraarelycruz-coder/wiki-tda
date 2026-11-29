<template>
<form class="agenda" @submit.prevent="save"><router-link to="/evento">← Volver a eventos</router-link>
<header class="heading"><h1>{{editing?'Editar evento':'Nuevo evento'}}</h1><div class="actions"><v-btn variant="outlined" to="/evento">Cancelar</v-btn><v-btn color="primary" type="submit" prepend-icon="mdi-calendar-check-outline" :loading="saving" :disabled="!ready">{{editing?'Guardar cambios':'Publicar evento'}}</v-btn></div></header>
<v-alert v-if="error" type="error">{{error}}</v-alert>
<div class="layout"><div><section class="panel form-card"><h2>Detalles de la actividad</h2>
<label>Título de la actividad<input v-model.trim="form.title" maxlength="150" required></label>
<div class="pairs"><label>Tipo de actividad<select v-model="form.kind"><option v-for="k in kinds" :key="k">{{k}}</option></select></label>
<label>Edición<select v-model="form.event_id"><option v-if="!editions.length" value="">FESOL 2026</option><option v-for="e in editions" :value="e.id" :key="e.id">{{e.cicle_name}}</option></select></label>
<label>Fecha<input type="date" v-model="form.activity_date" required></label><div><span class="field-label">Horario</span><div class="times"><input aria-label="Hora de inicio" type="time" v-model="form.starts" required><span>–</span><input aria-label="Hora de fin" type="time" v-model="form.ends" required></div></div>
<label>Modalidad<select v-model="form.modality"><option v-for="m in modalities" :key="m">{{m}}</option></select></label><label>Sede o enlace<input v-model.trim="form.venue" maxlength="250"></label></div>
<label>Descripción<textarea v-model="form.description" rows="4" maxlength="5000"/></label></section>
<section class="panel form-card"><h2>Imagen y material de apoyo</h2><p>Sube el afiche del evento o una guía para los asistentes.</p>
<label class="drop" @dragover.prevent @drop.prevent="pick($event.dataTransfer.files[0])"><v-icon icon="mdi-image-outline"/>{{file?.name || 'Arrastra una imagen o PDF aquí o explora en tu equipo'}}<small>PNG, JPG o PDF · Máximo 15 MB</small><input type="file" aria-label="Seleccionar material de apoyo" accept=".png,.jpg,.jpeg,.pdf" @change="pick($event.target.files[0])"></label>
<button v-if="existing?.material" type="button" @click="download(existing)">Descargar material actual</button></section></div>
<aside class="panel form-card"><div class="card-title"><h2>Logística</h2><select class="status" aria-label="Estado de la actividad" v-model="form.status"><option>Confirmado</option><option>Pendiente</option><option>Sin sala</option></select></div>
<label>Ponente o responsable<input v-model.trim="form.speaker" required maxlength="150"></label><label>Carrera vinculada<select v-model="form.carrera_id"><option value="">Sin carrera vinculada</option><option v-for="c in careers" :value="c.id" :key="c.id">{{c.name}}</option></select></label>
<label>Cupo máximo<input type="number" min="1" max="100000" required v-model="form.capacity"></label>
<label class="toggle"><span>Inscripción previa<small>Controla la asistencia por cupo.</small></span><input type="checkbox" v-model="form.preregistration"></label>
<label class="toggle"><span>Emitir constancia<small>Habilita la constancia de asistencia.</small></span><input type="checkbox" v-model="form.certificate"></label></aside></div></form>
</template>
<script setup>
import {onMounted,ref,reactive} from 'vue';
import {useRoute,useRouter} from 'vue-router';
import api from '../../utils/axios';
import {modalities,download} from './agenda';
const route=useRoute(),router=useRouter(),editing=!!route.params.id;
const kinds=['Charla magistral','Taller práctico','Competencia por equipos','Sesión en vivo','Feria de cierre','Otra actividad'];
const form=reactive({title:'',kind:kinds[0],event_id:'',activity_date:'',starts:'',ends:'',modality:modalities[0],venue:'',description:'',speaker:'',carrera_id:'',capacity:'',preregistration:true,certificate:false,status:'Confirmado'});
const editions=ref([]),careers=ref([]),file=ref(null),existing=ref(null),error=ref(''),ready=ref(false),saving=ref(false);
function pick(f){if(!f)return;if(!/\.(png|jpe?g|pdf)$/i.test(f.name)||f.size>15*1024*1024){error.value='Selecciona una imagen PNG, JPG o un PDF de hasta 15 MB.';return;}file.value=f;error.value='';}
onMounted(async()=>{try{const {data}=await api.get('/eventos/agenda');editions.value=data.editions;careers.value=data.careers;form.event_id=data.editions[0]?.id??'';
if(editing){const a=data.activities.find(x=>String(x.id)===route.params.id);if(!a)throw Error();existing.value=a;for(const k of Object.keys(form))form[k]=a[k]??'';form.starts=a.starts.slice(0,5);form.ends=a.ends.slice(0,5);}ready.value=true;}catch{error.value='No se pudo cargar la información de la actividad.';}});
async function save(){if(!ready.value||saving.value)return;if(form.ends<=form.starts){error.value='La hora de fin debe ser posterior a la de inicio.';return;}saving.value=true;error.value='';
try{const body=new FormData();for(const [key,v] of Object.entries(form))body.append(key,typeof v==='boolean'?Number(v):v);if(file.value)body.append('material',file.value);
await api.post('/eventos/agenda'+(editing?'/'+route.params.id:''),body,{headers:{'Content-Type':'multipart/form-data'}});await router.push('/evento');}
catch(e){error.value=Object.values(e.response?.data?.errors??{}).flat().join(' ')||'No se pudo guardar la actividad.';}finally{saving.value=false;}}
</script>
<style src="./agenda.css"></style>
