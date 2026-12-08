<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { Check, Hash, Pencil, Plus, Search, Tags, Trash2, X } from 'lucide-vue-next'
import { useTagStore } from '@/stores/tags'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import { useConfirm } from '@/composables/useConfirm'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseBadge from '@/components/common/BaseBadge.vue'
import BaseHighlight from '@/components/common/BaseHighlight.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'
import BaseSegmentedControl from '@/components/common/BaseSegmentedControl.vue'

const props = defineProps({
  initialType: { type: String, default: 'diary' }, // diary | learning
})

const tagStore = useTagStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items: tagLists, loading, error } = storeToRefs(tagStore)

// Diary and learnings have separate tags: show one list at a time
const type = ref(props.initialType)
const typeOptions = computed(() => [
  { value: 'diary', label: t('nav.diary') },
  { value: 'learning', label: t('nav.learnings') },
])
const items = computed(() => tagLists.value[type.value])
const usageCount = (tag) => (type.value === 'learning' ? tag.learnings_count : tag.diary_entries_count) ?? 0

// Client-side filter (the full tag list is already loaded)
const search = ref('')
const visible = computed(() => {
  const q = search.value.trim().toLowerCase()
  return q ? items.value.filter((t) => t.name.includes(q)) : items.value
})

// New tag form
const form = useForm({ name: '' })
const { fields, errors, processing } = form

const handleCreate = async () => {
  try {
    const tag = await form.submit((values) => tagStore.create({ ...values, type: type.value }))
    toast.success(t('tags.created', { name: tag.name }))
    form.reset()
  } catch (e) {
    if (e.status !== 422) toast.error(e.message)
  }
}

// Inline rename
const editingId = ref(null)
const editName = ref('')
const editError = ref('')
const editInput = ref(null)

const startEdit = async (tag) => {
  editingId.value = tag.id
  editName.value = tag.name
  editError.value = ''
  await nextTick()
  editInput.value?.[0]?.focus()
}

const cancelEdit = () => {
  editingId.value = null
  editError.value = ''
}

const saveEdit = async (tag) => {
  editError.value = ''
  try {
    const updated = await tagStore.update(tag.id, { name: editName.value })
    toast.success(t('tags.renamed', { name: updated.name }))
    editingId.value = null
  } catch (e) {
    editError.value = e.errors?.name?.[0] ?? e.message
  }
}

const handleDelete = async (tag) => {
  const used = usageCount(tag)
  const usage = used ? ` ${t(type.value === 'learning' ? 'tags.deleteUsageLearnings' : 'tags.deleteUsage', used)}` : ''
  const ok = await confirm({
    title: t('tags.deleteTitle', { name: tag.name }),
    message: `${t('tags.deleteMessage')}${usage}`,
    confirmText: t('tags.delete'),
  })
  if (!ok) return
  try {
    await tagStore.remove(tag.id)
    toast.success(t('tags.deleted', { name: tag.name }))
  } catch (e) {
    toast.error(e.message)
  }
}

const load = () =>
  tagStore.fetchAll(type.value).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

watch(type, () => {
  cancelEdit()
  search.value = ''
  form.reset()
  load()
})

onMounted(load)
</script>

<template>
  <div class="mx-auto max-w-4xl">
    <BasePageHeader :title="t('tags.title')" :description="t('tags.description')">
      <template #actions>
        <BaseSegmentedControl v-model="type" :options="typeOptions" :label="t('tags.section')" />
      </template>
    </BasePageHeader>

    <BaseCard class="mb-6">
      <form class="flex flex-col gap-3 sm:flex-row sm:items-start" novalidate @submit.prevent="handleCreate">
        <div class="flex-1">
          <BaseInput
            id="tag-name"
            v-model="fields.name"
:label="t('tags.newLabel')"
            hide-label
            :placeholder="t('tags.newPlaceholder')"
            maxlength="50"
            :icon="Hash"
            :error="errors.name"
          />
        </div>
        <BaseButton type="submit" :icon="Plus" :loading="processing">{{ t('tags.add') }}</BaseButton>
      </form>
    </BaseCard>

    <BaseSkeleton v-if="loading && !items.length" variant="row" :count="4" grid-class="divide-y divide-slate-100 dark:divide-white/5 rounded-xl bg-white dark:bg-slate-900 ring-1 ring-slate-200/80 dark:ring-white/10" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState v-else-if="!items.length" :icon="Tags" :title="t('tags.emptyTitle')" :description="type === 'learning' ? t('tags.emptyTextLearnings') : t('tags.emptyText')" />
    <div v-else class="overflow-hidden rounded-xl bg-white dark:bg-slate-900 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10">
      <div class="flex flex-col gap-3 border-b border-slate-200 dark:border-white/10 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
          {{ t('tags.count', items.length) }}
        </p>
        <div class="sm:w-64">
          <BaseInput id="tag-search" v-model="search" type="search" :label="t('tags.filterLabel')" hide-label :placeholder="t('tags.filterPlaceholder')" :icon="Search" />
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-white/10 text-sm">
          <thead class="bg-slate-50 dark:bg-white/5">
            <tr>
              <th scope="col" class="py-3 ps-5 pe-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('tags.colTag') }}</th>
              <th scope="col" class="px-3 py-3 text-start text-xs font-semibold tracking-wide text-slate-500 dark:text-slate-400 uppercase">{{ t('tags.colUsedIn') }}</th>
              <th scope="col" class="py-3 ps-3 pe-5"><span class="sr-only">{{ t('common.actions') }}</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            <tr v-for="tag in visible" :key="tag.id" class="transition-colors hover:bg-slate-50/70 dark:hover:bg-white/5">
              <td class="py-3 ps-5 pe-3">
                <form v-if="editingId === tag.id" class="flex items-center gap-2" @submit.prevent="saveEdit(tag)" @keydown.esc="cancelEdit">
                  <div class="flex-1">
                    <input
                      ref="editInput"
                      v-model="editName"
                      maxlength="50"
                      dir="auto"
                      class="block h-9 w-full max-w-xs rounded-lg border-0 bg-white dark:bg-white/5 px-3 text-slate-900 dark:text-white text-sm shadow-sm ring-1 ring-inset focus:ring-2 focus:outline-none focus:ring-inset"
                      :class="editError ? 'ring-rose-300 dark:ring-rose-400/50 focus:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus:ring-brand-600'"
                      :aria-label="t('tags.renameLabel', { name: tag.name })"
                      :aria-invalid="!!editError"
                    />
                    <p v-if="editError" class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ editError }}</p>
                  </div>
                  <BaseIconButton :icon="Check" :label="t('tags.saveName')" @click="saveEdit(tag)" />
                  <BaseIconButton :icon="X" :label="t('tags.cancelRename')" @click="cancelEdit" />
                </form>
                <BaseBadge v-else color="brand"><bdi>#<BaseHighlight :text="tag.name" :query="search" /></bdi></BaseBadge>
              </td>
              <td class="tabular px-3 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">
                {{ t(type === 'learning' ? 'tags.usedInLearnings' : 'tags.usedIn', usageCount(tag)) }}
              </td>
              <td class="py-3 ps-3 pe-5">
                <div v-if="editingId !== tag.id" class="flex justify-end">
                  <BaseIconButton :icon="Pencil" :label="t('tags.rename')" @click="startEdit(tag)" />
                  <BaseIconButton :icon="Trash2" :label="t('tags.delete')" variant="danger" @click="handleDelete(tag)" />
                </div>
              </td>
            </tr>
            <tr v-if="!visible.length">
              <td colspan="3" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">{{ t('tags.noMatch', { query: search }) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
