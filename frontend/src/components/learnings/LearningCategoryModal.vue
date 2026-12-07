<script setup>
import { nextTick, ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useI18n } from 'vue-i18n'
import { Check, Folder, Pencil, Plus, Trash2, X } from 'lucide-vue-next'
import { useLearningCategoryStore } from '@/stores/learningCategories'
import { useToastStore } from '@/stores/toasts'
import { useForm } from '@/composables/useForm'
import { useConfirm } from '@/composables/useConfirm'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BaseIconButton from '@/components/common/BaseIconButton.vue'

const emit = defineEmits(['close', 'changed'])

const categoryStore = useLearningCategoryStore()
const toast = useToastStore()
const { confirm, state: confirmState } = useConfirm()
const { t } = useI18n()
const { items: categories } = storeToRefs(categoryStore)

// Escape on the delete confirmation must not also close this dialog underneath it
const close = () => {
  if (!confirmState.open) emit('close')
}

// New category
const form = useForm({ name: '' })
const { fields, errors, processing } = form

const handleCreate = async () => {
  try {
    const category = await form.submit(categoryStore.create)
    toast.success(t('learnings.categories.created', { name: category.name }))
    form.reset()
  } catch (e) {
    if (e.status !== 422) toast.error(e.message)
  }
}

// Inline rename
const editingId = ref(null)
const editName = ref('')
const editError = ref('')
const editInput = ref(null)

const startEdit = async (category) => {
  editingId.value = category.id
  editName.value = category.name
  editError.value = ''
  await nextTick()
  editInput.value?.[0]?.focus()
}

const cancelEdit = () => {
  editingId.value = null
  editError.value = ''
}

const saveEdit = async (category) => {
  editError.value = ''
  try {
    await categoryStore.update(category.id, { name: editName.value })
    editingId.value = null
    emit('changed')
  } catch (e) {
    editError.value = e.errors?.name?.[0] ?? e.message
  }
}

const handleDelete = async (category) => {
  const ok = await confirm({
    title: t('learnings.categories.deleteTitle', { name: category.name }),
    message: t('learnings.categories.deleteMessage', category.learnings_count ?? 0),
    confirmText: t('learnings.categories.delete'),
  })
  if (!ok) return
  try {
    await categoryStore.remove(category.id)
    toast.success(t('learnings.categories.deleted', { name: category.name }))
    emit('changed')
  } catch (e) {
    toast.error(e.message)
  }
}
</script>

<template>
  <BaseModal :title="t('learnings.categories.title')" :description="t('learnings.categories.description')" @close="close">
    <form class="flex items-start gap-2" novalidate @submit.prevent="handleCreate">
      <div class="flex-1">
        <BaseInput
          id="category-name"
          v-model="fields.name"
          :label="t('learnings.categories.newLabel')"
          hide-label
          maxlength="50"
          :placeholder="t('learnings.categories.newPlaceholder')"
          :icon="Folder"
          :error="errors.name"
        />
      </div>
      <BaseButton type="submit" :icon="Plus" :loading="processing">{{ t('learnings.categories.add') }}</BaseButton>
    </form>

    <p v-if="!categories.length" class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">{{ t('learnings.categories.empty') }}</p>
    <ul v-else class="mt-5 divide-y divide-slate-100 dark:divide-white/5 rounded-lg ring-1 ring-slate-200 dark:ring-white/10">
      <li v-for="category in categories" :key="category.id" class="flex items-center gap-3 px-3 py-2">
        <form v-if="editingId === category.id" class="flex flex-1 items-center gap-2" @submit.prevent="saveEdit(category)" @keydown.esc.stop="cancelEdit">
          <div class="flex-1">
            <input
              ref="editInput"
              v-model="editName"
              maxlength="50"
              dir="auto"
              class="block h-9 w-full rounded-lg border-0 bg-white dark:bg-white/5 px-3 text-sm text-slate-900 dark:text-white shadow-sm ring-1 ring-inset focus:ring-2 focus:outline-none focus:ring-inset"
              :class="editError ? 'ring-rose-300 dark:ring-rose-400/50 focus:ring-rose-500' : 'ring-slate-300 dark:ring-white/15 focus:ring-brand-600'"
              :aria-label="t('learnings.categories.renameLabel', { name: category.name })"
              :aria-invalid="!!editError"
            />
            <p v-if="editError" class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ editError }}</p>
          </div>
          <BaseIconButton :icon="Check" :label="t('learnings.categories.saveName')" @click="saveEdit(category)" />
          <BaseIconButton :icon="X" :label="t('learnings.categories.cancelRename')" @click="cancelEdit" />
        </form>
        <template v-else>
          <Folder class="size-4 shrink-0 text-amber-500" aria-hidden="true" />
          <bdi class="min-w-0 flex-1 truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ category.name }}</bdi>
          <span class="tabular shrink-0 text-xs text-slate-500 dark:text-slate-400">{{ t('learnings.count', category.learnings_count ?? 0) }}</span>
          <div class="-me-1 flex shrink-0">
            <BaseIconButton :icon="Pencil" :label="t('learnings.categories.rename')" @click="startEdit(category)" />
            <BaseIconButton :icon="Trash2" :label="t('learnings.categories.delete')" variant="danger" @click="handleDelete(category)" />
          </div>
        </template>
      </li>
    </ul>

    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.close') }}</BaseButton>
    </template>
  </BaseModal>
</template>
