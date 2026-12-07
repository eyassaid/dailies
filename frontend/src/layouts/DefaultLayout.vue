<script setup>
import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { Menu, X } from 'lucide-vue-next'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppBottomNav from '@/components/layout/AppBottomNav.vue'
import AppLogo from '@/components/common/AppLogo.vue'
import NotificationBell from '@/components/notifications/NotificationBell.vue'
import { useNotificationPolling } from '@/composables/useNotificationPolling'

const route = useRoute()
const mobileOpen = ref(false)
const { t } = useI18n()

useNotificationPolling() // unread badge on the bell and in the sidebar

// Close the drawer whenever the page changes
watch(
  () => route.fullPath,
  () => (mobileOpen.value = false),
)
</script>

<template>
  <div class="min-h-screen">
    <!-- Desktop sidebar -->
    <aside class="fixed inset-y-0 start-0 z-30 hidden w-64 border-e border-slate-200 dark:border-white/10 lg:block">
      <AppSidebar />
    </aside>

    <!-- Mobile top bar -->
    <header
      class="sticky top-0 z-30 flex h-[calc(4rem+env(safe-area-inset-top))] items-center gap-3 border-b pt-[env(safe-area-inset-top)] border-slate-200 dark:border-white/10 bg-white/90 dark:bg-slate-900/80 px-4 backdrop-blur sm:px-6 lg:hidden"
    >
      <button
        type="button"
        class="-ms-2 rounded-lg p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
        :aria-label="t('nav.openMenu')"
        :aria-expanded="mobileOpen"
        @click="mobileOpen = true"
      >
        <Menu class="size-5" aria-hidden="true" />
      </button>
      <RouterLink :to="{ name: 'dashboard' }"><AppLogo /></RouterLink>
      <NotificationBell class="ms-auto -me-2" />
    </header>

    <!-- Mobile drawer -->
    <Teleport to="body">
      <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0">
        <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-slate-900/50 dark:bg-black/60 lg:hidden" aria-hidden="true" @click="mobileOpen = false" />
      </Transition>
      <Transition
        enter-active-class="transition-transform duration-200 ease-out"
        enter-from-class="-translate-x-full rtl:translate-x-full"
        leave-active-class="transition-transform duration-150 ease-in"
        leave-to-class="-translate-x-full rtl:translate-x-full"
      >
        <aside v-if="mobileOpen" class="fixed inset-y-0 start-0 z-50 w-72 pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)] bg-white dark:bg-slate-900 shadow-xl lg:hidden" :aria-label="t('nav.menu')">
          <button
            type="button"
            class="absolute end-3 top-[calc(1rem+env(safe-area-inset-top))] z-10 rounded-lg p-2 text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-600 dark:hover:text-slate-300"
            :aria-label="t('nav.closeMenu')"
            @click="mobileOpen = false"
          >
            <X class="size-5" aria-hidden="true" />
          </button>
          <AppSidebar @navigate="mobileOpen = false" />
        </aside>
      </Transition>
    </Teleport>

    <div class="lg:ps-64">
      <!-- Bottom padding keeps content clear of the mobile tab bar -->
      <main class="mx-auto max-w-6xl px-4 pt-8 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:px-6 lg:px-10 lg:py-10">
        <slot />
      </main>
    </div>

    <AppBottomNav :menu-open="mobileOpen" @open-menu="mobileOpen = true" />
  </div>
</template>
