import { intlLocale } from '@/i18n'

// All display formatting follows the UI language (intlLocale() is reactive, so
// templates and computeds that format re-render when the language changes).

// Parse "YYYY-MM-DD" as a LOCAL date (new Date('2026-12-04') would be UTC midnight
// and can show the previous day west of Greenwich).
export function parseLocalDate(value) {
  const [y, m, d] = value.split('-').map(Number)
  return new Date(y, m - 1, d)
}

/**
 * Keep a numeric expression such as "2 / 5" or "6–8" in left-to-right order inside
 * right-to-left text (otherwise the bidi algorithm shows "5 / 2"). Uses Unicode
 * isolates, so it works in plain strings (props, titles), not just in markup.
 */
const LRI = String.fromCharCode(0x2066) // left-to-right isolate
const PDI = String.fromCharCode(0x2069) // pop directional isolate
export const ltr = (text) => `${LRI}${text}${PDI}`

/** Format a "YYYY-MM-DD" date in the UI language. */
export function formatDay(value, options) {
  return parseLocalDate(value).toLocaleDateString(intlLocale(), options)
}

export function formatDate(value) {
  if (!value) return ''
  return formatDay(value, { year: 'numeric', month: 'short', day: 'numeric' })
}

export function formatMoney(value) {
  return Number(value ?? 0).toLocaleString(intlLocale(), {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

/** Today's date as a long label, e.g. "Friday, December 4". */
export function formatToday() {
  return new Date().toLocaleDateString(intlLocale(), { weekday: 'long', month: 'long', day: 'numeric' })
}

/** Today as "YYYY-MM-DD" in local time. */
export function today() {
  return new Date().toLocaleDateString('en-CA')
}

/** "YYYY-MM-DD" shifted by `days` (local time). */
export function addDays(isoDate, days) {
  const date = parseLocalDate(isoDate)
  date.setDate(date.getDate() + days)
  return date.toLocaleDateString('en-CA')
}

export function formatTime(isoDateTime) {
  return new Date(isoDateTime).toLocaleString(intlLocale(), { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })
}

/** The local "YYYY-MM-DD" day of an ISO timestamp such as created_at. */
export function localDay(isoDateTime) {
  return new Date(isoDateTime).toLocaleDateString('en-CA')
}

/** The current month as "YYYY-MM" (local time). */
export function currentMonth() {
  return today().slice(0, 7)
}

/** "YYYY-MM" shifted by `months`. */
export function addMonths(month, months) {
  const [y, m] = month.split('-').map(Number)
  const date = new Date(y, m - 1 + months, 1)
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
}

/** "YYYY-MM" as e.g. "December 2026" in the UI language. */
export function formatMonth(month) {
  return formatDay(`${month}-01`, { year: 'numeric', month: 'long' })
}

export function firstDayOfMonth() {
  const now = new Date()
  return new Date(now.getFullYear(), now.getMonth(), 1).toLocaleDateString('en-CA')
}

const BYTE_UNITS = ['byte', 'kilobyte', 'megabyte', 'gigabyte', 'terabyte']

/** File size in the UI language, 1024-based like the API (e.g. "4.2 MB"). */
export function formatBytes(bytes) {
  let value = Math.max(0, Number(bytes ?? 0))
  let unit = 0
  while (value >= 1024 && unit < BYTE_UNITS.length - 1) {
    value /= 1024
    unit++
  }
  return value.toLocaleString(intlLocale(), {
    style: 'unit',
    unit: BYTE_UNITS[unit],
    unitDisplay: 'short',
    maximumFractionDigits: unit === 0 ? 0 : 1,
  })
}
