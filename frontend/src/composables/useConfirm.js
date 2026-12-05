import { reactive, readonly } from 'vue'

// One dialog for the whole app, rendered by BaseConfirmDialog in App.vue.
const state = reactive({
  open: false,
  title: '',
  message: '',
  confirmText: '', // empty = the translated "Confirm"
  tone: 'danger', // danger | primary
  resolve: null,
})

/**
 * Promise-based replacement for window.confirm():
 *   if (!(await confirm({ title: 'Delete entry?', message: '…' }))) return
 */
export function useConfirm() {
  const confirm = (options) =>
    new Promise((resolve) => {
      state.resolve?.(false) // a dialog that was still open counts as cancelled
      Object.assign(state, { confirmText: '', tone: 'danger', message: '', ...options, open: true, resolve })
    })

  const settle = (value) => {
    state.resolve?.(value)
    state.open = false
    state.resolve = null
  }

  return { state: readonly(state), confirm, settle }
}
