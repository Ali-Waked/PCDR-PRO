<script setup>
import { computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  application: { type: Object, required: true },
  statuses: { type: Array, default: () => [] },
  can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)

const form = useForm({
  status: props.application.status,
  internalNote: props.application.internalNote || '',
})

function submit() {
  form.patch(localPath(`cms/volunteer-applications/${props.application.id}`), { preserveScroll: true })
}

function destroy() {
  if (!confirm(t('حذف هذا الطلب نهائياً؟', 'Delete this application permanently?'))) return
  router.delete(localPath(`cms/volunteer-applications/${props.application.id}`))
}

const rows = computed(() => [
  { label: t('الاسم', 'Name'), value: props.application.fullName },
  { label: t('البريد الإلكتروني', 'Email'), value: props.application.email, ltr: true },
  { label: t('الهاتف', 'Phone'), value: props.application.phone, ltr: true },
  { label: t('المدينة', 'City'), value: props.application.city },
  { label: t('الفئة العمرية', 'Age group'), value: props.application.ageGroup },
  { label: t('الجاهزية', 'Availability'), value: props.application.availability },
  { label: t('الفرصة', 'Opportunity'), value: props.application.opportunity },
  { label: t('لغة الطلب', 'Application language'), value: props.application.locale },
  { label: t('تاريخ الموافقة', 'Consent date'), value: props.application.consentAt },
  { label: t('تاريخ التقديم', 'Submitted at'), value: props.application.createdAt },
  { label: t('آخر مراجعة', 'Reviewed at'), value: props.application.reviewedAt },
  { label: t('المراجع', 'Reviewer'), value: props.application.reviewer },
])
</script>

<template>
  <CmsDashboardLayout :title="t('تفاصيل طلب التطوع', 'Volunteer Application Details')">
    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:1rem;">
      <Link :href="localPath('cms/volunteer-applications')" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ t('رجوع إلى الطلبات', 'Back to applications') }}</Link>
      <button v-if="can.delete" type="button" @click="destroy" style="background:none;border:none;color:#b91c1c;font-weight:700;cursor:pointer;">{{ t('حذف الطلب', 'Delete application') }}</button>
    </div>

    <div style="display:grid;grid-template-columns:minmax(0,2fr) minmax(260px,1fr);gap:1rem;align-items:start;">
      <section style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1.1rem;">
        <h2 style="margin:0 0 .9rem;color:#3E5172;font-size:1.05rem;">{{ t('بيانات مقدم الطلب', 'Applicant details') }}</h2>
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem;margin:0;">
          <div v-for="row in rows" :key="row.label" style="display:grid;gap:2px;">
            <dt style="font-size:.78rem;color:#6b7280;font-weight:700;">{{ row.label }}</dt>
            <dd style="margin:0;color:#111827;" :dir="row.ltr ? 'ltr' : undefined">{{ row.value || '—' }}</dd>
          </div>
        </dl>

        <h3 style="margin:1.2rem 0 .5rem;color:#3E5172;font-size:.98rem;">{{ t('الدافع', 'Motivation') }}</h3>
        <p style="margin:0;white-space:pre-line;line-height:1.8;color:#374151;">{{ application.motivation }}</p>

        <p style="margin:1rem 0 0;font-size:.8rem;color:#6b7280;">
          {{ t('المرجع:', 'Reference:') }} <span dir="ltr" style="font-family:ui-monospace, monospace;">{{ application.reference }}</span>
        </p>
      </section>

      <section style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1.1rem;">
        <h2 style="margin:0 0 .75rem;color:#3E5172;font-size:1.05rem;">{{ t('المراجعة الإدارية', 'Administrative review') }}</h2>
        <form style="display:grid;gap:.75rem;" @submit.prevent="submit">
          <label style="display:grid;gap:4px;">
            <span style="font-size:.85rem;color:#374151;font-weight:700;">{{ t('الحالة', 'Status') }}</span>
            <select v-model="form.status" :disabled="!can.update" style="padding:.55rem .7rem;border:1px solid #d1d5db;border-radius:8px;">
              <option v-for="option in statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
          </label>
          <label style="display:grid;gap:4px;">
            <span style="font-size:.85rem;color:#374151;font-weight:700;">{{ t('ملاحظة داخلية', 'Internal note') }}</span>
            <textarea v-model="form.internalNote" :disabled="!can.update" rows="6" style="padding:.55rem .7rem;border:1px solid #d1d5db;border-radius:8px;resize:vertical;" />
          </label>
          <button v-if="can.update" type="submit" :disabled="form.processing" style="padding:.6rem 1rem;border-radius:8px;border:none;background:#3E5172;color:#fff;font-weight:700;cursor:pointer;">{{ t('حفظ المراجعة', 'Save review') }}</button>
          <span v-if="form.recentlySuccessful" style="color:#047857;font-weight:700;font-size:.85rem;">{{ t('تم الحفظ', 'Saved') }}</span>
        </form>
        <p style="margin:1rem 0 0;font-size:.78rem;color:#6b7280;line-height:1.6;">{{ t('الملاحظات الداخلية لا تظهر لمقدم الطلب.', 'Internal notes are not shown to the applicant.') }}</p>
      </section>
    </div>
  </CmsDashboardLayout>
</template>
