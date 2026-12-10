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
const inertiaPage = usePage()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.page?.title || '')
const description = computed(() => props.meta?.description || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const flashSuccess = computed(() => inertiaPage.props?.flash?.success || '')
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
      <PageHero :title="props.page?.title || ''">
        <template #description>{{ props.page?.lead || '' }}</template>
      </PageHero>

      <section class="sec" aria-labelledby="volunteer-list-title">
        <div class="wrap">
          <div role="status" aria-live="polite">
            <p v-if="flashSuccess" style="margin:0 0 1rem;padding:1rem 1.1rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;color:#065f46;font-weight:700;">
              {{ flashSuccess }}
            </p>
          </div>

          <div class="volunteer-head">
            <div class="volunteer-head__copy">
              <p class="volunteer-head__eyebrow">{{ ar ? 'التطوع' : 'Volunteering' }}</p>
              <h2 id="volunteer-list-title" class="volunteer-head__title">{{ ar ? 'فرص التطوع المتاحة' : 'Available volunteer opportunities' }}</h2>
            </div>
            <Link v-if="contactUrl" :href="contactUrl" class="volunteer-head__action">
              {{ ar ? 'تواصل معنا للاستفسار' : 'Contact us for inquiries' }}
            </Link>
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

          <div v-else class="volunteer-empty">
            <p class="volunteer-empty__title">{{ ar ? 'لا توجد فرص تطوع معلنة حالياً' : 'No volunteer opportunities announced yet' }}</p>
            <p class="volunteer-empty__body">{{ ar ? 'لا توجد فرص تطوع معلنة حالياً. يمكنك التواصل مع الجمعية لمعرفة الفرص المستقبلية.' : 'There are no volunteer opportunities announced at the moment. You can contact the association to learn about future opportunities.' }}</p>
          </div>

          <p class="volunteer-footnote">
            {{ ar ? 'تلتزم الجمعية بمدونة سلوك للمتطوعين وباحترام الخصوصية وحماية البيانات.' : 'The association is committed to a code of conduct for volunteers and to respecting privacy and data protection.' }}
          </p>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
.volunteer-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 1.25rem;
}
.volunteer-head__eyebrow {
  margin: 0 0 .35rem;
  color: #5f8f8a;
  font-weight: 700;
  font-size: 14px;
}
.volunteer-head__title {
  margin: 0;
  color: #3E5172;
  font-size: clamp(1.5rem, 2.5vw, 2rem);
  line-height: 1.4;
}
.volunteer-head__action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-block-size: 44px;
  padding-inline: 18px;
  padding-block: 10px;
  border: 1px solid #3E5172;
  border-radius: 8px;
  background: #fff;
  color: #3E5172;
  font-weight: 700;
  font-size: 15px;
  text-decoration: none;
  white-space: nowrap;
}
.volunteer-head__action:hover {
  background: #f8fafc;
}
.volunteer-head__action:focus-visible {
  outline: 3px solid #71BCB7;
  outline-offset: 3px;
}
.volunteer-empty {
  background: #fff;
  border: 1px dashed #d8d2c8;
  border-radius: 16px;
  padding: 1.25rem;
  color: #4b5563;
  line-height: 1.8;
}
.volunteer-empty__title {
  margin: 0 0 .5rem;
  font-weight: 700;
  color: #3E5172;
}
.volunteer-empty__body {
  margin: 0;
}
.volunteer-footnote {
  margin-top: 1.5rem;
  color: #6b7280;
  font-size: 14px;
  line-height: 1.8;
}
@media (min-width: 640px) {
  .volunteer-head {
    align-items: flex-end;
  }
}
</style>
