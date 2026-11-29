export const routerWiki = [
    {path:'/wiki/nuevo',name:'Nuevo artículo',component:()=>import('./Form.vue')},
    {path:'/wiki/articulo/:slug/editar',name:'Editar artículo',component:()=>import('./Form.vue')},
    {path:'/wiki/articulo/:slug',name:'Leer artículo',component:()=>import('./Read.vue')},
    {path:'/wiki/:slug',redirect:to=>({name:'Leer artículo',params:{slug:to.params.slug}})},
    {
        path: '/wiki',
        name: '/wiki',

        component: () => import('./index.vue')
    }
]
