import { createRouter, createWebHistory } from 'vue-router'
import routes from './routes'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior: (to, from, saved) => saved ?? { top: 0 },
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (auth.isAuthenticated) {
    try {
      await auth.fetchUser()
    } catch {
      // A 401 is handled globally by the http interceptor (clears the token, redirects to login)
    }
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }
  if (!auth.user) return // user couldn't be loaded; the http interceptor handles an expired session

  if (to.meta.requiresAdmin && !auth.isAdmin) {
    return { name: 'dashboard' }
  }
  if (to.meta.requiresBillAccess && !auth.hasBillAccess) {
    return { name: 'bills-pending' }
  }
  if (to.name === 'bills-pending' && auth.hasBillAccess) {
    return { name: 'bills' }
  }
})

export default router
