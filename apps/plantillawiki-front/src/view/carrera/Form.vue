<template>
<form class="academic" @submit.prevent="save">
  <router-link to="/carrera">← Volver a carreras</router-link>
  <header><h1>{{editing?'Editar carrera':'Nueva carrera'}}</h1><div><v-btn variant="outlined" to="/carrera">Cancelar</v-btn> <v-btn type="submit" color="primary" prepend-icon="mdi-content-save-outline" :loading="saving" :disabled="!ready">Guardar carrera</v-btn></div></header>
  <v-alert v-if="error" type="error" role="alert">{{error}}</v-alert>
  <div class="form-grid"><div><section class="panel group"><h2>Datos académicos</h2>
    <label>Nombre de la carrera<input v-model.trim="form.name" required minlength="3" maxlength="150"></label>
    <div class="pair"><label>Sigla o código<input v-model.trim="form.code" required minlength="3" maxlength="20"></label>
    <label>Facultad<input v-model.trim="form.facultad" list="facultades" maxlength="100"><datalist id="facultades"><option v-for="f in faculties" :key="f" :value="f"/></datalist></label>
    <label>Modalidad<select v-model="form.modalidad"><option>Presencial</option><option>Virtual</option><option>Semipresencial</option></select></label>
    <label>Duración (semestres)<input type="number" min="1" max="40" v-model="form.semestres"></label></div>
    <label>Descripción del programa<textarea v-model="form.descripcion" rows="4" maxlength="5000"/></label></section>
    <section class="panel group"><h2>Plan de estudios</h2><p>Adjunta la malla curricular oficial en PDF para consultarla desde la ficha de la carrera.</p>
    <label class="upload" @dragover.prevent @drop.prevent="pick($event.dataTransfer.files[0])"><v-icon icon="mdi-file-document-outline"/><span>{{file?.name || 'Arrastra el plan de estudios o selecciona un archivo'}}</span><small>PDF · Máximo 15 MB</small><input type="file" accept="application/pdf,.pdf" aria-label="Seleccionar plan de estudios" @change="pick($event.target.files[0])"></label>
    <button v-if="existingPlan" type="button" @click="downloadPlan(route.params.id)">Descargar plan actual</button></section></div>
    <aside class="panel group"><header><h2>Coordinación</h2><span class="pill" :class="{muted:form.situacion!=='Activa'}">{{form.situacion}}</span></header>
    <label>Referente académico<input v-model.trim="form.referente" maxlength="150"></label><label>Correo de contacto<input v-model.trim="form.correo" type="email" maxlength="255"></label>
    <label>Estado inicial<select v-model="form.situacion"><option v-for="s in estados" :key="s">{{s}}</option></select></label>
    <label class="toggle"><span>Visible en FESOL 2026<small>Disponible al postular proyectos.</small></span><input type="checkbox" v-model="form.visible_fesol"></label>
    <label class="toggle"><span>Espacio en la Wiki<small>Crea una categoría de apuntes.</small></span><input type="checkbox" v-model="form.wiki_habilitada"></label></aside></div>
</form></template>
<script setup>
import {reactive,ref,onMounted} from 'vue';
import {useRoute,useRouter} from 'vue-router';
import api from '../../utils/axios';
import {estados,status,downloadPlan} from './catalogo';
const route=useRoute(),router=useRouter(),editing=!!route.params.id;
const form=reactive({name:'',code:'',facultad:'',modalidad:'Presencial',semestres:'',descripcion:'',referente:'',correo:'',situacion:'Activa',visible_fesol:true,wiki_habilitada:true});
const faculties=ref(['Ingeniería','Ciencias','Diseño y Comunicación']),file=ref(null),existingPlan=ref(false),saving=ref(false),ready=ref(!editing),error=ref('');
function pick(f){
  if(!f)return;
  if(!/\.pdf$/i.test(f.name)||f.size>15*1024*1024){error.value='Selecciona un PDF de hasta 15 MB.';return;}
  file.value=f;error.value='';
}
onMounted(async()=>{
  if(!editing)return;
  try{const {data}=await api.get('/carreras/'+route.params.id);const c=data.data;
    for(const key of Object.keys(form))if(c[key]!=null)form[key]=c[key];
    form.situacion=status(c);existingPlan.value=!!c.plan_path;ready.value=true;
  }catch{error.value='No se pudo cargar la carrera.';}
});
async function save(){
  if(!ready.value||saving.value)return;
  saving.value=true;error.value='';
  const body=new FormData();for(const [key,value] of Object.entries(form))body.append(key,typeof value==='boolean'?Number(value):value);
  if(file.value)body.append('plan',file.value);
  try{await api.post('/carreras/catalogo'+(editing?'/'+route.params.id:''),body,{headers:{'Content-Type':'multipart/form-data'}});await router.push('/carrera');}
  catch(e){error.value=Object.values(e.response?.data?.errors??{}).flat().join(' ')||'No se pudo guardar la carrera.';}
  finally{saving.value=false;}
}
</script>
<style src="./academic.css"></style>
