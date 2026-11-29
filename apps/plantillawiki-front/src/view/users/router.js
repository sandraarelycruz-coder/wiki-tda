export const routerUsers = [{path:'/administracion/invitar',name:'Invitar colaborador',component:()=>import('./Invite.vue'),meta:{roles:['admin']}},
     {
        path: '/administracion', alias: '/usuarios',
        name: 'Usuarios',
        component: () => import('./index.vue'),
        meta: {
            roles: ['admin'],
        },
    }
]
