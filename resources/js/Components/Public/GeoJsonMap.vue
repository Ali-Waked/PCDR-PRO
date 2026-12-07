<script setup>
import { computed } from 'vue'

const props = defineProps({
  layer: { type: Object, default: null },
  locale: { type: String, default: 'ar' },
})

const width = 640
const height = 360
const padding = 28
const palette = ['#3E5172', '#71BCB7', '#b45309', '#7c3aed', '#be123c', '#0f766e']

const ar = computed(() => props.locale === 'ar')

/**
 * Recursively collect every [longitude, latitude] pair from any GeoJSON
 * structure (FeatureCollection, Feature, GeometryCollection, geometry).
 */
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

  if (minX === maxX) {
    minX -= 0.01
    maxX += 0.01
  }

  if (minY === maxY) {
    minY -= 0.01
    maxY += 0.01
  }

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

const shapes = computed(() => {
  const output = []
  const root = props.layer?.geojson

  if (!root) return output

  let group = 0
  const color = () => palette[group % palette.length]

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
const ariaLabel = computed(() => {
  if (!hasData.value) {
    return ar.value ? 'لا توجد بيانات جغرافية معتمدة لهذه الطبقة.' : 'No approved geographic data for this layer.'
  }

  return ar.value
    ? `خريطة توضيحية: ${title.value}. تعرض ${shapes.value.length} عنصراً جغرافياً معتمداً.`
    : `Illustrative map: ${title.value}. Shows ${shapes.value.length} approved geographic features.`
})
</script>

<template>
  <figure style="margin:0;background:#fff;border:1px solid #e6e2da;border-radius:16px;overflow:hidden;">
    <figcaption style="padding:1rem 1.1rem .5rem;">
      <h3 style="margin:0;color:#3E5172;font-size:1rem;line-height:1.6;">{{ title }}</h3>
      <p v-if="layer?.description" style="margin:.35rem 0 0;color:#4b5563;line-height:1.7;font-size:.9rem;">{{ layer.description }}</p>
    </figcaption>

    <div v-if="hasData" style="padding:0 1rem;">
      <svg
        :viewBox="`0 0 ${width} ${height}`"
        role="img"
        :aria-label="ariaLabel"
        preserveAspectRatio="xMidYMid meet"
        style="display:block;width:100%;height:auto;background:#f8f6f2;border-radius:12px;"
      >
        <rect :width="width" :height="height" fill="#f8f6f2" />
        <g v-for="(shape, index) in shapes" :key="index">
          <circle v-if="shape.kind === 'circle'" :cx="shape.cx" :cy="shape.cy" r="5" :fill="shape.color" stroke="#fff" stroke-width="1.5" />
          <polyline v-else-if="shape.kind === 'polyline'" :points="shape.points" fill="none" :stroke="shape.color" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" />
          <path v-else :d="shape.d" :fill="shape.color" fill-opacity="0.18" :stroke="shape.color" stroke-width="2" stroke-linejoin="round" />
        </g>
      </svg>
    </div>

    <p v-else style="margin:0 1rem;padding:1rem;background:#f8f6f2;border-radius:12px;color:#6b7280;line-height:1.7;">
      {{ ar ? 'لا توجد بيانات جغرافية معتمدة لهذه الطبقة بعد. تظهر الخريطة فقط بعد اعتماد المصدر والنشر.' : 'No approved geographic data for this layer yet. The map appears only after source approval and publication.' }}
    </p>

    <dl style="margin:0;padding:.75rem 1.1rem 1rem;display:flex;gap:1rem;flex-wrap:wrap;font-size:.8rem;color:#6b7280;">
      <div v-if="layer?.sourceName" style="display:flex;gap:.3rem;">
        <dt style="font-weight:700;color:#3E5172;">{{ ar ? 'المصدر:' : 'Source:' }}</dt>
        <dd style="margin:0;">{{ layer.sourceName }}</dd>
      </div>
      <div v-if="layer?.asOfDate" style="display:flex;gap:.3rem;">
        <dt style="font-weight:700;color:#3E5172;">{{ ar ? 'تاريخ البيانات:' : 'As of:' }}</dt>
        <dd style="margin:0;">{{ layer.asOfDate }}</dd>
      </div>
    </dl>
  </figure>
</template>
