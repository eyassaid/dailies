<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { CircleAlert, HardDrive, ImageUp, LoaderCircle, Sparkles } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useBillStore } from '@/stores/bills'
import { useForm } from '@/composables/useForm'
import { addDays, formatBytes, today } from '@/utils/formatters'
import { compressImage } from '@/utils/imageCompression'
import BaseModal from '@/components/common/BaseModal.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseTextarea from '@/components/common/BaseTextarea.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import BillImage from '@/components/bills/BillImage.vue'

const props = defineProps({
  bill: { type: Object, default: null }, // null = create
  draft: { type: Object, default: null }, // fields kept while the user freed up storage
  storage: { type: Object, default: null }, // { used, quota } in bytes
})
const emit = defineEmits(['close', 'saved', 'quota-exceeded'])

const MAX_BYTES = 5 * 1024 * 1024 // server limit, checked after shrinking
const MAX_SOURCE_BYTES = 40 * 1024 * 1024 // bigger originals aren't worth decoding on a phone
const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp']

const billStore = useBillStore()
const { t } = useI18n()
const isEdit = computed(() => !!props.bill)

const form = useForm({
  title: props.draft?.title ?? props.bill?.title ?? '',
  amount: props.draft?.amount ?? props.bill?.amount ?? '',
  paid_on: props.draft?.paid_on ?? props.bill?.paid_on ?? today(),
  expires_on: props.draft?.expires_on ?? props.bill?.expires_on ?? '',
  notes: props.draft?.notes ?? props.bill?.notes ?? '',
  image: null,
})
const { fields, errors, message, processing } = form

// Picked file preview + drag & drop state
const previewUrl = ref(null)
const fileError = ref('')
const dragging = ref(false)
const optimizing = ref(false)
const savedBytes = ref(null) // { from, to } when the picture was shrunk

// The bill is deleted on its expiration date, so the earliest allowed date is tomorrow
const minExpiry = addDays(today(), 1)

// Space left for this picture (replacing a picture frees the old one)
const room = computed(() =>
  props.storage ? Math.max(0, props.storage.quota - props.storage.used + (props.bill?.image_size ?? 0)) : Infinity,
)
const notEnoughRoom = computed(() => !!fields.image && fields.image.size > room.value)

const imageError = computed(() => fileError.value || errors.value.image?.[0] || '')

/** Hand over to the storage clean-up, keeping what was typed so far. */
const askToFreeSpace = (required) => emit('quota-exceeded', { required, draft: { ...fields } })

let pick = 0 // only the latest picked file may finish (picking again while shrinking)

const setFile = async (file) => {
  const current = ++pick
  fileError.value = ''
  savedBytes.value = null
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = null
  fields.image = null

  if (!file) return
  if (!file.type.startsWith('image/')) {
    fileError.value = t('bills.form.wrongType')
    return
  }
  if (file.size > MAX_SOURCE_BYTES) {
    fileError.value = t('bills.form.tooLarge')
    return
  }

  // Shrink before upload; formats the browser can decode (e.g. iPhone HEIC in Safari) come out as WebP/JPEG
  let result = file
  optimizing.value = true
  try {
    const shrunk = await compressImage(file)
    result = shrunk.file
    if (result !== file) savedBytes.value = { from: shrunk.originalSize, to: result.size }
  } catch {
    // The browser couldn't decode it: upload the original if the server accepts that format
  } finally {
    if (current === pick) optimizing.value = false
  }
  if (current !== pick) return

  if (!ACCEPTED.includes(result.type)) {
    fileError.value = t('bills.form.wrongType')
    return
  }
  if (result.size > MAX_BYTES) {
    fileError.value = t('bills.form.tooLarge')
    return
  }
  fields.image = result
  previewUrl.value = URL.createObjectURL(result)
}

const onFileChange = async (event) => {
  const input = event.target
  await setFile(input.files?.[0] ?? null)
  if (!fields.image) input.value = ''
}

const onDrop = (event) => {
  dragging.value = false
  setFile(event.dataTransfer.files?.[0] ?? null)
}

if (props.draft?.image) setFile(props.draft.image)

onBeforeUnmount(() => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
})

const save = (values) => {
  const payload = { ...values, notes: values.notes || '', expires_on: values.expires_on || '' }
  if (!payload.image) delete payload.image // keep the current picture on edit
  return isEdit.value ? billStore.update(props.bill.id, payload) : billStore.create(payload)
}

const handleSubmit = async () => {
  if (optimizing.value) return
  if (notEnoughRoom.value) {
    askToFreeSpace(fields.image.size)
    return
  }
  try {
    const bill = await form.submit(save)
    emit('saved', bill)
  } catch (e) {
    if (e.code === 'storage_quota_exceeded') askToFreeSpace(e.data?.storage?.required ?? fields.image?.size ?? 0)
    // other 422 field errors and messages are rendered from useForm state
  }
}
</script>

<template>
  <BaseModal
    :title="isEdit ? t('bills.form.editTitle') : t('bills.form.addTitle')"
    :description="isEdit ? t('bills.form.editDescription') : t('bills.form.addDescription')"
    @close="emit('close')"
  >
    <form id="bill-form" class="space-y-5" novalidate @submit.prevent="handleSubmit">
      <div v-if="message" class="flex gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-sm text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30" role="alert">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ message }}
      </div>

      <!-- Picture upload / drop zone -->
      <div>
        <span class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">{{ t('bills.form.picture') }}</span>
        <label
          for="bill-image"
          class="relative flex cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed transition-colors"
          :class="[
            previewUrl || isEdit ? 'h-48' : 'h-40',
            dragging ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : imageError ? 'border-rose-300 dark:border-rose-400/50 bg-rose-50/40 dark:bg-rose-500/10' : 'border-slate-300 dark:border-white/15 bg-slate-50 dark:bg-white/5 hover:border-brand-400 hover:bg-brand-50/40 dark:hover:bg-brand-500/10',
          ]"
          @dragover.prevent="dragging = true"
          @dragleave.prevent="dragging = false"
          @drop.prevent="onDrop"
        >
          <div
            v-if="optimizing"
            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-2 bg-white/80 dark:bg-slate-900/80 text-sm text-slate-600 dark:text-slate-300"
            role="status"
          >
            <LoaderCircle class="size-5 animate-spin text-brand-600 dark:text-brand-400" aria-hidden="true" />
            {{ t('bills.form.optimizing') }}
          </div>
          <template v-if="previewUrl || isEdit">
            <img v-if="previewUrl" :src="previewUrl" :alt="t('bills.form.preview')" class="h-full w-full object-contain" />
            <BillImage v-else :bill="bill" fit="contain" />
            <span class="absolute end-2 bottom-2 rounded-full bg-white/95 dark:bg-slate-800/95 px-3 py-1 text-xs font-semibold text-slate-700 dark:text-slate-200 shadow ring-1 ring-slate-200 dark:ring-white/10">
              {{ t('bills.form.replace') }}
            </span>
          </template>
          <template v-else>
            <div class="flex size-11 items-center justify-center rounded-full bg-white dark:bg-slate-900 text-brand-600 dark:text-brand-400 shadow-sm ring-1 ring-slate-200 dark:ring-white/10">
              <ImageUp class="size-5" aria-hidden="true" />
            </div>
            <i18n-t keypath="bills.form.upload" tag="p" class="mt-3 text-sm text-slate-700 dark:text-slate-200" scope="global">
              <template #click><span class="font-semibold text-brand-600 dark:text-brand-400">{{ t('bills.form.clickToUpload') }}</span></template>
            </i18n-t>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ t('bills.form.types') }}</p>
          </template>
          <input
            id="bill-image"
            type="file"
            accept="image/*"
            class="sr-only"
            @change="onFileChange"
          />
        </label>
        <div
          v-if="notEnoughRoom"
          class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-rose-50 dark:bg-rose-500/10 p-3 text-xs text-rose-700 dark:text-rose-300 ring-1 ring-rose-200 dark:ring-rose-400/30"
          role="alert"
        >
          <HardDrive class="size-4 shrink-0" aria-hidden="true" />
          <span class="flex-1">{{ t('bills.storage.notEnough', { size: formatBytes(fields.image.size), free: formatBytes(room) }) }}</span>
          <button type="button" class="font-semibold underline-offset-2 hover:underline" @click="askToFreeSpace(fields.image.size)">
            {{ t('bills.storage.freeUp') }}
          </button>
        </div>
        <p v-else-if="imageError" class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ imageError }}</p>
        <p v-else-if="savedBytes" class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-emerald-700 dark:text-emerald-400">
          <Sparkles class="size-3.5 shrink-0" aria-hidden="true" />
          {{ t('bills.form.shrunk', { from: formatBytes(savedBytes.from), to: formatBytes(savedBytes.to) }) }}
        </p>
        <p v-else-if="isEdit" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ t('bills.form.keepCurrent') }}</p>
      </div>

      <BaseInput id="bill-title" v-model="fields.title" :label="t('bills.form.whatFor')" :placeholder="t('bills.form.whatForPlaceholder')" :error="errors.title" />
      <div class="grid gap-5 sm:grid-cols-2">
        <BaseInput id="bill-amount" v-model="fields.amount" type="number" min="0" step="0.01" :label="t('bills.form.amount')" placeholder="0.00" :error="errors.amount" />
        <BaseInput id="bill-paid-on" v-model="fields.paid_on" type="date" :label="t('bills.form.paidOn')" :error="errors.paid_on" />
      </div>
      <BaseInput
        id="bill-expires-on"
        v-model="fields.expires_on"
        type="date"
        :min="minExpiry"
        :label="t('bills.form.expiresOn')"
        :hint="t('bills.form.expiresOnHint')"
        :error="errors.expires_on"
      />
      <BaseTextarea id="bill-notes" v-model="fields.notes" :label="t('bills.form.notes')" :hint="t('common.optional')" :rows="2" :error="errors.notes" />
    </form>
    <template #footer>
      <BaseButton variant="secondary" @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton type="submit" form="bill-form" :loading="processing" :disabled="optimizing">{{ isEdit ? t('common.saveChanges') : t('bills.form.save') }}</BaseButton>
    </template>
  </BaseModal>
</template>
