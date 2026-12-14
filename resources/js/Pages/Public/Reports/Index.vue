<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import PublicEmptyState from '../../../Components/Public/PublicEmptyState.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  page: { type: Object, default: () => ({}) },
  items: { type: Array, default: () => [] },
  featured: { type: Object, default: null },
  pagination: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const ar = computed(() => locale.value === 'ar')
const q = ref(props.filters?.q || '')
const activeType = computed(() => props.filters?.type || '')
const totalCount = computed(() => Number(props.filters?.total ?? props.pagination?.total ?? props.items?.length ?? 0))

watch(() => props.filters?.q, (v) => { q.value = v || '' })

function buildQuery(overrides = {}) {
  const query = {
    ...(activeType.value ? { type: activeType.value } : {}),
    ...(q.value ? { q: q.value } : {}),
    ...overrides,
  }
  Object.keys(query).forEach((k) => { if (query[k] === '' || query[k] === null || query[k] === undefined) delete query[k] })
  return query
}

function applyFilter(overrides = {}) {
  router.get(localPath('reports'), buildQuery(overrides), { preserveState: true, preserveScroll: true, replace: true })
}

function detailUrl(item) {
  return item?.slug ? `${localPath('reports')}/${item.slug}` : null
}

function typeLabel(value) {
  return (props.filters?.types || []).find((o) => o.value === value)?.label || value
}

function formatSize(bytes) {
  const n = Number(bytes)
  if (!Number.isFinite(n) || n <= 0) return ''
  if (n < 1024 * 1024) return `${Math.max(1, Math.round(n / 1024))} KB`
  return `${(n / (1024 * 1024)).toFixed(1)} MB`
}

function isPdf(item) {
  return String(item?.fileMime || '').includes('pdf') || String(item?.fileName || '').toLowerCase().endsWith('.pdf')
}

function pageHref(pageNum) {
  const params = new URLSearchParams()
  const query = buildQuery({ page: pageNum > 1 ? pageNum : undefined })
  Object.entries(query).forEach(([k, v]) => params.set(k, String(v)))
  const qs = params.toString()
  return `${localPath('reports')}${qs ? `?${qs}` : ''}`
}

const hasFilters = computed(() => Boolean(activeType.value || q.value))
const featuredItem = computed(() => {
  if (!props.featured) return null
  return props.items.find((i) => i.id === props.featured.id) ? props.featured : null
})
const listItems = computed(() => {
  if (!featuredItem.value) return props.items
  return props.items.filter((i) => i.id !== featuredItem.value.id)
})
</script>

<template>
  <div class="pcdr-prototype" :lang="locale" :dir="direction">
    <Head>
      <title>{{ title }}</title>
      <meta name="description" :content="description">
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
      <link v-if="props.meta?.canonical" rel="canonical" :href="props.meta.canonical">
      <link rel="alternate" hreflang="ar" :href="props.meta?.alternates?.ar || alternateUrl('ar')">
      <link rel="alternate" hreflang="en" :href="props.meta?.alternates?.en || alternateUrl('en')">
      <meta name="robots" :content="props.meta?.robots || 'index,follow'">
    </Head>
    <ProPrototypeSprite />
    <a class="skip" href="#top">{{ skipLabel }}</a>
    <ProTopStrip />
    <ProPillHeader :brand-url="homeUrl" :anchor-base="homeUrl" />
    <main id="top">
      <PageHero :title="page.title" :eyebrow="page.eyebrow">
        <template #description>{{ page.lead }}</template>
        <template #meta>
          <span class="pub-count-pill">{{ totalCount }} {{ ar ? 'مادة' : 'items' }}</span>
        </template>
      </PageHero>

      <section class="sec pub-reports" aria-labelledby="reports-list-title">
        <div class="wrap">
          <div class="pub-toolbar">
            <div class="pub-toolbar__row">
              <label class="pub-field pub-field--grow">
                <span class="pub-field__label">{{ t('ui.public.search', ar ? 'بحث' : 'Search') }}</span>
                <div class="pub-field__control">
                  <svg class="pub-field__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5" stroke-linecap="round"/></svg>
                  <input v-model="q" type="search" class="pub-input" :placeholder="t('ui.public.search_reports', ar ? 'ابحث في التقارير...' : 'Search reports...')" @keyup.enter="applyFilter({ page: undefined })">
                </div>
              </label>
              <label class="pub-field pub-field--type">
                <span class="pub-field__label">{{ t('ui.public.type', ar ? 'النوع' : 'Type') }}</span>
                <select class="pub-input pub-select" :value="activeType" @change="applyFilter({ type: $event.target.value, page: undefined })">
                  <option value="">{{ t('ui.public.all_types', ar ? 'كل الأنواع' : 'All types') }}</option>
                  <option v-for="opt in (filters.types || [])" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
              </label>
              <button type="button" class="pub-btn pub-btn--primary pub-toolbar__apply" @click="applyFilter({ page: undefined })">
                {{ t('ui.public.search', ar ? 'بحث' : 'Search') }}
              </button>
            </div>

            <div class="pub-chips" :aria-label="t('ui.public.type', ar ? 'النوع' : 'Type')">
              <button type="button" class="pub-chip" :class="{ 'is-active': activeType === '' }" :aria-pressed="activeType === ''" @click="applyFilter({ type: '', page: undefined })">
                <span>{{ t('ui.public.all', ar ? 'الكل' : 'All') }}</span>
                <span class="pub-chip__count">{{ totalCount }}</span>
              </button>
              <button v-for="opt in (filters.types || [])" :key="opt.value" type="button" class="pub-chip" :class="{ 'is-active': activeType === opt.value }" :aria-pressed="activeType === opt.value" @click="applyFilter({ type: opt.value, page: undefined })">
                <span>{{ opt.label }}</span>
                <span class="pub-chip__count">{{ opt.count ?? 0 }}</span>
              </button>
            </div>
          </div>

          <div class="pub-results-bar">
            <h2 id="reports-list-title" class="pub-results-bar__title">{{ page.title }}</h2>
            <button v-if="hasFilters" type="button" class="pub-link-btn" @click="q=''; applyFilter({ type: '', q: '', page: undefined })">
              {{ t('ui.public.clear_filters', ar ? 'مسح الفلاتر' : 'Clear filters') }}
            </button>
          </div>

          <article v-if="featuredItem && !hasFilters && (pagination.current_page || 1) === 1" class="pub-featured">
            <Link v-if="detailUrl(featuredItem)" :href="detailUrl(featuredItem)" class="pub-featured__media" :aria-label="featuredItem.title">
              <img v-if="featuredItem.coverUrl" :src="featuredItem.coverUrl" :alt="featuredItem.coverAlt || featuredItem.title" loading="lazy" class="pub-featured__img">
              <div v-else class="pub-doc-placeholder pub-doc-placeholder--lg" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 3.75h7L19.25 9v11.25H7z"/><path d="M14 3.75V9h5.25M9.5 13h5M9.5 16.5h5"/></svg>
              </div>
            </Link>
            <div class="pub-featured__body">
              <p class="pub-eyebrow">{{ t('ui.public.featured_report', ar ? 'تقرير مميز' : 'Featured report') }}</p>
              <span class="pub-badge">{{ typeLabel(featuredItem.type) }}</span>
              <h3 class="pub-featured__title">
                <Link v-if="detailUrl(featuredItem)" :href="detailUrl(featuredItem)">{{ featuredItem.title }}</Link>
                <span v-else>{{ featuredItem.title }}</span>
              </h3>
              <p v-if="featuredItem.summary" class="pub-featured__summary">{{ featuredItem.summary }}</p>
              <div class="pub-meta">
                <span v-if="featuredItem.publicationDate">{{ formatDate(featuredItem.publicationDate) }}</span>
                <span v-if="featuredItem.sourceName">{{ featuredItem.sourceName }}</span>
                <span v-if="formatSize(featuredItem.fileSize)">{{ formatSize(featuredItem.fileSize) }}</span>
              </div>
              <div class="pub-actions">
                <Link v-if="detailUrl(featuredItem)" :href="detailUrl(featuredItem)" class="pub-btn pub-btn--primary">{{ t('ui.public.view_details', ar ? 'عرض التفاصيل' : 'View details') }}</Link>
                <a v-if="featuredItem.fileUrl" :href="featuredItem.fileUrl" target="_blank" rel="noopener" class="pub-btn pub-btn--secondary">
                  <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  <span>{{ t('ui.public.download_pdf', ar ? 'تحميل PDF' : 'Download PDF') }}</span>
                </a>
              </div>
            </div>
          </article>

          <div v-if="listItems.length" class="pub-grid">
            <article v-for="item in listItems" :key="item.id" class="pub-card">
              <Link v-if="detailUrl(item)" :href="detailUrl(item)" class="pub-card__media" :aria-label="item.title" tabindex="-1">
                <img v-if="item.coverUrl" :src="item.coverUrl" :alt="item.coverAlt || item.title" loading="lazy" class="pub-card__img">
                <div v-else class="pub-doc-placeholder" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 3.75h7L19.25 9v11.25H7z"/><path d="M14 3.75V9h5.25M9.5 13h5M9.5 16.5h5"/></svg>
                  <span class="pub-doc-placeholder__ext">{{ isPdf(item) ? 'PDF' : (ar ? 'ملف' : 'FILE') }}</span>
                </div>
              </Link>
              <div v-else class="pub-card__media">
                <div class="pub-doc-placeholder" aria-hidden="true">
                  <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 3.75h7L19.25 9v11.25H7z"/><path d="M14 3.75V9h5.25M9.5 13h5M9.5 16.5h5"/></svg>
                </div>
              </div>
              <div class="pub-card__body">
                <span class="pub-badge">{{ typeLabel(item.type) }}</span>
                <h3 class="pub-card__title">
                  <Link v-if="detailUrl(item)" :href="detailUrl(item)">{{ item.title }}</Link>
                  <span v-else>{{ item.title }}</span>
                </h3>
                <p v-if="item.summary" class="pub-card__summary">{{ item.summary }}</p>
                <div class="pub-meta">
                  <span v-if="item.publicationDate">{{ formatDate(item.publicationDate) }}</span>
                  <span v-if="formatSize(item.fileSize)">{{ formatSize(item.fileSize) }}</span>
                </div>
                <div class="pub-card__footer">
                  <Link v-if="detailUrl(item)" :href="detailUrl(item)" class="pub-card__action">{{ t('ui.public.view_details', ar ? 'عرض التفاصيل' : 'View details') }}</Link>
                  <a v-if="item.fileUrl" :href="item.fileUrl" target="_blank" rel="noopener" class="pub-card__action pub-card__action--muted">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 19h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>{{ t('ui.public.download_pdf', ar ? 'تحميل PDF' : 'Download PDF') }}</span>
                  </a>
                </div>
              </div>
            </article>
          </div>

          <PublicEmptyState
            v-else-if="!featuredItem || hasFilters || (pagination.current_page || 1) !== 1"
            :title="hasFilters ? t('ui.public.no_results_title', ar ? 'لا توجد نتائج مطابقة' : 'No matching results') : t('ui.public.no_reports', ar ? 'لا توجد تقارير منشورة حالياً.' : 'No published reports yet.')"
            :body="hasFilters ? t('ui.public.no_results_body', ar ? 'جرّب تغيير كلمات البحث أو إزالة بعض الفلاتر.' : 'Try adjusting your search or clearing some filters.') : (ar ? 'ستظهر التقارير والدراسات المعتمدة هنا فور نشرها.' : 'Approved reports and studies will appear here once published.')"
          >
            <template v-if="hasFilters" #actions>
              <button type="button" class="pub-btn pub-btn--secondary" @click="q=''; applyFilter({ type: '', q: '', page: undefined })">{{ t('ui.public.clear_filters', ar ? 'مسح الفلاتر' : 'Clear filters') }}</button>
            </template>
          </PublicEmptyState>

          <nav v-if="(pagination.last_page || 1) > 1" class="pub-pagination" :aria-label="ar ? 'ترقيم الصفحات' : 'Pagination'">
            <Link v-for="pnum in pagination.last_page" :key="pnum" :href="pageHref(pnum)" class="pub-page" :class="{ 'is-active': pnum === pagination.current_page }" :aria-current="pnum === pagination.current_page ? 'page' : undefined" preserve-scroll>
              {{ pnum }}
            </Link>
          </nav>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
.pub-count-pill{display:inline-flex;align-items:center;padding:.35rem .85rem;border-radius:999px;background:color-mix(in srgb,var(--accent,#237E7A) 12%,var(--surface,#fff));color:var(--accent,#237E7A);font-weight:700;font-size:.88rem;border:1px solid color-mix(in srgb,var(--accent,#237E7A) 25%,transparent)}
.pub-toolbar{display:grid;gap:1rem;margin-bottom:1.25rem}
.pub-toolbar__row{display:flex;flex-wrap:wrap;gap:.85rem;align-items:end}
.pub-field{display:flex;flex-direction:column;gap:.4rem;min-width:0}
.pub-field--grow{flex:1 1 260px}
.pub-field--type{flex:0 1 260px}
.pub-field__label{font-size:.84rem;font-weight:700;color:var(--ink-soft,#4B5873)}
.pub-field__control{position:relative}
.pub-field__icon{position:absolute;top:50%;inset-inline-start:.85rem;transform:translateY(-50%);color:var(--ink-soft,#7b8798);pointer-events:none}
.pub-input{width:100%;min-height:48px;padding:.75rem .95rem;border:1px solid var(--line,#D3DAE6);border-radius:12px;background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;line-height:1.4;transition:border-color .18s ease,box-shadow .18s ease}
.pub-field__control .pub-input{padding-inline-start:2.5rem}
.pub-input:focus{outline:none;border-color:var(--accent,#237E7A);box-shadow:0 0 0 4px color-mix(in srgb,var(--accent,#237E7A) 12%,transparent)}
.pub-select{appearance:none;background-image:linear-gradient(45deg,transparent 50%,var(--ink-soft,#64748b) 50%),linear-gradient(135deg,var(--ink-soft,#64748b) 50%,transparent 50%);background-position:calc(100% - 18px) calc(50% - 2px),calc(100% - 12px) calc(50% - 2px);background-size:6px 6px,6px 6px;background-repeat:no-repeat;padding-inline-end:2.2rem}
[dir="rtl"] .pub-select{background-position:18px calc(50% - 2px),12px calc(50% - 2px)}
.pub-toolbar__apply{min-height:48px;align-self:end}
.pub-chips{display:flex;flex-wrap:wrap;gap:.6rem}
.pub-chip{display:inline-flex;align-items:center;gap:.55rem;padding:.55rem .9rem;border-radius:999px;border:1px solid var(--line,#D3DAE6);background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;font-size:.88rem;font-weight:700;cursor:pointer;transition:all .18s ease}
.pub-chip:hover{border-color:color-mix(in srgb,var(--accent,#237E7A) 40%,var(--line,#D3DAE6));color:var(--accent,#237E7A)}
.pub-chip:focus-visible,.pub-btn:focus-visible,.pub-link-btn:focus-visible,.pub-card__action:focus-visible,.pub-page:focus-visible{outline:3px solid color-mix(in srgb,var(--accent,#237E7A) 25%,transparent);outline-offset:2px}
.pub-chip.is-active{background:var(--accent,#237E7A);border-color:var(--accent,#237E7A);color:#fff}
.pub-chip__count{min-width:1.4rem;padding:.1rem .4rem;border-radius:999px;background:color-mix(in srgb,currentColor 12%,transparent);font-size:.76rem;line-height:1.4;text-align:center}
.pub-results-bar{display:flex;justify-content:space-between;gap:1rem;align-items:center;margin:0 0 1rem;flex-wrap:wrap}
.pub-results-bar__title{margin:0;font-size:1rem;color:var(--ink-soft,#4B5873);font-weight:700}
.pub-link-btn{background:none;border:0;padding:0;color:var(--accent,#237E7A);font:inherit;font-weight:700;cursor:pointer;text-decoration:underline;text-underline-offset:3px}
.pub-featured{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:0;background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:20px;overflow:hidden;box-shadow:0 10px 30px rgba(20,33,59,.06);margin-bottom:1.25rem}
.pub-featured__media{display:block;min-height:100%;background:var(--bg,#e9edf3)}
.pub-featured__img{width:100%;height:100%;min-height:320px;object-fit:cover;display:block}
.pub-featured__body{padding:1.5rem;display:flex;flex-direction:column;gap:.75rem;align-items:flex-start}
.pub-eyebrow{margin:0;color:var(--sand-ink,#8A6A2C);font-weight:800;font-size:.82rem;letter-spacing:.02em}
.pub-badge{display:inline-flex;align-items:center;padding:.28rem .7rem;border-radius:999px;background:color-mix(in srgb,var(--accent,#237E7A) 10%,var(--surface,#fff));color:var(--accent,#237E7A);font-size:.78rem;font-weight:700;border:1px solid color-mix(in srgb,var(--accent,#237E7A) 18%,transparent)}
.pub-featured__title{margin:0;font-size:clamp(1.35rem,2.6vw,1.9rem);line-height:1.45;color:var(--ink,#14213B)}
.pub-featured__title a{color:inherit;text-decoration:none}
.pub-featured__title a:hover{color:var(--accent,#237E7A)}
.pub-featured__summary{margin:0;color:var(--ink-soft,#4B5873);line-height:1.9;max-width:62ch}
.pub-meta{display:flex;flex-wrap:wrap;gap:.5rem 1rem;color:var(--ink-soft,#64748b);font-size:.84rem}
.pub-meta span{display:inline-flex;align-items:center;gap:.35rem}
.pub-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:auto;padding-top:.5rem}
.pub-btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;min-height:44px;padding:.7rem 1.1rem;border-radius:12px;border:1px solid transparent;font:inherit;font-weight:700;text-decoration:none;cursor:pointer;transition:all .18s ease}
.pub-btn--primary{background:var(--accent,#237E7A);color:#fff;border-color:var(--accent,#237E7A)}
.pub-btn--primary:hover{filter:brightness(.96)}
.pub-btn--secondary{background:transparent;color:var(--ink,#14213B);border-color:var(--line,#D3DAE6)}
.pub-btn--secondary:hover{border-color:var(--accent,#237E7A);color:var(--accent,#237E7A)}
.pub-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem}
.pub-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;min-width:0;box-shadow:0 6px 20px rgba(20,33,59,.04)}
.pub-card__media{display:block;aspect-ratio:16/10;background:var(--bg,#edf1f6);overflow:hidden}
.pub-card__img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .25s ease}
.pub-card__media:hover .pub-card__img{transform:scale(1.01)}
.pub-doc-placeholder{width:100%;height:100%;min-height:180px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.5rem;color:var(--ink-soft,#4B5873);background:linear-gradient(180deg,var(--surface,#f5f7fa) 0%,var(--bg,#e9eef5) 100%)}
.pub-doc-placeholder--lg{min-height:320px}
.pub-doc-placeholder__ext{font-size:.72rem;font-weight:800;letter-spacing:.08em;color:var(--accent,#237E7A)}
.pub-card__body{padding:1rem 1.1rem 1.1rem;display:flex;flex-direction:column;gap:.65rem;flex:1}
.pub-card__title{margin:0;font-size:1.05rem;line-height:1.65;color:var(--ink,#14213B)}
.pub-card__title a{color:inherit;text-decoration:none}
.pub-card__title a:hover{color:var(--accent,#237E7A)}
.pub-card__summary{margin:0;color:var(--ink-soft,#4B5873);line-height:1.85;font-size:.94rem;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.pub-card__footer{margin-top:auto;padding-top:.75rem;display:flex;flex-wrap:wrap;gap:.9rem 1.1rem;align-items:center;border-top:1px solid #edf0f4}
.pub-card__action{display:inline-flex;align-items:center;gap:.4rem;color:var(--ink,#14213B);font-weight:700;text-decoration:none;font-size:.9rem}
.pub-card__action:hover{color:var(--accent,#237E7A)}
.pub-card__action--muted{color:var(--accent,#237E7A)}
.pub-pagination{display:flex;gap:.5rem;justify-content:center;margin-top:1.75rem;flex-wrap:wrap}
.pub-page{min-width:42px;min-height:42px;padding:.5rem .75rem;border-radius:10px;border:1px solid var(--line,#D3DAE6);background:var(--surface,#fff);color:var(--ink,#14213B);text-decoration:none;font-weight:700;display:inline-flex;align-items:center;justify-content:center}
.pub-page.is-active{background:var(--accent,#237E7A);border-color:var(--accent,#237E7A);color:#fff}
@media (max-width: 900px){
  .pub-featured{grid-template-columns:1fr}
  .pub-featured__img{min-height:240px}
}
@media (max-width: 640px){
  .pub-field--type{flex-basis:100%}
  .pub-toolbar__apply{width:100%}
  .pub-card__footer{flex-direction:column;align-items:flex-start}
}
</style>
