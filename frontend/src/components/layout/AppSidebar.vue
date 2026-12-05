<script setup>
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ChartColumn, LayoutDashboard, ListTodo, LogOut, NotebookPen, Receipt, Tags, Target, Users } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import AppLogo from '@/components/common/AppLogo.vue'
import ThemeToggle from '@/components/layout/ThemeToggle.vue'
import LanguageToggle from '@/components/layout/LanguageToggle.vue'

const emit = defineEmits(['navigate'])

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { user, isAdmin } = storeToRefs(authStore)
const { t } = useI18n()

const links = [
  { name: 'dashboard', labelKey: 'nav.dashboard', icon: LayoutDashboard, match: ['dashboard'] },
  { name: 'summary', labelKey: 'nav.summary', icon: ChartColumn, match: ['summary'] },
  { name: 'tasks', labelKey: 'nav.tasks', icon: ListTodo, match: ['tasks'] },
  { name: 'notes', labelKey: 'nav.notes', icon: NotebookPen, match: ['notes', 'note-create', 'note-edit'] },
  { name: 'goals', labelKey: 'nav.goals', icon: Target, match: ['goals'] },
  { name: 'bills', labelKey: 'nav.bills', icon: Receipt, match: ['bills', 'bills-pending'] },
  { name: 'tags', labelKey: 'nav.tags', icon: Tags, match: ['tags'] },
]

const adminLinks = [{ name: 'admin-users', labelKey: 'nav.users', icon: Users, match: ['admin-users'] }]

const sections = computed(() => [
  { key: 'workspace', labelKey: 'nav.workspace', links },
  ...(isAdmin.value ? [{ key: 'admin', labelKey: 'nav.admin', links: adminLinks }] : []),
])

const isActive = (link) => link.match.includes(route.name)

const initials = computed(() =>
  (user.value?.name ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0].toUpperCase())
    .join(''),
)

const handleLogout = async () => {
  await authStore.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="flex h-full flex-col bg-white dark:bg-slate-900">
    <div class="flex h-16 shrink-0 items-center px-6">
      <RouterLink :to="{ name: 'dashboard' }" class="rounded-lg" @click="emit('navigate')">
        <AppLogo />
      </RouterLink>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4" :aria-label="t('nav.main')">
      <template v-for="(section, index) in sections" :key="section.key">
      <p class="mb-2 px-3 text-xs font-semibold tracking-wider text-slate-400 dark:text-slate-500 uppercase" :class="{ 'mt-6': index > 0 }">{{ t(section.labelKey) }}</p>
      <ul class="space-y-1">
        <li v-for="link in section.links" :key="link.name">
          <RouterLink
            :to="{ name: link.name }"
            class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
            :class="isActive(link) ? 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-white'"
            :aria-current="isActive(link) ? 'page' : undefined"
            @click="emit('navigate')"
          >
            <component
              :is="link.icon"
              class="size-5 shrink-0"
              :class="isActive(link) ? 'text-brand-600 dark:text-brand-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300'"
              aria-hidden="true"
            />
            {{ t(link.labelKey) }}
          </RouterLink>
        </li>
      </ul>
      </template>
    </nav>

    <div class="border-t border-slate-200 dark:border-white/10 p-3">
      <div class="mb-1 flex items-center justify-between gap-2 px-3 py-1">
        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t('nav.theme') }}</span>
        <ThemeToggle />
      </div>
      <div class="mb-2 flex items-center justify-between gap-2 px-3 py-1">
        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ t('nav.language') }}</span>
        <LanguageToggle />
      </div>
      <div class="flex items-center gap-3 rounded-lg px-3 py-2">
        <div
          class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-sm font-semibold text-brand-700 dark:text-brand-300"
          aria-hidden="true"
        >
          {{ initials }}
        </div>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ user?.name }}</p>
          <p class="truncate text-xs text-slate-500 dark:text-slate-400" dir="ltr">{{ user?.email }}</p>
        </div>
        <button
          type="button"
          class="rounded-lg p-2 text-slate-400 dark:text-slate-500 transition-colors hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200"
:aria-label="t('nav.logout')"
          :title="t('nav.logout')"
          @click="handleLogout"
        >
          <LogOut class="size-4 rtl:-scale-x-100" aria-hidden="true" />
        </button>
      </div>
    </div>
  </div>
</template>
