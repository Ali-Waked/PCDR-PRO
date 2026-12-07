<script setup>
import { computed } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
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
  hasOpenOpportunities: { type: Boolean, default: false },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const page = usePage()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const flashSuccess = computed(() => page.props?.flash?.success || '')
const contactUrl = computed(() => localPath('contact'))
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

      <section class="sec" aria-labelledby="volunteer-list-title">
        <div class="wrap">
          <div role="status" aria-live="polite">
            <p v-if="flashSuccess" style="margin:0 0 1rem;padding:1rem 1.1rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;color:#065f46;font-weight:700;">
              {{ flashSuccess }}
            </p>
          </div>

          <div style="display:flex;justify-content:space-between;gap:1rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;">
            <div>
              <p style="margin:0 0 .35rem;color:#71BCB7;font-weight:700;">{{ ar ? 'فرص معتمدة' : 'Approved opportunities' }}</p>
              <h2 id="volunteer-list-title" style="margin:0;color:#3E5172;">{{ ar ? 'فرص التطوع المتاحة' : 'Available volunteer opportunities' }}</h2>
            </div>
            <Link :href="contactUrl" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'للاستفسار تواصل معنا' : 'Contact us for inquiries' }}</Link>
          </div>

          <div v-if="opportunities.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem;">
            <article v-for="item in opportunities" :key="item.id" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.25rem;display:flex;flex-direction:column;gap:.6rem;">
              <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center;flex-wrap:wrap;">
                <span :style="{padding:'.2rem .6rem',borderRadius:'999px',fontSize:'.78rem',fontWeight:'700',background: item.isOpen ? '#ecfdf5':'#f3f4f6', color: item.isOpen ? '#065f46':'#374151'}">
                  {{ item.isOpen ? (ar ? 'التقديم مفتوح' : 'Open') : (ar ? 'مغلق' : 'Closed') }}
                </span>
                <span v-if="item.isRemote" style="font-size:.78rem;color:#0f766e;font-weight:700;">{{ ar ? 'عن بُعد' : 'Remote' }}</span>
              </div>
              <h3 style="margin:0;font-size:1.1rem;color:#3E5172;line-height:1.6;">
                <Link :href="item.url" style="color:inherit;text-decoration:none;">{{ item.title }}</Link>
              </h3>
              <p v-if="item.summary" style="margin:0;color:#4b5563;line-height:1.75;">{{ item.summary }}</p>
              <div style="display:flex;gap:.75rem;flex-wrap:wrap;font-size:.82rem;color:#6b7280;">
                <span v-if="item.location">{{ item.location }}</span>
                <span v-if="item.commitment">{{ item.commitment }}</span>
                <span v-if="item.deadline">{{ ar ? 'آخر موعد:' : 'Deadline:' }} {{ formatDate(item.deadline) }}</span>
                <span v-if="item.slots">{{ ar ? 'المقاعد:' : 'Slots:' }} {{ item.slots }}</span>
              </div>
              <Link :href="item.url" style="margin-top:auto;color:#3E5172;font-weight:700;text-decoration:none;">
                {{ item.isOpen ? (ar ? 'تفاصيل والتقديم' : 'Details & apply') : (ar ? 'عرض التفاصيل' : 'View details') }}
              </Link>
            </article>
          </div>

          <div v-else style="background:#fff;border:1px dashed #d8d2c8;border-radius:16px;padding:1.25rem;color:#4b5563;line-height:1.8;">
            <p style="margin:0 0 .5rem;font-weight:700;color:#3E5172;">{{ ar ? 'لا توجد فرص تطوع معلنة حالياً' : 'No volunteer opportunities announced yet' }}</p>
            <p style="margin:0;">{{ ar ? 'تُنشر الفرص هنا بعد اعتمادها. يمكنك التواصل مع الجمعية لمعرفة الفرص المستقبلية أو المبادرات المجتمعية.' : 'Opportunities are published here once approved. You can contact the association to learn about future opportunities or community initiatives.' }}</p>
          </div>

          <p style="margin-top:1.5rem;color:#6b7280;font-size:.9rem;line-height:1.7;">
            {{ ar ? 'تُستقبل الطلبات عبر النموذج الرسمي فقط، وتخضع للمراجعة وفق الاحتياج والضوابط المعتمدة. لا تُطلب منك أي رسوم، ولا تُستخدم بياناتك لغير أغراض مراجعة الطلب.' : 'Applications are received through the official form only and reviewed according to needs and approved procedures. No fees are requested, and your data is used only to review your application.' }}
          </p>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>
