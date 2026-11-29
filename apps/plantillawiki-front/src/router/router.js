import { createRouter, createWebHistory } from 'vue-router'
import GuestLayout from '../view/layout/guest-layout.vue'
import AdminLayout from '../view/layout/admin-layout.vue'

import Home from '../view/Home.vue'
import AdminDashboard from '../view/AdminDashboard.vue'
import { routerAuth } from '../view/auth/router.js'
import { configurationRouter } from '../view/configuracion/router.js'
import { routerCarrera } from '../view/carrera/router.js'
import { routerEvento } from '../view/evento/router.js'
import { routerProyecto } from '../view/proyecto/router.js'
import { routerWiki } from '../view/wiki/router.js'
import { routerUsers } from '../view/users/router.js'
import { getStoredList } from '../utils/access.js'
const routes = [
  {
    path: '/',
    component: GuestLayout,
    children: [
      {
        path: '',
        name: 'Home',
        component: Home
      },
      ...routerAuth,
    ],
     meta: {
    guestOnly: true
  }
  },
  {
    path: '/admin',
    component: AdminLayout,
    children: [
      {
        path: '',
        name: 'Dashboard',
        component: AdminDashboard,
        meta: {
          requiresAuth: true,
          roles: ['admin'],
        }
      },
      ...configurationRouter,
      ...routerCarrera,
      ...routerEvento,
      ...routerProyecto,
      ...routerWiki,
      ...routerUsers
    ],
    meta: {
      requiresAuth: true,
      
    }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
    const isAuthenticated = !!localStorage.getItem('token');
    const roles = getStoredList('roles');

    // Rutas protegidas
    if (to.matched.some(record => record.meta.requiresAuth)) {
        if (!isAuthenticated) {
            return next({ name: 'Login' });
        }

        const requiredRoles = to.matched.flatMap(record => record.meta.roles ?? []);
        if (requiredRoles.length && !requiredRoles.some(role => roles.includes(role)) && !(to.meta.ability && getStoredList('permissions').includes(to.meta.ability))) {
            return next({ path: '/wiki' });
        }

        return next();
    }

    // Rutas solo para invitados
    if (to.matched.some(record => record.meta.guestOnly)) {
        if (isAuthenticated) {
            return next(roles.includes('admin') ? { name: 'Dashboard' } : { path: '/wiki' });
        }

        return next();
    }

    next();
});

export default router
