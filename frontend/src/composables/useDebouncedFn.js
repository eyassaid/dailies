import { onBeforeUnmount } from 'vue'

/** Returns a debounced version of fn; pending calls are cancelled when the component unmounts. */
export function useDebouncedFn(fn, delay = 300) {
  let timer = null

  const debounced = (...args) => {
    clearTimeout(timer)
    timer = setTimeout(() => fn(...args), delay)
  }

  onBeforeUnmount(() => clearTimeout(timer))

  return debounced
}
