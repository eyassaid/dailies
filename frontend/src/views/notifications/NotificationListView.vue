<script setup>
import { onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { BellRing, CheckCheck } from 'lucide-vue-next'
import { useNotificationStore } from '@/stores/notifications'
import { useReminderStore } from '@/stores/reminders'
import { useToastStore } from '@/stores/toasts'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import ReminderSettingsCard from '@/components/notifications/ReminderSettingsCard.vue'
import NotificationItem from '@/components/notifications/NotificationItem.vue'

const notificationStore = useNotificationStore()
const reminderStore = useReminderStore()
const toast = useToastStore()
const { t } = useI18n()
const { items, unreadCount, loading, error, hasMore } = storeToRefs(notificationStore)
const { settings, loading: settingsLoading, error: settingsError } = storeToRefs(reminderStore)

const handleToggleRead = async (notification) => {
  try {
    await notificationStore.markRead(notification.id, !notification.read)
  } catch (e) {
    toast.error(e.message)
  }
}

// Following the link to the goals counts as reading the reminder
const handleOpen = (notification) => {
  if (!notification.read) notificationStore.markRead(notification.id).catch(() => {})
}

const handleMarkAll = async () => {
  try {
    await notificationStore.markAllRead()
  } catch (e) {
    toast.error(e.message)
  }
}

const handleLoadMore = () => notificationStore.fetchMore().catch((e) => toast.error(e.message))

onMounted(() => {
  // errors are exposed through each store's `error` state and rendered below
  reminderStore.fetch().catch(() => {})
  notificationStore.fetchPage(1).catch(() => {})
})
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <BasePageHeader :title="t('notifications.title')" :description="t('notifications.description')" />

    <section class="mb-8">
      <BaseSkeleton v-if="settingsLoading && !settings" :count="1" />
      <BaseCard v-else-if="settingsError" class="text-sm text-rose-600 dark:text-rose-400">{{ settingsError.message }}</BaseCard>
      <ReminderSettingsCard v-else-if="settings" />
    </section>

    <section>
      <div class="mb-3 flex items-center justify-between gap-3">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ t('notifications.list.title') }}</h2>
        <BaseButton v-if="unreadCount" size="sm" variant="secondary" :icon="CheckCheck" @click="handleMarkAll">
          {{ t('notifications.list.markAllRead') }}
        </BaseButton>
      </div>

      <BaseSkeleton v-if="loading && !items.length" variant="row" :count="3" grid-class="divide-y divide-slate-100 dark:divide-white/5 rounded-xl bg-white dark:bg-slate-900 ring-1 ring-slate-200/80 dark:ring-white/10" />
      <BaseCard v-else-if="error && !items.length" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
      <BaseEmptyState v-else-if="!items.length" :icon="BellRing" :title="t('notifications.list.emptyTitle')" :description="t('notifications.list.emptyText')" />
      <BaseCard v-else flush>
        <ul class="divide-y divide-slate-100 dark:divide-white/5">
          <NotificationItem v-for="notification in items" :key="notification.id" :notification="notification" @toggle-read="handleToggleRead" @open="handleOpen" />
        </ul>
        <div v-if="hasMore" class="border-t border-slate-100 dark:border-white/5 p-3 text-center">
          <BaseButton variant="ghost" size="sm" :loading="loading" @click="handleLoadMore">{{ t('notifications.list.loadMore') }}</BaseButton>
        </div>
      </BaseCard>
    </section>
  </div>
</template>
