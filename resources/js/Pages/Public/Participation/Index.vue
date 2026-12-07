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
  page: { type: Object, default: () => ({}) },
  opportunities: { type: Array, default: () => [] },
  contactUrl: { type: String, default: '' },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t } = useI18n()
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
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
      <PageHero :title="page.title" :eyebrow="page.eyebrow">
        <template #description>{{ page.lead }}</template>
      </PageHero>
      <section class="sec">
        <div class="wrap">
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1.25rem;">
            <article v-for="(item, i) in opportunities" :key="i" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.25rem;">
              <h2 style="margin:0 0 .5rem;font-size:1.1rem;color:#3E5172;">{{ item.title }}</h2>
              <p style="margin:0;color:#4b5563;line-height:1.75;">{{ item.description }}</p>
            </article>
          </div>
          <div style="margin-top:2rem;padding:1.5rem;background:#f8f6f2;border:1px solid #e6e2da;border-radius:16px;display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between;">
            <p style="margin:0;color:#3E5172;font-weight:600;">{{ locale === 'ar' ? 'للتسجيل في فرص التطوع أو المشاركة المجتمعية، تواصل معنا.' : 'To register for volunteering or community participation opportunities, contact us.' }}</p>
            <Link :href="contactUrl" class="btn btn-primary" style="display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 1.25rem;background:#3E5172;color:#fff;border-radius:999px;text-decoration:none;font-weight:700;">
              {{ locale === 'ar' ? 'تواصل معنا' : 'Contact us' }}
            </Link>
          </div>
          <p style="margin-top:1rem;color:#6b7280;font-size:.9rem;">
            {{ locale === 'ar' ? 'ملاحظة: يتم استقبال طلبات التطوع والمشاركة عبر قنوات التواصل الرسمية، وتخضع للمراجعة وفق الاحتياج والضوابط المعتمدة.' : 'Note: Volunteering and participation requests are received through official contact channels and reviewed according to needs and approved procedures.' }}
          </p>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
