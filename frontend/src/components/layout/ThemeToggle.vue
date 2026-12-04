<script setup>
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import { Monitor, Moon, Sun } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { usePreferenceStore } from '@/stores/preferences'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const preferenceStore = usePreferenceStore()
const { theme: currentTheme } = storeToRefs(preferenceStore)

// v-model proxy that goes through the store action instead of mutating state
const theme = computed({
  get: () => currentTheme.value,
  set: (value) => preferenceStore.setTheme(value),
})

const { t } = useI18n()

const options = computed(() => [
  { value: 'light', label: t('theme.light'), icon: Sun },
  { value: 'dark', label: t('theme.dark'), icon: Moon },
  { value: 'system', label: t('theme.system'), icon: Monitor },
])
</script>

<template>
  <BaseSegmentedControl v-model="theme" :options="options" :label="t('theme.label')" icon-only />
</template>
