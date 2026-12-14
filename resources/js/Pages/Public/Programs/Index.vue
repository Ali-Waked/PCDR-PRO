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
  items: { type: Array, default: () => [] },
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
      <section class="sec" aria-labelledby="programs-title">
        <div class="wrap">
          <h2 id="programs-title" class="sr-only">{{ page.title }}</h2>
          <div v-if="items.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem;">
            <article v-for="item in items" :key="item.id" style="background:var(--surface,#fff);border:1px solid var(--line,#e6e2da);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;">
              <img v-if="item.coverUrl" :src="item.coverUrl" :alt="item.coverAlt || item.title" loading="lazy" style="width:100%;height:180px;object-fit:cover;">
              <div style="padding:1.25rem;display:flex;flex-direction:column;gap:.5rem;flex:1;">
                <p v-if="item.pillar" style="margin:0;font-size:.85rem;color:var(--accent,#71BCB7);font-weight:700;">{{ item.pillar }}</p>
                <h3 style="margin:0;font-size:1.1rem;color:var(--ink,#3E5172);">
                  <Link v-if="item.url" :href="item.url" style="color:inherit;text-decoration:none;">{{ item.title }}</Link>
                  <span v-else>{{ item.title }}</span>
                </h3>
                <p v-if="item.summary" style="margin:0;color:var(--ink-soft,#4b5563);line-height:1.75;">{{ item.summary }}</p>
                <Link v-if="item.url" :href="item.url" style="margin-top:auto;color:var(--ink,#3E5172);font-weight:700;text-decoration:none;">{{ locale === 'ar' ? 'تفاصيل البرنامج' : 'Program details' }}</Link>
              </div>
            </article>
          </div>
          <p v-else style="color:var(--ink-soft,#6b7280);">{{ locale === 'ar' ? 'لا توجد برامج منشورة حالياً.' : 'No published programs yet.' }}</p>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
