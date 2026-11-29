export const menuItems = [
    {
        title: 'Inicio',
        icon: 'mdi-home-outline',
        to: '/',
        guestOnly: true,
    },
    {
        title: 'Iniciar sesión',
        icon: 'mdi-login',
        to: '/login',
        guestOnly: true,
    },
    {
        title: 'Dashboard',
        icon: 'mdi-view-dashboard-outline',
        to: '/admin',
        requiresAuth: true,
        roles: ['admin'],
    },
    {
        title: 'Carreras',
        icon: 'mdi-school-outline',
        to: '/carrera',
        requiresAuth: true,
        roles: ['admin', 'coordinador', 'teacher', 'student', 'editor', 'reviewer'],
    },
    {
        title: 'Eventos',
        icon: 'mdi-calendar-outline',
        to: '/evento',
        requiresAuth: true,
        roles: ['admin', 'coordinador', 'teacher', 'student', 'editor', 'reviewer'],
    },
    {
        title: 'Proyectos',
        icon: 'mdi-folder-outline',
        to: '/proyecto',
        requiresAuth: true,
        roles: ['admin', 'coordinador', 'teacher', 'student', 'editor', 'reviewer'],
    },
    {
        title:'Revisar proyectos', icon:'mdi-clipboard-check-outline', to:'/proyecto/revision', requiresAuth:true, permisos:['project_review'],
    },
    {
        title: 'Wiki',
        icon: 'mdi-book-open-page-variant-outline',
        to: '/wiki',
        requiresAuth: true,
        roles: ['admin', 'coordinador', 'teacher', 'student', 'editor', 'reviewer'],
    },
    
    {
        title: 'Administración',
        icon: 'mdi-shield-account-outline', to:'/administracion',
        requiresAuth: true,
        roles: ['admin'],
        children: [
            
            {
                title: 'Usuarios',
                icon: 'mdi-account-group-outline',
                to: '/usuarios',
                requiresAuth: true,
                roles: ['admin'],
            },
            {
                title: 'Configuración',
                icon: 'mdi-cog-outline',
                to: '/admin/configuracion',
                requiresAuth: true,
                roles: ['admin'],
            },
        ],
    },
]