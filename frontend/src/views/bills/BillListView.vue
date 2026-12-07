<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { CalendarDays, FileText, LayoutGrid, List, Plus, Receipt, Search, SearchX, Wallet, X } from 'lucide-vue-next'
import { useBillStore } from '@/stores/bills'
import { useToastStore } from '@/stores/toasts'
import { useDebouncedFn } from '@/composables/useDebouncedFn'
import { useConfirm } from '@/composables/useConfirm'
import { formatDate, formatMoney } from '@/utils/formatters'
import BillCard from '@/components/bills/BillCard.vue'
import BillTable from '@/components/bills/BillTable.vue'
import BillFormModal from '@/components/bills/BillFormModal.vue'
import BillImage from '@/components/bills/BillImage.vue'
import BillStorageMeter from '@/components/bills/BillStorageMeter.vue'
import BillStorageFullModal from '@/components/bills/BillStorageFullModal.vue'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BasePagination from '@/components/common/BasePagination.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseStatCard from '@/components/common/BaseStatCard.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const props = defineProps({
  openNew: { type: Boolean, default: false }, // ?new=1 opens the "Add bill" form (dashboard quick action)
})

const router = useRouter()
const billStore = useBillStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, meta, summary, loading, error } = storeToRefs(billStore)

const viewOptions = computed(() => [
  { value: 'grid', label: t('bills.gridView'), icon: LayoutGrid },
  { value: 'table', label: t('bills.tableView'), icon: List },
])

// Local UI state
const filters = reactive({ search: '', from: '', to: '' })
const page = ref(1)
const view = ref('grid')
const formOpen = ref(false)
const editing = ref(null)
const viewing = ref(null)
const storageDialog = ref(null) // { required } bytes the pending upload needs
const draft = ref(null) // form fields kept while the user frees up storage

const storage = computed(() => summary.value.storage)
const storageFull = computed(() => !!storage.value && storage.value.used >= storage.value.quota)

const hasFilters = computed(() => !!(filters.search || filters.from || filters.to))
const count = computed(() => meta.value?.total ?? items.value.length)
const firstLoad = computed(() => loading.value && !meta.value)

const load = () =>
  billStore
    .fetchAll({
      page: page.value,
      search: filters.search || undefined,
      from: filters.from || undefined,
      to: filters.to || undefined,
    })
    .catch(() => {
      // error is exposed through the store's `error` state and rendered below
    })

const debouncedLoad = useDebouncedFn(load, 350)

watch(
  () => filters.search,
  () => {
    page.value = 1
    debouncedLoad()
  },
)
watch(
  () => [filters.from, filters.to],
  () => {
    page.value = 1
    load()
  },
)

const changePage = (value) => {
  page.value = value
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const openCreate = () => {
  editing.value = null
  draft.value = null
  // No room for another picture: offer to free up space first
  if (storageFull.value) {
    storageDialog.value = { required: 0 }
    return
  }
  formOpen.value = true
}

const openEdit = (bill) => {
  editing.value = bill
  draft.value = null
  formOpen.value = true
}

const closeForm = () => {
  formOpen.value = false
  draft.value = null
}

const onSaved = () => {
  toast.success(editing.value ? t('bills.updated') : t('bills.saved'))
  closeForm()
  load() // refresh the list order, the total and the storage usage
}

// The picture didn't fit: keep the form's fields and let the user delete or download pictures
const onQuotaExceeded = ({ required, draft: fields }) => {
  draft.value = fields
  formOpen.value = false
  storageDialog.value = { required }
}

const openStorage = () => {
  draft.value = null
  storageDialog.value = { required: 0 }
}

const closeStorage = () => {
  storageDialog.value = null
  draft.value = null
}

const continueDraft = () => {
  storageDialog.value = null
  formOpen.value = true
}

const handleDelete = async (bill) => {
  const ok = await confirm({
    title: t('bills.deleteTitle'),
    message: t('bills.deleteMessage', { title: bill.title }),
    confirmText: t('bills.deleteConfirm'),
  })
  if (!ok) return
  try {
    await billStore.remove(bill.id)
    toast.success(t('bills.deleted'))
    load()
  } catch (e) {
    toast.error(e.message)
  }
}

const clearFilters = () => Object.assign(filters, { search: '', from: '', to: '' })

onMounted(() => {
  load()
  if (props.openNew) {
    openCreate()
    router.replace({ name: 'bills' }) // drop ?new=1 so a refresh doesn't reopen the form
  }
})
</script>

<template>
  <div>
    <BasePageHeader :title="t('bills.title')" :description="t('bills.description')">
      <template #actions>
        <BaseButton :icon="Plus" @click="openCreate">{{ t('bills.add') }}</BaseButton>
      </template>
    </BasePageHeader>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
      <BaseStatCard
        :label="hasFilters ? t('bills.totalFiltered') : t('bills.totalSpent')"
        :value="formatMoney(summary.total_amount)"
        :icon="Wallet"
        tone="amber"
        :loading="firstLoad"
      />
      <BaseStatCard
        :label="hasFilters ? t('bills.billsFiltered') : t('bills.billsSaved')"
        :value="count"
        :icon="FileText"
        :loading="firstLoad"
      />
      <BillStorageMeter :storage="storage" :loading="firstLoad" @manage="openStorage" />
    </div>

    <BaseCard class="mb-6">
      <div class="grid gap-4 md:grid-cols-[1fr_11rem_11rem_auto] md:items-center">
        <BaseInput
          id="bill-search"
          v-model="filters.search"
          type="search"
:label="t('bills.searchLabel')"
          hide-label
          :placeholder="t('bills.searchPlaceholder')"
          :icon="Search"
        />
        <BaseInput id="bill-from" v-model="filters.from" type="date" :label="t('bills.paidFrom')" hide-label :icon="CalendarDays" :title="t('bills.paidFrom')" />
        <BaseInput
          id="bill-to"
          v-model="filters.to"
          type="date"
:label="t('bills.paidTo')"
          hide-label
          :icon="CalendarDays"
          :title="t('bills.paidTo')"
          :min="filters.from || undefined"
        />
        <BaseSegmentedControl v-model="view" :options="viewOptions" :label="t('bills.layout')" icon-only />
      </div>
      <button
        v-if="hasFilters"
        type="button"
        class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
        @click="clearFilters"
      >
        <X class="size-3.5" aria-hidden="true" /> {{ t('bills.clearFilters') }}
      </button>
    </BaseCard>

    <BaseSkeleton v-if="loading && !items.length" :count="3" grid-class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState
      v-else-if="!items.length && hasFilters"
      :icon="SearchX"
:title="t('bills.noMatchTitle')"
      :description="t('bills.noMatchText')"
    >
      <BaseButton variant="secondary" @click="clearFilters">{{ t('bills.clearFilters') }}</BaseButton>
    </BaseEmptyState>
    <BaseEmptyState
      v-else-if="!items.length"
      :icon="Receipt"
:title="t('bills.emptyTitle')"
      :description="t('bills.emptyText')"
    >
      <BaseButton :icon="Plus" @click="openCreate">{{ t('bills.addFirst') }}</BaseButton>
    </BaseEmptyState>
    <div v-else class="transition-opacity" :class="{ 'pointer-events-none opacity-50': loading }">
      <div v-if="view === 'grid'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <BillCard
          v-for="bill in items"
          :key="bill.id"
          :bill="bill"
          @view="viewing = bill"
          @edit="openEdit"
          @delete="handleDelete"
        />
      </div>
      <BillTable v-else :bills="items" @view="viewing = $event" @edit="openEdit" @delete="handleDelete" />
      <BasePagination :meta="meta" @change="changePage" />
    </div>

    <BillFormModal
      v-if="formOpen"
      :bill="editing"
      :draft="draft"
      :storage="storage"
      @close="closeForm"
      @saved="onSaved"
      @quota-exceeded="onQuotaExceeded"
    />

    <BillStorageFullModal
      v-if="storageDialog"
      :required="storageDialog.required"
      :has-draft="!!draft"
      @close="closeStorage"
      @changed="load"
      @continue="continueDraft"
    />

    <BaseModal
      v-if="viewing"
      :title="viewing.title"
      :description="t('bills.viewDescription', { amount: formatMoney(viewing.amount), date: formatDate(viewing.paid_on) })"
      size="xl"
      @close="viewing = null"
    >
      <div class="h-[65vh] overflow-hidden rounded-lg bg-slate-100 dark:bg-slate-800">
        <BillImage :bill="viewing" fit="contain" />
      </div>
      <p v-if="viewing.notes" class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ viewing.notes }}</p>
    </BaseModal>
  </div>
</template>
