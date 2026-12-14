<script setup>
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import PublicEmptyState from '../../../Components/Public/PublicEmptyState.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  maps: { type: Object, default: () => ({ maps: [], types: [], totals: {}, demo: false }) },
  provider: { type: Object, default: () => ({}) },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, formatDate, t } = useI18n()
const ar = computed(() => locale.value === 'ar')
const title = computed(() => props.meta?.title || (ar.value ? 'الخرائط والبيانات المكانية' : 'Maps & Spatial Data'))
const description = computed(() => props.meta?.description || site.value?.description || '')

const search = ref('')
const activeType = ref('')
const activeMode = ref('all')

const items = computed(() => (Array.isArray(props.maps?.maps) ? props.maps.maps : []))
const types = computed(() => (Array.isArray(props.maps?.types) ? props.maps.types : []))
const totals = computed(() => props.maps?.totals || { all: items.value.length, interactive: 0, static: 0 })
const demoWarning = computed(() => props.maps?.demo
  ? (ar.value ? 'بيانات تجريبية — ليست بيانات ميدانية فعلية' : 'Demo data — not verified field data')
  : '')

const modes = computed(() => [
  { key: 'all', label: ar.value ? 'الكل' : 'All', count: Number(totals.value.all || items.value.length) },
  { key: 'interactive', label: ar.value ? 'خرائط تفاعلية' : 'Interactive', count: Number(totals.value.interactive || 0) },
  { key: 'static', label: ar.value ? 'خرائط ثابتة' : 'Static', count: Number(totals.value.static || 0) },
])

const filtered = computed(() => {
  const term = search.value.trim().toLocaleLowerCase()

  return items.value.filter((map) => {
    if (activeType.value && map.type !== activeType.value) return false
    if (activeMode.value === 'interactive' && !['interactive', 'attachments'].includes(map.mode)) return false
    if (activeMode.value === 'static' && map.mode !== 'static') return false
    if (!term) return true

    return [map.title, map.description, map.sourceName, map.typeLabel, map.modeLabel]
      .filter((value) => typeof value === 'string' && value.trim())
      .join(' ')
      .toLocaleLowerCase()
      .includes(term)
  })
})
</script>

<template>
  <div class="pcdr-prototype maps-page" :lang="locale" :dir="direction">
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
    <a class="skip" href="#maps-content">{{ ar ? 'تخطَّ إلى الخرائط' : 'Skip to maps' }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="localPath('')" :anchor-base="localPath('')" />

    <main id="top">
      <PageHero :title="title">
        <template #description>{{ description }}</template>
        <template #meta>
          <p class="maps-hero__meta">
            {{ ar ? 'خرائط مؤسسية تفاعلية وثابتة · مزوّد خرائط مفتوح المصدر' : 'Interactive and static institutional maps · open-source map provider' }}
          </p>
        </template>
      </PageHero>

      <section id="maps-content" class="sec maps-body" aria-labelledby="maps-list-title">
        <div class="wrap">
          <div class="maps-head">
            <div>
              <p class="maps-eyebrow">{{ ar ? 'البيانات الجغرافية المعتمدة' : 'Approved geographic data' }}</p>
              <h2 id="maps-list-title" class="maps-title">{{ ar ? 'استعرض الخرائط حسب النوع والطريقة' : 'Browse maps by type and format' }}</h2>
              <p class="maps-lead">
                {{ ar
                  ? 'تُنشر الخرائط هنا فقط بعد التحقق من المصدر ومراجعة السلامة والخصوصية، وبما لا يكشف مواقع حساسة أو بيانات شخصية.'
                  : 'Maps are published here only after source verification and a safety/privacy review, without exposing sensitive locations or personal data.' }}
              </p>
            </div>
            <p class="maps-count" aria-live="polite">
              {{ filtered.length }} {{ ar ? 'خريطة' : 'maps' }}
            </p>
          </div>

          <p v-if="demoWarning" class="maps-demo" role="note">{{ demoWarning }}</p>

          <div class="maps-toolbar">
            <label class="maps-search">
              <span class="sr-only">{{ ar ? 'بحث في الخرائط' : 'Search maps' }}</span>
              <input
                v-model="search"
                type="search"
                class="maps-search__input"
                :placeholder="ar ? 'ابحث في الخرائط...' : 'Search maps...'"
                :aria-label="ar ? 'بحث في الخرائط' : 'Search maps'"
              >
            </label>
          </div>

          <div class="maps-filters" role="group" :aria-label="ar ? 'تصفية حسب النوع' : 'Filter by type'">
            <button
              type="button"
              class="maps-chip"
              :class="{ 'is-active': activeMode === 'all' }"
              :aria-pressed="activeMode === 'all'"
              @click="activeMode = 'all'"
            >{{ ar ? 'كل الطرق' : 'All formats' }}</button>
            <button
              v-for="mode in modes.filter((m) => m.key !== 'all')"
              :key="mode.key"
              type="button"
              class="maps-chip"
              :class="{ 'is-active': activeMode === mode.key }"
              :aria-pressed="activeMode === mode.key"
              @click="activeMode = mode.key"
            >{{ mode.label }} <span class="maps-chip__count">{{ mode.count }}</span></button>
          </div>

          <div v-if="types.length" class="maps-filters" role="group" :aria-label="ar ? 'تصفية حسب نوع الخريطة' : 'Filter by map type'">
            <button
              type="button"
              class="maps-chip maps-chip--ghost"
              :class="{ 'is-active': activeType === '' }"
              :aria-pressed="activeType === ''"
              @click="activeType = ''"
            >{{ ar ? 'كل الأنواع' : 'All types' }}</button>
            <button
              v-for="type in types"
              :key="type.key"
              type="button"
              class="maps-chip maps-chip--ghost"
              :class="{ 'is-active': activeType === type.key }"
              :aria-pressed="activeType === type.key"
              @click="activeType = type.key"
            >{{ type.label }} <span class="maps-chip__count">{{ type.count }}</span></button>
          </div>

          <div v-if="filtered.length" class="maps-grid">
            <article v-for="map in filtered" :key="map.id" class="maps-card">
              <Link :href="map.url" class="maps-card__link">
                <span class="maps-card__visual">
                  <img
                    v-if="map.static?.url && !map.static.isPdf"
                    :src="map.static.url"
                    :alt="map.static.alt || map.title"
                    loading="lazy"
                  >
                  <span v-else class="maps-card__visual-fallback" aria-hidden="true">
                    <span class="maps-card__grid" />
                    <span class="maps-card__pin" />
                  </span>
                  <span class="maps-card__type">{{ map.typeLabel }}</span>
                  <span v-if="map.isDemo" class="maps-card__demo">{{ ar ? 'بيانات تجريبية' : 'Demo data' }}</span>
                </span>
                <span class="maps-card__body">
                  <span class="maps-card__mode">{{ map.modeLabel }}</span>
                  <strong class="maps-card__title">{{ map.title }}</strong>
                  <span v-if="map.description" class="maps-card__description">{{ map.description }}</span>
                  <span class="maps-card__meta">
                    <span v-if="map.sourceName">{{ ar ? 'المصدر' : 'Source' }}: {{ map.sourceName }}</span>
                    <span v-if="map.lastUpdatedDate">{{ ar ? 'آخر تحديث' : 'Updated' }}: {{ formatDate(map.lastUpdatedDate) }}</span>
                  </span>
                  <span v-if="map.mode !== 'static'" class="maps-card__layers">
                    {{ map.layerCount }} {{ ar ? 'طبقة' : 'layers' }}
                  </span>
                  <span class="maps-card__cta">{{ ar ? 'فتح الخريطة' : 'Open map' }} →</span>
                </span>
              </Link>
            </article>
          </div>

          <PublicEmptyState
            v-else
            :title="ar ? 'لا توجد خرائط مطابقة' : 'No matching maps'"
            :body="ar
              ? 'جرّب تغيير البحث أو عوامل التصفية. تُعرض الخرائط فقط بعد اعتمادها للنشر العام.'
              : 'Try a different search or filter. Maps appear only after approval for public release.'"
          />
        </div>
      </section>
    </main>

    <ProPrototypeFooter :anchor-base="localPath('')" />
  </div>
</template>

<style scoped>
.maps-body { background: var(--bg); }
.maps-hero__meta { margin: 0; color: var(--ink-soft); font-weight: 700; }
.maps-head { display: flex; justify-content: space-between; gap: 18px; align-items: flex-end; margin-block-end: 16px; }
.maps-eyebrow { margin: 0 0 6px; color: var(--sand-ink); font-weight: 800; letter-spacing: .04em; }
.maps-title { margin: 0; font: 800 clamp(1.35rem, 2.4vw, 2rem)/1.35 var(--f-head); }
.maps-lead { max-width: 72ch; margin: 8px 0 0; color: var(--ink-soft); line-height: 1.85; }
.maps-count { margin: 0; color: var(--ink-soft); font-weight: 800; white-space: nowrap; }
.maps-demo { margin: 0 0 16px; padding: 12px 16px; border: 1px solid color-mix(in srgb, #d97706 55%, var(--line)); border-radius: 12px; background: color-mix(in srgb, #d97706 14%, var(--surface)); color: color-mix(in srgb, #d97706 60%, var(--ink)); font-weight: 800; }
.maps-toolbar { margin-block-end: 12px; }
.maps-search { display: block; max-width: 520px; }
.maps-search__input { width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface); color: var(--ink); font: inherit; }
.maps-search__input:focus-visible { outline: 3px solid var(--sand, #d7c5a1); outline-offset: 2px; }
.maps-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-block-end: 12px; }
.maps-chip { display: inline-flex; gap: 6px; align-items: center; min-height: 38px; padding: 6px 14px; border: 1px solid var(--line); border-radius: 999px; background: var(--surface); color: var(--ink); font: inherit; font-size: .88rem; font-weight: 800; cursor: pointer; }
.maps-chip:hover { border-color: var(--sand-ink); }
.maps-chip.is-active { border-color: var(--sand-ink); background: var(--sand-ink); color: #fff; }
.maps-chip__count { min-width: 20px; padding: 0 6px; border-radius: 999px; background: color-mix(in srgb, var(--ink) 12%, transparent); font-size: .72rem; }
.maps-chip.is-active .maps-chip__count { background: rgba(255, 255, 255, .25); }
.maps-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 18px; }
.maps-card { overflow: hidden; border: 1px solid var(--line); border-radius: 18px; background: var(--surface); box-shadow: var(--shadow); }
.maps-card__link { display: grid; height: 100%; color: inherit; text-decoration: none; }
.maps-card__link:focus-visible { outline: 3px solid var(--sand, #d7c5a1); outline-offset: 3px; border-radius: 18px; }
.maps-card__visual { position: relative; display: block; aspect-ratio: 16 / 10; overflow: hidden; background: var(--stage, #dbe6ea); }
.maps-card__visual img { width: 100%; height: 100%; object-fit: cover; }
.maps-card__visual-fallback { position: absolute; inset: 0; background: linear-gradient(135deg, var(--stage, #dbe6ea), var(--surface-soft, #eef4f6)); }
.maps-card__grid { position: absolute; inset: 0; background-image: linear-gradient(color-mix(in srgb, var(--ink) 12%, transparent) 1px, transparent 1px), linear-gradient(90deg, color-mix(in srgb, var(--ink) 12%, transparent) 1px, transparent 1px); background-size: 26px 26px; transform: rotate(-6deg) scale(1.15); }
.maps-card__pin { position: absolute; inset-inline-start: 50%; inset-block-start: 48%; width: 20px; height: 20px; margin: -10px; border: 3px solid var(--surface, #fff); border-radius: 50% 50% 50% 0; background: var(--accent, #237e7a); transform: rotate(-45deg); box-shadow: 0 6px 16px rgba(15, 23, 42, .28); }
.maps-card__type { position: absolute; inset-inline-start: 10px; inset-block-start: 10px; padding: 5px 10px; border-radius: 999px; background: rgba(15, 23, 42, .72); color: #fff; font-size: .74rem; font-weight: 800; backdrop-filter: blur(4px); }
.maps-card__demo { position: absolute; inset-inline-end: 10px; inset-block-start: 10px; padding: 5px 10px; border-radius: 999px; background: #b45309; color: #fff; font-size: .72rem; font-weight: 800; }
.maps-card__body { display: grid; gap: 8px; padding: 18px; }
.maps-card__mode { color: var(--sand-ink); font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }
.maps-card__title { font: 800 1.12rem/1.45 var(--f-head); }
.maps-card__description { color: var(--ink-soft); font-size: .92rem; line-height: 1.7; }
.maps-card__meta { display: flex; flex-wrap: wrap; gap: 4px 14px; color: var(--ink-soft); font-size: .8rem; }
.maps-card__layers { color: var(--ink-soft); font-size: .8rem; font-weight: 700; }
.maps-card__cta { margin-block-start: 2px; color: var(--sand-ink); font-weight: 800; }
@media (max-width: 720px) { .maps-head { align-items: flex-start; flex-direction: column; } }
</style>
