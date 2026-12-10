<script setup>
import { computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import PageHeader from '../../../Components/Dashboard/PageHeader.vue'
import FormSection from '../../../Components/Dashboard/FormSection.vue'
import SelectField from '../../../Components/Ui/SelectField.vue'
import FormToggleRow from '../../../Components/Ui/FormToggleRow.vue'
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

const { locale, localPath, t } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const tr = (ar, en) => (isAr.value ? ar : en)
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
const jsonPlaceholder = '{"type":"FeatureCollection","features":[]}'

function fieldLabel(field) {
  return field?.label?.[locale.value] || field?.label?.ar || field?.key
}

function optionLabel(option) {
  return option?.label?.[locale.value] || option?.label?.ar || option?.value
}

function errorFor(key) {
  return form.errors?.[key]
}

function selectOptions(field) {
  const opts = (field.options || []).map((option) => ({
    value: option.value,
    label: optionLabel(option),
  }))
  if (!opts.length) {
    return [{ value: '', label: tr('لا توجد خيارات متاحة', 'No options available'), disabled: true }]
  }
  return opts
}

const breadcrumb = computed(() => [
  { label: t('ui.cms_goals_page.breadcrumb'), href: localPath('cms') },
  { label: pageTitle.value, href: localPath(props.path) },
  { label: isEdit.value ? tr('تعديل', 'Edit') : tr('إضافة جديد', 'Add new') },
])

const errorMessages = computed(() => Object.values(form.errors || {}).filter(Boolean))

function submit() {
  if (isEdit.value) {
    form.put(localPath(`${props.path}/${props.record.id}`), { preserveScroll: true })
  } else {
    form.post(localPath(props.path), { preserveScroll: true })
  }
}
</script>

<template>
  <CmsDashboardLayout :title="pageTitle">
    <div class="pc-stack pcdr-enter">
      <PageHeader
        :title="isEdit ? `${tr('تعديل', 'Edit')}: ${form.translations?.[locale]?.title || pageTitle}` : `${tr('إضافة جديد', 'Add new')} — ${pageTitle}`"
        :breadcrumb="breadcrumb"
      >
        <template #actions>
          <Link :href="localPath(path)" class="pc-btn pc-btn--secondary">{{ tr('رجوع', 'Back') }}</Link>
        </template>
      </PageHeader>

      <form class="pc-stack" @submit.prevent="submit">
        <div v-if="errorMessages.length" class="pc-alert pc-alert--danger" role="alert" aria-live="assertive">
          <p class="pc-alert__title">{{ tr('يرجى مراجعة الحقول المطلوبة.', 'Please review the required fields.') }}</p>
          <ul style="margin: 8px 0 0; padding-inline-start: 18px;">
            <li v-for="(msg, idx) in errorMessages" :key="idx">{{ msg }}</li>
          </ul>
        </div>

        <FormSection :title="tr('بيانات السجل', 'Record details')" :description="tr('أكمل الحقول الأساسية ثم احفظ.', 'Complete the main fields, then save.')">
          <div class="pc-form-grid pc-form-grid--2">
            <template v-for="field in fields" :key="field.key">
              <div v-if="field.type === 'checkbox'" class="pc-field">
                <FormToggleRow
                  :model-value="Boolean(form[field.key])"
                  :label="fieldLabel(field)"
                  :hint="field.help ? (field.help[locale] || field.help.ar || '') : ''"
                  @update:model-value="form[field.key] = $event"
                />
                <p v-if="errorFor(field.key)" class="pc-field__error">{{ errorFor(field.key) }}</p>
              </div>

              <div v-else-if="field.type === 'select'" class="pc-field">
                <SelectField
                  :model-value="form[field.key] ?? ''"
                  :name="field.key"
                  :label="fieldLabel(field)"
                  :options="selectOptions(field)"
                  :required="Boolean(field.required)"
                  :placeholder="tr('اختر', 'Select')"
                  :error="errorFor(field.key) || ''"
                  @update:model-value="form[field.key] = $event"
                />
              </div>

              <label v-else-if="field.type === 'textarea' || field.type === 'json'" class="pc-field" :class="{ 'pc-field--full': field.type === 'json' }">
                <span class="pc-field__label">
                  {{ fieldLabel(field) }}
                  <span v-if="field.required" class="pc-field__required" aria-hidden="true">*</span>
                </span>
                <textarea
                  v-model="form[field.key]"
                  class="pc-textarea"
                  :rows="field.type === 'json' ? 8 : 4"
                  :dir="field.type === 'json' ? 'ltr' : undefined"
                  :spellcheck="field.type === 'json' ? 'false' : undefined"
                  :placeholder="field.type === 'json' ? '{&quot;type&quot;:&quot;FeatureCollection&quot;,&quot;features&quot;:[]}' : ''" 
                />
                <span v-if="field.help" class="pc-field__hint">{{ field.help[locale] || field.help.ar }}</span>
                <span v-if="errorFor(field.key)" class="pc-field__error">{{ errorFor(field.key) }}</span>
              </label>

              <label v-else class="pc-field">
                <span class="pc-field__label">
                  {{ fieldLabel(field) }}
                  <span v-if="field.required" class="pc-field__required" aria-hidden="true">*</span>
                </span>
                <input
                  v-model="form[field.key]"
                  class="pc-input"
                  :type="field.type === 'number' ? 'number' : field.type === 'date' ? 'date' : field.type === 'email' ? 'email' : field.type === 'url' ? 'url' : 'text'"
                  :dir="field.type === 'url' || field.type === 'email' ? 'ltr' : undefined"
                  :min="field.type === 'number' ? 0 : undefined"
                  :maxlength="field.max || undefined"
                >
                <span v-if="field.help" class="pc-field__hint">{{ field.help[locale] || field.help.ar }}</span>
                <span v-if="errorFor(field.key)" class="pc-field__error">{{ errorFor(field.key) }}</span>
              </label>
            </template>
          </div>

          <p v-if="isPublished" class="pc-field__hint" style="margin-top: 12px;">
            {{ tr('سيظهر هذا السجل للعامة فقط إذا كان محدداً كعام. تأكد من اعتماد المحتوى قبل النشر.', 'This record appears publicly only when marked public. Confirm the content is approved before publishing.') }}
          </p>
        </FormSection>

        <FormSection
          v-for="code in locales"
          :key="code"
          :title="code === 'ar' ? tr('المحتوى العربي', 'Arabic content') : tr('المحتوى الإنجليزي', 'English content')"
          :description="code === 'ar' ? tr('أدخل النص العربي.', 'Enter Arabic content.') : tr('أدخل النص الإنجليزي.', 'Enter English content.')"
        >
          <div class="pc-stack">
            <label class="pc-field">
              <span class="pc-field__label">
                {{ fieldLabel(translationFields[0]) }}
                <span class="pc-field__required" aria-hidden="true">*</span>
              </span>
              <input v-model="form.translations[code].title" class="pc-input" type="text">
              <span v-if="errorFor(`translations.${code}.title`)" class="pc-field__error">{{ errorFor(`translations.${code}.title`) }}</span>
            </label>

            <label
              v-for="field in translationFields.filter((item) => item.key !== 'title')"
              :key="field.key"
              class="pc-field"
            >
              <span class="pc-field__label">{{ fieldLabel(field) }}</span>
              <textarea
                v-if="field.type === 'textarea'"
                v-model="form.translations[code][field.key]"
                class="pc-textarea"
                rows="3"
              />
              <input
                v-else
                v-model="form.translations[code][field.key]"
                class="pc-input"
                :type="field.type === 'url' ? 'url' : 'text'"
                :dir="field.key === 'slug' || field.type === 'url' ? 'ltr' : undefined"
                :maxlength="field.max || undefined"
              >
              <span v-if="errorFor(`translations.${code}.${field.key}`)" class="pc-field__error">{{ errorFor(`translations.${code}.${field.key}`) }}</span>
            </label>
          </div>
        </FormSection>

        <div class="pc-form-actions">
          <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing">
            {{ form.processing ? tr('جارٍ الحفظ...', 'Saving...') : tr('حفظ', 'Save') }}
          </button>
          <Link :href="localPath(path)" class="pc-btn pc-btn--secondary">{{ tr('إلغاء', 'Cancel') }}</Link>
          <span v-if="form.isDirty" class="pc-field__hint">{{ tr('توجد تغييرات غير محفوظة.', 'You have unsaved changes.') }}</span>
          <span v-if="form.recentlySuccessful" class="pc-save-indicator is-saved">{{ tr('تم الحفظ', 'Saved') }}</span>
        </div>
      </form>
    </div>
  </CmsDashboardLayout>
</template>
