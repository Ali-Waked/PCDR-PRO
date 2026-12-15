<script setup>
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import PublicEmptyState from '../../../Components/Public/PublicEmptyState.vue'
import LeafletMap from '../../../Components/Public/LeafletMap.vue'
import DirectionalIcon from '../../../Components/Public/DirectionalIcon.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  map: { type: Object, required: true },
  mapTypes: { type: Array, default: () => [] },
  provider: { type: Object, default: () => ({}) },
  preview: { type: Boolean, default: false },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, formatDate, t } = useI18n()
const ar = computed(() => locale.value === 'ar')
const title = computed(() => props.meta?.title || props.map?.title || '')
const description = computed(() => props.meta?.description || props.map?.description || site.value?.description || '')

const layers = computed(() => (Array.isArray(props.map?.layers) ? props.map.layers.filter((layer) => layer?.geojson) : []))
const visibleLayerIds = ref(layers.value.map((layer) => layer.id))
const mapRef = ref(null)
const selectedFeature = ref(null)

const isStatic = computed(() => props.map?.mode === 'static')
const isInteractive = computed(() => !isStatic.value)
const attachments = computed(() => (Array.isArray(props.map?.attachments) ? props.map.attachments : []))
const demoWarning = computed(() => props.map?.isDemo
  ? (ar.value ? 'بيانات تجريبية — ليست بيانات ميدانية فعلية' : 'Demo data — not verified field data')
  : '')

const typeLabel = computed(() => props.map?.typeLabel || props.map?.type || '')
const hasContent = computed(() => {
  if (isStatic.value) return !!props.map?.static?.url
  return layers.value.length > 0
})

const allVisible = computed(() => layers.value.length > 0 && visibleLayerIds.value.length === layers.value.length)

function toggleLayer(id) {
  const numeric = Number(id)
  visibleLayerIds.value = visibleLayerIds.value.includes(numeric)
    ? visibleLayerIds.value.filter((value) => value !== numeric)
    : [...visibleLayerIds.value, numeric]
  selectedFeature.value = null
}

function showAllLayers() {
  visibleLayerIds.value = layers.value.map((layer) => layer.id)
}

function hideAllLayers() {
  visibleLayerIds.value = []
  selectedFeature.value = null
}

function onFeatureSelect(feature) {
  selectedFeature.value = feature
}

function onMapReady() {
  mapRef.value?.fitToLayers?.()
}

const visibleLegends = computed(() => layers.value
  .filter((layer) => visibleLayerIds.value.includes(layer.id))
  .flatMap((layer) => (Array.isArray(layer.legend) ? layer.legend.map((entry) => ({ ...entry, layerTitle: layer.title })) : [])))
</script>

<template>
  <div class="pcdr-prototype map-detail" :lang="locale" :dir="direction">
    <Head>
      <title>{{ title }}</title>
      <meta name="description" :content="description">
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
      <link v-if="meta?.canonical" rel="canonical" :href="meta.canonical">
      <link rel="alternate" hreflang="ar" :href="meta?.alternates?.ar || alternateUrl('ar')">
      <link rel="alternate" hreflang="en" :href="meta?.alternates?.en || alternateUrl('en')">
      <meta name="robots" :content="meta?.robots || 'index,follow'">
    </Head>

    <ProPrototypeSprite />
    <a class="skip" href="#map-content">{{ ar ? 'تخطَّ إلى الخريطة' : 'Skip to map' }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

    <main id="top">
      <PageHero :title="title" compact>
        <template v-if="description" #description>{{ description }}</template>
        <template #meta>
          <p class="map-hero__meta">
            <span class="map-tag">{{ typeLabel }}</span>
            <span class="map-tag map-tag--soft">{{ map.modeLabel }}</span>
            <span class="map-tag map-tag--soft">{{ map.verificationLabel }}</span>
          </p>
          <p v-if="map.caption" class="map-hero__caption">{{ map.caption }}</p>
          <Link class="programs-button" :href="localPath('maps')">{{ ar ? 'كل الخرائط' : 'All maps' }}</Link>
        </template>
      </PageHero>

      <section id="map-content" class="sec map-detail__body" aria-labelledby="map-view-title">
        <div class="wrap">
          <p v-if="preview" class="map-preview" role="status">
            {{ ar ? 'معاينة داخل لوحة التحكم — لا تظهر للجمهور.' : 'CMS preview — not visible to the public.' }}
          </p>

          <p v-if="demoWarning" class="map-demo" role="note">{{ demoWarning }}</p>

          <div class="map-summary">
            <dl class="map-summary__grid">
              <div v-if="map.sourceName">
                <dt>{{ ar ? 'المصدر' : 'Source' }}</dt>
                <dd>
                  <a v-if="map.sourceUrl" :href="map.sourceUrl" target="_blank" rel="noopener">{{ map.sourceName }}</a>
                  <template v-else>{{ map.sourceName }}</template>
                </dd>
              </div>
              <div v-if="map.collectionDate">
                <dt>{{ ar ? 'تاريخ جمع البيانات' : 'Data collected' }}</dt>
                <dd>{{ formatDate(map.collectionDate) }}</dd>
              </div>
              <div v-if="map.lastUpdatedDate">
                <dt>{{ ar ? 'آخر تحديث' : 'Last updated' }}</dt>
                <dd>{{ formatDate(map.lastUpdatedDate) }}</dd>
              </div>
              <div v-if="map.updatedAt">
                <dt>{{ ar ? 'آخر تعديل في النظام' : 'Record updated' }}</dt>
                <dd>{{ formatDate(map.updatedAt) }}</dd>
              </div>
              <div>
                <dt>{{ ar ? 'حالة التحقق' : 'Verification' }}</dt>
                <dd>{{ map.verificationLabel }}</dd>
              </div>
            </dl>
          </div>

          <h2 id="map-view-title" class="sr-only">{{ title }}</h2>

          <!-- Static image or PDF map -->
          <div v-if="isStatic" class="map-static">
            <template v-if="map.static?.url">
              <img
                v-if="!map.static.isPdf"
                :src="map.static.url"
                :alt="map.static.alt || title"
                class="map-static__image"
                loading="lazy"
              >
              <object
                v-else
                :data="map.static.url"
                type="application/pdf"
                class="map-static__pdf"
                :aria-label="map.static.alt || title"
              >
                <p class="panel">
                  {{ ar ? 'تعذّر عرض ملف PDF داخل الصفحة.' : 'The PDF could not be displayed inline.' }}
                  <a :href="map.static.url" target="_blank" rel="noopener">{{ ar ? 'فتح الملف' : 'Open file' }}</a>
                </p>
              </object>
              <p v-if="map.static.caption || map.static.alt" class="map-static__caption">{{ map.static.caption || map.static.alt }}</p>
              <p class="map-static__actions">
                <a :href="map.static.url" target="_blank" rel="noopener" class="programs-button">
                  {{ map.static.isPdf ? (ar ? 'فتح ملف PDF' : 'Open PDF') : (ar ? 'فتح الصورة بالحجم الكامل' : 'Open full image') }}
                </a>
              </p>
            </template>
            <PublicEmptyState
              v-else
              :title="ar ? 'لا يتوفر ملف الخريطة الثابتة' : 'Static map file unavailable'"
              :body="ar ? 'لم يتم إرفاق صورة أو ملف PDF معتمد لهذه الخريطة بعد.' : 'No approved image or PDF has been attached to this map yet.'"
            />
          </div>

          <!-- Interactive GeoJSON map -->
          <div v-else-if="layers.length" class="map-interactive">
            <aside class="map-panel" :aria-label="ar ? 'الطبقات ومفتاح الخريطة' : 'Layers and legend'">
              <div class="map-panel__head">
                <h3>{{ ar ? 'الطبقات' : 'Layers' }}</h3>
                <div class="map-panel__actions">
                  <button type="button" class="map-panel__btn" :disabled="allVisible" @click="showAllLayers">{{ ar ? 'إظهار الكل' : 'Show all' }}</button>
                  <button type="button" class="map-panel__btn" :disabled="!visibleLayerIds.length" @click="hideAllLayers">{{ ar ? 'إخفاء الكل' : 'Hide all' }}</button>
                </div>
              </div>

              <ul class="map-layers">
                <li v-for="layer in layers" :key="layer.id" class="map-layer">
                  <label class="map-layer__toggle">
                    <input
                      type="checkbox"
                      :checked="visibleLayerIds.includes(layer.id)"
                      @change="toggleLayer(layer.id)"
                    >
                    <span class="map-layer__swatch" :style="{ background: layer.styleColor || '#3E5172' }" aria-hidden="true" />
                    <span class="map-layer__body">
                      <strong>{{ layer.title || (ar ? 'طبقة بدون عنوان' : 'Untitled layer') }}</strong>
                      <small v-if="layer.description">{{ layer.description }}</small>
                      <small>
                        {{ layer.featureCount }} {{ ar ? 'عنصر' : 'features' }}
                        <template v-if="layer.isDemo"> · {{ ar ? 'بيانات تجريبية' : 'demo' }}</template>
                      </small>
                    </span>
                  </label>
                  <dl v-if="layer.legend?.length" class="map-layer__legend">
                    <div v-for="(entry, index) in layer.legend" :key="`${layer.id}-legend-${index}`">
                      <dt><span class="map-legend__dot" :style="{ background: entry.color || layer.styleColor || '#3E5172' }" /> {{ entry.label }}</dt>
                      <dd />
                    </div>
                  </dl>
                  <p v-if="layer.sourceName" class="map-layer__source">
                    {{ ar ? 'المصدر' : 'Source' }}:
                    <a v-if="layer.sourceUrl" :href="layer.sourceUrl" target="_blank" rel="noopener">{{ layer.sourceName }}</a>
                    <template v-else>{{ layer.sourceName }}</template>
                    <template v-if="layer.asOfDate"> · {{ formatDate(layer.asOfDate) }}</template>
                  </p>
                </li>
              </ul>

              <div v-if="visibleLegends.length" class="map-legend">
                <h3>{{ ar ? 'مفتاح الخريطة' : 'Map legend' }}</h3>
                <ul>
                  <li v-for="(entry, index) in visibleLegends" :key="`legend-${index}`">
                    <span class="map-legend__dot" :style="{ background: entry.color || '#3E5172' }" aria-hidden="true" />
                    <span>{{ entry.label }}</span>
                  </li>
                </ul>
              </div>
            </aside>

            <div class="map-canvas">
              <LeafletMap
                ref="mapRef"
                :layers="layers"
                :visible-layer-ids="visibleLayerIds"
                :provider="provider"
                :locale="locale"
                height="min(68vh, 620px)"
                @ready="onMapReady"
                @feature-select="onFeatureSelect"
              />

              <div v-if="!visibleLayerIds.length" class="map-canvas__notice" role="status">
                {{ ar ? 'كل الطبقات مخفية. فعّل طبقة من القائمة لعرضها.' : 'All layers are hidden. Enable a layer from the list to display it.' }}
              </div>

              <article v-if="selectedFeature" class="map-feature" aria-live="polite">
                <div class="map-feature__head">
                  <h3>{{ selectedFeature.name || selectedFeature.layerTitle }}</h3>
                  <button type="button" class="map-feature__close" :aria-label="ar ? 'إغلاق التفاصيل' : 'Close details'" @click="selectedFeature = null">×</button>
                </div>
                <p v-if="selectedFeature.layerTitle" class="map-feature__layer">{{ selectedFeature.layerTitle }}</p>
                <p v-if="selectedFeature.description">{{ selectedFeature.description }}</p>
                <dl v-if="Object.keys(selectedFeature.properties || {}).length" class="map-feature__props">
                  <div v-for="(value, key) in selectedFeature.properties" :key="key">
                    <dt>{{ key }}</dt>
                    <dd>{{ value }}</dd>
                  </div>
                </dl>
              </article>
            </div>
          </div>

          <PublicEmptyState
            v-else
            :title="ar ? 'لا توجد طبقات معتمدة لهذه الخريطة' : 'No approved layers for this map'"
            :body="ar
              ? 'تُعرض الطبقات التفاعلية فقط بعد اعتمادها ومراجعة السلامة والخصوصية.'
              : 'Interactive layers appear only after approval and a safety/privacy review.'"
          />

          <section v-if="attachments.length" class="map-attachments" aria-labelledby="map-attachments-title">
            <h2 id="map-attachments-title" class="map-attachments__title">{{ ar ? 'مرفقات ومواد مساندة' : 'Attachments and supporting materials' }}</h2>
            <ul class="map-attachments__list">
              <li v-for="attachment in attachments" :key="attachment.id">
                <a :href="attachment.media?.url" target="_blank" rel="noopener" class="map-attachment">
                  <span class="map-attachment__kind">{{ attachment.kind }}</span>
                  <span class="map-attachment__name">{{ attachment.media?.name || attachment.media?.alt || (ar ? 'مرفق' : 'Attachment') }}</span>
                  <span v-if="attachment.media?.caption" class="map-attachment__caption">{{ attachment.media.caption }}</span>
                </a>
              </li>
            </ul>
          </section>

          <p v-if="!hasContent && !attachments.length" class="map-back">
            <Link :href="localPath('maps')" class="programs-button group" style="display:inline-flex;align-items:center;gap:.45rem;">
              <DirectionalIcon direction="back" :size="16" />
              <span>{{ ar ? 'العودة إلى الخرائط' : 'Back to maps' }}</span>
            </Link>
          </p>
        </div>
      </section>
    </main>

    <ProPrototypeFooter :anchor-base="localPath('')" />
  </div>
</template>

<style scoped>
.map-detail__body { background: var(--bg); }
.map-hero__meta { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 8px; }
.map-hero__caption { margin: 0 0 10px; color: var(--ink-soft); line-height: 1.8; }
.map-tag { display: inline-flex; align-items: center; padding: 5px 12px; border-radius: 999px; background: var(--sand-ink); color: #fff; font-size: .78rem; font-weight: 800; }
.map-tag--soft { background: color-mix(in srgb, var(--sand-ink) 12%, var(--surface)); color: var(--sand-ink); }
.map-preview { margin: 0 0 14px; padding: 10px 14px; border: 1px dashed var(--sand-ink); border-radius: 12px; color: var(--sand-ink); font-weight: 800; }
.map-demo { margin: 0 0 16px; padding: 12px 16px; border: 1px solid color-mix(in srgb, #d97706 55%, var(--line)); border-radius: 12px; background: color-mix(in srgb, #d97706 14%, var(--surface)); color: color-mix(in srgb, #d97706 60%, var(--ink)); font-weight: 800; }
.map-summary { margin-block-end: 18px; padding: 16px; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); }
.map-summary__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin: 0; }
.map-summary__grid dt { color: var(--ink-soft); font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
.map-summary__grid dd { margin: 3px 0 0; font-weight: 700; }
.map-summary__grid a { color: var(--sand-ink); }
.map-interactive { display: grid; grid-template-columns: minmax(240px, 300px) minmax(0, 1fr); gap: 18px; align-items: start; }
.map-panel { padding: 16px; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); }
.map-panel__head { display: flex; justify-content: space-between; gap: 8px; align-items: center; margin-block-end: 10px; }
.map-panel__head h3, .map-legend h3 { margin: 0; font: 800 1rem/1.4 var(--f-head); }
.map-panel__actions { display: flex; gap: 4px; }
.map-panel__btn { min-height: 30px; padding: 4px 8px; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); color: var(--ink); font: inherit; font-size: .72rem; font-weight: 700; cursor: pointer; }
.map-panel__btn:disabled { opacity: .45; cursor: not-allowed; }
.map-layers { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
.map-layer { padding-block-end: 12px; border-block-end: 1px solid var(--line); }
.map-layer:last-child { padding-block-end: 0; border-block-end: 0; }
.map-layer__toggle { display: flex; gap: 10px; align-items: flex-start; cursor: pointer; }
.map-layer__toggle input { margin-block-start: 4px; width: 18px; height: 18px; accent-color: var(--sand-ink); }
.map-layer__swatch { width: 14px; height: 14px; margin-block-start: 4px; border-radius: 4px; flex: 0 0 auto; }
.map-layer__body { display: grid; gap: 3px; min-width: 0; }
.map-layer__body strong { font-size: .9rem; }
.map-layer__body small { color: var(--ink-soft); font-size: .76rem; line-height: 1.5; }
.map-layer__legend { display: grid; gap: 4px; margin: 8px 0 0; padding-inline-start: 28px; }
.map-layer__legend div { display: flex; align-items: center; gap: 6px; }
.map-layer__legend dt { display: flex; align-items: center; gap: 6px; color: var(--ink-soft); font-size: .76rem; }
.map-layer__legend dd { display: none; }
.map-layer__source { margin: 8px 0 0; padding-inline-start: 28px; color: var(--ink-soft); font-size: .74rem; }
.map-layer__source a { color: var(--sand-ink); }
.map-legend { margin-block-start: 14px; padding-block-start: 14px; border-block-start: 1px solid var(--line); }
.map-legend ul { display: grid; gap: 6px; margin: 8px 0 0; padding: 0; list-style: none; }
.map-legend li { display: flex; gap: 8px; align-items: center; color: var(--ink-soft); font-size: .82rem; }
.map-legend__dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; flex: 0 0 auto; }
.map-canvas { position: relative; min-width: 0; }
.map-canvas__notice { margin-block-start: 10px; padding: 10px 14px; border: 1px dashed var(--line); border-radius: 10px; color: var(--ink-soft); font-weight: 700; }
.map-feature { margin-block-start: 14px; padding: 16px; border: 1px solid var(--line); border-radius: 14px; background: var(--surface); }
.map-feature__head { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; }
.map-feature__head h3 { margin: 0; font: 800 1rem/1.4 var(--f-head); }
.map-feature__close { border: 0; background: transparent; color: var(--ink-soft); font-size: 1.5rem; line-height: 1; cursor: pointer; }
.map-feature__layer { margin: 2px 0 8px; color: var(--sand-ink); font-size: .8rem; font-weight: 700; }
.map-feature p { margin: 0 0 8px; color: var(--ink-soft); line-height: 1.7; }
.map-feature__props { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 8px; margin: 0; }
.map-feature__props dt { color: var(--ink-soft); font-size: .72rem; font-weight: 800; text-transform: uppercase; }
.map-feature__props dd { margin: 2px 0 0; font-weight: 700; }
.map-static { display: grid; gap: 12px; }
.map-static__image { width: 100%; height: auto; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); }
.map-static__pdf { width: 100%; height: min(75vh, 720px); border: 1px solid var(--line); border-radius: 16px; background: var(--surface); }
.map-static__caption { margin: 0; color: var(--ink-soft); line-height: 1.7; }
.map-static__actions { margin: 0; }
.map-attachments { margin-block-start: 28px; }
.map-attachments__title { margin: 0 0 12px; font: 800 1.3rem/1.4 var(--f-head); }
.map-attachments__list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 260px), 1fr)); gap: 10px; margin: 0; padding: 0; list-style: none; }
.map-attachment { display: grid; gap: 4px; padding: 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); color: inherit; text-decoration: none; }
.map-attachment:hover { border-color: var(--sand-ink); }
.map-attachment__kind { color: var(--sand-ink); font-size: .72rem; font-weight: 800; text-transform: uppercase; }
.map-attachment__name { font-weight: 700; }
.map-attachment__caption { color: var(--ink-soft); font-size: .82rem; }
.map-back { margin-block-start: 24px; }
@media (max-width: 900px) {
  .map-interactive { grid-template-columns: 1fr; }
  .map-panel { order: 2; }
  .map-canvas { order: 1; }
}
</style>
