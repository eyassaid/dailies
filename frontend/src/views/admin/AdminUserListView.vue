<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { HardDrive, Search, ShieldCheck, UserCheck, UserX, Users } from 'lucide-vue-next'
import { useAdminUserStore } from '@/stores/adminUsers'
import { useAdminVerificationStore } from '@/stores/adminVerification'
import { useToastStore } from '@/stores/toasts'
import { useConfirm } from '@/composables/useConfirm'
import { useDebouncedFn } from '@/composables/useDebouncedFn'
import { formatBytes, formatTime } from '@/utils/formatters'
import AdminVerificationGate from '@/components/admin/AdminVerificationGate.vue'
import UserQuotaModal from '@/components/admin/UserQuotaModal.vue'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseHighlight from '@/components/common/BaseHighlight.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BasePagination from '@/components/common/BasePagination.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'

const adminUserStore = useAdminUserStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, meta, loading, error } = storeToRefs(adminUserStore)
// The page needs an emailed code (valid 15 minutes) before the list can load
const verification = useAdminVerificationStore()
const { unlocked, checked } = storeToRefs(verification)

// Local UI state
const search = ref('')
const status = ref('all')
const page = ref(1)
const busyId = ref(null)
const editingQuota = ref(null)

const statusOptions = computed(() => [
  { value: 'all', label: t('admin.users.all') },
  { value: 'pending', label: t('admin.users.pending') },
  { value: 'approved', label: t('admin.users.approved') },
])

const percent = (user) => (user.storage_quota ? Math.min(100, Math.round((user.storage_used / user.storage_quota) * 100)) : 0)

const load = () =>
  adminUserStore
    .fetchAll({
      page: page.value,
      search: search.value || undefined,
      status: status.value === 'all' ? undefined : status.value,
    })
    .catch(() => {
      // error is exposed through the store's `error` state and rendered below
    })

const debouncedLoad = useDebouncedFn(load, 350)

watch(search, () => {
  page.value = 1
  debouncedLoad()
})
watch(status, () => {
  page.value = 1
  load()
})

const changePage = (value) => {
  page.value = value
  load()
}

const setApproved = async (user, approved) => {
  if (!approved) {
    const ok = await confirm({
      title: t('admin.users.revokeTitle'),
      message: t('admin.users.revokeMessage', { name: user.name }),
      confirmText: t('admin.users.revoke'),
    })
    if (!ok) return
  }
  busyId.value = user.id
  try {
    await adminUserStore.setApproved(user.id, approved)
    toast.success(approved ? t('admin.users.approvedToast', { name: user.name }) : t('admin.users.revokedToast', { name: user.name }))
  } catch (e) {
    toast.error(e.message)
  } finally {
    busyId.value = null
  }
}

const onQuotaSaved = (user) => {
  toast.success(t('admin.users.quotaSaved', { name: user.name, quota: formatBytes(user.storage_quota) }))
  editingQuota.value = null
}

// Load the list whenever the page becomes unlocked; if it already was, load straight away
watch(unlocked, (value) => {
  if (value) load()
})

onMounted(() => {
  if (unlocked.value) load()
  verification.fetchStatus().catch(() => {
    // shown through the store's `error` state below
  })
})
</script>

<template>
  <div>
    <BasePageHeader :title="t('admin.users.title')" :description="t('admin.users.description')" />

    <BaseSkeleton v-if="!checked && !unlocked && !verification.error" variant="row" :count="2" grid-class="space-y-2" />
    <BaseCard v-else-if="!checked && !unlocked" class="text-sm text-rose-600 dark:text-rose-400">{{ verification.error.message }}</BaseCard>
    <AdminVerificationGate v-else-if="!unlocked" />

    <template v-else>
      <BaseCard class="mb-6">
        <div class="grid gap-4 md:grid-cols-[1fr_auto] md:items-center">
          <BaseInput
            id="user-search"
            v-model="search"
            type="search"
            :label="t('admin.users.search')"
            hide-label
            :placeholder="t('admin.users.searchPlaceholder')"
            :icon="Search"
          />
          <BaseSegmentedControl v-model="status" :options="statusOptions" :label="t('admin.users.status')" />
        </div>
      </BaseCard>

      <BaseSkeleton v-if="loading && !items.length" variant="row" :count="4" grid-class="space-y-2" />
      <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
      <BaseEmptyState v-else-if="!items.length" :icon="Users" :title="t('admin.users.emptyTitle')" :description="t('admin.users.emptyText')" />
      <div v-else class="transition-opacity" :class="{ 'pointer-events-none opacity-50': loading }">
        <div class="overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/10 text-sm">
              <thead class="bg-slate-50 dark:bg-white/5">
                <tr>
                  <th scope="col" class="py-3 ps-5 pe-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('admin.users.colUser') }}</th>
                  <th scope="col" class="px-3 py-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('admin.users.colBills') }}</th>
                  <th scope="col" class="px-3 py-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('admin.users.colStorage') }}</th>
                  <th scope="col" class="hidden px-3 py-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase lg:table-cell">{{ t('admin.users.colJoined') }}</th>
                  <th scope="col" class="py-3 ps-3 pe-5"><span class="sr-only">{{ t('common.actions') }}</span></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="user in items" :key="user.id" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-white/5">
                  <td class="py-3 ps-5 pe-3">
                    <p class="font-medium text-slate-900 dark:text-white"><BaseHighlight :text="user.name" :query="search" /></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400" dir="ltr"><BaseHighlight :text="user.email" :query="search" /></p>
                  </td>
                  <td class="px-3 py-3 whitespace-nowrap">
                    <BaseBadge v-if="user.is_admin" color="brand"><ShieldCheck class="size-3" aria-hidden="true" /> {{ t('admin.users.admin') }}</BaseBadge>
                    <BaseBadge v-else-if="user.bills_approved" color="green">{{ t('admin.users.approvedBadge') }}</BaseBadge>
                    <BaseBadge v-else color="amber">{{ t('admin.users.pendingBadge') }}</BaseBadge>
                  </td>
                  <td class="min-w-44 px-3 py-3">
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                      <div
                        class="h-full rounded-full"
                        :class="percent(user) >= 100 ? 'bg-rose-500' : percent(user) >= 80 ? 'bg-amber-500' : 'bg-brand-500'"
                        :style="{ width: `${percent(user)}%` }"
                      />
                    </div>
                    <p class="tabular mt-1 text-xs text-slate-500 dark:text-slate-400">
                      {{ t('bills.storage.usedOf', { used: formatBytes(user.storage_used), quota: formatBytes(user.storage_quota) }) }}
                    </p>
                  </td>
                  <td class="hidden px-3 py-3 whitespace-nowrap text-slate-500 dark:text-slate-400 lg:table-cell">{{ formatTime(user.created_at) }}</td>
                  <td class="py-3 ps-3 pe-5">
                    <div class="flex justify-end gap-2">
                      <BaseButton size="sm" variant="secondary" :icon="HardDrive" @click="editingQuota = user">{{ t('admin.users.changeLimit') }}</BaseButton>
                      <template v-if="!user.is_admin">
                        <BaseButton
                          v-if="!user.bills_approved"
                          size="sm"
                          :icon="UserCheck"
                          :loading="busyId === user.id"
                          @click="setApproved(user, true)"
                        >
                          {{ t('admin.users.approve') }}
                        </BaseButton>
                        <BaseButton
                          v-else
                          size="sm"
                          variant="ghost"
                          :icon="UserX"
                          :loading="busyId === user.id"
                          @click="setApproved(user, false)"
                        >
                          {{ t('admin.users.revoke') }}
                        </BaseButton>
                    </template>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <BasePagination :meta="meta" @change="changePage" />
    </div>
    </template>

    <UserQuotaModal v-if="editingQuota" :user="editingQuota" @close="editingQuota = null" @saved="onQuotaSaved" />
  </div>
</template>
