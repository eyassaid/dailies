<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { CalendarDays, NotebookPen, Plus, Search, SearchX, X } from 'lucide-vue-next'
import { useNoteStore } from '@/stores/notes'
import { useTagStore } from '@/stores/tags'
import { useToastStore } from '@/stores/toasts'
import { useDebouncedFn } from '@/composables/useDebouncedFn'
import { useConfirm } from '@/composables/useConfirm'
import NoteCard from '@/components/notes/NoteCard.vue'
import TagFilter from '@/components/notes/TagFilter.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BasePagination from '@/components/common/BasePagination.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'

const noteStore = useNoteStore()
const tagStore = useTagStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, meta, loading, error, total } = storeToRefs(noteStore)
const { items: tags } = storeToRefs(tagStore)

// Local filter state
const filters = reactive({ search: '', tags: [], from: '', to: '' })
const page = ref(1)

const hasFilters = computed(() => !!(filters.search || filters.tags.length || filters.from || filters.to))
const summary = computed(() => t(hasFilters.value ? 'notes.summaryFiltered' : 'notes.summary', total.value))

const params = () => ({
  page: page.value,
  search: filters.search || undefined,
  tags: filters.tags.length ? filters.tags : undefined,
  from: filters.from || undefined,
  to: filters.to || undefined,
})

const load = () =>
  noteStore.fetchAll(params()).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

const debouncedLoad = useDebouncedFn(load, 350)

// Typing in the search box is debounced; tag/date changes reload right away
watch(
  () => filters.search,
  () => {
    page.value = 1
    debouncedLoad()
  },
)
watch(
  () => [filters.tags, filters.from, filters.to],
  () => {
    page.value = 1
    load()
  },
  { deep: true },
)

const changePage = (value) => {
  page.value = value
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const toggleTag = (tag) => {
  filters.tags = filters.tags.includes(tag.id) ? filters.tags.filter((id) => id !== tag.id) : [...filters.tags, tag.id]
}

const clearFilters = () => Object.assign(filters, { search: '', tags: [], from: '', to: '' })

const handleDelete = async (note) => {
  const ok = await confirm({
    title: t('notes.deleteTitle'),
    message: t('notes.deleteMessage', { title: note.title }),
    confirmText: t('notes.delete'),
  })
  if (!ok) return
  try {
    await noteStore.remove(note.id)
    toast.success(t('notes.deleted'))
    tagStore.fetchAll().catch(() => {}) // refresh tag counts; failures show on next load
  } catch (e) {
    toast.error(e.message)
  }
}

onMounted(() => {
  load()
  tagStore.fetchAll().catch(() => {
    // tag chips are optional; the list still works without them
  })
})
</script>

<template>
  <div>
    <BasePageHeader :title="t('notes.title')" :description="summary">
      <template #actions>
        <BaseButton :to="{ name: 'note-create' }" :icon="Plus">{{ t('notes.new') }}</BaseButton>
      </template>
    </BasePageHeader>

    <BaseCard class="mb-6">
      <div class="grid gap-4 md:grid-cols-[1fr_11rem_11rem]">
        <BaseInput
          id="note-search"
          v-model="filters.search"
          type="search"
:label="t('notes.searchLabel')"
          hide-label
          :placeholder="t('notes.searchPlaceholder')"
          :icon="Search"
        />
        <BaseInput id="note-from" v-model="filters.from" type="date" :label="t('notes.fromDate')" hide-label :icon="CalendarDays" :title="t('notes.fromDate')" />
        <BaseInput
          id="note-to"
          v-model="filters.to"
          type="date"
:label="t('notes.toDate')"
          hide-label
          :icon="CalendarDays"
          :title="t('notes.toDate')"
          :min="filters.from || undefined"
        />
      </div>

      <div v-if="tags.length" class="mt-5 border-t border-slate-100 dark:border-white/5 pt-4">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
          <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
            {{ t('notes.filterByTags') }} <span class="font-normal text-slate-400 dark:text-slate-500">{{ t('notes.mustHaveAll') }}</span>
          </p>
          <button
            v-if="hasFilters"
            type="button"
            class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
            @click="clearFilters"
          >
            <X class="size-3.5" aria-hidden="true" /> {{ t('notes.clearAll') }}
          </button>
        </div>
        <TagFilter v-model="filters.tags" :tags="tags" />
      </div>
    </BaseCard>

    <!-- Full skeleton only on first load; refreshes keep the current list visible (faded) -->
    <BaseSkeleton v-if="loading && !items.length" :count="4" grid-class="grid gap-4 md:grid-cols-2" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState
      v-else-if="!items.length && hasFilters"
      :icon="SearchX"
:title="t('notes.noMatchTitle')"
      :description="t('notes.noMatchText')"
    >
      <BaseButton variant="secondary" @click="clearFilters">{{ t('notes.clearAll') }}</BaseButton>
    </BaseEmptyState>
    <BaseEmptyState
      v-else-if="!items.length"
      :icon="NotebookPen"
:title="t('notes.emptyTitle')"
      :description="t('notes.emptyText')"
    >
      <BaseButton :to="{ name: 'note-create' }" :icon="Plus">{{ t('notes.writeNote') }}</BaseButton>
    </BaseEmptyState>
    <div v-else class="transition-opacity" :class="{ 'pointer-events-none opacity-50': loading }">
      <div class="grid gap-4 md:grid-cols-2">
        <NoteCard
          v-for="note in items"
          :key="note.id"
          :note="note"
          :active-tag-ids="filters.tags"
          @tag-click="toggleTag"
          @delete="handleDelete"
        />
      </div>
      <BasePagination :meta="meta" @change="changePage" />
    </div>
  </div>
</template>
