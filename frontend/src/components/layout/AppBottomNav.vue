<script setup>
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { Menu } from 'lucide-vue-next'
import { BOTTOM_LINKS, isLinkActive } from '@/utils/navigation'

defineProps({
  menuOpen: { type: Boolean, default: false },
})
const emit = defineEmits(['open-menu'])

const route = useRoute()
const { t } = useI18n()

const isActive = (link) => isLinkActive(link, route.name)
</script>

<template>
  <!-- Phones and tablets: app-style tab bar. "More" opens the full menu (drawer). -->
  <nav
    class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 dark:border-white/10 bg-white/95 dark:bg-slate-900/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden"
    :aria-label="t('nav.bottom')"
  >
    <ul class="mx-auto grid h-16 max-w-lg grid-cols-5">
      <li v-for="link in BOTTOM_LINKS" :key="link.name">
        <RouterLink
          :to="{ name: link.name }"
          class="flex h-full min-h-11 flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors"
          :class="isActive(link) ? 'text-brand-600 dark:text-brand-400' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
          :aria-current="isActive(link) ? 'page' : undefined"
        >
          <span class="flex h-7 w-12 items-center justify-center rounded-full transition-colors" :class="{ 'bg-brand-50 dark:bg-brand-500/15': isActive(link) }">
            <component :is="link.icon" class="size-5" aria-hidden="true" />
          </span>
          {{ t(link.labelKey) }}
        </RouterLink>
      </li>
      <li>
        <button
          type="button"
          class="flex h-full min-h-11 w-full flex-col items-center justify-center gap-1 text-[11px] font-medium text-slate-500 dark:text-slate-400 transition-colors hover:text-slate-800 dark:hover:text-slate-200"
          :aria-expanded="menuOpen"
          @click="emit('open-menu')"
        >
          <span class="flex h-7 w-12 items-center justify-center rounded-full"><Menu class="size-5" aria-hidden="true" /></span>
          {{ t('nav.more') }}
        </button>
      </li>
    </ul>
  </nav>
</template>
