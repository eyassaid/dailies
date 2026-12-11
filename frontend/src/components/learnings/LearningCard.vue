<script setup>
import { CalendarDays, Folder, Pencil, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'
import { formatDate } from '@/utils/formatters'
import { toPlainText } from '@/utils/richText'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BaseHighlight from '@/components/common/BaseHighlight.vue'

const props = defineProps({
  learning: { type: Object, required: true },
  activeTagIds: { type: Array, default: () => [] },
  activeCategory: { type: [Number, String], default: null },
  highlight: { type: String, default: '' },
})
const emit = defineEmits(['tag-click', 'category-click', 'delete'])
const { t } = useI18n()
const preview = computed(() => toPlainText(props.learning.body))
</script>

<template>
  <article
    class="group flex flex-col rounded-xl bg-white dark:bg-slate-900 p-5 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10 transition hover:shadow-md hover:ring-slate-300 dark:hover:ring-white/15"
  >
    <div class="flex items-center justify-between gap-3">
      <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
        <p class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
          <CalendarDays class="size-3.5" aria-hidden="true" />
          <time :datetime="learning.learned_on">{{ formatDate(learning.learned_on) }}</time>
        </p>
        <button
          v-if="learning.category"
          type="button"
          class="inline-flex max-w-full items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium ring-1 transition-colors ring-inset"
          :class="
            activeCategory === learning.category.id
              ? 'bg-amber-500 text-white ring-amber-500'
              : 'bg-amber-50 dark:bg-amber-500/10 text-amber-800 dark:text-amber-300 ring-amber-200 dark:ring-amber-400/30 hover:bg-amber-100 dark:hover:bg-amber-500/20'
          "
          :title="t('learnings.filterByCategory', { name: learning.category.name })"
          @click="emit('category-click', learning.category)"
        >
          <Folder class="size-3 shrink-0" aria-hidden="true" />
          <bdi class="truncate">{{ learning.category.name }}</bdi>
        </button>
      </div>
      <div class="-me-2 -mt-1 flex shrink-0">
        <BaseIconButton :icon="Pencil" :label="t('learnings.edit')" :to="{ name: 'learning-edit', params: { id: learning.id } }" />
        <BaseIconButton :icon="Trash2" :label="t('learnings.delete')" variant="danger" @click="emit('delete', learning)" />
      </div>
    </div>

    <h3 dir="auto" class="rtl:text-right mt-2 line-clamp-1 text-base font-semibold text-slate-900 dark:text-white">
      <RouterLink :to="{ name: 'learning-detail', params: { id: learning.id } }" class="hover:text-brand-700 dark:hover:text-brand-300"><BaseHighlight :text="learning.title" :query="highlight" /></RouterLink>
    </h3>
    <p dir="auto" class="mt-1.5 line-clamp-4 text-sm leading-6 whitespace-pre-line text-slate-600 dark:text-slate-300"><BaseHighlight :text="preview" :query="highlight" :excerpt="40" /></p>

    <div v-if="learning.tags?.length" class="mt-auto flex flex-wrap gap-1.5 pt-4">
      <button
        v-for="tag in learning.tags"
        :key="tag.id"
        type="button"
        class="rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 transition-colors ring-inset"
        :class="
          activeTagIds.includes(tag.id)
            ? 'bg-brand-600 text-white ring-brand-600'
            : 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-200 dark:ring-brand-400/30 hover:bg-brand-100 dark:hover:bg-brand-500/20'
        "
        :title="t('learnings.filterByTag', { name: tag.name })"
        @click="emit('tag-click', tag)"
      >
        <bdi>#{{ tag.name }}</bdi>
      </button>
    </div>
  </article>
</template>
