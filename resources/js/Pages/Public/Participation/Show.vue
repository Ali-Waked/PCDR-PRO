<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import ProPillHeader from '../../../Components/RedesignHome/ProPillHeader.vue'
import ProPrototypeFooter from '../../../Components/RedesignHome/ProPrototypeFooter.vue'
import ProPrototypeSprite from '../../../Components/RedesignHome/ProPrototypeSprite.vue'
import ProTopStrip from '../../../Components/RedesignHome/ProTopStrip.vue'
import PageHero from '../../../Components/Public/PageHero.vue'
import { useI18n } from '../../../composables/useI18n'
import '../../../../css/pcdr-prototype.css'

const props = defineProps({
  record: { type: Object, required: true },
  ageGroups: { type: Array, default: () => [] },
  otherOpportunities: { type: Array, default: () => [] },
  meta: { type: Object, default: null },
})

const { locale, direction, alternateUrl, localPath, site, t, formatDate } = useI18n()
const page = usePage()
const ar = computed(() => locale.value === 'ar')
const homeUrl = computed(() => localPath(''))
const title = computed(() => props.meta?.title || props.record?.title || '')
const description = computed(() => props.meta?.description || props.record?.summary || site.value?.description || '')
const skipLabel = computed(() => t('ui.skip_to_content', ar.value ? 'تخطَّ إلى المحتوى' : 'Skip to content'))
const flashSuccess = computed(() => page.props?.flash?.success || '')
const applyUrl = computed(() => localPath(`participate/${props.record?.slug || props.record?.id}/apply`))
const copied = ref(false)

const form = useForm({
  full_name: '',
  email: '',
  phone: '',
  city: '',
  age_group: '',
  availability: '',
  motivation: '',
  consent: false,
})

function submit() {
  form.post(applyUrl.value, {
    preserveScroll: true,
    onSuccess: () => form.reset('full_name', 'email', 'phone', 'city', 'age_group', 'availability', 'motivation', 'consent'),
  })
}

const shareUrl = computed(() => props.meta?.canonical || (typeof window !== 'undefined' ? window.location.href : ''))
async function copyLink() {
  try { await navigator.clipboard.writeText(shareUrl.value); copied.value = true; setTimeout(() => { copied.value = false }, 1800) } catch { copied.value = false }
}

const deadlineLabel = computed(() => {
  if (!props.record?.isOpen) return t('ui.public.closed', ar.value ? 'مغلق' : 'Closed')
  if (props.record?.daysLeft === 0) return ar.value ? 'ينتهي اليوم' : 'Ends today'
  if (props.record?.daysLeft === 1) return t('ui.public.day_left', ar.value ? 'متبقٍ يوم واحد' : '1 day left')
  if (Number.isFinite(props.record?.daysLeft)) return t('ui.public.days_left', ar.value ? `متبقٍ ${props.record.daysLeft} يوم` : `${props.record.daysLeft} days left`).replace(':count', String(props.record.daysLeft))
  return t('ui.public.open', ar.value ? 'مفتوح' : 'Open')
})

const summaryRows = computed(() => [
  { label: t('ui.public.location', ar.value ? 'الموقع' : 'Location'), value: props.record?.location || (ar.value ? 'غزة' : 'Gaza') },
  { label: t('ui.public.commitment', ar.value ? 'الالتزام الزمني' : 'Time commitment'), value: props.record?.commitment || (ar.value ? 'يُحدَّد بعد التواصل' : 'To be confirmed') },
  { label: t('ui.public.deadline', ar.value ? 'آخر موعد' : 'Deadline'), value: props.record?.deadline ? formatDate(props.record.deadline) : (ar.value ? 'مفتوح بدون موعد نهائي' : 'No deadline') },
  { label: t('ui.public.slots', ar.value ? 'عدد المقاعد' : 'Slots needed'), value: props.record?.slots || (ar.value ? 'حسب الحاجة' : 'As needed') },
  { label: t('ui.public.mode', ar.value ? 'نوع المشاركة' : 'Mode'), value: props.record?.isRemote ? t('ui.public.remote', ar.value ? 'عن بُعد' : 'Remote') : t('ui.public.onsite', ar.value ? 'حضوري' : 'On-site') },
])

function scrollToApply() {
  document.getElementById('apply-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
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
      <PageHero :title="record.title" :eyebrow="ar ? 'التطوع والمشاركة' : 'Volunteering & Participation'">
        <template #description>{{ record.summary }}</template>
        <template #meta>
          <span class="pd-badge" :class="record.isOpen ? 'pd-badge--open' : 'pd-badge--closed'">{{ record.isOpen ? t('ui.public.open', ar ? 'مفتوحة' : 'Open') : t('ui.public.closed', ar ? 'مغلقة' : 'Closed') }}</span>
          <span class="pd-meta-pill">{{ deadlineLabel }}</span>
        </template>
      </PageHero>

      <section class="sec pd-sec">
        <div class="wrap">
          <div role="status" aria-live="polite">
            <p v-if="flashSuccess" class="pd-flash">{{ flashSuccess }}</p>
          </div>

          <div class="pd-layout">
            <div class="pd-main">
              <article class="pd-block">
                <p class="pd-eyebrow">{{ ar ? 'عن الفرصة' : 'About this opportunity' }}</p>
                <h2 class="pd-title">{{ ar ? 'وصف الفرصة' : 'Opportunity description' }}</h2>
                <p v-if="record.description" class="pd-text pd-text--pre">{{ record.description }}</p>
                <p v-else class="pd-text">{{ record.summary || (ar ? 'سيتم نشر تفاصيل هذه الفرصة عند اعتمادها.' : 'Details for this opportunity will be published once approved.') }}</p>
              </article>

              <article v-if="record.requirements" class="pd-block">
                <p class="pd-eyebrow">{{ ar ? 'المتطلبات' : 'Requirements' }}</p>
                <h2 class="pd-title">{{ ar ? 'ما الذي نبحث عنه؟' : 'What we look for' }}</h2>
                <p class="pd-text pd-text--pre">{{ record.requirements }}</p>
              </article>

              <article class="pd-block" id="apply-form">
                <p class="pd-eyebrow">{{ ar ? 'التقديم' : 'Application' }}</p>
                <h2 class="pd-title">{{ ar ? 'سجّل اهتمامك بهذه الفرصة' : 'Register your interest' }}</h2>

                <div v-if="!record.isOpen" class="pd-closed-note">
                  {{ ar ? 'انتهى موعد التقديم على هذه الفرصة. يمكنك التواصل معنا لمعرفة الفرص المستقبلية.' : 'Applications for this opportunity are closed. You can contact us to learn about future opportunities.' }}
                  <div style="margin-top:.85rem"><Link :href="localPath('contact')" class="pd-btn pd-btn--secondary">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link></div>
                </div>

                <template v-else>
                  <p class="pd-form-lead">{{ ar ? 'الحقول المعلّمة بـ * مطلوبة. تُستخدم بياناتك لمراجعة طلب التطوع فقط.' : 'Fields marked * are required. Your data is used only to review your volunteer application.' }}</p>
                  <form class="pd-form" @submit.prevent="submit">
                    <label class="pd-field">
                      <span>{{ ar ? 'الاسم الكامل' : 'Full name' }} *</span>
                      <input v-model="form.full_name" type="text" required maxlength="120" autocomplete="name" class="pd-input">
                      <small v-if="form.errors.full_name" class="pd-error">{{ form.errors.full_name }}</small>
                    </label>
                    <label class="pd-field">
                      <span>{{ ar ? 'البريد الإلكتروني' : 'Email' }} *</span>
                      <input v-model="form.email" type="email" required maxlength="190" dir="ltr" autocomplete="email" class="pd-input">
                      <small v-if="form.errors.email" class="pd-error">{{ form.errors.email }}</small>
                    </label>
                    <label class="pd-field">
                      <span>{{ ar ? 'رقم الهاتف' : 'Phone' }} *</span>
                      <input v-model="form.phone" type="tel" required maxlength="40" dir="ltr" autocomplete="tel" class="pd-input">
                      <small v-if="form.errors.phone" class="pd-error">{{ form.errors.phone }}</small>
                    </label>
                    <label class="pd-field">
                      <span>{{ ar ? 'المدينة' : 'City' }}</span>
                      <input v-model="form.city" type="text" maxlength="120" autocomplete="address-level2" class="pd-input">
                    </label>
                    <label class="pd-field">
                      <span>{{ ar ? 'الفئة العمرية' : 'Age group' }}</span>
                      <select v-model="form.age_group" class="pd-input">
                        <option value="">{{ ar ? 'اختر' : 'Select' }}</option>
                        <option v-for="group in ageGroups" :key="group.value" :value="group.value">{{ group.label }}</option>
                      </select>
                    </label>
                    <label class="pd-field">
                      <span>{{ ar ? 'الجاهزية / الوقت المتاح' : 'Availability' }}</span>
                      <input v-model="form.availability" type="text" maxlength="190" class="pd-input">
                    </label>
                    <label class="pd-field pd-field--full">
                      <span>{{ ar ? 'لماذا ترغب في التطوع؟' : 'Why do you want to volunteer?' }} *</span>
                      <textarea v-model="form.motivation" required minlength="20" maxlength="5000" rows="5" class="pd-input pd-input--area"></textarea>
                      <small v-if="form.errors.motivation" class="pd-error">{{ form.errors.motivation }}</small>
                    </label>
                    <label class="pd-consent pd-field--full">
                      <input v-model="form.consent" type="checkbox" required>
                      <span>{{ ar ? 'أوافق على معالجة بياناتي لأغراض مراجعة طلب التطوع وفق سياسة الخصوصية، وأقرّ بصحة المعلومات المقدمة.' : 'I consent to the processing of my data for the purpose of reviewing this volunteer application in line with the privacy policy, and I confirm the information provided is accurate.' }}</span>
                    </label>
                    <small v-if="form.errors.consent" class="pd-error pd-field--full">{{ form.errors.consent }}</small>
                    <small v-if="form.errors.opportunity" class="pd-error pd-field--full">{{ form.errors.opportunity }}</small>
                    <div class="pd-field--full pd-form-actions">
                      <button type="submit" :disabled="form.processing" class="pd-btn pd-btn--primary">{{ form.processing ? (ar ? 'جارٍ الإرسال...' : 'Submitting...') : (ar ? 'إرسال الطلب' : 'Submit application') }}</button>
                      <p class="pd-form-note">{{ ar ? 'لا تُطلب أي رسوم. يمكنك طلب حذف بياناتك عبر قنوات التواصل الرسمية.' : 'No fees are requested. You can request deletion of your data through official contact channels.' }}</p>
                    </div>
                  </form>
                </template>
              </article>
            </div>

            <aside class="pd-aside" :aria-label="ar ? 'ملخص الفرصة' : 'Opportunity summary'">
              <div class="pd-card">
                <p class="pd-card__eyebrow">{{ ar ? 'ملخص الفرصة' : 'Opportunity summary' }}</p>
                <dl class="pd-meta">
                  <div v-for="row in summaryRows" :key="row.label" class="pd-meta__row">
                    <dt>{{ row.label }}</dt>
                    <dd>{{ row.value }}</dd>
                  </div>
                </dl>
                <div class="pd-card__status">
                  <span class="pd-badge" :class="record.isOpen ? 'pd-badge--open' : 'pd-badge--closed'">{{ record.isOpen ? t('ui.public.open', ar ? 'مفتوحة' : 'Open') : t('ui.public.closed', ar ? 'مغلقة' : 'Closed') }}</span>
                  <span class="pd-deadline">{{ deadlineLabel }}</span>
                </div>
                <div class="pd-card__actions">
                  <button v-if="record.isOpen" type="button" class="pd-btn pd-btn--primary pd-btn--full" @click="scrollToApply">{{ t('ui.public.apply_now', ar ? 'سجّل اهتمامك' : 'Register interest') }}</button>
                  <Link v-else :href="localPath('contact')" class="pd-btn pd-btn--primary pd-btn--full">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link>
                </div>
                <div class="pd-share">
                  <p class="pd-share__label">{{ t('ui.public.share', ar ? 'مشاركة' : 'Share') }}</p>
                  <div class="pd-share__actions">
                    <button type="button" class="pd-share__btn" @click="copyLink">{{ copied ? t('ui.public.copied', ar ? 'تم النسخ' : 'Copied') : t('ui.public.copy_link', ar ? 'نسخ الرابط' : 'Copy link') }}</button>
                    <a class="pd-share__btn" :href="`https://wa.me/?text=${encodeURIComponent((record.title || '') + ' ' + shareUrl)}`" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                  </div>
                </div>
              </div>
            </aside>
          </div>

          <section v-if="otherOpportunities.length" class="pd-related" aria-labelledby="other-opportunities-title">
            <div class="pd-related__head">
              <p class="pd-eyebrow">{{ ar ? 'اكتشف المزيد' : 'Explore more' }}</p>
              <h2 id="other-opportunities-title" class="pd-title">{{ t('ui.public.other_opportunities', ar ? 'فرص أخرى' : 'Other opportunities') }}</h2>
            </div>
            <div class="pd-related__grid">
              <article v-for="item in otherOpportunities" :key="item.id" class="pd-related-card">
                <span class="pd-badge" :class="item.isOpen ? 'pd-badge--open' : 'pd-badge--closed'">{{ item.isOpen ? t('ui.public.open', ar ? 'مفتوحة' : 'Open') : t('ui.public.closed', ar ? 'مغلقة' : 'Closed') }}</span>
                <h3 class="pd-related-card__title"><Link :href="item.url">{{ item.title }}</Link></h3>
                <p v-if="item.summary" class="pd-related-card__summary">{{ item.summary }}</p>
                <p class="pd-related-card__meta">{{ item.location || (ar ? 'غزة' : 'Gaza') }}<span v-if="item.deadline"> · {{ formatDate(item.deadline) }}</span></p>
              </article>
            </div>
          </section>
        </div>
      </section>

      <div v-if="record.isOpen" class="pd-mobile-apply">
        <button type="button" class="pd-btn pd-btn--primary pd-btn--full" @click="scrollToApply">{{ t('ui.public.apply_mobile', ar ? 'قدّم الآن' : 'Apply now') }}</button>
      </div>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
.pd-sec{background:var(--bg,#F1F4F8);padding-bottom:5.5rem}
.pd-flash{margin:0 0 1rem;padding:1rem 1.1rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;color:#065f46;font-weight:700}
.pd-layout{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(290px,.9fr);gap:1.5rem;align-items:start}
.pd-main{display:grid;gap:1.25rem;min-width:0}
.pd-block{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:20px;padding:1.25rem}
.pd-eyebrow{margin:0 0 .45rem;color:var(--accent,#237E7A);font-size:.82rem;font-weight:800}
.pd-title{margin:0 0 .85rem;color:var(--ink,#14213B);font-size:1.25rem;line-height:1.5}
.pd-text{margin:0;color:var(--ink-soft,#4B5873);line-height:1.95}
.pd-text--pre{white-space:pre-line}
.pd-aside{position:sticky;top:calc(var(--header-h,68px) + 20px)}
.pd-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:20px;padding:1.2rem;box-shadow:0 10px 30px rgba(20,33,59,.05)}
.pd-card__eyebrow{margin:0 0 .9rem;color:var(--ink,#14213B);font-weight:800;font-size:1rem}
.pd-meta{margin:0}
.pd-meta__row{display:grid;grid-template-columns:minmax(90px,.9fr) minmax(0,1.3fr);gap:.75rem;padding:.75rem 0;border-top:1px solid #edf0f4}
.pd-meta__row:first-child{border-top:0;padding-top:0}
.pd-meta dt{color:#64748b;font-size:.84rem;font-weight:700}
.pd-meta dd{margin:0;color:var(--ink,#14213B);line-height:1.7;font-size:.92rem}
.pd-card__status{display:flex;flex-wrap:wrap;gap:.65rem;align-items:center;padding-top:1rem;margin-top:.25rem;border-top:1px solid #edf0f4}
.pd-deadline{color:var(--ink-soft,#4B5873);font-size:.86rem;font-weight:700}
.pd-card__actions{margin-top:1rem}
.pd-btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:.75rem 1.1rem;border-radius:12px;border:1px solid transparent;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
.pd-btn--full{width:100%}
.pd-btn--primary{background:var(--accent,#237E7A);color:#fff}
.pd-btn--primary:hover{filter:brightness(.96)}
.pd-btn--primary:disabled{opacity:.7;cursor:default}
.pd-btn--secondary{background:transparent;color:var(--ink,#14213B);border-color:var(--line,#D3DAE6)}
.pd-badge{display:inline-flex;align-items:center;padding:.28rem .7rem;border-radius:999px;font-size:.78rem;font-weight:700;border:1px solid transparent}
.pd-badge--open{background:color-mix(in srgb,#16a34a 14%,var(--surface,#fff));color:color-mix(in srgb,#16a34a 55%,var(--ink,#14213B));border-color:color-mix(in srgb,#16a34a 32%,transparent)}
.pd-badge--closed{background:color-mix(in srgb,var(--ink,#14213B) 8%,var(--surface,#fff));color:var(--ink-soft,#4b5563);border-color:var(--line,#e5e7eb)}
.pd-meta-pill{display:inline-flex;align-items:center;padding:.3rem .75rem;border-radius:999px;background:var(--surface,rgba(255,255,255,.7));color:var(--ink-soft,#4B5873);font-size:.82rem;font-weight:600;border:1px solid var(--line,#D3DAE6)}
.pd-share{margin-top:1rem;padding-top:1rem;border-top:1px solid var(--line,#edf0f4)}
.pd-share__label{margin:0 0 .6rem;color:var(--ink-soft,#64748b);font-size:.84rem;font-weight:700}
.pd-share__actions{display:flex;flex-wrap:wrap;gap:.5rem}
.pd-share__btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:.45rem .75rem;border-radius:10px;border:1px solid var(--line,#D3DAE6);background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit;font-size:.82rem;font-weight:700;text-decoration:none;cursor:pointer}
.pd-form-lead{margin:0 0 1rem;color:var(--ink-soft,#4B5873);line-height:1.8;font-size:.92rem}
.pd-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem}
.pd-field{display:grid;gap:.35rem}
.pd-field span{font-weight:700;color:var(--ink,#14213B);font-size:.9rem}
.pd-field--full{grid-column:1 / -1}
.pd-input{width:100%;min-height:48px;padding:.75rem .85rem;border:1px solid var(--line,#d1d5db);border-radius:10px;background:var(--surface,#fff);color:var(--ink,#14213B);font:inherit}
.pd-input:focus{outline:none;border-color:var(--accent,#237E7A);box-shadow:0 0 0 4px color-mix(in srgb,var(--accent,#237E7A) 12%,transparent)}
.pd-input--area{min-height:140px;resize:vertical}
.pd-consent{display:flex;gap:.65rem;align-items:flex-start;line-height:1.75;font-size:.9rem;color:var(--ink-soft,#4B5873)}
.pd-consent input{margin-top:.25rem;width:18px;height:18px;flex:none}
.pd-error{color:#b91c1c;font-size:.82rem;line-height:1.6}
.pd-form-actions{display:flex;gap:1rem;align-items:center;flex-wrap:wrap}
.pd-form-note{margin:0;color:var(--ink-soft,#64748b);font-size:.8rem;line-height:1.7;max-width:50ch}
.pd-closed-note{padding:1rem;background:var(--bg,#f9fafb);border:1px solid var(--line,#e5e7eb);border-radius:12px;color:var(--ink-soft,#4B5873);line-height:1.8}
.pd-related{margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--line,#D3DAE6)}
.pd-related__head{margin-bottom:1rem}
.pd-related__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem}
.pd-related-card{background:var(--surface,#fff);border:1px solid var(--line,#D3DAE6);border-radius:16px;padding:1rem;display:grid;gap:.6rem;align-content:start}
.pd-related-card__title{margin:0;font-size:1rem;line-height:1.65;color:var(--ink,#14213B)}
.pd-related-card__title a{color:inherit;text-decoration:none}
.pd-related-card__title a:hover{color:var(--accent,#237E7A)}
.pd-related-card__summary{margin:0;color:var(--ink-soft,#4B5873);line-height:1.8;font-size:.9rem}
.pd-related-card__meta{margin:0;color:var(--ink-soft,#64748b);font-size:.82rem}
.pd-mobile-apply{display:none}
@media (max-width: 980px){
  .pd-layout{grid-template-columns:1fr}
  .pd-aside{position:static}
}
@media (max-width: 720px){
  .pd-form{grid-template-columns:1fr}
  .pd-field--full{grid-column:auto}
  .pd-mobile-apply{display:block;position:fixed;inset-inline:0;bottom:0;padding:.75rem max(16px,env(safe-area-inset-right,0px)) calc(.75rem + env(safe-area-inset-bottom,0px)) max(16px,env(safe-area-inset-left,0px));background:color-mix(in srgb,var(--surface,#fff) 94%,transparent);backdrop-filter:blur(10px);border-top:1px solid var(--line,#D3DAE6);z-index:40}
  .pd-sec{padding-bottom:7rem}
}
</style>
