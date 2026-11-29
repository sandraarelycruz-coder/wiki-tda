import api from '../../utils/axios';
export const loadCatalog = async () => (await api.get('/proyectos/catalogo')).data;
export function label(status) {
  if (['approved','published','aprobado','completed','complete'].includes(status)) return 'Publicado';
  if (['pending','pendiente','review','in_review','en_revision'].includes(status)) return 'En revisión';
  return ({draft:'Borrador',rejected:'Rechazado',rechazado:'Rechazado'})[status] || status;
}
export async function downloadFile(id,file){
  const {data}=await api.get('/proyectos/'+id+'/archivos/'+file.id,{responseType:'blob'});
  const link=document.createElement('a');link.href=URL.createObjectURL(data);link.download=file.original_name;link.click();setTimeout(()=>URL.revokeObjectURL(link.href),1000);
}
