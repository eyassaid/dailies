<script setup>
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { Bell } from 'lucide-vue-next'
import { useNotificationStore } from '@/stores/notifications'

const { unreadCount } = storeToRefs(useNotificationStore())
const { t } = useI18n()

const badge = computed(() => (unreadCount.value > 9 ? '9+' : unreadCount.value))
</script>

<template>
  <RouterLink
    :to="{ name: 'notifications' }"
    class="relative rounded-lg p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
    :aria-label="t('notifications.bellLabel', { n: unreadCount })"
  >
    <Bell class="size-5" aria-hidden="true" />
    <span
      v-if="unreadCount"
      class="tabular absolute -end-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-900"
      aria-hidden="true"
    >{{ badge }}</span>
  </RouterLink>
</template>
