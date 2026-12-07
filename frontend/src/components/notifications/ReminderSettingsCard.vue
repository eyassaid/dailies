<script setup>
import { computed, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { AlarmClock, BellOff, BellRing, Smartphone } from 'lucide-vue-next'
import { useReminderStore } from '@/stores/reminders'
import { usePreferenceStore } from '@/stores/preferences'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import { needsHomeScreenInstall } from '@/utils/push'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseInput from '@/components/common/BaseInput.vue'

// State
const reminderStore = useReminderStore()
const { settings, pushSubscribed, pushBlocker } = storeToRefs(reminderStore)
const { locale } = storeToRefs(usePreferenceStore())
const toast = useToastStore()
const { t } = useI18n()

// Reminders go out in the timezone and language of the browser that saved them
const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone

const form = useForm({ enabled: false, time: '20:00' })
const { fields, errors, processing } = form

watch(
  settings,
  (value) => {
    if (value) Object.assign(fields, { enabled: value.enabled, time: value.time })
  },
  { immediate: true },
)

const pushBusy = ref(false)
const showIosHint = computed(() => pushBlocker.value === 'unsupported' && needsHomeScreenInstall())

// Methods
const handleSave = async () => {
  try {
    await form.submit((values) => reminderStore.update({ ...values, timezone: browserTimezone, locale: locale.value }))
    toast.success(t('notifications.settings.saved'))
  } catch (e) {
    if (e.status !== 422) toast.error(e.message)
  }
}

const togglePush = async () => {
  pushBusy.value = true
  try {
    if (pushSubscribed.value) {
      await reminderStore.disablePush()
      toast.info(t('notifications.push.disabled'))
    } else {
      await reminderStore.enablePush()
      toast.success(t('notifications.push.enabled'))
    }
  } catch (e) {
    toast.error(e.code ? t(`notifications.push.errors.${e.code}`) : e.message)
  } finally {
    pushBusy.value = false
  }
}
</script>

<template>
  <BaseCard>
    <form class="space-y-5" novalidate @submit.prevent="handleSave">
      <div class="flex items-start gap-3">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-600 dark:text-brand-400">
          <AlarmClock class="size-5" aria-hidden="true" />
        </span>
        <div class="min-w-0">
          <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ t('notifications.settings.title') }}</h2>
          <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ t('notifications.settings.text') }}</p>
        </div>
      </div>

      <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
        <label class="flex h-10 cursor-pointer items-center gap-3 sm:flex-1">
          <button
            id="reminder-enabled"
            type="button"
            role="switch"
            :aria-checked="fields.enabled"
            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            :class="fields.enabled ? 'bg-brand-600' : 'bg-slate-200 dark:bg-slate-700'"
            @click="fields.enabled = !fields.enabled"
          >
            <span
              class="inline-block size-5 rounded-full bg-white shadow transition-transform"
              :class="fields.enabled ? 'translate-x-5.5 rtl:-translate-x-5.5' : 'translate-x-0.5 rtl:-translate-x-0.5'"
              aria-hidden="true"
            />
          </button>
          <span class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('notifications.settings.enabled') }}</span>
        </label>

        <div class="sm:w-40">
          <BaseInput id="reminder-time" v-model="fields.time" type="time" :label="t('notifications.settings.time')" :error="errors.time" :disabled="!fields.enabled" dir="ltr" />
        </div>

        <BaseButton type="submit" :loading="processing">{{ t('notifications.settings.save') }}</BaseButton>
      </div>

      <p class="text-xs text-slate-500 dark:text-slate-400">
        {{ t('notifications.settings.timezone', { zone: browserTimezone }) }}
      </p>
    </form>

    <div class="mt-6 border-t border-slate-200 dark:border-white/10 pt-5">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
          <Smartphone class="mt-0.5 size-5 shrink-0 text-slate-400 dark:text-slate-500" aria-hidden="true" />
          <div class="min-w-0">
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('notifications.push.title') }}</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
              <template v-if="pushSubscribed">{{ t('notifications.push.on') }}</template>
              <template v-else-if="pushBlocker">{{ t(`notifications.push.blocked.${pushBlocker}`) }}</template>
              <template v-else>{{ t('notifications.push.off') }}</template>
            </p>
            <p v-if="showIosHint" class="mt-1 text-sm text-amber-700 dark:text-amber-300">{{ t('notifications.push.iosHint') }}</p>
          </div>
        </div>
        <BaseButton
          v-if="pushSubscribed || !pushBlocker"
          :variant="pushSubscribed ? 'secondary' : 'primary'"
          :icon="pushSubscribed ? BellOff : BellRing"
          :loading="pushBusy"
          @click="togglePush"
        >
          {{ pushSubscribed ? t('notifications.push.disable') : t('notifications.push.enable') }}
        </BaseButton>
      </div>
    </div>
  </BaseCard>
</template>
