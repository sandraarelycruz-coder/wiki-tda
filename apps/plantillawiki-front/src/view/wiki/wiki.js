import api from '../../utils/axios';

export const catalog = async () => (await api.get('/wiki/catalogo')).data;
export const article = async (slug,read=false) => (await api.get('/wiki/lectura/'+encodeURIComponent(slug),{params:{read:Number(read)}})).data;
export const state = a => a.is_published ? 'Publicado' : a.in_review ? 'Revisión' : 'Borrador';
export const viewPath = a => '/wiki/articulo/'+encodeURIComponent(a.slug);
export async function download(file) {
  const {data}=await api.get('/wiki/adjuntos/'+file.id,{responseType:'blob'});
  const link=document.createElement('a');
  link.href=URL.createObjectURL(data);link.download=file.name;link.click();
  setTimeout(()=>URL.revokeObjectURL(link.href),1000);
}
