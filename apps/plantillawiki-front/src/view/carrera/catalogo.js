import api from '../../utils/axios';
export const estados=['Activa','En revisión','Inactiva'];
export const status=c=>!c.estado?'Inactiva':c.en_revision?'En revisión':'Activa';
export async function downloadPlan(id){
  const {data}=await api.get('/carreras/'+id+'/plan',{responseType:'blob'});
  const link=document.createElement('a');
  link.href=URL.createObjectURL(data);link.download='plan-de-estudios.pdf';link.click();
  setTimeout(()=>URL.revokeObjectURL(link.href),1000);
}
