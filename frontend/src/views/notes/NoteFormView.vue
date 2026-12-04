<script setup>
import { computed, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ArrowLeft, CircleAlert } from 'lucide-vue-next'
import { useNoteStore } from '@/stores/notes'
import { useTagStore } from '@/stores/tags'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import { today } from '@/utils/formatters'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseTextarea from '@/components/common/BaseTextarea.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import TagInput from '@/components/notes/TagInput.vue'

const props = defineProps({
  id: { type: String, default: null }, // route param; null = new note
})

const router = useRouter()
const { t } = useI18n()
const noteStore = useNoteStore()
const tagStore = useTagStore()
const toast = useToastStore()
const { loading, error } = storeToRefs(noteStore)
const { names: tagNames } = storeToRefs(tagStore)

const isEdit = computed(() => !!props.id)

const form = useForm({ title: '', note_date: today(), body: '', tags: [] })
const { fields, errors, message, processing } = form

const save = (values) => (isEdit.value ? noteStore.update(Number(props.id), values) : noteStore.create(values))

const handleSubmit = async () => {
  try {
    await form.submit(save)
    toast.success(isEdit.value ? t('notes.updated') : t('notes.saved'))
    tagStore.fetchAll().catch(() => {}) // new tags may have been created; the list page reloads them too
    router.push({ name: 'notes' })
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}

onMounted(async () => {
  tagStore.fetchAll().catch(() => {
    // suggestions are optional; typing new tags still works
  })

  if (!isEdit.value) return
  try {
    const note = await noteStore.fetchOne(props.id)
    Object.assign(fields, {
      title: note.title,
      note_date: note.note_date,
      body: note.body,
      tags: note.tags.map((t) => t.name),
    })
  } catch {
    // error is exposed through the store's `error` state and rendered below
  }
})
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <RouterLink
      :to="{ name: 'notes' }"
      class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100"
    >
      <ArrowLeft class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ t('notes.back') }}
    </RouterLink>

    <BasePageHeader
      :title="isEdit ? t('notes.form.editTitle') : t('notes.form.newTitle')"
      :description="isEdit ? t('notes.form.editDescription') : t('notes.form.newDescription')"
    />

    <BaseSkeleton v-if="isEdit && loading" :count="1" />
    <BaseCard v-else-if="isEdit && error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseCard v-else flush as="form" novalidate @submit.prevent="handleSubmit">
      <div class="space-y-6 p-5 sm:p-6">
        <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
          <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
        </div>
        <div class="grid gap-5 sm:grid-cols-[1fr_12rem]">
          <BaseInput id="note-title" v-model="fields.title" :label="t('notes.form.title')" :placeholder="t('notes.form.titlePlaceholder')" :error="errors.title" />
          <BaseInput id="note-date" v-model="fields.note_date" type="date" :label="t('notes.form.date')" :error="errors.note_date" />
        </div>
        <BaseTextarea id="note-body" v-model="fields.body" :label="t('notes.form.body')" :rows="12" :placeholder="t('notes.form.bodyPlaceholder')" :error="errors.body" />
        <TagInput id="note-tags" v-model="fields.tags" :suggestions="tagNames" :error="errors.tags" />
      </div>
      <div class="flex flex-col-reverse gap-2 rounded-b-xl border-t border-slate-100 dark:border-white/5 bg-slate-50/70 dark:bg-white/5 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
        <BaseButton variant="secondary" :to="{ name: 'notes' }">{{ t('common.cancel') }}</BaseButton>
        <BaseButton type="submit" :loading="processing">{{ isEdit ? t('common.saveChanges') : t('notes.form.save') }}</BaseButton>
      </div>
    </BaseCard>
  </div>
</template>
