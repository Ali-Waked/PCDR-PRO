<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import 'leaflet/dist/leaflet.css'

const props = defineProps({
  layers: { type: Array, default: () => [] },
  visibleLayerIds: { type: Array, default: () => [] },
  provider: { type: Object, default: () => ({}) },
  locale: { type: String, default: 'ar' },
  height: { type: String, default: '520px' },
})

const emit = defineEmits(['ready', 'feature-select', 'error'])

const container = ref(null)
const loading = ref(true)
const error = ref('')
const ar = computed(() => props.locale === 'ar')

let L = null
let map = null
let layerGroups = new Map()
let tileLayer = null
let scaleControl = null

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;')
}

function featureLabel(feature) {
  const properties = feature?.properties || {}
  return String(properties.name || properties.label || properties.title || properties.category || '')
}

function featureDescription(feature) {
  const properties = feature?.properties || {}
  const parts = []
  if (properties.description) parts.push(String(properties.description))
  if (properties.value !== undefined && properties.value !== null && properties.value !== '') {
    parts.push(`${properties.value}${properties.unit ? ` ${properties.unit}` : ''}`)
  }
  if (properties.status) parts.push(String(properties.status))
  return parts.join(' · ')
}

function providerTiles() {
  return props.provider?.tiles || {}
}

function providerDefaults() {
  return props.provider?.defaults || {}
}

function layerColor(layer, feature) {
  return String(feature?.properties?.color || layer?.styleColor || '#3E5172')
}

function layerOpacity(layer) {
  const raw = Number(layer?.styleOpacity ?? 90)
  return Math.min(1, Math.max(0.15, (Number.isFinite(raw) ? raw : 90) / 100))
}

function styleFor(layer, feature) {
  const color = layerColor(layer, feature)
  const opacity = layerOpacity(layer)

  return {
    color,
    weight: 2,
    opacity,
    fillColor: color,
    fillOpacity: layer?.layerType === 'polygons' ? Math.max(0.18, opacity * 0.45) : opacity * 0.85,
    dashArray: layer?.isDemo ? '6 4' : null,
  }
}

function pointStyle(layer, feature) {
  const color = layerColor(layer, feature)
  const opacity = layerOpacity(layer)

  return {
    radius: 7,
    color: '#ffffff',
    weight: 2,
    fillColor: color,
    fillOpacity: opacity,
  }
}

function popupHtml(layer, feature) {
  const label = featureLabel(feature)
  const description = featureDescription(feature)
  const title = escapeHtml(label || layer?.title || (ar.value ? 'عنصر على الخريطة' : 'Map feature'))

  return `<div class="leaflet-feature"><strong>${title}</strong>${description ? `<span>${escapeHtml(description)}</span>` : ''}</div>`
}

function bindFeature(layer, feature, leafletLayer) {
  const label = featureLabel(feature)
  leafletLayer.bindPopup(popupHtml(layer, feature), { closeButton: true, autoPan: true })
  if (label) {
    leafletLayer.bindTooltip(escapeHtml(label), { direction: 'top', offset: [0, -6] })
  }
  leafletLayer.on('click', () => {
    emit('feature-select', {
      layerId: layer.id,
      layerTitle: layer.title,
      name: label,
      description: featureDescription(feature),
      properties: feature?.properties || {},
      geometryType: feature?.geometry?.type || '',
    })
  })
}

function buildLayer(layer) {
  if (!L || !layer?.geojson) {
    return null
  }

  return L.geoJSON(layer.geojson, {
    style: (feature) => styleFor(layer, feature),
    pointToLayer: (feature, latlng) => L.circleMarker(latlng, pointStyle(layer, feature)),
    onEachFeature: (feature, leafletLayer) => bindFeature(layer, feature, leafletLayer),
  })
}

function syncLayers() {
  if (!map || !L) {
    return
  }

  const wanted = new Set((props.visibleLayerIds || []).map(String))

  for (const [key, group] of layerGroups.entries()) {
    const shouldShow = wanted.has(String(key))
    if (shouldShow && !map.hasLayer(group)) {
      group.addTo(map)
    }
    if (!shouldShow && map.hasLayer(group)) {
      map.removeLayer(group)
    }
  }
}

function fitToLayers() {
  if (!map || !L || layerGroups.size === 0) {
    return
  }

  const bounds = L.latLngBounds([])
  for (const group of layerGroups.values()) {
    if (map.hasLayer(group)) {
      const groupBounds = group.getBounds?.()
      if (groupBounds?.isValid?.()) {
        bounds.extend(groupBounds)
      }
    }
  }

  if (bounds.isValid()) {
    map.fitBounds(bounds, { padding: [28, 28], maxZoom: 14 })
    return
  }

  const defaults = providerDefaults()
  map.setView([defaults.center?.lat ?? 31.5017, defaults.center?.lng ?? 34.4668], defaults.zoom ?? 9)
}

function resetLayers() {
  layerGroups.forEach((group) => {
    if (map && map.hasLayer(group)) {
      map.removeLayer(group)
    }
  })
  layerGroups.clear()

  props.layers.forEach((layer) => {
    const group = buildLayer(layer)
    if (group) {
      layerGroups.set(layer.id, group)
    }
  })

  syncLayers()
  fitToLayers()
}

async function init() {
  if (!container.value || map) {
    return
  }

  loading.value = true
  error.value = ''

  try {
    const module = await import('leaflet')
    L = module.default ?? module

    const defaults = providerDefaults()
    const tiles = providerTiles()

    map = L.map(container.value, {
      center: [defaults.center?.lat ?? 31.5017, defaults.center?.lng ?? 34.4668],
      zoom: defaults.zoom ?? 9,
      minZoom: defaults.min_zoom ?? 3,
      zoomControl: true,
      scrollWheelZoom: true,
      attributionControl: true,
    })

    tileLayer = L.tileLayer(tiles.url || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: tiles.attribution || '&copy; OpenStreetMap contributors',
      subdomains: tiles.subdomains || 'abc',
      maxZoom: tiles.max_zoom || 19,
    })
    tileLayer.addTo(map)

    scaleControl = L.control.scale({ imperial: false, metric: true, position: 'bottomleft' })
    scaleControl.addTo(map)

    resetLayers()

    map.whenReady(() => {
      loading.value = false
      emit('ready')
      window.requestAnimationFrame(() => map?.invalidateSize())
    })
  } catch (exception) {
    loading.value = false
    error.value = ar.value
      ? 'تعذّر تحميل الخريطة التفاعلية. تحقق من اتصال الشبكة أو مزود الخرائط.'
      : 'The interactive map could not be loaded. Check your network connection or tile provider.'
    emit('error', exception)
  }
}

watch(() => props.visibleLayerIds, () => syncLayers(), { deep: true })
watch(() => props.layers, () => nextTick(() => resetLayers()), { deep: true })

onMounted(init)

onBeforeUnmount(() => {
  if (map) {
    map.remove()
    map = null
  }
  layerGroups = new Map()
})

defineExpose({ fitToLayers, resetLayers })
</script>

<template>
  <div class="leaflet-shell" :style="{ minHeight: height }">
    <div ref="container" class="leaflet-shell__map" :style="{ height }" :dir="ar ? 'rtl' : 'ltr'" />

    <p v-if="loading" class="leaflet-shell__status" role="status">
      {{ ar ? 'جارٍ تحميل الخريطة…' : 'Loading map…' }}
    </p>
    <p v-else-if="error" class="leaflet-shell__status leaflet-shell__status--error" role="alert">
      {{ error }}
    </p>

    <div class="leaflet-shell__actions">
      <button type="button" class="leaflet-shell__btn" :aria-label="ar ? 'ملاءمة الطبقات' : 'Fit layers'" @click="fitToLayers">
        {{ ar ? 'ملاءمة' : 'Fit' }}
      </button>
      <slot name="actions" />
    </div>
  </div>
</template>

<style scoped>
.leaflet-shell {
  position: relative;
  overflow: hidden;
  border: 1px solid var(--line, #e2ded5);
  border-radius: 18px;
  background: #e8eef2;
  box-shadow: var(--shadow, 0 12px 30px rgba(15, 23, 42, .08));
}
.leaflet-shell__map { width: 100%; z-index: 0; }
.leaflet-shell__status {
  position: absolute;
  inset: 0;
  z-index: 500;
  display: grid;
  place-items: center;
  margin: 0;
  padding: 24px;
  background: rgba(248, 247, 243, .88);
  color: #334155;
  text-align: center;
  font-weight: 700;
  backdrop-filter: blur(2px);
}
.leaflet-shell__status--error { color: #b91c1c; }
.leaflet-shell__actions {
  position: absolute;
  inset-block-start: 10px;
  inset-inline-end: 10px;
  z-index: 500;
  display: flex;
  gap: 6px;
}
.leaflet-shell__btn {
  min-height: 36px;
  padding: 6px 12px;
  border: 1px solid rgba(15, 23, 42, .12);
  border-radius: 999px;
  background: #fff;
  color: #0f172a;
  font: inherit;
  font-size: .82rem;
  font-weight: 800;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(15, 23, 42, .12);
}
.leaflet-shell__btn:hover { background: #f8fafc; }
.leaflet-shell__btn:focus-visible { outline: 3px solid #c9a86a; outline-offset: 2px; }
:deep(.leaflet-feature) { display: grid; gap: 4px; direction: inherit; min-width: 150px; }
:deep(.leaflet-feature strong) { font: 700 .95rem/1.4 system-ui, sans-serif; }
:deep(.leaflet-feature span) { color: #475569; font-size: .82rem; line-height: 1.5; }
:deep(.leaflet-container) { font-family: inherit; background: #e8eef2; }
@media (max-width: 640px) {
  .leaflet-shell__actions { inset-block-start: auto; inset-block-end: 44px; inset-inline-end: 8px; }
}
</style>
