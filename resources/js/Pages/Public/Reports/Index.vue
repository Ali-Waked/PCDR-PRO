<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  page: { type: Object, default: () => ({}) },
  items: { type: Array, default: () => [] },
  pagination: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const q = ref(props.filters?.q || '')
const activeType = computed(() => props.filters?.type || '')

function applyFilter(type = activeType.value) {
  const query = {}
  if (type) query.type = type
  if (q.value) query.q = q.value
  router.get(localPath('reports'), query, { preserveState: true, preserveScroll: true, replace: true })
}

function detailUrl(item) {
  return item?.slug ? `${localPath('reports')}/${item.slug}` : null
}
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
      </PageHero>
      <section class="sec">
        <div class="wrap">
          <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:end;margin-bottom:1.25rem;">
            <label style="display:flex;flex-direction:column;gap:.35rem;min-width:220px;flex:1;">
              <span style="font-size:.85rem;color:#4b5563;">{{ locale === 'ar' ? 'بحث' : 'Search' }}</span>
              <input v-model="q" type="search" :placeholder="locale === 'ar' ? 'ابحث في التقارير...' : 'Search reports...'" style="padding:.7rem .9rem;border:1px solid #d8d2c8;border-radius:10px;" @keyup.enter="applyFilter()">
            </label>
            <label style="display:flex;flex-direction:column;gap:.35rem;min-width:220px;">
              <span style="font-size:.85rem;color:#4b5563;">{{ locale === 'ar' ? 'النوع' : 'Type' }}</span>
              <select :value="activeType" style="padding:.7rem .9rem;border:1px solid #d8d2c8;border-radius:10px;background:#fff;" @change="applyFilter($event.target.value)">
                <option value="">{{ locale === 'ar' ? 'كل الأنواع' : 'All types' }}</option>
                <option v-for="opt in (filters.types || [])" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
              </select>
            </label>
            <button type="button" style="padding:.75rem 1rem;border-radius:10px;border:1px solid #3E5172;background:#3E5172;color:#fff;font-weight:700;cursor:pointer;" @click="applyFilter()">{{ locale === 'ar' ? 'تصفية' : 'Filter' }}</button>
          </div>

          <div v-if="items.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem;">
            <article v-for="item in items" :key="item.id" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;">
              <img v-if="item.coverUrl" :src="item.coverUrl" :alt="item.coverAlt || item.title" loading="lazy" style="width:100%;aspect-ratio:16/9;object-fit:cover;background:#f3f1ec;">
              <div style="padding:1rem 1.1rem;display:flex;flex-direction:column;gap:.5rem;flex:1;">
                <p style="margin:0;font-size:.8rem;color:#71BCB7;font-weight:700;">{{ (filters.types || []).find(o => o.value === item.type)?.label || item.type }}</p>
                <h2 style="margin:0;font-size:1.05rem;color:#3E5172;line-height:1.5;">
                  <Link v-if="detailUrl(item)" :href="detailUrl(item)" style="color:inherit;text-decoration:none;">{{ item.title }}</Link>
                  <span v-else>{{ item.title }}</span>
                </h2>
                <p v-if="item.summary" style="margin:0;color:#4b5563;line-height:1.75;font-size:.95rem;">{{ item.summary }}</p>
                <div style="margin-top:auto;padding-top:.5rem;display:flex;flex-wrap:wrap;gap:.75rem;font-size:.8rem;color:#6b7280;">
                  <span v-if="item.publicationDate">{{ formatDate(item.publicationDate) }}</span>
                  <span v-if="item.sourceName">{{ item.sourceName }}</span>
                </div>
                <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:.25rem;">
                  <Link v-if="detailUrl(item)" :href="detailUrl(item)" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ locale === 'ar' ? 'عرض التفاصيل' : 'View details' }}</Link>
                  <a v-if="item.fileUrl" :href="item.fileUrl" target="_blank" rel="noopener" style="color:#71BCB7;font-weight:700;text-decoration:none;">{{ locale === 'ar' ? 'تحميل الملف' : 'Download' }}</a>
                </div>
              </div>
            </article>
          </div>
          <p v-else style="color:#6b7280;">{{ locale === 'ar' ? 'لا توجد تقارير أو دراسات منشورة حالياً.' : 'No published reports or studies yet.' }}</p>

          <nav v-if="pagination.last_page > 1" aria-label="Pagination" style="display:flex;gap:.5rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap;">
            <Link v-for="pnum in pagination.last_page" :key="pnum" :href="`${localPath('reports')}?${new URLSearchParams({ ...(activeType ? {type: activeType} : {}), ...(q ? {q} : {}), page: pnum }).toString()}`"
              :style="{padding:'.5rem .85rem',borderRadius:'8px',border:'1px solid #d8d2c8',textDecoration:'none',fontWeight:'700',background: pnum===pagination.current_page ? '#3E5172':'#fff', color: pnum===pagination.current_page ? '#fff':'#3E5172'}">
              {{ pnum }}
            </Link>
          </nav>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
