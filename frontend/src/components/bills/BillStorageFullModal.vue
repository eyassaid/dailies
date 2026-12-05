<script setup>
import { computed, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { CircleAlert, Download, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useBillStore } from '@/stores/bills'
import { useToastStore } from '@/stores/toasts'
import { formatBytes, formatDate, localDay } from '@/utils/formatters'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BillImage from '@/components/bills/BillImage.vue'

const props = defineProps({
  required: { type: Number, default: 0 }, // bytes the pending upload needs (0 = just managing space)
  hasDraft: { type: Boolean, default: false }, // a bill is waiting to be saved once there is room
})
const emit = defineEmits(['close', 'changed', 'continue'])

const billStore = useBillStore()
const toast = useToastStore()
const { summary } = storeToRefs(billStore)
const { t } = useI18n()

// Local UI state
const bills = ref([])
const loading = ref(true)
const loadError = ref('')
const confirmingId = ref(null)
const busyId = ref(null)

const storage = computed(() => summary.value.storage)
const free = computed(() => (storage.value ? Math.max(0, storage.value.quota - storage.value.used) : 0))
const enoughRoom = computed(() => !!storage.value && free.value >= props.required && free.value > 0)
const percent = computed(() => (storage.value?.quota ? Math.min(100, Math.round((storage.value.used / storage.value.quota) * 100)) : 0))

const intro = computed(() => {
  if (!storage.value) return ''
  const values = { used: formatBytes(storage.value.used), quota: formatBytes(storage.value.quota), required: formatBytes(props.required) }
  return props.required ? t('bills.storage.needMore', values) : t('bills.storage.fullText', values)
})

const load = async () => {
  loading.value = true
  loadError.value = ''
  try {
    bills.value = await billStore.fetchLargest()
  } catch (e) {
    loadError.value = e.message
  } finally {
    loading.value = false
  }
}

const download = async (bill) => {
  busyId.value = bill.id
  try {
    await billStore.downloadImage(bill)
  } catch (e) {
    toast.error(e.message)
  } finally {
    busyId.value = null
  }
}

const remove = async (bill) => {
  busyId.value = bill.id
  try {
    await billStore.remove(bill.id, bill.image_size) // also updates the storage usage
    bills.value = bills.value.filter((b) => b.id !== bill.id)
    toast.success(t('bills.deleted'))
    emit('changed')
  } catch (e) {
    toast.error(e.message)
  } finally {
    busyId.value = null
    confirmingId.value = null
  }
}

onMounted(load)
</script>

<template>
  <BaseModal :title="t('bills.storage.fullTitle')" :description="intro" size="lg" @close="emit('close')">
    <div v-if="storage" class="mb-5">
      <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
        <div class="h-full rounded-full transition-all" :class="enoughRoom ? 'bg-brand-500' : 'bg-rose-500'" :style="{ width: `${percent}%` }" />
      </div>
      <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
        {{ t('bills.storage.usedOf', { used: formatBytes(storage.used), quota: formatBytes(storage.quota) }) }} ·
        {{ t('bills.storage.free', { free: formatBytes(free) }) }}
      </p>
    </div>

    <div class="mb-4 flex gap-2 rounded-lg bg-amber-50 dark:bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200 ring-1 ring-amber-200 dark:ring-amber-400/30">
      <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
      {{ t('bills.storage.downloadTip') }}
    </div>

    <div v-if="loading" class="space-y-2" role="status">
      <div v-for="n in 3" :key="n" class="h-16 animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800" />
      <span class="sr-only">{{ t('common.loading') }}</span>
    </div>
    <p v-else-if="loadError" class="text-sm text-rose-600 dark:text-rose-400">{{ loadError }}</p>
    <p v-else-if="!bills.length" class="py-6 text-center text-sm text-slate-500 dark:text-slate-400">{{ t('bills.storage.nothingToDelete') }}</p>
    <ul v-else class="max-h-[45vh] divide-y divide-slate-100 dark:divide-white/5 overflow-y-auto rounded-lg ring-1 ring-slate-200 dark:ring-white/10">
      <li v-for="bill in bills" :key="bill.id" class="flex items-center gap-3 px-3 py-2.5">
        <div class="size-12 shrink-0 overflow-hidden rounded-md ring-1 ring-slate-200 dark:ring-white/10">
          <BillImage :bill="bill" />
        </div>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ bill.title }}</p>
          <p class="text-xs text-slate-500 dark:text-slate-400">
            <span class="tabular font-semibold text-slate-700 dark:text-slate-200">{{ formatBytes(bill.image_size) }}</span> ·
            {{ t('bills.added', { date: formatDate(localDay(bill.created_at)) }) }}
          </p>
        </div>
        <div v-if="confirmingId === bill.id" class="flex shrink-0 items-center gap-2">
          <span class="hidden text-xs text-slate-600 dark:text-slate-300 sm:inline">{{ t('bills.storage.confirmDelete') }}</span>
          <BaseButton size="sm" variant="secondary" :disabled="busyId === bill.id" @click="confirmingId = null">{{ t('common.cancel') }}</BaseButton>
          <BaseButton size="sm" variant="danger" :loading="busyId === bill.id" @click="remove(bill)">{{ t('bills.storage.delete') }}</BaseButton>
        </div>
        <div v-else class="flex shrink-0 items-center gap-2">
          <BaseButton size="sm" variant="secondary" :icon="Download" :loading="busyId === bill.id" @click="download(bill)">
            {{ t('bills.storage.download') }}
          </BaseButton>
          <BaseButton size="sm" variant="ghost" :icon="Trash2" :disabled="busyId !== null" :aria-label="t('bills.delete')" @click="confirmingId = bill.id">
            <span class="sr-only sm:not-sr-only">{{ t('bills.storage.delete') }}</span>
          </BaseButton>
        </div>
      </li>
    </ul>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.close') }}</BaseButton>
      <BaseButton v-if="hasDraft" :disabled="!enoughRoom" @click="emit('continue')">{{ t('bills.storage.continue') }}</BaseButton>
    </template>
  </BaseModal>
</template>
