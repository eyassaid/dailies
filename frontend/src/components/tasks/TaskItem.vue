<script setup>
import { ref } from 'vue'
import { ArrowRight, Check, CornerDownLeft, History, Pencil, Trash2 } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { formatDate } from '@/utils/formatters'
import BaseIconButton from '@/components/common/BaseIconButton.vue'

const props = defineProps({
  task: { type: Object, required: true },
  isToday: { type: Boolean, default: true }, // due today: the move action pushes it to tomorrow
})
const emit = defineEmits(['complete', 'move', 'edit', 'delete'])
const { t } = useI18n()

// Brief "ticked" state so the check is visible before the row leaves the list
const ticking = ref(false)
const tick = () => {
  if (ticking.value) return
  ticking.value = true
  setTimeout(() => emit('complete', props.task), 220)
}
</script>

<template>
  <li class="group flex items-start gap-3 px-4 py-3.5 transition-colors hover:bg-slate-50/70 dark:hover:bg-white/5 sm:px-5">
    <button
      type="button"
      class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full border-2 transition-colors"
      :class="ticking ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 dark:border-white/15 text-transparent hover:border-emerald-500 hover:text-emerald-500'"
      :aria-label="t('tasks.markDone', { title: task.title })"
      @click="tick"
    >
      <Check class="size-3.5" stroke-width="3" aria-hidden="true" />
    </button>

    <div class="min-w-0 flex-1">
      <p dir="auto" class="rtl:text-right text-sm font-medium text-slate-900 dark:text-white transition" :class="{ 'text-slate-400 dark:text-slate-500 line-through': ticking }">{{ task.title }}</p>
      <p v-if="task.carried_over_from" class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-amber-700 dark:text-amber-300">
        <History class="size-3.5" aria-hidden="true" /> {{ t('tasks.carriedOver', { date: formatDate(task.carried_over_from) }) }}
      </p>
    </div>

    <div class="-me-2 flex shrink-0 opacity-100 transition-opacity sm:opacity-0 sm:group-focus-within:opacity-100 sm:group-hover:opacity-100">
      <BaseIconButton
        :icon="isToday ? ArrowRight : CornerDownLeft"
        :label="isToday ? t('tasks.moveTomorrow') : t('tasks.moveToday')"
        flip
        @click="emit('move', task, isToday ? 'tomorrow' : 'today')"
      />
      <BaseIconButton :icon="Pencil" :label="t('tasks.edit')" @click="emit('edit', task)" />
      <BaseIconButton :icon="Trash2" :label="t('tasks.delete')" variant="danger" @click="emit('delete', task)" />
    </div>
  </li>
</template>
