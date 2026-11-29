export const routerProyecto = [
    {path:'/proyecto/nuevo',name:'Nuevo proyecto',meta:{roles:['admin','coordinador','teacher']},component:()=>import('./Form.vue')},
    {path:'/proyecto/:id/editar',name:'Editar proyecto',meta:{roles:['admin','coordinador','teacher']},component:()=>import('./Form.vue')},
    {
        path: '/proyecto/revision',
        name: 'ProjectReview',
        meta: { roles: ['admin'], ability:'project_review' },
        component: () => import('./Revision.vue')
    },
    {
        path: '/proyecto',
        name: '/proyecto',

        component: () => import('./index.vue')
    }
]
