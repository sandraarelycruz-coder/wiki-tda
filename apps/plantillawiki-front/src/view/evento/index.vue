<template>
<section class="agenda">
  <header class="heading"><div><h1>Eventos</h1><p>Agenda de charlas, talleres y actividades del campus para la edición FESOL 2026.</p></div>
    <v-btn v-if="canManage" color="primary" prepend-icon="mdi-plus" to="/evento/nuevo">Nuevo evento</v-btn></header>
  <v-alert v-if="error" type="warning">No se pudo cargar la agenda. <button @click="load">Reintentar</button></v-alert>
  <section class="edition panel"><div><div class="edition-title"><h2>{{edition?.cicle_name || 'FESOL 2026'}}</h2><span v-if="openRegistration" class="badge">Inscripciones abiertas</span></div>
    <p>{{dateRange}} · {{confirmed}} {{confirmed === 1 ? 'actividad confirmada' : 'actividades confirmadas'}} · {{registered}} {{registered === 1 ? 'inscripción registrada' : 'inscripciones registradas'}}</p></div>
    <div class="actions"><select v-if="editions.length>1" v-model="selected" aria-label="Edición"><option v-for="e in editions" :value="e.id" :key="e.id">{{e.cicle_name}}</option></select>
    <v-btn v-if="canManage" variant="outlined" @click="management=!management">{{management?'Cerrar gestión':'Gestionar agenda'}}</v-btn></div></section>
  <div class="toolbar"><div class="tabs" aria-label="Período"><button v-for="period in periods" :key="period" :aria-pressed="!management && active===period" @click="active=period;management=false">{{period}} ({{records.filter(a=>phase(a)===period).length}})</button></div>
    <input v-model="search" type="search" aria-label="Buscar actividad o ponente" placeholder="Buscar actividad o ponente…">
    <select v-model="modality" aria-label="Modalidad"><option value="">Todas las modalidades</option><option v-for="m in modalities" :key="m">{{m}}</option></select></div>
  <h2 v-if="management" class="subheading">Gestión de agenda</h2>
  <div v-if="filtered.length" class="cards"><article v-for="a in filtered" :key="a.id" class="panel card">
    <div class="card-title"><button @click="detail=a">{{a.title}}</button><span class="badge" :class="{pending:a.status!=='Confirmado'}">{{a.status}}</span></div>
    <small>{{a.kind}}</small><ul><li><v-icon icon="mdi-clock-outline"/> {{date(a.activity_date)}} · {{a.starts.slice(0,5)}} – {{a.ends.slice(0,5)}}</li>
    <li><v-icon icon="mdi-map-marker-outline"/> {{a.venue || 'Sede por definir'}} · {{a.modality}}</li><li><v-icon icon="mdi-account-outline"/> {{a.speaker}}</li></ul>
    <footer><span>{{a.registered}} / {{a.capacity}} inscritos</span><v-btn v-if="canManage" :to="'/evento/'+a.id+'/editar'" size="small" variant="text" icon="mdi-pencil-outline" :aria-label="'Editar '+a.title"/></footer></article></div>
  <div v-else-if="!error" class="panel empty"><v-icon icon="mdi-calendar-month-outline" size="30"/><h2>{{loading?'Cargando agenda…':records.length?'No hay actividades con estos filtros':'Aún no hay actividades programadas'}}</h2></div>
  <v-dialog :model-value="!!detail" max-width="520" @update:model-value="detail=null"><v-card v-if="detail" :title="detail.title" :subtitle="detail.kind"><v-card-text>{{detail.description || 'Sin descripción registrada.'}}<p>{{detail.speaker}} · {{detail.venue || 'Sede por definir'}}</p><button v-if="detail.material" @click="download(detail)">Descargar material de apoyo</button></v-card-text><v-card-actions><v-btn @click="detail=null">Cerrar</v-btn></v-card-actions></v-card></v-dialog>
</section></template>
<script setup>
import {computed,onMounted,onBeforeUnmount,ref} from 'vue';
import api from '../../utils/axios';
import {getStoredList} from '../../utils/access';
import {modalities,download} from './agenda';
const canManage=getStoredList('roles').some(r=>['admin','coordinador'].includes(r)) || getStoredList('permissions').includes('academic_manage');
const activities=ref([]),editions=ref([]),selected=ref(null),search=ref(''),modality=ref(''),management=ref(false),detail=ref(null);
const periods=['Próximas','En curso','Pasadas'],active=ref(periods[0]),loading=ref(true),error=ref(false),now=ref(Date.now());
const edition=computed(()=>editions.value.find(e=>e.id===selected.value));
const records=computed(()=>activities.value.filter(a=>a.event_id===selected.value));
const instant=(a,time)=>Date.parse(a.activity_date+'T'+time+'-06:00');
const phase=a=>now.value<instant(a,a.starts)?periods[0]:now.value<instant(a,a.ends)?periods[1]:periods[2];
const filtered=computed(()=>records.value.filter(a=>(management.value||phase(a)===active.value)&&(!modality.value||a.modality===modality.value)&&(a.title+' '+a.speaker).toLocaleLowerCase().includes(search.value.trim().toLocaleLowerCase())));
const confirmed=computed(()=>records.value.filter(a=>a.status==='Confirmado').length);
const registered=computed(()=>records.value.reduce((n,a)=>n+Number(a.registered),0));
const openRegistration=computed(()=>records.value.some(a=>a.preregistration && phase(a)!=='Pasadas' && a.registered<a.capacity));
const date=d=>new Intl.DateTimeFormat('es-SV',{day:'numeric',month:'short'}).format(new Date(d+'T12:00:00'));
const dateRange=computed(()=>{const list=records.value;if(!list.length)return 'Sin actividades';const first=list[0].activity_date,last=list.at(-1).activity_date;return first===last?date(first):date(first)+' – '+date(last);});
let timer;
async function load(){loading.value=true;error.value=false;try{const {data}=await api.get('/eventos/agenda');activities.value=data.activities;editions.value=data.editions;selected.value=data.editions[0]?.id;}catch{error.value=true;}finally{loading.value=false;}}
onMounted(()=>{load();timer=setInterval(()=>now.value=Date.now(),30000);});onBeforeUnmount(()=>clearInterval(timer));
</script>
<style src="./agenda.css"></style>
