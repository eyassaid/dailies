<script setup>
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ArrowLeft, CircleAlert } from 'lucide-vue-next'
import { useDiaryStore } from '@/stores/diary'
import { useTagStore } from '@/stores/tags'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import { today } from '@/utils/formatters'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseRichTextEditor from '@/components/common/BaseRichTextEditor.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import TagInput from '@/components/tags/TagInput.vue'

const props = defineProps({
  id: { type: String, default: null }, // route param; null = new entry
})

const router = useRouter()
const { t } = useI18n()
const diaryStore = useDiaryStore()
const tagStore = useTagStore()
const toast = useToastStore()
const { loading, error } = storeToRefs(diaryStore)
const { items: tagLists } = storeToRefs(tagStore)
const tagNames = computed(() => tagLists.value.diary.map((tag) => tag.name))

const isEdit = computed(() => !!props.id)

const form = useForm({ title: '', entry_date: today(), body: '', tags: [] })
const { fields, errors, message, processing } = form

const save = (values) => (isEdit.value ? diaryStore.update(Number(props.id), values) : diaryStore.create(values))

const handleSubmit = async () => {
  try {
    await form.submit(save)
    toast.success(isEdit.value ? t('diary.updated') : t('diary.saved'))
    tagStore.fetchAll('diary').catch(() => {}) // new tags may have been created; the list page reloads them too
    router.push(isEdit.value ? { name: 'diary-detail', params: { id: props.id } } : { name: 'diary' })
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}

onMounted(async () => {
  tagStore.fetchAll('diary').catch(() => {
    // suggestions are optional; typing new tags still works
  })

  if (!isEdit.value) return
  try {
    const entry = await diaryStore.fetchOne(props.id)
    Object.assign(fields, {
      title: entry.title,
      entry_date: entry.entry_date,
      body: entry.body,
      tags: entry.tags.map((t) => t.name),
    })
  } catch {
    // error is exposed through the store's `error` state and rendered below
  }
})
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <RouterLink
      :to="{ name: 'diary' }"
      class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100"
    >
      <ArrowLeft class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ t('diary.back') }}
    </RouterLink>

    <BasePageHeader
      :title="isEdit ? t('diary.form.editTitle') : t('diary.form.newTitle')"
      :description="isEdit ? t('diary.form.editDescription') : t('diary.form.newDescription')"
    />

    <BaseSkeleton v-if="isEdit && loading" :count="1" />
    <BaseCard v-else-if="isEdit && error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseCard v-else flush as="form" novalidate @submit.prevent="handleSubmit">
      <div class="space-y-6 p-5 sm:p-6">
        <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
          <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
        </div>
        <div class="grid gap-5 sm:grid-cols-[1fr_12rem]">
          <BaseInput id="entry-title" v-model="fields.title" :label="t('diary.form.title')" :placeholder="t('diary.form.titlePlaceholder')" :error="errors.title" />
          <BaseInput id="entry-date" v-model="fields.entry_date" type="date" :label="t('diary.form.date')" :error="errors.entry_date" />
        </div>
        <BaseRichTextEditor id="entry-body" v-model="fields.body" :label="t('diary.form.body')" min-height="18rem" :placeholder="t('diary.form.bodyPlaceholder')" :error="errors.body" />
        <TagInput id="entry-tags" v-model="fields.tags" :suggestions="tagNames" :error="errors.tags" />
      </div>
      <div class="flex flex-col-reverse gap-2 rounded-b-xl border-t border-slate-100 dark:border-white/5 bg-slate-50/70 dark:bg-white/5 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
        <BaseButton variant="secondary" :to="{ name: 'diary' }">{{ t('common.cancel') }}</BaseButton>
        <BaseButton type="submit" :loading="processing">{{ isEdit ? t('common.saveChanges') : t('diary.form.save') }}</BaseButton>
      </div>
    </BaseCard>
  </div>
</template>
