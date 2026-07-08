import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/authStore';
import { useGroupStore } from '../stores/groupStore';

const resolveGroupsRedirect = () => {
  const groups = useGroupStore();
  const auth = useAuthStore();
  return groups.resolveClassGroupPath(auth.user?.courseId) ?? '/dashboard';
};

const routes = [
  {
    path: '/',
    component: () => import('../shared/components/layout/PublicLayout.vue'),
    meta: { public: true },
    children: [
      { path: '', name: 'home', component: () => import('../modules/public/pages/HomePage.vue') },
      { path: 'about', name: 'about', component: () => import('../modules/public/pages/AboutPage.vue') },
    ],
  },
  { path: '/login', component: () => import('../shared/components/layout/GuestLayout.vue'), meta: { guest: true }, children: [
    { path: '', name: 'login', component: () => import('../modules/auth/pages/LoginPage.vue') },
  ]},
  { path: '/register', component: () => import('../shared/components/layout/GuestLayout.vue'), meta: { guest: true }, children: [
    { path: '', name: 'register', component: () => import('../modules/auth/pages/RegisterPage.vue') },
  ]},
  {
    path: '/',
    component: () => import('../shared/components/layout/AppLayoutWrapper.vue'),
    meta: { requiresAuth: true, requiresStudent: true },
    children: [
      { path: 'dashboard', name: 'dashboard', component: () => import('../modules/discussions/pages/DashboardPage.vue') },
      {
        path: 'groups',
        name: 'groups',
        redirect: resolveGroupsRedirect,
      },
      { path: 'groups/:id', name: 'group-detail', component: () => import('../modules/groups/pages/GroupDetailPage.vue'), props: true },
      { path: 'communities', name: 'communities', component: () => import('../modules/communities/pages/CommunitiesPage.vue') },
      { path: 'resources', name: 'resources', component: () => import('../modules/resources/pages/ResourcesPage.vue') },
      { path: 'search', name: 'search', component: () => import('../modules/search/pages/SearchPage.vue') },
      { path: 'profile', name: 'profile', component: () => import('../modules/user/pages/ProfilePage.vue') },
      { path: 'notifications', name: 'notifications', component: () => import('../modules/notifications/pages/NotificationsPage.vue') },
    ],
  },
  {
    path: '/admin',
    component: () => import('../shared/components/admin/AdminLayoutWrapper.vue'),
    meta: { requiresAuth: true, requiresAdmin: true },
    children: [
      { path: '', name: 'admin.dashboard', component: () => import('../modules/admin/pages/AdminDashboardPage.vue') },
      { path: 'universities', name: 'admin.universities', component: () => import('../modules/admin/pages/AdminUniversitiesPage.vue'), meta: { requiresSuperAdmin: true } },
      { path: 'students', name: 'admin.students', component: () => import('../modules/admin/pages/AdminStudentsPage.vue') },
      { path: 'courses', name: 'admin.courses', component: () => import('../modules/admin/pages/AdminCoursesPage.vue') },
      { path: 'groups', name: 'admin.groups', component: () => import('../modules/admin/pages/AdminGroupsPage.vue') },
      { path: 'communities', name: 'admin.communities', component: () => import('../modules/admin/pages/AdminCommunitiesPage.vue') },
      { path: 'resources', name: 'admin.resources', component: () => import('../modules/admin/pages/AdminResourcesPage.vue') },
      { path: 'reports', name: 'admin.reports', component: () => import('../modules/admin/pages/AdminReportsPage.vue') },
      { path: 'profile', name: 'admin.profile', component: () => import('../modules/admin/pages/AdminProfilePage.vue') },
    ],
  },
];

const router = createRouter({ history: createWebHistory(), routes });

router.beforeEach(async (to) => {
  const auth = useAuthStore();
  await auth.restoreSession();

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } };
  }

  if (auth.isAuthenticated && !auth.isAdmin && to.path.startsWith('/groups')) {
    const groups = useGroupStore();
    if (!groups.groups.length) {
      await groups.fetchGroups();
    }
  }

  if (to.meta.requiresAdmin && !auth.isAdmin) {
    return { name: 'dashboard' };
  }

  if (to.meta.requiresSuperAdmin && !auth.isSuperAdmin) {
    return { name: 'admin.dashboard' };
  }

  if (to.meta.requiresStudent && auth.isAdmin) {
    return { name: 'admin.dashboard' };
  }

  if (to.meta.guest && auth.isAuthenticated) {
    return { name: auth.isAdmin ? 'admin.dashboard' : 'dashboard' };
  }

  return true;
});

export default router;
