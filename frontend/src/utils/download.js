/** Save a Blob to the user's device under `filename` (triggers the browser download). */
export function saveBlob(blob, filename) {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  // Give the browser a moment to start the download before releasing the blob
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

const EXTENSIONS = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp' }

/** A safe file name from free text, e.g. "Electricity – Nov" → "electricity-nov.jpg". */
export function fileNameFor(title, mimeType, fallback = 'file') {
  const base =
    String(title ?? '')
      .replace(/[^\p{L}\p{M}\p{N}]+/gu, '-')
      .replace(/^-+|-+$/g, '')
      .toLowerCase()
      .slice(0, 60) || fallback
  return `${base}.${EXTENSIONS[mimeType] ?? 'bin'}`
}
