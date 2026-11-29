<template><section class="academic management"><header><div><h1>Administración</h1><p>Gestiona roles del equipo, permisos de publicación y parámetros de FESOL 2026.</p></div><v-btn color="primary" prepend-icon="mdi-account-plus-outline" to="/administracion/invitar">Invitar colaborador</v-btn></header>
<v-alert v-if="error" type="error" closable @click:close="error=''">{{error}}</v-alert>
<div class="stats"><article class="panel" v-for="s in stats" :key="s.role"><div><small>{{s.title}}</small><strong>{{loading?'—':users.filter(u=>u.role===s.role).length}}</strong><small>{{s.note}}</small></div><v-icon :icon="s.icon"/></article></div>
<header class="team-head"><h2>Equipo y permisos</h2><div class="segments"><button v-for="f in filters" :key="f.id" @click="filter=f.id" :aria-pressed="filter===f.id">{{f.name}}</button></div></header>
<div class="panel scroll"><table><thead><tr><th v-for="col in ['Nombre','Correo institucional','Rol','Último acceso','Estado','Acción']" :key="col">{{col}}</th></tr></thead>
<tbody><tr v-for="u in team" :key="(u.invited?'i':'u')+u.id"><td><b>{{u.name}}</b></td><td>{{u.email}}</td><td>{{roles[u.role]||u.role}}</td><td>{{u.invited?'Pendiente':date(u.last_login_at)}}</td><td><span class="pill" :class="{muted:u.invited}">{{u.invited?(new Date(u.expires_at)<new Date()?'Vencida':'Invitado'):'Activo'}}</span></td><td><button :disabled="busy||u.email===email" @click="u.invited?resend(u):edit(u)">{{u.invited?'Reenviar':'Editar rol'}}</button></td></tr><tr v-if="!team.length"><td colspan="6" class="empty">{{loading?'Cargando equipo…':'No hay colaboradores en este grupo.'}}</td></tr></tbody></table></div>
<SettingsPanels v-if="initialSettings" :initial="initialSettings" />
<v-dialog :model-value="!!target" max-width="450" @update:model-value="target=null"><v-card v-if="target" title="Editar rol"><v-card-text>{{target.name}} · {{target.email}}<v-select v-model="selectedRole" label="Rol asignado" :items="Object.entries(roles).map(([value,title])=>({value,title}))"/></v-card-text><v-card-actions><v-btn @click="target=null">Cancelar</v-btn><v-btn :disabled="busy" @click="saveRole">Guardar rol</v-btn></v-card-actions></v-card></v-dialog>

<v-snackbar v-model="noticeOpen">{{notice}}</v-snackbar></section></template>
<script setup>
import {ref,computed,onMounted} from 'vue';
import SettingsPanels from '../configuracion/SettingsPanels.vue';
import api from '../../utils/axios';
import {roles,date,explain} from './administracion';
const stats=[{title:'Administradores',role:'admin',note:'Acceso total al panel',icon:'mdi-shield-account-outline'},{title:'Editores de wiki',role:'editor',note:'Publican guías y apuntes',icon:'mdi-file-edit-outline'},{title:'Revisores FESOL',role:'reviewer',note:'Validan proyectos postulados',icon:'mdi-clipboard-check-outline'}];
const filters=[{id:'',name:'Todos'},{id:'admin',name:'Administradores'},{id:'editor',name:'Editores'},{id:'reviewer',name:'Revisores'}];
const users=ref([]),invites=ref([]),initialSettings=ref(null),filter=ref(''),loading=ref(true),busy=ref(false),error=ref(''),notice=ref(''),noticeOpen=ref(false),target=ref(null),selectedRole=ref('');
const email=JSON.parse(localStorage.getItem('user')||'{}')?.email;
const team=computed(()=>[...users.value,...invites.value.map(i=>({...i,invited:true}))].filter(u=>!filter.value||u.role===filter.value));
function notify(s){notice.value=s;noticeOpen.value=true;}
async function load(){try{const {data}=await api.get('/administracion');users.value=data.users;invites.value=data.invitations;initialSettings.value={settings:data.settings,backup:data.backup};}catch(e){error.value=explain(e);}finally{loading.value=false;}}
async function run(fn){busy.value=true;error.value='';try{await fn();await load();}catch(e){error.value=explain(e);}finally{busy.value=false;}}
function edit(u){target.value=u;selectedRole.value=u.role;}
function saveRole(){run(async()=>{await api.patch('/administracion/equipo/'+target.value.id,{role:selectedRole.value});target.value=null;notify('Rol actualizado.');});}
function resend(i){run(async()=>{const {data}=await api.post('/administracion/invitaciones/'+i.id+'/reenviar');notify(data.local_mail?'Reenvío registrado en el correo local de Laravel.':'Invitación reenviada.');});}
onMounted(load);
</script><style src="../carrera/academic.css"></style><style scoped>
.stats,.settings-grid{display:grid;gap:20px}.stats{grid-template-columns:repeat(3,1fr);margin-bottom:25px}.stats article{display:flex;align-items:center;justify-content:space-between;padding:22px}.stats strong{display:block;font-size:1.9rem}.stats .v-icon{background:#e8e9f7;padding:20px;border-radius:9px}.segments,.backup-actions{display:flex;gap:6px;flex-wrap:wrap}.segments button{border:1px solid #d7d6e1;border-radius:20px;padding:4px 12px;font-size:.8rem}.segments [aria-pressed=true]{background:#242d59;color:white}.settings-grid{grid-template-columns:1fr 1fr;margin-top:20px}.backup-actions{margin-top:24px}.management td button:disabled{opacity:.45}.management header.team-head{margin-bottom:12px}@media(max-width:800px){.stats,.settings-grid{grid-template-columns:1fr}}
</style>
