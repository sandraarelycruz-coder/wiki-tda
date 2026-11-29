<template>
<section class="academic wikihome"><header><div><h1>Wiki</h1><p>Artículos, guías de materias y documentación técnica compartida por la comunidad.</p></div><v-btn to="/wiki/nuevo" color="primary" prepend-icon="mdi-plus">Nuevo artículo</v-btn></header>
<div class="tools"><div class="segments"><button v-for="t in tabs" :key="t.name" :aria-pressed="active===t.name" @click="active=t.name">{{t.name}} ({{rows.filter(a=>!t.status||state(a)===t.status).length}})</button></div>
<input v-model="search" type="search" aria-label="Buscar artículo o autor" placeholder="Buscar artículo o autor…"><select v-model="category" aria-label="Categoría"><option value="">Todas las categorías</option><option v-for="c in categories" :key="c.id" :value="c.id">{{c.name}}</option></select></div>
<v-alert v-if="error" type="warning">No se pudo cargar la Wiki. <button @click="load">Reintentar</button></v-alert>
<div class="panel scroll"><table><thead><tr><th v-for="col in ['Artículo','Categoría','Autor','Lecturas','Actualizado','Estado','Acciones']" :key="col">{{col}}</th></tr></thead><tbody>
<tr v-for="a in filtered.slice((page-1)*5,page*5)" :key="a.id"><td><router-link :to="viewPath(a)" class="career-link">{{a.title}}</router-link><small>/wiki/{{a.slug}}</small></td><td>{{a.category?.name}}</td><td>{{a.author?.name}}</td><td>{{Number(a.reads).toLocaleString('es-SV')}}</td><td>{{formatDate(a.updated_at)}}</td><td><span class="pill" :class="{muted:!a.is_published}">{{state(a)}}</span></td><td class="actions"><v-btn variant="text" size="small" icon="mdi-eye-outline" :aria-label="'Leer '+a.title" :to="viewPath(a)"/><v-btn v-if="admin||a.author_id===user.id" variant="text" size="small" icon="mdi-pencil-outline" :aria-label="'Editar '+a.title" :to="viewPath(a)+'/editar'"/></td></tr>
<tr v-if="!filtered.length"><td colspan="7" class="empty">{{loading?'Cargando artículos…':error?'Listado no disponible.':'No se encontraron artículos.'}}</td></tr></tbody></table></div>
<footer><small>Mostrando {{Math.min(5,Math.max(0,filtered.length-(page-1)*5))}} de {{filtered.length}} artículos</small><div><v-btn variant="outlined" :disabled="page<=1" @click="page--">Anterior</v-btn> <v-btn variant="outlined" :disabled="page*5>=filtered.length" @click="page++">Siguiente</v-btn></div></footer>
</section></template>
<script setup>
import {ref,computed,onMounted,watch} from 'vue';
import {catalog,state,viewPath} from './wiki';
const tabs=[{name:'Todos'},{name:'Publicados',status:'Publicado'},{name:'Revisión',status:'Revisión'},{name:'Borradores',status:'Borrador'}];
const active=ref('Todos'),search=ref(''),category=ref(''),page=ref(1),rows=ref([]),categories=ref([]),user=ref({}),admin=ref(false),error=ref(false),loading=ref(true);
const filtered=computed(()=>{const tab=tabs.find(t=>t.name===active.value);return rows.value.filter(a=>(!tab.status||state(a)===tab.status)&&(!category.value||a.category_id===category.value)&&[a.title,a.author?.name].join(' ').toLowerCase().includes(search.value.trim().toLowerCase()));});
const formatDate=s=>new Intl.DateTimeFormat('es-SV',{day:'numeric',month:'short'}).format(new Date(s));
watch([active,search,category],()=>page.value=1);
async function load(){loading.value=true;error.value=false;try{const data=await catalog();rows.value=data.articles;categories.value=data.categories;user.value=data.user;admin.value=data.admin;}catch{error.value=true;}finally{loading.value=false;}}
onMounted(load);
</script>
<style src="../carrera/academic.css"></style>
<style scoped>
.tools,.segments{display:flex;align-items:center;gap:8px}.tools{flex-wrap:wrap;margin-bottom:22px}.segments{border:1px solid #d9d7e0;background:#f5f3f8;border-radius:7px;padding:3px;margin-right:auto}.segments button{font-size:.82rem;padding:5px 8px;border-radius:5px}.segments [aria-pressed=true]{background:white;box-shadow:0 1px 4px #0002}.tools input{max-width:260px}.tools select{width:auto}.actions{white-space:nowrap}.career-link{text-decoration:none}
</style>
