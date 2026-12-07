<script setup>
import { computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  title: { type: Object, default: () => ({ ar: '', en: '' }) },
  path: { type: String, required: true },
  record: { type: Object, required: true },
  fields: { type: Array, default: () => [] },
  translationFields: { type: Array, default: () => [] },
  locales: { type: Array, default: () => ['ar', 'en'] },
  options: { type: Object, default: () => ({}) },
  can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const isEdit = computed(() => !!props.record?.id)
const pageTitle = computed(() => props.title?.[locale.value] || props.title?.ar || '')

function initialValue(field) {
  const value = props.record?.[field.key]
  if (value !== null && value !== undefined) return value
  if (field.type === 'checkbox') return !!field.default
  return field.default ?? ''
}

function initialTranslations() {
  const result = {}
  for (const code of props.locales) {
    result[code] = {}
    for (const field of props.translationFields) {
      result[code][field.key] = props.record?.translations?.[code]?.[field.key] ?? ''
    }
  }
  return result
}

const form = useForm({
  ...Object.fromEntries(props.fields.map((field) => [field.key, initialValue(field)])),
  translations: initialTranslations(),
})

const isPublished = computed(() => form.status === 'published')

function fieldLabel(field) {
  return field?.label?.[locale.value] || field?.label?.ar || field?.key
}

function optionLabel(option) {
  return option?.label?.[locale.value] || option?.label?.ar || option?.value
}

function errorFor(key) {
  return form.errors?.[key]
}

function submit() {
  if (isEdit.value) {
    form.put(localPath(`${props.path}/${props.record.id}`))
  } else {
    form.post(localPath(props.path))
  }
}
</script>

<template>
  <CmsDashboardLayout :title="pageTitle">
    <form class="pc-stack" style="display:grid;gap:1rem;" @submit.prevent="submit">
      <section style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1.1rem;">
        <header style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:.85rem;">
          <h2 style="margin:0;color:#3E5172;font-size:1.1rem;">{{ isEdit ? t('تعديل السجل', 'Edit record') : t('إضافة سجل جديد', 'Create record') }}</h2>
          <Link :href="localPath(path)" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ t('رجوع', 'Back') }}</Link>
        </header>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;">
          <label v-for="field in fields" :key="field.key" style="display:grid;gap:6px;align-content:start;">
            <span style="font-weight:700;color:#374151;">
              {{ fieldLabel(field) }}
              <span v-if="field.required" aria-hidden="true" style="color:#b91c1c;">*</span>
            </span>

            <select v-if="field.type === 'select'" v-model="form[field.key]" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
              <option value="">{{ t('اختر', 'Select') }}</option>
              <option v-for="option in field.options" :key="option.value" :value="option.value">{{ optionLabel(option) }}</option>
            </select>

            <textarea
              v-else-if="field.type === 'textarea'"
              v-model="form[field.key]"
              rows="4"
              style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;resize:vertical;"
            />

            <textarea
              v-else-if="field.type === 'json'"
              v-model="form[field.key]"
              rows="8"
              dir="ltr"
              spellcheck="false"
              placeholder='{"type":"FeatureCollection","features":[]}'
              style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;resize:vertical;font-family:ui-monospace, SFMono-Regular, Menlo, monospace;font-size:.85rem;"
            />

            <input
              v-else-if="field.type === 'checkbox'"
              v-model="form[field.key]"
              type="checkbox"
              style="width:18px;height:18px;"
            >

            <input
              v-else
              v-model="form[field.key]"
              :type="field.type === 'number' ? 'number' : field.type === 'date' ? 'date' : field.type === 'email' ? 'email' : field.type === 'url' ? 'url' : 'text'"
              :dir="field.type === 'url' || field.type === 'email' ? 'ltr' : undefined"
              :min="field.type === 'number' ? 0 : undefined"
              :maxlength="field.max || undefined"
              style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;"
            >

            <small v-if="field.help" style="color:#6b7280;line-height:1.5;">{{ field.help[locale] || field.help.ar }}</small>
            <small v-if="errorFor(field.key)" style="color:#b91c1c;">{{ errorFor(field.key) }}</small>
          </label>
        </div>

        <p v-if="isPublished" style="margin:.9rem 0 0;color:#6b7280;font-size:.85rem;">
          {{ t('سيظهر هذا السجل للعامة فقط إذا كان محدداً كعام. تأكد من اعتماد المحتوى قبل النشر.', 'This record appears publicly only when marked public. Confirm the content is approved before publishing.') }}
        </p>
      </section>

      <section
        v-for="code in locales"
        :key="code"
        style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1.1rem;display:grid;gap:10px;"
      >
        <h3 style="margin:0;color:#3E5172;font-size:1rem;">{{ code === 'ar' ? t('المحتوى العربي', 'Arabic content') : t('المحتوى الإنجليزي', 'English content') }}</h3>

        <label style="display:grid;gap:6px;">
          <span style="font-weight:700;color:#374151;">{{ fieldLabel(translationFields[0]) }} <span aria-hidden="true" style="color:#b91c1c;">*</span></span>
          <input v-model="form.translations[code].title" type="text" style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;">
          <small v-if="errorFor(`translations.${code}.title`)" style="color:#b91c1c;">{{ errorFor(`translations.${code}.title`) }}</small>
        </label>

        <label
          v-for="field in translationFields.filter((item) => item.key !== 'title')"
          :key="field.key"
          style="display:grid;gap:6px;"
        >
          <span style="font-weight:700;color:#374151;">{{ fieldLabel(field) }}</span>
          <textarea
            v-if="field.type === 'textarea'"
            v-model="form.translations[code][field.key]"
            rows="3"
            style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;resize:vertical;"
          />
          <input
            v-else
            v-model="form.translations[code][field.key]"
            :type="field.type === 'url' ? 'url' : 'text'"
            :dir="field.key === 'slug' ? 'ltr' : undefined"
            :maxlength="field.max || undefined"
            style="padding:.55rem .65rem;border:1px solid #d1d5db;border-radius:8px;"
          >
          <small v-if="errorFor(`translations.${code}.${field.key}`)" style="color:#b91c1c;">{{ errorFor(`translations.${code}.${field.key}`) }}</small>
        </label>
      </section>

      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <button
          type="submit"
          :disabled="form.processing"
          style="padding:.7rem 1.2rem;border-radius:10px;border:none;background:#3E5172;color:#fff;font-weight:700;cursor:pointer;"
        >
          {{ t('حفظ', 'Save') }}
        </button>
        <Link :href="localPath(path)" style="color:#6b7280;font-weight:700;text-decoration:none;">{{ t('إلغاء', 'Cancel') }}</Link>
        <span v-if="form.recentlySuccessful" style="color:#047857;font-weight:700;">{{ t('تم الحفظ', 'Saved') }}</span>
      </div>

      <p v-if="form.hasErrors" style="color:#b91c1c;margin:0;">{{ t('يرجى مراجعة الحقول المطلوبة.', 'Please review the required fields.') }}</p>
    </form>
  </CmsDashboardLayout>
</template>
