<script setup>
import { onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ArrowLeft, CalendarDays, Folder, Pencil, Trash2 } from 'lucide-vue-next'
import { useLearningStore } from '@/stores/learnings'
import { useToastStore } from '@/stores/toasts'
import { useConfirm } from '@/composables/useConfirm'
import { formatDate } from '@/utils/formatters'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseRichText from '@/components/common/BaseRichText.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'

const props = defineProps({
  id: { type: String, required: true },
})

const router = useRouter()
const { t } = useI18n()
const learningStore = useLearningStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { current: learning, loading, error } = storeToRefs(learningStore)

const handleDelete = async () => {
  const ok = await confirm({
    title: t('learnings.deleteTitle'),
    message: t('learnings.deleteMessage', { title: learning.value.title }),
    confirmText: t('learnings.delete'),
  })
  if (!ok) return
  try {
    await learningStore.remove(learning.value.id)
    toast.success(t('learnings.deleted'))
    router.push({ name: 'learnings' })
  } catch (e) {
    toast.error(e.message)
  }
}

onMounted(() =>
  learningStore.fetchOne(props.id).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  }),
)
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <RouterLink
      :to="{ name: 'learnings' }"
      class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100"
    >
      <ArrowLeft class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ t('learnings.back') }}
    </RouterLink>

    <BaseSkeleton v-if="loading" :count="1" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <template v-else-if="learning">
      <BasePageHeader :title="learning.title">
        <template #eyebrow>
          <div class="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1">
            <p class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400">
              <CalendarDays class="size-4" aria-hidden="true" />
              <time :datetime="learning.learned_on">{{ formatDate(learning.learned_on) }}</time>
            </p>
            <span
              v-if="learning.category"
              class="inline-flex items-center gap-1 rounded-md bg-amber-50 dark:bg-amber-500/10 px-2 py-0.5 text-xs font-medium text-amber-800 dark:text-amber-300 ring-1 ring-amber-200 dark:ring-amber-400/30 ring-inset"
            >
              <Folder class="size-3" aria-hidden="true" />
              <bdi>{{ learning.category.name }}</bdi>
            </span>
          </div>
        </template>
        <template #actions>
          <BaseButton variant="secondary" :icon="Trash2" @click="handleDelete">{{ t('learnings.delete') }}</BaseButton>
          <BaseButton :icon="Pencil" :to="{ name: 'learning-edit', params: { id: learning.id } }">{{ t('learnings.edit') }}</BaseButton>
        </template>
      </BasePageHeader>

      <BaseCard class="sm:p-8">
        <BaseRichText :html="learning.body" />

        <div v-if="learning.tags?.length" class="mt-8 flex flex-wrap gap-1.5 border-t border-slate-100 dark:border-white/5 pt-5">
          <span
            v-for="tag in learning.tags"
            :key="tag.id"
            class="rounded-full bg-brand-50 dark:bg-brand-500/10 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:text-brand-300 ring-1 ring-brand-200 dark:ring-brand-400/30 ring-inset"
          >
            <bdi>#{{ tag.name }}</bdi>
          </span>
        </div>
      </BaseCard>
    </template>
  </div>
</template>
