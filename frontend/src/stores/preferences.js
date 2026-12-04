import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { LOCALE_KEY, THEME_KEY } from '@/utils/constants'
import { i18n, isSupportedLocale, LOCALES } from '@/i18n'

const THEMES = ['light', 'dark', 'system']

// UI-only store (no API calls): per-browser preferences, kept across logins.
export const usePreferenceStore = defineStore('preferences', () => {
  // State
  const stored = localStorage.getItem(THEME_KEY)
  const theme = ref(THEMES.includes(stored) ? stored : 'system')
  const locale = ref(i18n.global.locale.value) // i18n reads LOCALE_KEY on startup

  const media = window.matchMedia('(prefers-color-scheme: dark)')
  const systemPrefersDark = ref(media.matches)
  media.addEventListener('change', (event) => (systemPrefersDark.value = event.matches))

  // Getters
  const isDark = computed(() => theme.value === 'dark' || (theme.value === 'system' && systemPrefersDark.value))
  const direction = computed(() => LOCALES.find((l) => l.value === locale.value)?.dir ?? 'ltr')

  // Keep <html class="dark"> and the browser UI colour in sync
  watch(
    isDark,
    (dark) => {
      document.documentElement.classList.toggle('dark', dark)
      document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#020617' : '#4f46e5')
    },
    { immediate: true },
  )

  // Keep vue-i18n and <html lang dir> in sync (RTL layout for Arabic)
  watch(
    locale,
    (value) => {
      i18n.global.locale.value = value
      document.documentElement.lang = value
      document.documentElement.dir = direction.value
    },
    { immediate: true },
  )

  // Actions
  function setTheme(value) {
    if (!THEMES.includes(value)) return
    theme.value = value
    localStorage.setItem(THEME_KEY, value)
  }

  function setLocale(value) {
    if (!isSupportedLocale(value)) return
    locale.value = value
    localStorage.setItem(LOCALE_KEY, value)
  }

  return { theme, isDark, locale, direction, setTheme, setLocale }
})
