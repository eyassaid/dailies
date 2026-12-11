import DOMPurify from 'dompurify'

// Bodies written in the rich-text editor are stored as HTML. Older entries are plain text.

const HTML_PATTERN = /<\/?[a-z][\s\S]*>/i

export const isHtml = (value) => HTML_PATTERN.test(value ?? '')

const escapeHtml = (text) =>
  text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')

// Plain text → one <p> per line, so old entries keep their line breaks in the editor and view page.
export function toHtml(value) {
  const text = value ?? ''
  if (!text || isHtml(text)) return text
  return text
    .split('\n')
    .map((line) => `<p>${escapeHtml(line)}</p>`)
    .join('')
}

const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'span', 'ul', 'ol', 'li', 'h2', 'h3', 'blockquote', 'hr']

// Only text colour survives in inline styles; anything else (urls, positioning…) is dropped.
const COLOR_STYLE = /^\s*color\s*:\s*(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))\s*;?\s*$/i

DOMPurify.addHook('uponSanitizeAttribute', (_node, data) => {
  if (data.attrName === 'style' && !COLOR_STYLE.test(data.attrValue)) data.keepAttr = false
})

export const sanitizeHtml = (value) =>
  DOMPurify.sanitize(toHtml(value), { ALLOWED_TAGS, ALLOWED_ATTR: ['style'] })

// HTML → plain text with one line per block, for card previews and search highlighting.
export function toPlainText(value) {
  const text = value ?? ''
  if (!isHtml(text)) return text
  const doc = new DOMParser().parseFromString(sanitizeHtml(text), 'text/html')
  doc.querySelectorAll('br').forEach((br) => br.replaceWith('\n'))
  return [...doc.body.querySelectorAll('p, li, h2, h3, blockquote')]
    .filter((el) => !el.querySelector('p, li'))
    .map((el) => el.textContent)
    .join('\n')
}
