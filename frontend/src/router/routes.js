const routes = [
  {
    path: '/',
    component: () => import('../layouts/MainLayout.vue'),
    children: [
      {
        path: '',
        redirect: '/dashboard'
      },
      {
        path: 'dashboard',
        name: 'dashboard',
        component: () => import('../pages/DashboardPage.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'documents',
        name: 'documents',
        component: () => import('../pages/DocumentsPage.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'documents/new',
        name: 'new-document',
        component: () => import('../pages/NewDocumentPage.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'documents/:id',
        name: 'document-detail',
        component: () => import('../pages/DocumentDetailPage.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'templates',
        name: 'templates',
        component: () => import('../pages/TemplatesPage.vue'),
        meta: { requiresAuth: true }
      },
      {
        path: 'settings',
        name: 'settings',
        component: () => import('../pages/SettingsPage.vue'),
        meta: { requiresAuth: true }
      }
    ]
  },
  {
    path: '/auth',
    component: () => import('../layouts/AuthLayout.vue'),
    children: [
      {
        path: 'login',
        name: 'login',
        component: () => import('../pages/auth/LoginPage.vue'),
        meta: { guest: true }
      },
      {
        path: 'register',
        name: 'register',
        component: () => import('../pages/auth/RegisterPage.vue'),
        meta: { guest: true }
      },
      {
        path: 'forgot-password',
        name: 'forgot-password',
        component: () => import('../pages/auth/ForgotPasswordPage.vue'),
        meta: { guest: true }
      }
    ]
  },
  {
    path: '/sign/:token',
    name: 'sign-document',
    component: () => import('../pages/SignDocumentPage.vue')
  },
  {
    path: '/:catchAll(.*)*',
    component: () => import('../pages/ErrorNotFound.vue')
  }
];

export default routes;
