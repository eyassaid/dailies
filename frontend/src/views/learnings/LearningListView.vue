<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { FolderCog, Lightbulb, Plus, Search, SearchX, X } from 'lucide-vue-next'
import { useLearningStore } from '@/stores/learnings'
import { useLearningCategoryStore } from '@/stores/learningCategories'
import { useTagStore } from '@/stores/tags'
import { useToastStore } from '@/stores/toasts'
import { useDebouncedFn } from '@/composables/useDebouncedFn'
import { useConfirm } from '@/composables/useConfirm'
import LearningCard from '@/components/learnings/LearningCard.vue'
import LearningCategoryModal from '@/components/learnings/LearningCategoryModal.vue'
import TagFilter from '@/components/tags/TagFilter.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BasePagination from '@/components/common/BasePagination.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import BaseEmptyState from '@/components/common/BaseEmptyState.vue'

const learningStore = useLearningStore()
const categoryStore = useLearningCategoryStore()
const tagStore = useTagStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { t } = useI18n()
const { items, meta, loading, error, total } = storeToRefs(learningStore)
const { items: categories } = storeToRefs(categoryStore)
const { items: tags } = storeToRefs(tagStore)

// Local UI state. category: null = all, 'none' = uncategorized, or a category id
const filters = reactive({ search: '', category: null, tags: [] })
const page = ref(1)
const managingCategories = ref(false)

const hasFilters = computed(() => !!(filters.search || filters.category !== null || filters.tags.length))
const summary = computed(() => t(hasFilters.value ? 'learnings.summaryFiltered' : 'learnings.summary', total.value))

// Tags are shared with the diary: only offer the ones used on learnings (and any already selected)
const learningTags = computed(() => tags.value.filter((tag) => tag.learnings_count > 0 || filters.tags.includes(tag.id)))

const categoryChips = computed(() => [
  { value: null, label: t('learnings.allCategories') },
  ...categories.value.map((c) => ({ value: c.id, label: c.name, count: c.learnings_count })),
  { value: 'none', label: t('learnings.uncategorized') },
])

const params = () => ({
  page: page.value,
  search: filters.search || undefined,
  category: filters.category ?? undefined,
  tags: filters.tags.length ? filters.tags : undefined,
})

const load = () =>
  learningStore.fetchAll(params()).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  })

const loadCategories = () =>
  categoryStore.fetchAll().catch(() => {
    // category chips are optional; the list still works without them
  })

const loadTags = () =>
  tagStore.fetchAll().catch(() => {
    // tag chips are optional; the list still works without them
  })

const debouncedLoad = useDebouncedFn(load, 350)

// Typing in the search box is debounced; chip changes reload right away
watch(
  () => filters.search,
  () => {
    page.value = 1
    debouncedLoad()
  },
)
watch(
  () => [filters.category, filters.tags],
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

const toggleCategory = (category) => {
  filters.category = filters.category === category.id ? null : category.id
}

const clearFilters = () => Object.assign(filters, { search: '', category: null, tags: [] })

// A renamed or deleted category changes the cards, and deleting the selected one empties the filter
const onCategoriesChanged = () => {
  if (filters.category !== null && filters.category !== 'none' && !categories.value.some((c) => c.id === filters.category)) {
    filters.category = null // the watcher reloads
  } else {
    load()
  }
}

const handleDelete = async (learning) => {
  const ok = await confirm({
    title: t('learnings.deleteTitle'),
    message: t('learnings.deleteMessage', { title: learning.title }),
    confirmText: t('learnings.delete'),
  })
  if (!ok) return
  try {
    await learningStore.remove(learning.id)
    toast.success(t('learnings.deleted'))
    loadCategories() // refresh counts
    loadTags()
  } catch (e) {
    toast.error(e.message)
  }
}

onMounted(() => {
  load()
  loadCategories()
  loadTags()
})
</script>

<template>
  <div>
    <BasePageHeader :title="t('learnings.title')" :description="summary">
      <template #actions>
        <BaseButton variant="secondary" :icon="FolderCog" @click="managingCategories = true">{{ t('learnings.manageCategories') }}</BaseButton>
        <BaseButton :to="{ name: 'learning-create' }" :icon="Plus">{{ t('learnings.new') }}</BaseButton>
      </template>
    </BasePageHeader>

    <BaseCard class="mb-6">
      <BaseInput
        id="learning-search"
        v-model="filters.search"
        type="search"
        :label="t('learnings.searchLabel')"
        hide-label
        :placeholder="t('learnings.searchPlaceholder')"
        :icon="Search"
      />

      <div class="mt-5 border-t border-slate-100 dark:border-white/5 pt-4">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
          <p class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('learnings.category') }}</p>
          <button
            v-if="hasFilters"
            type="button"
            class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 dark:text-brand-400 hover:text-brand-500 dark:hover:text-brand-300"
            @click="clearFilters"
          >
            <X class="size-3.5" aria-hidden="true" /> {{ t('learnings.clearAll') }}
          </button>
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="chip in categoryChips"
            :key="chip.value ?? 'all'"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium ring-1 transition-colors ring-inset"
            :class="
              filters.category === chip.value
                ? 'bg-amber-500 text-white ring-amber-500'
                : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 ring-slate-300 dark:ring-white/15 hover:bg-slate-50 dark:hover:bg-white/5'
            "
            :aria-pressed="filters.category === chip.value"
            @click="filters.category = chip.value"
          >
            <bdi>{{ chip.label }}</bdi>
            <span
              v-if="chip.count !== undefined"
              class="tabular rounded-full px-1.5 py-px text-[11px]"
              :class="filters.category === chip.value ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
            >
              {{ chip.count }}
            </span>
          </button>
        </div>
      </div>

      <div v-if="learningTags.length" class="mt-5 border-t border-slate-100 dark:border-white/5 pt-4">
        <p class="mb-3 text-sm font-medium text-slate-700 dark:text-slate-200">
          {{ t('learnings.filterByTags') }} <span class="font-normal text-slate-400 dark:text-slate-500">{{ t('learnings.mustHaveAll') }}</span>
        </p>
        <TagFilter v-model="filters.tags" :tags="learningTags" count-key="learnings_count" />
      </div>
    </BaseCard>

    <!-- Full skeleton only on first load; refreshes keep the current list visible (faded) -->
    <BaseSkeleton v-if="loading && !items.length" :count="4" grid-class="grid gap-4 md:grid-cols-2" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseEmptyState v-else-if="!items.length && hasFilters" :icon="SearchX" :title="t('learnings.noMatchTitle')" :description="t('learnings.noMatchText')">
      <BaseButton variant="secondary" @click="clearFilters">{{ t('learnings.clearAll') }}</BaseButton>
    </BaseEmptyState>
    <BaseEmptyState v-else-if="!items.length" :icon="Lightbulb" :title="t('learnings.emptyTitle')" :description="t('learnings.emptyText')">
      <BaseButton :to="{ name: 'learning-create' }" :icon="Plus">{{ t('learnings.new') }}</BaseButton>
    </BaseEmptyState>
    <div v-else class="transition-opacity" :class="{ 'pointer-events-none opacity-50': loading }">
      <div class="grid gap-4 md:grid-cols-2">
        <LearningCard
          v-for="learning in items"
          :key="learning.id"
          :learning="learning"
          :active-tag-ids="filters.tags"
          :active-category="filters.category"
          @tag-click="toggleTag"
          @category-click="toggleCategory"
          @delete="handleDelete"
        />
      </div>
      <BasePagination :meta="meta" @change="changePage" />
    </div>

    <LearningCategoryModal v-if="managingCategories" @close="managingCategories = false" @changed="onCategoriesChanged" />
  </div>
</template>
