<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'

/**
 * Single-series column chart (one value per day).
 * Marks follow the data-viz spec: ≤24px columns, 4px rounded data-end, square at the baseline,
 * 2px surface gap, hairline grid, one direct label (the peak), per-column hover/focus tooltip,
 * and a table view so no value is hover-only. Optional `total` draws a same-ramp track behind
 * each column (a meter per day, e.g. "2 of 3 goals met").
 * In right-to-left languages the chart is mirrored: time runs right → left and the value axis
 * sits on the right, matching the reading direction.
 */
const props = defineProps({
  // [{ key, label, value, total?, future? }]
  points: { type: Array, required: true },
  tone: { type: String, default: 'brand' }, // brand | green
  label: { type: String, required: true }, // accessible name of the chart
  valueName: { type: String, default: 'Value' }, // table header
  // (point) => string, e.g. "3 tasks" or "2 of 3 goals met"
  describe: { type: Function, required: true },
  height: { type: Number, default: 200 },
})

const { t, locale } = useI18n()
const rtl = computed(() => locale.value === 'ar')

const tones = {
  brand: { bar: 'fill-indigo-600 dark:fill-indigo-400', key: 'bg-indigo-600 dark:bg-indigo-400' },
  green: {
    bar: 'fill-emerald-600 dark:fill-emerald-500',
    key: 'bg-emerald-600 dark:bg-emerald-500',
    track: 'fill-emerald-100 dark:fill-emerald-500/15',
  },
}
const tone = computed(() => tones[props.tone] ?? tones.brand)

// Responsive width
const root = ref(null)
const width = ref(600)
let observer = null
onMounted(() => {
  observer = new ResizeObserver(([entry]) => (width.value = Math.max(240, entry.contentRect.width)))
  observer.observe(root.value)
})
onBeforeUnmount(() => observer?.disconnect())

// The value axis takes the 30px on the reading-start side
const margin = computed(() => (rtl.value ? { top: 22, right: 30, bottom: 26, left: 4 } : { top: 22, right: 4, bottom: 26, left: 30 }))
const plotW = computed(() => width.value - margin.value.left - margin.value.right)
const plotH = computed(() => props.height - margin.value.top - margin.value.bottom)
const tickX = computed(() => (rtl.value ? width.value - margin.value.right + 8 : margin.value.left - 8))

// Clean integer ticks (counts): step from 1/2/5 × 10^k, at least 4 so a quiet week still has an axis
const scale = computed(() => {
  const peak = Math.max(4, ...props.points.map((p) => Math.max(p.value, p.total ?? 0)))
  const raw = peak / 4
  const magnitude = 10 ** Math.floor(Math.log10(raw))
  const step = [1, 2, 5, 10].map((m) => m * magnitude).find((s) => s >= raw)
  const max = Math.ceil(peak / step) * step
  const ticks = []
  for (let t = 0; t <= max; t += step) ticks.push(t)
  return { max, ticks }
})

const y = (v) => margin.value.top + plotH.value - (v / scale.value.max) * plotH.value
const band = computed(() => plotW.value / Math.max(1, props.points.length))
const barW = computed(() => Math.max(2, Math.min(24, band.value - 2))) // ≤24px, 2px surface gap
// Column slot from the left edge: chronological order, mirrored in RTL
const slot = (i) => (rtl.value ? props.points.length - 1 - i : i)
const bandX = (i) => margin.value.left + band.value * slot(i)
const barX = (i) => bandX(i) + (band.value - barW.value) / 2

// Rounded data-end (4px), square at the baseline
function columnPath(i, value) {
  if (value <= 0) return ''
  const x = barX(i)
  const w = barW.value
  const top = y(value)
  const base = y(0)
  const r = Math.min(4, w / 2, base - top)
  return `M${x},${base}V${top + r}Q${x},${top} ${x + r},${top}H${x + w - r}Q${x + w},${top} ${x + w},${top + r}V${base}Z`
}

// Show every k-th tick label so labels never collide (~38px each)
const labelEvery = computed(() => Math.max(1, Math.ceil(props.points.length / Math.max(1, Math.floor(plotW.value / 38)))))

// One direct label: the peak (latest one if tied)
const peakIndex = computed(() => {
  let best = -1
  props.points.forEach((p, i) => {
    if (p.value > 0 && (best === -1 || p.value >= props.points[best].value)) best = i
  })
  return best
})

// Hover / focus
const active = ref(null)
const tooltip = computed(() => {
  if (active.value === null) return null
  const p = props.points[active.value]
  const center = barX(active.value) + barW.value / 2
  return {
    left: Math.min(Math.max(center, 70), width.value - 70),
    top: Math.max(0, y(Math.max(p.value, p.total ?? 0)) - 8),
    title: p.tooltipLabel ?? p.label,
    text: p.future ? t('chart.notYet') : props.describe(p),
  }
})
</script>

<template>
  <div>
    <div ref="root" class="relative" @pointerleave="active = null">
      <!-- direction: ltr keeps SVG coordinates and text-anchor physical; mirroring is done in the scale -->
      <svg :width="width" :height="height" role="img" :aria-label="label" class="block overflow-visible" style="direction: ltr">
        <!-- grid + y ticks -->
        <g aria-hidden="true">
          <template v-for="tick in scale.ticks" :key="tick">
            <line :x1="margin.left" :x2="width - margin.right" :y1="y(tick)" :y2="y(tick)" class="stroke-slate-200 dark:stroke-white/10" stroke-width="1" />
            <text :x="tickX" :y="y(tick)" dy="0.32em" :text-anchor="rtl ? 'start' : 'end'" class="fill-slate-500 text-[11px] tabular-nums dark:fill-slate-400">{{ tick }}</text>
          </template>
        </g>

        <!-- columns -->
        <g>
          <template v-for="(p, i) in points" :key="p.key">
            <path
              v-if="tone.track && p.total"
              :d="columnPath(i, p.total)"
              :class="tone.track"
              aria-hidden="true"
            />
            <path
              :d="columnPath(i, p.value)"
              :class="[tone.bar, active !== null && active !== i ? 'opacity-40' : '']"
              class="transition-opacity"
              aria-hidden="true"
            />
          </template>
        </g>

        <!-- the one direct label: peak value on its cap -->
        <text
          v-if="peakIndex >= 0"
          :x="barX(peakIndex) + barW / 2"
          :y="y(Math.max(points[peakIndex].value, points[peakIndex].total ?? 0)) - 6"
          text-anchor="middle"
          class="fill-slate-900 text-[11px] font-semibold tabular-nums dark:fill-white"
          aria-hidden="true"
        >
          {{ points[peakIndex].value }}
        </text>

        <!-- x labels -->
        <g aria-hidden="true">
          <template v-for="(p, i) in points" :key="`x-${p.key}`">
            <text
              v-if="i % labelEvery === 0"
              :x="barX(i) + barW / 2"
              :y="height - 8"
              text-anchor="middle"
              class="text-[11px]"
              :class="p.future ? 'fill-slate-300 dark:fill-slate-600' : 'fill-slate-500 dark:fill-slate-400'"
            >
              {{ p.label }}
            </text>
          </template>
        </g>

        <!-- hit targets: the whole band, full height (bigger than the mark), keyboard focusable -->
        <g>
          <rect
            v-for="(p, i) in points"
            :key="`hit-${p.key}`"
            :x="bandX(i)"
            :y="margin.top"
            :width="band"
            :height="plotH"
            fill="transparent"
            tabindex="0"
            class="cursor-default focus:outline-none"
            :aria-label="`${p.tooltipLabel ?? p.label}: ${p.future ? t('chart.notYet') : describe(p)}`"
            @pointerenter="active = i"
            @focus="active = i"
            @blur="active = null"
          />
        </g>
      </svg>

      <!-- tooltip: value leads, label follows; line key in the series color -->
      <div
        v-if="tooltip"
        class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg bg-white dark:bg-slate-800 px-3 py-2 text-xs whitespace-nowrap shadow-lg ring-1 ring-slate-900/10 dark:ring-white/10"
        :style="{ left: `${tooltip.left}px`, top: `${tooltip.top}px` }"
        role="status"
      >
        <p class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white">
          <span class="h-0.5 w-3 rounded-full" :class="tone.key" aria-hidden="true" />{{ tooltip.text }}
        </p>
        <p class="mt-0.5 text-slate-500 dark:text-slate-400">{{ tooltip.title }}</p>
      </div>
    </div>

    <!-- table view: every value reachable without hovering -->
    <details class="mt-3 text-sm">
      <summary class="cursor-pointer text-xs font-medium text-slate-500 dark:text-slate-400 select-none hover:text-slate-800 dark:hover:text-slate-100">
        {{ t('chart.viewTable') }}
      </summary>
      <div class="mt-2 max-h-60 overflow-auto rounded-lg ring-1 ring-slate-200 dark:ring-white/10">
        <table class="min-w-full text-xs">
          <thead class="sticky top-0 bg-slate-50 dark:bg-slate-800">
            <tr>
              <th scope="col" class="px-3 py-2 text-start font-semibold text-slate-600 dark:text-slate-300">{{ t('chart.day') }}</th>
              <th scope="col" class="px-3 py-2 text-end font-semibold text-slate-600 dark:text-slate-300">{{ valueName }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-white/5">
            <tr v-for="p in points" :key="`row-${p.key}`">
              <td class="px-3 py-1.5 text-slate-600 dark:text-slate-300">{{ p.tooltipLabel ?? p.label }}</td>
              <td class="px-3 py-1.5 text-end tabular-nums text-slate-900 dark:text-white">{{ p.future ? '—' : describe(p) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </details>
  </div>
</template>
