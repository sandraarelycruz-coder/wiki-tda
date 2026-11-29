export const roles={admin:'Administrador',editor:'Editor de wiki',reviewer:'Revisor FESOL',coordinador:'Coordinador',teacher:'Docente',student:'Estudiante'};
export const abilities=[
  {id:'wiki_publish',name:'Publicar y editar artículos de wiki',description:'Crear guías, subir adjuntos y actualizar contenido.'},
  {id:'project_review',name:'Revisar proyectos de FESOL 2026',description:'Validar postulaciones y aprobar su publicación.'},
  {id:'academic_manage',name:'Gestionar carreras y eventos',description:'Registrar programas académicos y actividades en agenda.'}
];
export function explain(e){return Object.values(e.response?.data?.errors||{}).flat().join(' ')||e.response?.data?.message||'No se pudo completar la operación.';}
export function date(s){return s?new Intl.DateTimeFormat('es-SV',{dateStyle:'medium',timeStyle:'short',timeZone:'America/El_Salvador'}).format(new Date(/[Z+]|-\d\d:\d\d$/.test(s.slice(10))?s:s.replace(' ','T')+'Z')):'Sin acceso registrado';}
