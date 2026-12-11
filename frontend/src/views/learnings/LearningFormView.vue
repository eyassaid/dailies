<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { ArrowLeft, CircleAlert, Plus, X } from 'lucide-vue-next'
import { useLearningStore } from '@/stores/learnings'
import { useLearningCategoryStore } from '@/stores/learningCategories'
import { useTagStore } from '@/stores/tags'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import { today } from '@/utils/formatters'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseRichTextEditor from '@/components/common/BaseRichTextEditor.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseCard from '@/components/common/BaseCard.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'
import BasePageHeader from '@/components/common/BasePageHeader.vue'
import BaseSkeleton from '@/components/common/BaseSkeleton.vue'
import TagInput from '@/components/tags/TagInput.vue'

const props = defineProps({
  id: { type: String, default: null }, // route param; null = new learning
})

const router = useRouter()
const { t } = useI18n()
const learningStore = useLearningStore()
const categoryStore = useLearningCategoryStore()
const tagStore = useTagStore()
const toast = useToastStore()
const { loading, error } = storeToRefs(learningStore)
const { items: categories } = storeToRefs(categoryStore)
const { items: tagLists } = storeToRefs(tagStore)
const tagNames = computed(() => tagLists.value.learning.map((tag) => tag.name))

const isEdit = computed(() => !!props.id)

const form = useForm({ title: '', learned_on: today(), category_id: null, body: '', tags: [] })
const { fields, errors, message, processing } = form

const save = (values) => (isEdit.value ? learningStore.update(Number(props.id), values) : learningStore.create(values))

const handleSubmit = async () => {
  try {
    await form.submit(save)
    toast.success(isEdit.value ? t('learnings.updated') : t('learnings.saved'))
    router.push(isEdit.value ? { name: 'learning-detail', params: { id: props.id } } : { name: 'learnings' })
  } catch {
    // 422 field errors and other messages are rendered from useForm state
  }
}

// Add a category without leaving the form
const addingCategory = ref(false)
const newCategory = ref('')
const newCategoryError = ref('')
const newCategoryInput = ref(null)
const creatingCategory = ref(false)

const startAddCategory = async () => {
  addingCategory.value = true
  newCategory.value = ''
  newCategoryError.value = ''
  await nextTick()
  newCategoryInput.value?.focus()
}

const createCategory = async () => {
  if (!newCategory.value.trim()) return
  creatingCategory.value = true
  newCategoryError.value = ''
  try {
    const category = await categoryStore.create({ name: newCategory.value })
    fields.category_id = category.id
    addingCategory.value = false
  } catch (e) {
    newCategoryError.value = e.errors?.name?.[0] ?? e.message
  } finally {
    creatingCategory.value = false
  }
}

onMounted(async () => {
  categoryStore.fetchAll().catch(() => {
    // the form still works without a category
  })
  tagStore.fetchAll('learning').catch(() => {
    // suggestions are optional; typing new tags still works
  })

  if (!isEdit.value) return
  try {
    const learning = await learningStore.fetchOne(props.id)
    Object.assign(fields, {
      title: learning.title,
      learned_on: learning.learned_on,
      category_id: learning.category?.id ?? null,
      body: learning.body,
      tags: learning.tags.map((tag) => tag.name),
    })
  } catch {
    // error is exposed through the store's `error` state and rendered below
  }
})
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <RouterLink
      :to="{ name: 'learnings' }"
      class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100"
    >
      <ArrowLeft class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ t('learnings.back') }}
    </RouterLink>

    <BasePageHeader
      :title="isEdit ? t('learnings.form.editTitle') : t('learnings.form.newTitle')"
      :description="isEdit ? t('learnings.form.editDescription') : t('learnings.form.newDescription')"
    />

    <BaseSkeleton v-if="isEdit && loading" :count="1" />
    <BaseCard v-else-if="isEdit && error" class="text-sm text-rose-600 dark:text-rose-400">{{ error.message }}</BaseCard>
    <BaseCard v-else flush as="form" novalidate @submit.prevent="handleSubmit">
      <div class="space-y-6 p-5 sm:p-6">
        <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
          <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
        </div>
        <div class="grid gap-5 sm:grid-cols-[1fr_12rem]">
          <BaseInput id="learning-title" v-model="fields.title" :label="t('learnings.form.title')" :placeholder="t('learnings.form.titlePlaceholder')" :error="errors.title" />
          <BaseInput id="learning-date" v-model="fields.learned_on" type="date" :label="t('learnings.form.date')" :error="errors.learned_on" />
        </div>

        <!-- Category: pick one of yours, or add a new one inline -->
        <div>
          <label for="learning-category" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('learnings.form.category') }}</label>
          <div v-if="addingCategory" class="flex items-start gap-2">
            <div class="flex-1">
              <input
                id="learning-category"
                ref="newCategoryInput"
                v-model="newCategory"
                maxlength="50"
                dir="auto"
                :placeholder="t('learnings.categories.newPlaceholder')"
                class="block h-10 w-full rounded-lg border-0 bg-white dark:bg-white/5 px-3 text-sm text-slate-900 dark:text-white shadow-sm ring-1 ring-inset placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:ring-2 focus:outline-none focus:ring-inset"
                :class="newCategoryError ? 'ring-rose-300 dark:ring-rose-400/50 focus:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus:ring-brand-600'"
                :aria-invalid="!!newCategoryError"
                @keydown.enter.prevent="createCategory"
                @keydown.esc="addingCategory = false"
              />
              <p v-if="newCategoryError" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ newCategoryError }}</p>
            </div>
            <BaseButton :icon="Plus" :loading="creatingCategory" :disabled="!newCategory.trim()" @click="createCategory">{{ t('learnings.categories.add') }}</BaseButton>
            <BaseIconButton :icon="X" :label="t('common.cancel')" @click="addingCategory = false" />
          </div>
          <div v-else class="flex items-center gap-2">
            <select
              id="learning-category"
              v-model="fields.category_id"
              class="block h-10 w-full rounded-lg border-0 bg-white dark:bg-slate-900 px-3 text-sm text-slate-900 dark:text-white shadow-sm ring-1 ring-inset focus:ring-2 focus:outline-none focus:ring-inset"
              :class="errors.category_id ? 'ring-rose-300 dark:ring-rose-400/50 focus:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus:ring-brand-600'"
              :aria-invalid="!!errors.category_id"
            >
              <option :value="null">{{ t('learnings.form.noCategory') }}</option>
              <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
            </select>
            <BaseButton variant="secondary" :icon="Plus" class="shrink-0" @click="startAddCategory">{{ t('learnings.form.newCategory') }}</BaseButton>
          </div>
          <p v-if="errors.category_id" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ errors.category_id[0] }}</p>
        </div>

        <BaseRichTextEditor id="learning-body" v-model="fields.body" :label="t('learnings.form.body')" min-height="16rem" :placeholder="t('learnings.form.bodyPlaceholder')" :error="errors.body" />
        <TagInput id="learning-tags" v-model="fields.tags" :suggestions="tagNames" :error="errors.tags" />
      </div>
      <div class="flex flex-col-reverse gap-2 rounded-b-xl border-t border-slate-100 dark:border-white/5 bg-slate-50/70 dark:bg-white/5 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
        <BaseButton variant="secondary" :to="{ name: 'learnings' }">{{ t('common.cancel') }}</BaseButton>
        <BaseButton type="submit" :loading="processing">{{ isEdit ? t('common.saveChanges') : t('learnings.form.save') }}</BaseButton>
      </div>
    </BaseCard>
  </div>
</template>
