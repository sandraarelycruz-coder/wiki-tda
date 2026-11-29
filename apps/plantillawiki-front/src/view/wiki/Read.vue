<template>
<section class="academic wiki-read"><router-link to="/wiki">← Volver a la wiki</router-link>
<v-alert v-if="error" type="warning">No se pudo abrir este artículo.</v-alert>
<article v-else-if="item" class="panel group"><header><div><small>{{item.category?.name}} · {{state(item)}}</small><h1>{{item.title}}</h1><p>{{item.author?.name}} · {{item.reads}} {{Number(item.reads)===1?'lectura':'lecturas'}}</p></div><v-btn v-if="editable" :to="viewPath(item)+'/editar'" variant="outlined">Editar artículo</v-btn></header>
<p v-if="item.summary" class="summary">{{item.summary}}</p>
<div v-for="(line,i) in lines" :key="i" class="paragraph"><component :is="line.heading?'h2':'p'"><span v-if="line.bullet">• </span><template v-for="(part,j) in line.parts" :key="j"><strong v-if="part.bold">{{part.text}}</strong><em v-else-if="part.italic">{{part.text}}</em><a v-else-if="part.href" :href="part.href" target="_blank" rel="noopener noreferrer">{{part.text}}</a><template v-else>{{part.text}}</template></template></component></div>
<div v-if="item.tags.length" class="tags"><v-chip v-for="tag in item.tags" :key="tag.id" size="small">{{tag.name}}</v-chip></div>
<section v-if="item.attachments.length"><h2>Archivos adjuntos</h2><v-btn v-for="f in item.attachments" :key="f.id" variant="text" prepend-icon="mdi-download-outline" @click="download(f)">{{f.name}}</v-btn></section></article><p v-else>Cargando artículo…</p></section>
</template>
<script setup>
import {computed,ref,watch} from 'vue';
import {useRoute} from 'vue-router';
import {article,state,download,viewPath} from './wiki';
import {getStoredList} from '../../utils/access';
const route=useRoute(),item=ref(null),error=ref(false);
const editable=computed(()=>getStoredList('roles').includes('admin')||JSON.parse(localStorage.getItem('user')||'{}')?.id===item.value?.author_id);
function parts(s){
  const tokens=[],pattern=/\*\*([^*]+)\*\*|\*([^*]+)\*|\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g;let last=0;
  for(const m of s.matchAll(pattern)){tokens.push({text:s.slice(last,m.index)},{text:m[1]||m[2]||m[3],bold:!!m[1],italic:!!m[2],href:m[4]});last=m.index+m[0].length;}
  tokens.push({text:s.slice(last)});return tokens;
}
const lines=computed(()=>(item.value?.content||'').split(/\r?\n/).map(s=>({heading:s.startsWith('## '),bullet:s.startsWith('- '),parts:parts(s.replace(/^(## |- )/,''))})));
watch(()=>route.params.slug,async slug=>{error.value=false;item.value=null;try{item.value=await article(slug,true);}catch{error.value=true;}},{immediate:true});
</script>
<style src="../carrera/academic.css"></style><style scoped>.wiki-read{max-width:940px}.wiki-read article{margin-top:15px}.paragraph{min-height:.7rem;overflow-wrap:anywhere}.paragraph p{color:#272b3c;line-height:1.7}.summary{font-size:1.08rem;margin-bottom:18px}.tags{display:flex;gap:6px;margin:20px 0}</style>
