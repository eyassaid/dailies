<script setup>
import { CalendarDays, Pencil, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'
import { formatDate } from '@/utils/formatters'
import { toPlainText } from '@/utils/richText'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BaseHighlight from '@/components/common/BaseHighlight.vue'

const props = defineProps({
  entry: { type: Object, required: true },
  activeTagIds: { type: Array, default: () => [] },
  highlight: { type: String, default: '' },
})
const emit = defineEmits(['tag-click', 'delete'])
const { t } = useI18n()
const preview = computed(() => toPlainText(props.entry.body))
</script>

<template>
  <article
    class="group flex flex-col rounded-xl bg-white dark:bg-slate-900 p-5 shadow-sm ring-1 ring-slate-200/80 dark:ring-white/10 transition hover:shadow-md hover:ring-slate-300 dark:hover:ring-white/15"
  >
    <div class="flex items-center justify-between gap-3">
      <p class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
        <CalendarDays class="size-3.5" aria-hidden="true" />
        <time :datetime="entry.entry_date">{{ formatDate(entry.entry_date) }}</time>
      </p>
      <div class="-me-2 -mt-1 flex">
        <BaseIconButton :icon="Pencil" :label="t('diary.edit')" :to="{ name: 'diary-edit', params: { id: entry.id } }" />
        <BaseIconButton :icon="Trash2" :label="t('diary.delete')" variant="danger" @click="emit('delete', entry)" />
      </div>
    </div>

    <h3 dir="auto" class="rtl:text-right mt-2 line-clamp-1 text-base font-semibold text-slate-900 dark:text-white">
      <RouterLink :to="{ name: 'diary-detail', params: { id: entry.id } }" class="hover:text-brand-700 dark:hover:text-brand-300"><BaseHighlight :text="entry.title" :query="highlight" /></RouterLink>
    </h3>
    <p dir="auto" class="mt-1.5 line-clamp-3 text-sm leading-6 whitespace-pre-line text-slate-600 dark:text-slate-300"><BaseHighlight :text="preview" :query="highlight" :excerpt="40" /></p>

    <div v-if="entry.tags?.length" class="mt-auto flex flex-wrap gap-1.5 pt-4">
      <button
        v-for="tag in entry.tags"
        :key="tag.id"
        type="button"
        class="rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 transition-colors ring-inset"
        :class="
          activeTagIds.includes(tag.id)
            ? 'bg-brand-600 text-white ring-brand-600'
            : 'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300 ring-brand-200 dark:ring-brand-400/30 hover:bg-brand-100 dark:hover:bg-brand-500/20'
        "
        :title="t('diary.filterBy', { name: tag.name })"
        @click="emit('tag-click', tag)"
      >
        <bdi>#{{ tag.name }}</bdi>
      </button>
    </div>
  </article>
</template>
