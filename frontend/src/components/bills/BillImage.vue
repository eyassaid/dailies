<script setup>
import { ref, watch } from 'vue'
import { ImageOff } from 'lucide-vue-next'
import { useI18n } from 'vue-i18n'
import { useBillStore } from '@/stores/bills'

const props = defineProps({
  bill: { type: Object, required: true },
  fit: { type: String, default: 'cover' }, // cover (thumbnail) | contain (full view)
})

const billStore = useBillStore()
const { t } = useI18n()

// State
const url = ref(null)
const loading = ref(true)
const failed = ref(false)

const load = async () => {
  loading.value = true
  failed.value = false
  try {
    url.value = await billStore.fetchImageUrl(props.bill)
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

watch(() => [props.bill.id, props.bill.image_version], load, { immediate: true })
</script>

<template>
  <div class="flex h-full w-full items-center justify-center bg-slate-100 dark:bg-slate-800">
    <div v-if="loading" class="h-full w-full animate-pulse bg-slate-200 dark:bg-slate-700" role="status">
      <span class="sr-only">{{ t('bills.loadingPicture') }}</span>
    </div>
    <div v-else-if="failed" class="flex flex-col items-center gap-1 text-slate-400 dark:text-slate-500">
      <ImageOff class="size-5" aria-hidden="true" />
      <span class="text-xs">{{ t('bills.unavailable') }}</span>
    </div>
    <img
      v-else
      :src="url"
      :alt="t('bills.pictureOf', { title: bill.title })"
      class="h-full w-full"
      :class="fit === 'contain' ? 'object-contain' : 'object-cover'"
    />
  </div>
</template>
