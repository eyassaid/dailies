// Shrinks photos in the browser before upload: smaller uploads on mobile data and more bills per
// storage quota. A receipt stays readable at 2000 px on its longest side.

const MAX_DIMENSION = 2000
const QUALITY = 0.82

// Files this helper produced, so a kept draft isn't re-encoded (and degraded) again
const compressed = new WeakSet()

function canvasToBlob(canvas, type, quality) {
  if (canvas.convertToBlob) return canvas.convertToBlob({ type, quality }) // OffscreenCanvas
  return new Promise((resolve, reject) =>
    canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('encode failed'))), type, quality),
  )
}

function makeCanvas(width, height) {
  if (typeof OffscreenCanvas !== 'undefined') return new OffscreenCanvas(width, height)
  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height
  return canvas
}

/**
 * Resizes an image to at most MAX_DIMENSION px and re-encodes it as WebP (JPEG where the browser
 * can't encode WebP, e.g. older Safari). Phone photos are turned upright using their EXIF orientation.
 *
 * Returns { file, originalSize }. The original file comes back unchanged when it is already small
 * enough or re-encoding wouldn't make it smaller. Throws when the browser can't read the image.
 */
export async function compressImage(file) {
  if (compressed.has(file)) return { file, originalSize: file.size }

  const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' })
  try {
    const scale = Math.min(1, MAX_DIMENSION / Math.max(bitmap.width, bitmap.height))
    const width = Math.round(bitmap.width * scale)
    const height = Math.round(bitmap.height * scale)

    const canvas = makeCanvas(width, height)
    const ctx = canvas.getContext('2d')
    ctx.fillStyle = '#ffffff' // transparent PNG areas become white rather than black
    ctx.fillRect(0, 0, width, height)
    ctx.imageSmoothingQuality = 'high'
    ctx.drawImage(bitmap, 0, 0, width, height)

    let blob = await canvasToBlob(canvas, 'image/webp', QUALITY)
    // Browsers without a WebP encoder silently return PNG: use JPEG instead
    if (blob.type !== 'image/webp') blob = await canvasToBlob(canvas, 'image/jpeg', QUALITY)

    const resized = scale < 1
    if (!resized && blob.size >= file.size) return { file, originalSize: file.size }

    const extension = blob.type === 'image/webp' ? 'webp' : 'jpg'
    const name = `${file.name.replace(/\.[^.]+$/, '') || 'bill'}.${extension}`
    const result = new File([blob], name, { type: blob.type, lastModified: Date.now() })
    compressed.add(result)
    return { file: result, originalSize: file.size }
  } finally {
    bitmap.close?.()
  }
}
