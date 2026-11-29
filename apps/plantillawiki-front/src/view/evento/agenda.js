import api from '../../utils/axios';
export const modalities=['Presencial','Virtual','Híbrida'];
export async function download(activity){
  const {data}=await api.get('/eventos/agenda/'+activity.id+'/material',{responseType:'blob'});
  const link=document.createElement('a');
  link.href=URL.createObjectURL(data);
  link.download='material-de-apoyo.'+activity.material.split('.').pop();
  link.click();
  setTimeout(()=>URL.revokeObjectURL(link.href),1000);
}
