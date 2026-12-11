<script setup>
import { onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ArrowLeft, CalendarDays, Pencil, Trash2 } from 'lucide-vue-next'
import { useDiaryStore } from '@/stores/diary'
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
const diaryStore = useDiaryStore()
const toast = useToastStore()
const { confirm } = useConfirm()
const { current: entry, loading, error } = storeToRefs(diaryStore)

const handleDelete = async () => {
  const ok = await confirm({
    title: t('diary.deleteTitle'),
    message: t('diary.deleteMessage', { title: entry.value.title }),
    confirmText: t('diary.delete'),
  })
  if (!ok) return
  try {
    await diaryStore.remove(entry.value.id)
    toast.success(t('diary.deleted'))
    router.push({ name: 'diary' })
  } catch (e) {
    toast.error(e.message)
  }
}

onMounted(() =>
  diaryStore.fetchOne(props.id).catch(() => {
    // error is exposed through the store's `error` state and rendered below
  }),
)
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <RouterLink
      :to="{ name: 'diary' }"
      class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100"
    >
      <ArrowLeft class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ t('diary.back') }}
    </RouterLink>

    <BaseSkeleton v-if="loading" :count="1" />
    <BaseCard v-else-if="error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <template v-else-if="entry">
      <BasePageHeader :title="entry.title">
        <template #eyebrow>
          <p class="mb-2 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400">
            <CalendarDays class="size-4" aria-hidden="true" />
            <time :datetime="entry.entry_date">{{ formatDate(entry.entry_date) }}</time>
          </p>
        </template>
        <template #actions>
          <BaseButton variant="secondary" :icon="Trash2" @click="handleDelete">{{ t('diary.delete') }}</BaseButton>
          <BaseButton :icon="Pencil" :to="{ name: 'diary-edit', params: { id: entry.id } }">{{ t('diary.edit') }}</BaseButton>
        </template>
      </BasePageHeader>

      <BaseCard class="sm:p-8">
        <BaseRichText :html="entry.body" />

        <div v-if="entry.tags?.length" class="mt-8 flex flex-wrap gap-1.5 border-t border-slate-100 dark:border-white/5 pt-5">
          <span
            v-for="tag in entry.tags"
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
