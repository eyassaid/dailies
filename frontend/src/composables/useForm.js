import { reactive, ref } from 'vue'

export function useForm(initial = {}) {
  const fields = reactive({ ...initial })
  const errors = ref({})
  const message = ref('')
  const processing = ref(false)

  async function submit(action) {
    processing.value = true
    errors.value = {}
    message.value = ''
    try {
      return await action({ ...fields })
    } catch (e) {
      if (e.status === 422) errors.value = e.errors
      else message.value = e.message
      throw e
    } finally {
      processing.value = false
    }
  }

  const reset = () => Object.assign(fields, initial)

  return { fields, errors, message, processing, submit, reset }
}
