export const routerCarrera = [
    { path: '/carrera/nueva', name: 'Nueva carrera', meta: { roles: ['admin'], ability:'academic_manage' }, component: () => import('./Form.vue') },
    { path: '/carrera/:id/editar', name: 'Editar carrera', meta: { roles: ['admin'], ability:'academic_manage' }, component: () => import('./Form.vue') },
    {
        path: '/carrera',
        name: '/carrera',

        component: () => import('./index.vue')
    }
]
