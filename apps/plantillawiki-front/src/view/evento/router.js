export const routerEvento = [
    { path: '/evento/nuevo', name: 'Nuevo evento', meta: { roles: ['admin','coordinador'], ability:'academic_manage' }, component: () => import('./Form.vue') },
    { path: '/evento/:id/editar', name: 'Editar evento', meta: { roles: ['admin','coordinador'], ability:'academic_manage' }, component: () => import('./Form.vue') },
    {
        path: '/evento',
        name: '/evento',

        component: () => import('./index.vue')
    }
]
