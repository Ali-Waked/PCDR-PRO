<script setup>
import { computed } from 'vue'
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

const details = computed(() => [
  { label: ar.value ? 'الموقع' : 'Location', value: props.record?.location },
  { label: ar.value ? 'الالتزام الزمني' : 'Commitment', value: props.record?.commitment },
  { label: ar.value ? 'آخر موعد للتقديم' : 'Deadline', value: props.record?.deadline ? formatDate(props.record.deadline) : null },
  { label: ar.value ? 'عدد المقاعد' : 'Slots', value: props.record?.slots },
  { label: ar.value ? 'نوع المشاركة' : 'Mode', value: props.record?.isRemote ? (ar.value ? 'عن بُعد' : 'Remote') : (ar.value ? 'حضوري' : 'On-site') },
].filter((item) => item.value !== null && item.value !== undefined && item.value !== ''))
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
      <PageHero :title="record.title" :eyebrow="ar ? 'فرصة تطوع' : 'Volunteer opportunity'">
        <template #description>{{ record.summary }}</template>
      </PageHero>

      <section class="sec">
        <div class="wrap" style="display:grid;gap:1.5rem;">
          <div role="status" aria-live="polite">
            <p v-if="flashSuccess" style="margin:0;padding:1rem 1.1rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;color:#065f46;font-weight:700;">
              {{ flashSuccess }}
            </p>
          </div>

          <nav :aria-label="ar ? 'مسار التنقل' : 'Breadcrumb'" style="font-size:.9rem;color:#6b7280;">
            <Link :href="localPath('participate')" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'التطوع والمشاركة' : 'Volunteering & Participation' }}</Link>
            <span aria-hidden="true"> / </span>
            <span>{{ record.title }}</span>
          </nav>

          <div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(280px,1fr);gap:1.5rem;align-items:start;" class="volunteer-detail-grid">
            <div style="display:grid;gap:1.25rem;">
              <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center;">
                <span :style="{padding:'.25rem .7rem',borderRadius:'999px',fontSize:'.82rem',fontWeight:700,background: record.isOpen ? '#ecfdf5':'#f3f4f6', color: record.isOpen ? '#065f46':'#374151'}">
                  {{ record.isOpen ? (ar ? 'التقديم مفتوح' : 'Open for applications') : (ar ? 'مغلق' : 'Closed') }}
                </span>
              </div>

              <div v-if="details.length" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.75rem;background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.1rem;">
                <div v-for="item in details" :key="item.label" style="display:grid;gap:2px;">
                  <span style="font-size:.78rem;color:#6b7280;font-weight:700;">{{ item.label }}</span>
                  <span style="color:#3E5172;font-weight:700;">{{ item.value }}</span>
                </div>
              </div>

              <article v-if="record.description" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.25rem;">
                <h2 style="margin:0 0 .6rem;color:#3E5172;font-size:1.05rem;">{{ ar ? 'عن الفرصة' : 'About this opportunity' }}</h2>
                <p style="margin:0;color:#4b5563;line-height:1.85;white-space:pre-line;">{{ record.description }}</p>
              </article>

              <article v-if="record.requirements" style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.25rem;">
                <h2 style="margin:0 0 .6rem;color:#3E5172;font-size:1.05rem;">{{ ar ? 'المتطلبات' : 'Requirements' }}</h2>
                <p style="margin:0;color:#4b5563;line-height:1.85;white-space:pre-line;">{{ record.requirements }}</p>
              </article>

              <p v-if="!record.description && !record.requirements" style="color:#6b7280;background:#fff;border:1px dashed #d8d2c8;border-radius:12px;padding:1rem;">
                {{ ar ? 'سيتم نشر تفاصيل هذه الفرصة عند اعتمادها.' : 'Details for this opportunity will be published once approved.' }}
              </p>
            </div>

            <aside style="background:#fff;border:1px solid #e6e2da;border-radius:16px;padding:1.25rem;">
              <h2 style="margin:0 0 .35rem;color:#3E5172;font-size:1.1rem;">{{ ar ? 'التقديم على الفرصة' : 'Apply for this opportunity' }}</h2>

              <div v-if="!record.isOpen" style="margin-top:.75rem;padding:.85rem;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;color:#374151;line-height:1.7;">
                {{ ar ? 'انتهى موعد التقديم على هذه الفرصة. يمكنك التواصل معنا لمعرفة الفرص المستقبلية.' : 'The application deadline has passed. You can contact us to learn about future opportunities.' }}
              </div>

              <template v-else>
                <p style="margin:0 0 1rem;color:#6b7280;font-size:.88rem;line-height:1.7;">
                  {{ ar ? 'الحقول المعلّمة بـ * مطلوبة. تُستخدم بياناتك لمراجعة طلب التطوع فقط.' : 'Fields marked * are required. Your data is used only to review your volunteer application.' }}
                </p>

                <form style="display:grid;gap:.8rem;" @submit.prevent="submit">
                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'الاسم الكامل' : 'Full name' }} *</span>
                    <input v-model="form.full_name" type="text" required maxlength="120" autocomplete="name" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
                    <small v-if="form.errors.full_name" style="color:#b91c1c;">{{ form.errors.full_name }}</small>
                  </label>

                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'البريد الإلكتروني' : 'Email' }} *</span>
                    <input v-model="form.email" type="email" required maxlength="190" dir="ltr" autocomplete="email" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
                    <small v-if="form.errors.email" style="color:#b91c1c;">{{ form.errors.email }}</small>
                  </label>

                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'رقم الهاتف' : 'Phone' }} *</span>
                    <input v-model="form.phone" type="tel" required maxlength="40" dir="ltr" autocomplete="tel" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
                    <small v-if="form.errors.phone" style="color:#b91c1c;">{{ form.errors.phone }}</small>
                  </label>

                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'المدينة' : 'City' }}</span>
                    <input v-model="form.city" type="text" maxlength="120" autocomplete="address-level2" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
                  </label>

                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'الفئة العمرية' : 'Age group' }}</span>
                    <select v-model="form.age_group" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
                      <option value="">{{ ar ? 'اختر' : 'Select' }}</option>
                      <option v-for="group in ageGroups" :key="group.value" :value="group.value">{{ group.label }}</option>
                    </select>
                  </label>

                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'الجاهزية / الوقت المتاح' : 'Availability' }}</span>
                    <input v-model="form.availability" type="text" maxlength="190" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
                  </label>

                  <label style="display:grid;gap:4px;">
                    <span style="font-weight:700;color:#374151;font-size:.9rem;">{{ ar ? 'لماذا ترغب في التطوع؟' : 'Why do you want to volunteer?' }} *</span>
                    <textarea v-model="form.motivation" required minlength="20" maxlength="5000" rows="5" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;resize:vertical;"></textarea>
                    <small v-if="form.errors.motivation" style="color:#b91c1c;">{{ form.errors.motivation }}</small>
                  </label>

                  <label style="display:flex;gap:.5rem;align-items:flex-start;line-height:1.6;font-size:.88rem;color:#374151;">
                    <input v-model="form.consent" type="checkbox" required style="margin-top:.2rem;width:18px;height:18px;">
                    <span>{{ ar ? 'أوافق على معالجة بياناتي لأغراض مراجعة طلب التطوع وفق سياسة الخصوصية، وأقرّ بصحة المعلومات المقدمة.' : 'I consent to the processing of my data for the purpose of reviewing this volunteer application in line with the privacy policy, and I confirm the information provided is accurate.' }}</span>
                  </label>
                  <small v-if="form.errors.consent" style="color:#b91c1c;">{{ form.errors.consent }}</small>
                  <small v-if="form.errors.opportunity" style="color:#b91c1c;">{{ form.errors.opportunity }}</small>

                  <button type="submit" :disabled="form.processing" style="padding:.7rem 1rem;border-radius:10px;border:none;background:#3E5172;color:#fff;font-weight:700;cursor:pointer;opacity:form.processing ? .7 : 1;">
                    {{ form.processing ? (ar ? 'جارٍ الإرسال...' : 'Submitting...') : (ar ? 'إرسال الطلب' : 'Submit application') }}
                  </button>

                  <p style="margin:0;color:#6b7280;font-size:.78rem;line-height:1.6;">
                    {{ ar ? 'لا تُطلب أي رسوم. لا يتم تخزين عنوان IP. يمكنك طلب حذف بياناتك عبر قنوات التواصل الرسمية.' : 'No fees are requested. Your IP address is not stored. You can request deletion of your data through official contact channels.' }}
                  </p>
                </form>
              </template>

              <Link :href="localPath('contact')" style="display:inline-block;margin-top:1rem;color:#3E5172;font-weight:700;text-decoration:none;">{{ ar ? 'تواصل معنا' : 'Contact us' }}</Link>
            </aside>
          </div>
        </div>
      </section>
    </main>
    <ProPrototypeFooter :sections="[]" :anchor-base="homeUrl" />
  </div>
</template>

<style scoped>
@media (max-width: 900px) {
  .volunteer-detail-grid {
    grid-template-columns: 1fr !important;
  }
}
</style>
