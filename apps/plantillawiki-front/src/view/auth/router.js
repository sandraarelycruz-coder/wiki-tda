export const routerAuth = [{path:'/invitacion',name:'Aceptar invitación',component:()=>import('../users/Accept.vue')},
    {
        path: "/login",
        name: "Login",
        component: () => import('./Login/Login.vue'),
        meta: {
            layout: "guest",
            guestOnly: true
        },
    },
]