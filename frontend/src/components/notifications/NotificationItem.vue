<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Check, Target, Undo2 } from 'lucide-vue-next'
import { formatDate, formatTime, ltr } from '@/utils/formatters'
import { frequencyMeta } from '@/utils/periods'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BaseButton from '@/components/common/BaseButton.vue'

// 1. Props & Emits
const props = defineProps({
  notification: { type: Object, required: true }, // NotificationResource: { id, kind, payload, read, created_at }
})
const emit = defineEmits(['toggle-read', 'open'])

const { t } = useI18n()

// 2. Derived
const goals = computed(() =>
  (props.notification.payload?.goals ?? []).map((goal) => ({
    ...goal,
    period: frequencyMeta(goal.frequency).period,
    progress: ltr(
      goal.unit
        ? t('notifications.goalReminder.progressUnit', { value: goal.value, min: goal.min_target, unit: goal.unit })
        : t('notifications.goalReminder.progress', { value: goal.value, min: goal.min_target }),
    ),
  })),
)
const title = computed(() => t('notifications.goalReminder.title', { date: formatDate(props.notification.payload?.date) }))
</script>

<template>
  <li class="flex gap-3 px-5 py-4" :class="{ 'bg-brand-50/40 dark:bg-brand-500/5': !notification.read }">
    <span class="relative flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400">
      <Target class="size-4" aria-hidden="true" />
      <span v-if="!notification.read" class="absolute -end-0.5 -top-0.5 size-2.5 rounded-full bg-brand-600 ring-2 ring-white dark:ring-slate-900">
        <span class="sr-only">{{ t('notifications.list.unread') }}</span>
      </span>
    </span>

    <div class="min-w-0 flex-1">
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <p class="text-sm text-slate-900 dark:text-white" :class="notification.read ? 'font-medium' : 'font-semibold'">{{ title }}</p>
          <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ formatTime(notification.created_at) }}</p>
        </div>
        <BaseIconButton
          :icon="notification.read ? Undo2 : Check"
          :label="notification.read ? t('notifications.list.markUnread') : t('notifications.list.markRead')"
          @click="emit('toggle-read', notification)"
        />
      </div>

      <ul class="mt-3 flex flex-wrap gap-2">
        <li
          v-for="goal in goals"
          :key="goal.id"
          class="inline-flex items-center gap-2 rounded-lg bg-slate-50 dark:bg-white/5 px-2.5 py-1.5 text-xs ring-1 ring-inset ring-slate-200 dark:ring-white/10"
        >
          <bdi class="font-medium text-slate-800 dark:text-slate-100">{{ goal.title }}</bdi>
          <span class="tabular text-slate-500 dark:text-slate-400">{{ goal.progress }}</span>
          <span class="text-slate-400 dark:text-slate-500">· {{ goal.period }}</span>
        </li>
      </ul>

      <BaseButton class="mt-3" size="sm" variant="ghost" :to="{ name: 'goals' }" @click="emit('open', notification)">
        {{ t('notifications.goalReminder.viewGoals') }}
      </BaseButton>
    </div>
  </li>
</template>
