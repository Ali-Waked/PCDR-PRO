<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  record: { type: Object, default: () => ({}) },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.record?.title || '')
const description = computed(() => props.meta?.description || props.record?.summary || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', locale.value === 'ar' ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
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
      <PageHero :title="record.title" :eyebrow="locale === 'ar' ? 'الدراسات والتقارير' : 'Studies & Reports'">
        <template #description>{{ record.summary }}</template>
      </PageHero>
      <section class="sec">
        <div class="wrap" style="max-width:980px;">
          <p><Link :href="localPath('reports')" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ locale === 'ar' ? '← العودة إلى الدراسات والتقارير' : '← Back to Studies & Reports' }}</Link></p>
          <div style="display:flex;flex-wrap:wrap;gap:1rem 1.5rem;color:#6b7280;font-size:.9rem;margin:1rem 0;">
            <span v-if="record.publicationDate"><strong style="color:#3E5172;">{{ locale === 'ar' ? 'تاريخ النشر:' : 'Published:' }}</strong> {{ formatDate(record.publicationDate) }}</span>
            <span v-if="record.sourceName"><strong style="color:#3E5172;">{{ locale === 'ar' ? 'المصدر:' : 'Source:' }}</strong> {{ record.sourceName }}</span>
            <span v-if="record.authorName"><strong style="color:#3E5172;">{{ locale === 'ar' ? 'الجهة/المؤلف:' : 'Author:' }}</strong> {{ record.authorName }}</span>
            <span v-if="record.geographicScope"><strong style="color:#3E5172;">{{ locale === 'ar' ? 'النطاق الجغرافي:' : 'Geographic scope:' }}</strong> {{ record.geographicScope }}</span>
          </div>
          <img v-if="record.coverUrl" :src="record.coverUrl" :alt="record.coverAlt || record.title" style="width:100%;max-height:420px;object-fit:cover;border-radius:16px;border:1px solid #e6e2da;margin:1rem 0;">
          <div v-if="record.body" class="rich-content" style="line-height:1.9;color:#374151;" v-html="record.body"></div>
          <p v-else-if="record.summary" style="line-height:1.9;color:#374151;">{{ record.summary }}</p>
          <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.5rem;">
            <a v-if="record.fileUrl" :href="record.fileUrl" target="_blank" rel="noopener" style="display:inline-flex;padding:.8rem 1.2rem;border-radius:10px;background:#3E5172;color:#fff;text-decoration:none;font-weight:700;">{{ record.fileLabel || (locale === 'ar' ? 'تحميل الملف' : 'Download file') }}</a>
            <a v-if="record.externalUrl" :href="record.externalUrl" target="_blank" rel="noopener noreferrer" style="display:inline-flex;padding:.8rem 1.2rem;border-radius:10px;border:1px solid #3E5172;color:#3E5172;text-decoration:none;font-weight:700;">{{ locale === 'ar' ? 'المصدر الخارجي' : 'External source' }}</a>
          </div>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
