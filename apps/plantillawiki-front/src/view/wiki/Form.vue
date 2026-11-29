<template>
<form class="academic wiki-editor" @submit.prevent="save">
<router-link to="/wiki">← Volver a la wiki</router-link>
<header><h1>{{editing?'Editar artículo':'Nuevo artículo'}}</h1><div><v-btn variant="outlined" type="submit" value="draft" :disabled="!ready||saving">Guardar borrador</v-btn> <v-btn color="primary" type="submit" value="published" prepend-icon="mdi-upload-outline" :disabled="!ready" :loading="saving">{{review?'Enviar a revisión':'Publicar artículo'}}</v-btn></div></header>
<v-alert v-if="error" type="error">{{error}}</v-alert>
<div class="form-grid"><div><section class="panel group"><h2>Información del artículo</h2><label>Título del artículo<input required maxlength="255" v-model.trim="form.title"></label><label>Resumen breve<input maxlength="1000" v-model="form.summary"></label>
<label for="wiki-content">Contenido</label><div class="editor"><div class="toolbar"><button v-for="b in buttons" :key="b.label" type="button" :aria-label="b.label" :title="b.label" @click="format(b)"><v-icon :icon="b.icon" size="18"/></button></div>
<textarea id="wiki-content" ref="field" v-model="form.content" required maxlength="100000" rows="8"/></div></section>
<section class="panel group"><h2>Archivos adjuntos</h2><p>Adjunta guías en PDF, documentos de texto o paquetes ZIP de ejemplo.</p><label class="upload" @dragover.prevent @drop.prevent="pick($event.dataTransfer.files)"><v-icon icon="mdi-file-document-outline"/>Arrastra archivos aquí o explora en tu equipo<small>PDF, DOCX, Markdown o ZIP · Máximo 25 MB por archivo</small><input type="file" multiple accept=".pdf,.docx,.md,.zip" aria-label="Seleccionar archivos adjuntos" @change="pick($event.target.files);$event.target.value=''"></label>
<div v-for="f in kept" :key="f.id" class="file"><button type="button" @click="download(f)">{{f.name}}</button><button type="button" :aria-label="'Quitar '+f.name" @click="removed.push(f.id);kept=kept.filter(x=>x.id!==f.id)">×</button></div><div v-for="(f,i) in files" :key="i" class="file">{{f.name}} · {{Math.ceil(f.size/1024)}} KB <button type="button" :aria-label="'Quitar '+f.name" @click="files.splice(i,1)">×</button></div></section></div>
<aside class="panel group"><header><h2>Publicación</h2><span class="pill" :class="{muted:badge!=='Publicado'}">{{badge}}</span></header>
<label>Categoría<select v-model="form.category_id"><option v-if="!options.categories.some(c=>c.name==='General')" value="">General</option><option v-for="c in options.categories" :key="c.id" :value="c.id">{{c.name}}</option></select></label>
<label>Carrera asociada<select v-model="form.carrera_id"><option value="">Sin carrera asociada</option><option v-for="c in options.careers" :key="c.id" :value="c.id">{{c.name}}</option></select></label>
<label>Evento vinculado<select v-model="form.event_id"><option value="">Sin evento vinculado</option><option v-for="e in options.events" :key="e.id" :value="e.id">{{e.cicle_name}}</option></select></label>
<label>Autor responsable<input readonly :value="author"></label><label>Etiquetas<input v-model="tags"><small>Separa las etiquetas con comas.</small></label>
<label class="toggle"><span>Solicitar revisión</span><input type="checkbox" v-model="review"></label></aside></div>
</form></template>
<script setup>
import {ref,reactive,onMounted,computed,nextTick} from 'vue';
import {useRoute,useRouter} from 'vue-router';
import api from '../../utils/axios';
import {article,catalog,download,state} from './wiki';
const route=useRoute(),router=useRouter(),editing=!!route.params.slug;
const options=reactive({categories:[],careers:[],events:[]}),form=reactive({title:'',summary:'',content:'',category_id:'',carrera_id:'',event_id:''});
const author=ref(''),tags=ref(''),review=ref(false),initial=ref('Borrador'),badge=computed(()=>review.value?'Revisión':initial.value==='Revisión'?'Borrador':initial.value);
const files=ref([]),kept=ref([]),removed=ref([]),error=ref(''),ready=ref(false),saving=ref(false),field=ref(null),id=ref(null);
const buttons=[{label:'Negrita',icon:'mdi-format-bold',pre:'**',post:'**'},{label:'Cursiva',icon:'mdi-format-italic',pre:'*',post:'*'},{label:'Encabezado',icon:'mdi-format-header-2',pre:'## ',line:true},{label:'Lista',icon:'mdi-format-list-bulleted',pre:'- ',line:true},{label:'Enlace',icon:'mdi-link-variant',pre:'[',post:'](https://)'}];
async function format(b){const el=field.value;const start=b.line?el.value.lastIndexOf('\n',Math.max(0,el.selectionStart-1))+1:el.selectionStart;const end=el.selectionEnd;const selected=el.value.slice(start,end)||'Texto';form.content=el.value.slice(0,start)+b.pre+selected+(b.post||'')+el.value.slice(end);await nextTick();el.focus();el.setSelectionRange(start+b.pre.length,start+b.pre.length+selected.length);}
function pick(list){const incoming=Array.from(list);if(incoming.some(f=>! /\.(pdf|docx|md|zip)$/i.test(f.name)||f.size>25*1024*1024)){error.value='Verifica que cada archivo tenga un formato permitido y pese hasta 25 MB.';return;}files.value.push(...incoming);error.value='';}
onMounted(async()=>{try{const d=await catalog();Object.assign(options,{categories:d.categories,careers:d.careers,events:d.events});author.value=d.user.name;form.category_id=d.categories.find(c=>c.name==='General')?.id??'';
if(editing){const a=await article(route.params.slug);if(!d.admin&&a.author_id!==d.user.id)throw Error();id.value=a.id;author.value=a.author?.name;for(const k of Object.keys(form))form[k]=a[k]??'';tags.value=a.tags.map(t=>t.name).join(', ');review.value=a.in_review&&!a.is_published;initial.value=state(a);kept.value=a.attachments;}ready.value=true;}catch{error.value='No se pudo abrir el editor con esta cuenta.';}});
async function save(event){if(!ready.value||saving.value)return;saving.value=true;error.value='';try{const body=new FormData();for(const [k,v] of Object.entries(form))body.append(k,v);body.append('status',event.submitter?.value==='draft'?'draft':review.value?'review':'published');
for(const t of new Set(tags.value.split(',').map(t=>t.trim()).filter(Boolean)))body.append('labels[]',t);
files.value.forEach(f=>body.append('attachments[]',f));removed.value.forEach(i=>body.append('removed[]',i));
await api.post('/wiki/editor'+(editing?'/'+id.value:''),body,{headers:{'Content-Type':'multipart/form-data'}});await router.push('/wiki');}
catch(e){error.value=Object.values(e.response?.data?.errors??{}).flat().join(' ')||'No se pudo guardar el artículo.';}finally{saving.value=false;}}
</script>
<style src="../carrera/academic.css"></style><style scoped>.editor{border:1px solid #d2d0dd;border-radius:7px;overflow:hidden;margin-top:5px}.editor textarea{border:0;width:100%;display:block}.toolbar,.file{display:flex;align-items:center;gap:6px;padding:6px 10px;background:#f4f2f7}.toolbar button,.file button{padding:4px}.file{margin-top:8px;justify-content:space-between}.wiki-editor .group>p{font-size:.88rem}</style>
