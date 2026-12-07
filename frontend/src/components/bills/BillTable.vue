<script setup>
import { Pencil, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { formatDate, formatMoney } from '@/utils/formatters'
import BillImage from '@/components/bills/BillImage.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'

defineProps({
  bills: { type: Array, required: true },
})
const emit = defineEmits(['view', 'edit', 'delete'])
const { t } = useI18n()
</script>

<template>
  <div class="overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 dark:divide-white/10 text-sm">
        <thead class="bg-slate-50 dark:bg-white/5">
          <tr>
            <th scope="col" class="py-3 ps-5 pe-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('bills.colBill') }}</th>
            <th scope="col" class="hidden px-3 py-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase md:table-cell">
              {{ t('bills.colNotes') }}
            </th>
            <th scope="col" class="px-3 py-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('bills.colPaidOn') }}</th>
            <th scope="col" class="px-3 py-3 text-end text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('bills.colAmount') }}</th>
            <th scope="col" class="py-3 ps-3 pe-5"><span class="sr-only">{{ t('common.actions') }}</span></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
          <tr v-for="bill in bills" :key="bill.id" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-white/5">
            <td class="py-3 ps-5 pe-3">
              <div class="flex items-center gap-3">
                <button
                  type="button"
                  class="size-10 shrink-0 overflow-hidden rounded-lg ring-1 ring-slate-200 dark:ring-white/10"
                  :aria-label="t('bills.viewPicture', { title: bill.title })"
                  @click="emit('view', bill)"
                >
                  <BillImage :bill="bill" />
                </button>
                <div class="min-w-0">
                  <span class="font-medium text-slate-900 dark:text-white">{{ bill.title }}</span>
                  <p v-if="bill.expires_on" class="text-xs text-amber-700 dark:text-amber-300">{{ t('bills.expires', { date: formatDate(bill.expires_on) }) }}</p>
                </div>
              </div>
            </td>
            <td class="hidden max-w-xs truncate px-3 py-3 text-slate-500 dark:text-slate-400 md:table-cell">{{ bill.notes || '—' }}</td>
            <td class="px-3 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ formatDate(bill.paid_on) }}</td>
            <td class="tabular px-3 py-3 text-end font-semibold whitespace-nowrap text-slate-900 dark:text-white">{{ formatMoney(bill.amount) }}</td>
            <td class="py-3 ps-3 pe-5">
              <div class="flex justify-end">
                <BaseIconButton :icon="Pencil" :label="t('bills.edit')" @click="emit('edit', bill)" />
                <BaseIconButton :icon="Trash2" :label="t('bills.delete')" variant="danger" @click="emit('delete', bill)" />
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
