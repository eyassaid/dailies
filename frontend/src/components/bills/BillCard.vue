<script setup>
import { CalendarDays, Hourglass, Maximize2, Pencil, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { formatDate, formatMoney } from '@/utils/formatters'
import BillImage from '@/components/bills/BillImage.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'

defineProps({
  bill: { type: Object, required: true },
})
const emit = defineEmits(['view', 'edit', 'delete'])
const { t } = useI18n()
</script>

<template>
  <article class="group flex flex-col overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10 transition hover:shadow-md">
    <button
      type="button"
      class="relative block aspect-[4/3] w-full overflow-hidden"
      :aria-label="t('bills.viewPicture', { title: bill.title })"
      @click="emit('view', bill)"
    >
      <BillImage :bill="bill" class="transition-transform duration-300 group-hover:scale-[1.03]" />
      <span
        class="absolute inset-0 flex items-center justify-center bg-slate-900/0 opacity-0 transition group-hover:bg-slate-900/30 group-hover:opacity-100"
        aria-hidden="true"
      >
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 dark:bg-slate-800/95 px-3 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow">
          <Maximize2 class="size-3.5" /> {{ t('bills.view') }}
        </span>
      </span>
    </button>

    <div class="flex flex-1 flex-col p-4">
      <div class="flex items-start justify-between gap-3">
        <h3 class="min-w-0 truncate text-sm font-semibold text-slate-900 dark:text-white">{{ bill.title }}</h3>
        <span class="tabular shrink-0 text-sm font-semibold text-slate-900 dark:text-white">{{ formatMoney(bill.amount) }}</span>
      </div>
      <p class="mt-1 inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
        <CalendarDays class="size-3.5" aria-hidden="true" /> {{ t('bills.paid', { date: formatDate(bill.paid_on) }) }}
      </p>
      <p v-if="bill.expires_on" class="mt-1 inline-flex items-center gap-1.5 text-xs text-amber-700 dark:text-amber-300">
        <Hourglass class="size-3.5" aria-hidden="true" /> {{ t('bills.expires', { date: formatDate(bill.expires_on) }) }}
      </p>
      <p v-if="bill.notes" class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-300">{{ bill.notes }}</p>
      <div class="mt-auto -me-2 -mb-1 flex justify-end pt-3">
        <BaseIconButton :icon="Pencil" :label="t('bills.edit')" @click="emit('edit', bill)" />
        <BaseIconButton :icon="Trash2" :label="t('bills.delete')" variant="danger" @click="emit('delete', bill)" />
      </div>
    </div>
  </article>
</template>
