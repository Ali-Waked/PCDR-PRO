<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  layer: { type: Object, default: null },
  locale: { type: String, default: 'ar' },
})

const width = 640
const height = 360
const padding = 28
const palette = ['#3E5172', '#71BCB7', '#b45309', '#7c3aed', '#be123c', '#0f766e']
const zoom = ref(1)

const ar = computed(() => props.locale === 'ar')

function collectCoordinates(node, output) {
  if (Array.isArray(node)) {
    if (node.length >= 2 && typeof node[0] === 'number' && typeof node[1] === 'number') {
      output.push(node)
      return
    }
    node.forEach((child) => collectCoordinates(child, output))
    return
  }
  if (!node || typeof node !== 'object') return
  if (node.type === 'FeatureCollection') {
    (node.features || []).forEach((feature) => collectCoordinates(feature, output))
  } else if (node.type === 'Feature') {
    collectCoordinates(node.geometry, output)
  } else if (node.type === 'GeometryCollection') {
    (node.geometries || []).forEach((geometry) => collectCoordinates(geometry, output))
  } else {
    collectCoordinates(node.coordinates, output)
  }
}

const bounds = computed(() => {
  const points = []
  collectCoordinates(props.layer?.geojson, points)
  if (!points.length) return null

  let minX = Infinity
  let minY = Infinity
  let maxX = -Infinity
  let maxY = -Infinity

  for (const point of points) {
    const [x, y] = point
    if (!Number.isFinite(x) || !Number.isFinite(y)) continue
    minX = Math.min(minX, x)
    maxX = Math.max(maxX, x)
    minY = Math.min(minY, y)
    maxY = Math.max(maxY, y)
  }

  if (!Number.isFinite(minX) || !Number.isFinite(minY)) return null
  if (minX === maxX) { minX -= 0.01; maxX += 0.01 }
  if (minY === maxY) { minY -= 0.01; maxY += 0.01 }
  return { minX, minY, maxX, maxY }
})

function project(point) {
  const box = bounds.value
  if (!box) return [0, 0]
  const innerWidth = width - padding * 2
  const innerHeight = height - padding * 2
  const x = padding + ((point[0] - box.minX) / (box.maxX - box.minX)) * innerWidth
  const y = padding + ((box.maxY - point[1]) / (box.maxY - box.minY)) * innerHeight
  return [Math.round(x * 100) / 100, Math.round(y * 100) / 100]
}

const layerColor = computed(() => {
  const value = (props.layer?.styleColor || '').trim()
  return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test(value) ? value : null
})

const fillOpacity = computed(() => {
  const value = Number(props.layer?.styleOpacity)
  if (Number.isFinite(value) && value >= 0 && value <= 100) return value / 100
  return 0.18
})

const shapes = computed(() => {
  const output = []
  const root = props.layer?.geojson
  if (!root) return output

  let group = 0
  const color = () => layerColor.value || palette[group % palette.length]

  function addGeometry(geometry) {
    if (!geometry || typeof geometry !== 'object' || !geometry.type) return
    if (geometry.type === 'GeometryCollection') {
      ;(geometry.geometries || []).forEach(addGeometry)
      return
    }
    const current = color()

    if (geometry.type === 'Point' || geometry.type === 'MultiPoint') {
      const points = geometry.type === 'Point' ? [geometry.coordinates] : geometry.coordinates || []
      for (const point of points) {
        if (!Array.isArray(point) || point.length < 2) continue
        const [cx, cy] = project(point)
        output.push({ kind: 'circle', cx, cy, color: current })
      }
      group += 1
      return
    }

    if (geometry.type === 'LineString' || geometry.type === 'MultiLineString') {
      const lines = geometry.type === 'LineString' ? [geometry.coordinates] : geometry.coordinates || []
      for (const line of lines) {
        const points = (line || []).map(project).map((point) => point.join(',')).join(' ')
        if (points) output.push({ kind: 'polyline', points, color: current })
      }
      group += 1
      return
    }

    if (geometry.type === 'Polygon' || geometry.type === 'MultiPolygon') {
      const polygons = geometry.type === 'Polygon' ? [geometry.coordinates] : geometry.coordinates || []
      for (const polygon of polygons) {
        const d = (polygon || [])
          .map((ring) => {
            const points = (ring || []).map(project)
            return points.length ? `M ${points.map((point) => point.join(' ')).join(' L ')} Z` : ''
          })
          .join(' ')
        if (d) output.push({ kind: 'path', d, color: current })
      }
      group += 1
    }
  }

  if (root.type === 'FeatureCollection') {
    ;(root.features || []).forEach((feature) => addGeometry(feature?.geometry || feature))
  } else if (root.type === 'Feature') {
    addGeometry(root.geometry)
  } else {
    addGeometry(root)
  }

  return output
})

const hasData = computed(() => bounds.value !== null && shapes.value.length > 0)
const title = computed(() => props.layer?.title || (ar.value ? 'طبقة خريطة' : 'Map layer'))
const featureCount = computed(() => shapes.value.length)
const ariaLabel = computed(() => {
  if (!hasData.value) {
    return ar.value ? 'لا توجد بيانات جغرافية معتمدة لهذه الطبقة.' : 'No approved geographic data for this layer.'
  }
  return ar.value
    ? `خريطة توضيحية: ${title.value}. تعرض ${featureCount.value} عنصراً جغرافياً معتمداً.`
    : `Illustrative map: ${title.value}. Shows ${featureCount.value} approved geographic features.`
})

const viewBox = computed(() => {
  const z = Math.min(3, Math.max(1, zoom.value))
  const vw = width / z
  const vh = height / z
  const vx = (width - vw) / 2
  const vy = (height - vh) / 2
  return `${vx} ${vy} ${vw} ${vh}`
})

function zoomIn() { zoom.value = Math.min(3, +(zoom.value + 0.25).toFixed(2)) }
function zoomOut() { zoom.value = Math.max(1, +(zoom.value - 0.25).toFixed(2)) }
function resetZoom() { zoom.value = 1 }
</script>

<template>
  <figure class="gj-map">
    <figcaption class="gj-map__caption">
      <div class="gj-map__caption-top">
        <h3 class="gj-map__title">{{ title }}</h3>
        <span v-if="hasData" class="gj-map__badge">{{ featureCount }} {{ ar ? 'عنصر' : 'features' }}</span>
      </div>
      <p v-if="layer?.description" class="gj-map__desc">{{ layer.description }}</p>
    </figcaption>

    <div v-if="hasData" class="gj-map__viewport">
      <div class="gj-map__controls" aria-label="Map controls">
        <button type="button" class="gj-map__btn" @click="zoomIn" :aria-label="ar ? 'تكبير' : 'Zoom in'">+</button>
        <button type="button" class="gj-map__btn" @click="zoomOut" :aria-label="ar ? 'تصغير' : 'Zoom out'">−</button>
        <button type="button" class="gj-map__btn gj-map__btn--text" @click="resetZoom" :aria-label="ar ? 'إعادة الضبط' : 'Reset'">{{ ar ? 'إعادة' : 'Reset' }}</button>
      </div>
      <svg
        :viewBox="viewBox"
        role="img"
        :aria-label="ariaLabel"
        preserveAspectRatio="xMidYMid meet"
        class="gj-map__svg"
      >
        <rect :x="0" :y="0" :width="width" :height="height" class="gj-map__bg" />
        <g v-for="(shape, index) in shapes" :key="index">
          <circle v-if="shape.kind === 'circle'" :cx="shape.cx" :cy="shape.cy" r="5" :fill="shape.color" stroke="#fff" stroke-width="1.5">
            <title>{{ title }}</title>
          </circle>
          <polyline v-else-if="shape.kind === 'polyline'" :points="shape.points" fill="none" :stroke="shape.color" stroke-width="3" stroke-linejoin="round" stroke-linecap="round">
            <title>{{ title }}</title>
          </polyline>
          <path v-else :d="shape.d" :fill="shape.color" :fill-opacity="fillOpacity" :stroke="shape.color" stroke-width="2" stroke-linejoin="round">
            <title>{{ title }}</title>
          </path>
        </g>
      </svg>
    </div>

    <p v-else class="gj-map__empty">
      {{ ar ? 'لا توجد بيانات جغرافية معتمدة لهذه الطبقة بعد. تظهر الخريطة فقط بعد اعتماد المصدر والنشر.' : 'No approved geographic data for this layer yet. The map appears only after source approval and publication.' }}
    </p>

    <dl class="gj-map__meta">
      <div v-if="layer?.sourceName" class="gj-map__meta-item">
        <dt>{{ ar ? 'المصدر:' : 'Source:' }}</dt>
        <dd>
          <a v-if="layer?.sourceUrl" :href="layer.sourceUrl" target="_blank" rel="noopener noreferrer">{{ layer.sourceName }}</a>
          <span v-else>{{ layer.sourceName }}</span>
        </dd>
      </div>
      <div v-if="layer?.asOfDate" class="gj-map__meta-item">
        <dt>{{ ar ? 'تاريخ البيانات:' : 'As of:' }}</dt>
        <dd>{{ layer.asOfDate }}</dd>
      </div>
      <div v-if="layer?.layerType" class="gj-map__meta-item">
        <dt>{{ ar ? 'النوع:' : 'Type:' }}</dt>
        <dd>{{ layer.layerType }}</dd>
      </div>
    </dl>
  </figure>
</template>

<style scoped>
.gj-map{margin:0;background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;overflow:hidden}
.gj-map__caption{padding:1rem 1.1rem .5rem}
.gj-map__caption-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
.gj-map__title{margin:0;color:var(--ink,#3E5172);font-size:1rem;line-height:1.6}
.gj-map__badge{flex:none;padding:.15rem .5rem;border-radius:999px;background:color-mix(in srgb,var(--accent,#237E7A) 12%,var(--surface,#fff));color:var(--accent,#237E7A);font-size:.75rem;font-weight:700}
.gj-map__desc{margin:.35rem 0 0;color:var(--ink-soft,#4b5563);line-height:1.7;font-size:.9rem}
.gj-map__viewport{padding:0 1rem;position:relative}
.gj-map__controls{display:flex;gap:.35rem;justify-content:flex-end;margin-bottom:.5rem}
.gj-map__btn{min-width:32px;height:32px;padding:0 .5rem;border:1px solid var(--line,#d3dae6);border-radius:8px;background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;font-weight:700;cursor:pointer}
.gj-map__btn:hover{background:var(--bg,#f1f4f8)}
.gj-map__btn:focus-visible{outline:2px solid color-mix(in srgb,var(--accent,#237E7A) 30%,transparent);outline-offset:2px}
.gj-map__btn--text{font-size:.75rem}
.gj-map__svg{display:block;width:100%;height:auto;border-radius:12px;border:1px solid var(--line,#e6e2da)}
.gj-map__bg{fill:var(--bg,#f8f6f2)}
:global(.dark) .gj-map__bg{fill:var(--bg,#1a2438)}
:global(.dark) .gj-map{background:var(--surface,#182235);border-color:var(--line,#2a3650)}
:global(.dark) .gj-map__svg{border-color:var(--line,#2a3650)}
:global(.dark) .gj-map__btn{background:var(--surface,#182235);color:var(--ink,#e8edf5);border-color:var(--line,#2a3650)}
:global(.dark) .gj-map__badge{background:color-mix(in srgb,var(--accent,#5CB8B2) 22%,var(--surface,#182235));color:var(--accent,#9fd7d2)}
.gj-map__empty{margin:0 1rem;padding:1rem;background:var(--bg,#f8f6f2);border-radius:12px;color:var(--ink-soft,#6b7280);line-height:1.7}
.gj-map__meta{margin:0;padding:.75rem 1.1rem 1rem;display:flex;gap:1rem;flex-wrap:wrap;font-size:.8rem;color:var(--ink-soft,#6b7280)}
.gj-map__meta-item{display:flex;gap:.3rem}
.gj-map__meta-item dt{font-weight:700;color:var(--ink,#3E5172)}
.gj-map__meta-item dd{margin:0}
.gj-map__meta-item a{color:var(--accent,#237E7A);text-decoration:underline}
</style>
