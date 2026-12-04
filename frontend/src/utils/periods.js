import { t } from '@/i18n'
import { formatDay, parseLocalDate } from '@/utils/formatters'

// Mirrors App\Enums\GoalFrequency on the backend (weeks run Sunday–Saturday).

export const FREQUENCY_VALUES = ['daily', 'weekly', 'monthly']

/** { value, label: 'Daily', period: 'Today' } in the UI language. */
export const frequencyMeta = (value) => {
  const key = FREQUENCY_VALUES.includes(value) ? value : 'daily'
  return { value: key, label: t(`frequency.${key}`), period: t(`frequency.period.${key}`) }
}

/** All frequencies, translated; call inside a computed/template so labels follow the language. */
export const frequencies = () => FREQUENCY_VALUES.map(frequencyMeta)

const iso = (date) => date.toLocaleDateString('en-CA')

/** { start, end } as "YYYY-MM-DD" for the period containing `isoDate`. */
export function periodBounds(frequency, isoDate) {
  const day = parseLocalDate(isoDate)
  if (frequency === 'weekly') {
    const start = new Date(day)
    start.setDate(day.getDate() - day.getDay()) // back to Sunday
    const end = new Date(start)
    end.setDate(start.getDate() + 6)
    return { start: iso(start), end: iso(end) }
  }
  if (frequency === 'monthly') {
    return {
      start: iso(new Date(day.getFullYear(), day.getMonth(), 1)),
      end: iso(new Date(day.getFullYear(), day.getMonth() + 1, 0)),
    }
  }
  return { start: isoDate, end: isoDate }
}

const short = (value, withYear = false) => formatDay(value, { month: 'short', day: 'numeric', ...(withYear && { year: 'numeric' }) })

/** Human label for a period, e.g. "Friday, December 4" · "Nov 30 – Dec 6, 2026" · "December 2026". */
export function periodRangeLabel(frequency, start, end) {
  if (frequency === 'weekly') return `${short(start)} – ${short(end, true)}`
  if (frequency === 'monthly') return formatDay(start, { month: 'long', year: 'numeric' })
  return formatDay(start, { weekday: 'long', month: 'long', day: 'numeric' })
}

/** Short label for one history slot (used in tooltips). */
export function historySlotLabel(frequency, start) {
  if (frequency === 'weekly') return t('frequency.weekOf', { date: short(start) })
  if (frequency === 'monthly') return formatDay(start, { month: 'short', year: 'numeric' })
  return formatDay(start, { weekday: 'short', month: 'short', day: 'numeric' })
}
