import { createRouter, createWebHistory } from 'vue-router'
import { isAuthenticated, isAdmin, setPostLoginDestination } from '@/services/authStore'

import LandingView from '@/views/LandingView.vue'
import LoginView from '@/views/LoginView.vue'
import RegisterView from '@/views/RegisterView.vue'
import ForgotPasswordView from '@/views/ForgotPasswordView.vue'
import ResetPasswordView from '@/views/ResetPasswordView.vue'
import UserDashboardView from '@/views/UserDashboardView.vue'
import ClassifyView from '@/views/ClassifyView.vue'
import HistoryView from '@/views/HistoryView.vue'
import HistoryDetailView from '@/views/HistoryDetailView.vue'
import ProfileView from '@/views/ProfileView.vue'
import AdminDashboardView from '@/views/AdminDashboardView.vue'
import AdminUsersView from '@/views/AdminUsersView.vue'
import AdminRecommendationsView from '@/views/AdminRecommendationsView.vue'
import NotFoundView from '@/views/NotFoundView.vue'

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior(to) {
    if (to.hash) {
      return { el: to.hash, behavior: 'smooth' }
    }
    return { top: 0 }
  },
  routes: [
    { path: '/', name: 'landing', component: LandingView },
    { path: '/login', name: 'login', component: LoginView, meta: { guestOnly: true } },
    { path: '/register', name: 'register', component: RegisterView, meta: { guestOnly: true } },
    {
      path: '/forgot-password',
      name: 'forgot-password',
      component: ForgotPasswordView,
      meta: { guestOnly: true },
    },
    // Dibuka dari tautan email, jadi tetap bisa diakses walaupun sedang login
    { path: '/reset-password', name: 'reset-password', component: ResetPasswordView },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: UserDashboardView,
      meta: { requiresAuth: true },
    },
    {
      path: '/classify',
      name: 'classify',
      component: ClassifyView,
    },
    {
      path: '/history',
      name: 'history',
      component: HistoryView,
      meta: { requiresAuth: true },
    },
    {
      path: '/history/:id',
      name: 'history-detail',
      component: HistoryDetailView,
      meta: { requiresAuth: true },
    },
    {
      path: '/profile',
      name: 'profile',
      component: ProfileView,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin',
      name: 'admin-dashboard',
      component: AdminDashboardView,
      meta: { requiresAuth: true, requiresAdmin: true },
    },
    {
      path: '/admin/users',
      name: 'admin-users',
      component: AdminUsersView,
      meta: { requiresAuth: true, requiresAdmin: true },
    },
    {
      path: '/admin/recommendations',
      name: 'admin-recommendations',
      component: AdminRecommendationsView,
      meta: { requiresAuth: true, requiresAdmin: true },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: NotFoundView,
    },
  ],
})

/* FR-05: Proteksi halaman terautentikasi dan pembatasan role Admin */
router.beforeEach((to) => {
  if (to.meta.requiresAuth && !isAuthenticated.value) {
    setPostLoginDestination(to.path)
    return { name: 'login' }
  }
  if (to.meta.requiresAdmin && !isAdmin.value) {
    return { name: 'dashboard' }
  }
  if (to.meta.guestOnly && isAuthenticated.value) {
    return isAdmin.value ? { name: 'admin-dashboard' } : { name: 'dashboard' }
  }
  return true
})

export default router
