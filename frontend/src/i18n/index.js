import { createI18n } from 'vue-i18n'
import en from '@/i18n/locales/en'
import ar from '@/i18n/locales/ar'
import { LOCALE_KEY } from '@/utils/constants'

export const LOCALES = [
  { value: 'en', label: 'English', short: 'EN', dir: 'ltr' },
  { value: 'ar', label: 'العربية', short: 'ع', dir: 'rtl' },
]

export const isSupportedLocale = (value) => LOCALES.some((l) => l.value === value)

// Arabic has six plural forms: zero, one, two, few (3–10), many (11–99), other (100+)
const AR_FORMS = ['zero', 'one', 'two', 'few', 'many', 'other']
const arPlural = new Intl.PluralRules('ar')

const stored = localStorage.getItem(LOCALE_KEY)

export const i18n = createI18n({
  legacy: false,
  locale: isSupportedLocale(stored) ? stored : 'en',
  fallbackLocale: 'en',
  messages: { en, ar },
  pluralRules: {
    ar: (choice, choicesLength) => Math.min(AR_FORMS.indexOf(arPlural.select(choice)), choicesLength - 1),
  },
})

/** Current UI locale ('en' | 'ar'); reactive, so computeds that call it update on switch. */
export const currentLocale = () => i18n.global.locale.value

export const isRtl = () => currentLocale() === 'ar'

/**
 * BCP 47 tag for Intl date/number formatting. Arabic keeps Western digits (0-9) so
 * numbers match what people type into number fields; month and day names are Arabic.
 */
export const intlLocale = () => (currentLocale() === 'ar' ? 'ar-u-nu-latn' : 'en-US')

/** Translate outside components (stores, utils, http). */
export const t = (...args) => i18n.global.t(...args)
