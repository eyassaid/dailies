<script setup>
import { computed, watchEffect } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import DefaultLayout from '@/layouts/DefaultLayout.vue'
import AuthLayout from '@/layouts/AuthLayout.vue'
import BaseToastContainer from '@/components/common/BaseToastContainer.vue'
import BaseConfirmDialog from '@/components/common/BaseConfirmDialog.vue'
import AppStatusBar from '@/components/layout/AppStatusBar.vue'
import { usePreferenceStore } from '@/stores/preferences'

usePreferenceStore() // starts the theme + language sync (<html class lang dir>) for the whole app

const route = useRoute()
const { t } = useI18n()

// Page title follows both the route and the language
watchEffect(() => {
  const app = t('app.name')
  document.title = route.meta.titleKey ? `${t(route.meta.titleKey)} | ${app}` : app
})
const layout = computed(() => (route.meta.layout === 'auth' ? AuthLayout : DefaultLayout))
</script>

<template>
  <component :is="layout">
    <RouterView />
  </component>
  <BaseToastContainer />
  <BaseConfirmDialog />
  <AppStatusBar />
</template>
