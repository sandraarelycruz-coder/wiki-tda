<template>
  <section class="academic">
    <header><div><h1>Carreras</h1><p>Programas académicos activos, referentes y su vínculo con proyectos y artículos de la wiki.</p></div>
      <v-btn v-if="admin" to="/carrera/nueva" color="primary" prepend-icon="mdi-plus">Nueva carrera</v-btn></header>
    <div class="filters panel"><input v-model="search" aria-label="Buscar carrera o sigla" placeholder="Buscar carrera o sigla…">
      <select v-model="faculty" aria-label="Facultad"><option value="">Todas las facultades</option><option v-for="f in faculties" :key="f">{{ f }}</option></select>
      <select v-model="state" aria-label="Estado"><option value="">Todos los estados</option><option v-for="s in estados" :key="s">{{ s }}</option></select></div>
    <v-alert v-if="error" type="warning">No se pudo cargar el listado. <button @click="load()">Reintentar</button></v-alert>
    <div class="panel scroll"><table><thead><tr><th v-for="col in ['Carrera','Facultad','Referente','Proyectos','Artículos','Estado','Acción']" :key="col">{{ col }}</th></tr></thead>
      <tbody><tr v-for="c in rows" :key="c.id"><td><button class="career-link" @click="detail=c">{{c.name}}</button><small>{{c.code}}</small></td><td>{{c.facultad || '—'}}</td><td>{{c.referente || '—'}}</td><td>{{c.proyectos}}</td><td>{{c.articulos}}</td><td><span class="pill" :class="{muted:status(c)!=='Activa'}">{{status(c)}}</span></td><td>
      <v-btn v-if="admin" :to="'/carrera/'+c.id+'/editar'" variant="text" icon="mdi-pencil-outline" :aria-label="'Editar '+c.name" size="small"/><v-btn v-else icon="mdi-eye-outline" variant="text" aria-label="Ver carrera" @click="detail=c"/></td></tr>
      <tr v-if="!rows.length"><td colspan="7" class="empty">{{loading ? 'Cargando carreras…' : error ? 'Listado no disponible.' : 'No se encontraron carreras.'}}</td></tr></tbody></table></div>
    <footer><small>Mostrando {{rows.length}} de {{total}} carreras</small><div><v-btn variant="outlined" :disabled="page<=1 || loading" @click="load(page-1)">Anterior</v-btn> <v-btn variant="outlined" :disabled="page>=last || loading" @click="load(page+1)">Siguiente</v-btn></div></footer>
    <v-dialog :model-value="!!detail" max-width="480" @update:model-value="detail=null"><v-card v-if="detail" :title="detail.name" :subtitle="detail.code"><v-card-text>{{detail.descripcion || 'Sin descripción registrada.'}}<p v-if="detail.referente">Referente: {{detail.referente}}</p><button v-if="detail.plan_path" @click="downloadPlan(detail.id)">Descargar plan de estudios</button></v-card-text><v-card-actions><v-btn @click="detail=null">Cerrar</v-btn></v-card-actions></v-card></v-dialog>
  </section>
</template>
<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import api from '../../utils/axios';
import { getStoredList } from '../../utils/access';
import { status, estados, downloadPlan } from './catalogo';
const admin=getStoredList('roles').includes('admin') || getStoredList('permissions').includes('academic_manage');
const search=ref(''),faculty=ref(''),state=ref(''),rows=ref([]),faculties=ref([]),detail=ref(null);
const page=ref(1),last=ref(1),total=ref(0),error=ref(false),loading=ref(true);
let timer,version=0;
async function load(n=1){
  const request=++version;
  loading.value=true;error.value=false;
  try{
    const {data}=await api.get('/carreras/catalogo',{params:{page:n,buscar:search.value,facultad:faculty.value,estado:state.value}});
    if(request!==version)return;
    const list=data.listado;
    rows.value=list.data;page.value=list.current_page;last.value=list.last_page;total.value=list.total;faculties.value=data.facultades;
  }catch{if(request===version)error.value=true;}finally{if(request===version)loading.value=false;}
}
watch([search,faculty,state],()=>{clearTimeout(timer);version++;timer=setTimeout(()=>load(),200);});
onMounted(()=>load());onBeforeUnmount(()=>{clearTimeout(timer);version++;});
</script>
<style src="./academic.css"></style>
