import { BookOpen, Bus, CircleEllipsis, Clapperboard, HeartPulse, House, ShoppingBag, ShoppingCart, UtensilsCrossed, Zap } from 'lucide-vue-next'

// Same values as App\Enums\ExpenseCategory. Labels: i18n `expenses.categories.<value>`.
// `bar` colors the breakdown bars, `chip` the small icon badge.
export const EXPENSE_CATEGORIES = [
  { value: 'food', icon: UtensilsCrossed, bar: 'bg-orange-500', chip: 'bg-orange-50 text-orange-600 dark:bg-orange-500/10 dark:text-orange-400' },
  { value: 'groceries', icon: ShoppingCart, bar: 'bg-lime-500', chip: 'bg-lime-50 text-lime-700 dark:bg-lime-500/10 dark:text-lime-400' },
  { value: 'transport', icon: Bus, bar: 'bg-sky-500', chip: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400' },
  { value: 'housing', icon: House, bar: 'bg-violet-500', chip: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400' },
  { value: 'utilities', icon: Zap, bar: 'bg-amber-500', chip: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' },
  { value: 'health', icon: HeartPulse, bar: 'bg-rose-500', chip: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400' },
  { value: 'shopping', icon: ShoppingBag, bar: 'bg-pink-500', chip: 'bg-pink-50 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400' },
  { value: 'entertainment', icon: Clapperboard, bar: 'bg-indigo-500', chip: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400' },
  { value: 'education', icon: BookOpen, bar: 'bg-teal-500', chip: 'bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400' },
  { value: 'other', icon: CircleEllipsis, bar: 'bg-slate-400', chip: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' },
]

const byValue = Object.fromEntries(EXPENSE_CATEGORIES.map((c) => [c.value, c]))

/** Category definition for a value (unknown values fall back to "other"). */
export const expenseCategory = (value) => byValue[value] ?? byValue.other
