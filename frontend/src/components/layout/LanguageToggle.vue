<script setup>
import { computed } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { usePreferenceStore } from '@/stores/preferences'
import { LOCALES } from '@/i18n'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const preferenceStore = usePreferenceStore()
const { locale: currentLocale } = storeToRefs(preferenceStore)
const { t } = useI18n()

// v-model proxy that goes through the store action instead of mutating state
const locale = computed({
  get: () => currentLocale.value,
  set: (value) => preferenceStore.setLocale(value),
})

// Each language is named in itself, so it is recognisable whichever one is active
const options = LOCALES.map(({ value, label }) => ({ value, label }))
</script>

<template>
  <BaseSegmentedControl v-model="locale" :options="options" :label="t('language.label')" />
</template>
