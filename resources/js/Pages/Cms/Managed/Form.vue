<script setup>
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import FormSection from '../../../Components/Dashboard/FormSection.vue'
import SelectField from '../../../Components/Ui/SelectField.vue'
import FormToggleRow from '../../../Components/Ui/FormToggleRow.vue'
import PublicUrlField from '../../../Components/Cms/PublicUrlField.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import GeoJsonMap from '../../../Components/Public/GeoJsonMap.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  title: { type: Object, default: () => ({ ar: '', en: '' }) },
  path: { type: String, required: true },
  record: { type: Object, required: true },
  fields: { type: Array, default: () => [] },
  translationFields: { type: Array, default: () => [] },
  locales: { type: Array, default: () => ['ar', 'en'] },
  publicSlugPath: { type: String, default: '' },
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

const hasPublicSlug = computed(() => props.publicSlugPath !== ''
  && props.translationFields.some((field) => field.key === 'slug'))

const sharedSlug = computed({
  get: () => form.translations?.[locale.value]?.slug
    || form.translations?.en?.slug
    || form.translations?.ar?.slug
    || '',
  set: (value) => {
    for (const code of props.locales) {
      if (form.translations?.[code]) {
        form.translations[code].slug = value
      }
    }
  },
})

const titlePair = computed(() => ({
  ar: form.translations?.ar?.title || '',
  en: form.translations?.en?.title || '',
}))

const slugErrors = computed(() => {
  const errors = {}
  for (const code of props.locales) {
    errors[code] = form.errors?.[`translations.${code}.slug`] || ''
  }
  return errors
})

const isPublished = computed(() => form.status === 'published')
const jsonPlaceholder = '{"type":"FeatureCollection","features":[]}'
const activeLocale = ref(locale.value === 'en' ? 'en' : (props.locales.find((code) => code === 'ar') ?? props.locales[0] ?? 'ar'))

const sectionDefinitions = {
  details: {
    label: { ar: 'التصنيف والبيانات الأساسية', en: 'Category and basic details' },
    hint: { ar: 'اختر التصنيف وأكمل الحقول الأساسية.', en: 'Choose the category and complete the basic fields.' },
  },
  logistics: {
    label: { ar: 'الجدول والموقع', en: 'Schedule and location' },
    hint: { ar: 'الموقع والالتزام الزمني والموعد النهائي وعدد المقاعد.', en: 'Location, commitment, deadline, and available slots.' },
  },
  measurement: {
    label: { ar: 'قياس المؤشر', en: 'Indicator measurement' },
    hint: { ar: 'القيمة والوحدة والفترة والنطاق الجغرافي وتاريخ القياس.', en: 'Value, unit, period, geographic scope, and as-of date.' },
  },
  source: {
    label: { ar: 'المصدر والتحقق', en: 'Source and verification' },
    hint: { ar: 'أضف اسم المصدر ورابطه لدعم موثوقية البيانات.', en: 'Add the source name and link to support data credibility.' },
  },
  publishing: {
    label: { ar: 'النشر والإعدادات', en: 'Publishing and settings' },
    hint: { ar: 'الحالة والترتيب والظهور العام.', en: 'Status, order, and public visibility.' },
  },
  record: {
    label: { ar: 'بيانات السجل', en: 'Record details' },
    hint: { ar: 'أكمل الحقول الأساسية ثم احفظ.', en: 'Complete the main fields, then save.' },
  },
}

const sectionRank = ['details', 'logistics', 'measurement', 'source', 'publishing', 'record']

const fieldGroups = computed(() => {
  const groups = new Map()
  for (const field of props.fields) {
    const key = field.section || 'record'
    if (!groups.has(key)) {
      groups.set(key, [])
    }
    groups.get(key).push(field)
  }

  return [...groups.entries()]
    .sort((a, b) => sectionRank.indexOf(a[0]) - sectionRank.indexOf(b[0]))
    .map(([key, fields]) => ({ key, fields }))
})

function sectionTitle(key) {
  const definition = sectionDefinitions[key] || sectionDefinitions.record
  return definition.label[locale.value] || definition.label.ar
}

function sectionHint(key) {
  const definition = sectionDefinitions[key] || sectionDefinitions.record
  return definition.hint[locale.value] || definition.hint.ar
}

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

function parseGeoJsonPreview(raw) {
  if (typeof raw !== 'string' || !raw.trim()) return null
  try {
    const parsed = JSON.parse(raw)
    return parsed && typeof parsed === 'object' ? parsed : null
  } catch {
    return null
  }
}

const geoJsonPreviewLayer = computed(() => {
  if (!props.fields.some((field) => field.key === 'geojson')) return null
  const geojson = parseGeoJsonPreview(form.geojson)
  if (!geojson) return null
  return {
    title: form.translations?.[locale.value]?.title || form.translations?.ar?.title || tr('معاينة الطبقة', 'Layer preview'),
    description: form.translations?.[locale.value]?.description || '',
    geojson,
    sourceName: form.source_name || '',
    asOfDate: form.as_of_date || '',
    layerType: form.layer_type || '',
    styleColor: form.style_color || '',
    styleOpacity: form.style_opacity,
  }
})

const geoJsonParseError = computed(() => {
  if (!props.fields.some((field) => field.key === 'geojson')) return ''
  const raw = form.geojson
  if (typeof raw !== 'string' || !raw.trim()) return ''
  try {
    JSON.parse(raw)
    return ''
  } catch {
    return tr('صيغة JSON غير صالحة حالياً. أصلحها قبل الحفظ.', 'Invalid JSON right now. Fix it before saving.')
  }
})

function handleGeoJsonFile(event) {
  const file = event?.target?.files?.[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = () => {
    if (typeof reader.result === 'string') {
      form.geojson = reader.result
    }
  }
  reader.readAsText(file)
  // allow re-selecting the same file
  event.target.value = ''
}

function submit() {
  if (isEdit.value) {
    form.put(localPath(`${props.path}/${props.record.id}`), { preserveScroll: true })
  } else {
    form.post(localPath(props.path), { preserveScroll: true })
  }
}
</script>

<template>
  <CmsDashboardLayout
    :title="isEdit ? `${tr('تعديل', 'Edit')}: ${form.translations?.[locale]?.title || pageTitle}` : `${tr('إضافة جديد', 'Add new')} — ${pageTitle}`"
    :breadcrumb="breadcrumb"
  >
    <template #actions>
      <Link :href="localPath(path)" class="pc-btn pc-btn--secondary">
        <UiIcon name="chevronBack" :size="16" />
        <span>{{ tr('رجوع', 'Back') }}</span>
      </Link>
    </template>
    <div class="pc-stack pcdr-enter">

      <form class="pc-stack" @submit.prevent="submit">
        <div v-if="errorMessages.length" class="pc-info-alert" role="alert" aria-live="assertive">
          <UiIcon name="alert" :size="17" />
          <div>
            <strong>{{ tr('يرجى مراجعة الحقول المطلوبة.', 'Please review the required fields.') }}</strong>
            <ul style="margin: 8px 0 0; padding-inline-start: 18px;">
              <li v-for="(msg, idx) in errorMessages" :key="idx">{{ msg }}</li>
            </ul>
          </div>
        </div>

        <FormSection
          v-for="group in fieldGroups"
          :key="group.key"
          :title="sectionTitle(group.key)"
          :hint="sectionHint(group.key)"
        >
          <div class="pc-form-grid pc-form-grid--2">
            <template v-for="field in group.fields" :key="field.key">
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

              <div v-else-if="field.type === 'textarea' || field.type === 'json'" class="pc-field" :class="{ 'pc-field--full': field.type === 'json' }">
                <label class="pc-field__label" :for="`field-${field.key}`">
                  {{ fieldLabel(field) }}
                  <span v-if="field.required" class="pc-field__required" aria-hidden="true">*</span>
                </label>
                <textarea
                  :id="`field-${field.key}`"
                  v-model="form[field.key]"
                  class="pc-textarea"
                  :rows="field.type === 'json' ? 10 : 4"
                  :dir="field.type === 'json' ? 'ltr' : undefined"
                  :spellcheck="field.type === 'json' ? 'false' : undefined"
                  :placeholder="field.type === 'json' ? '{&quot;type&quot;:&quot;FeatureCollection&quot;,&quot;features&quot;:[]}' : ''"
                />
                <div v-if="field.type === 'json' && field.key === 'geojson'" style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;margin-top:.5rem;">
                  <label class="pc-btn pc-btn--secondary" style="cursor:pointer;">
                    <span>{{ tr('رفع ملف GeoJSON', 'Upload GeoJSON file') }}</span>
                    <input type="file" accept=".json,.geojson,application/geo+json,application/json" style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none;" @change="handleGeoJsonFile">
                  </label>
                  <span class="pc-field__hint" style="margin:0;">{{ tr('يمكنك اللصق أو رفع ملف .geojson / .json', 'You can paste or upload a .geojson / .json file') }}</span>
                </div>
                <p v-if="field.key === 'geojson' && geoJsonParseError" class="pc-field__error" role="status">{{ geoJsonParseError }}</p>
                <span v-if="field.help" class="pc-field__hint">{{ field.help[locale] || field.help.ar }}</span>
                <span v-if="errorFor(field.key)" class="pc-field__error">{{ errorFor(field.key) }}</span>

                <div v-if="field.key === 'geojson' && geoJsonPreviewLayer" style="margin-top:.75rem;">
                  <p class="pc-field__label" style="margin-bottom:.5rem;">{{ tr('معاينة حية للطبقة', 'Live layer preview') }}</p>
                  <GeoJsonMap :layer="geoJsonPreviewLayer" :locale="locale" />
                </div>
              </div>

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

          <p v-if="group.key === 'publishing' && isPublished" class="pc-field__hint" style="margin-top: 12px;">
            {{ tr('سيظهر هذا السجل للعامة فقط إذا كان محدداً كعام. تأكد من اعتماد المحتوى قبل النشر.', 'This record appears publicly only when marked public. Confirm the content is approved before publishing.') }}
          </p>
        </FormSection>

        <FormSection
          v-if="hasPublicSlug"
          :title="tr('الرابط العام', 'Public URL')"
          :hint="tr('يُستخدم الرابط في صفحات الموقع العامة. يتم إنشاؤه تلقائياً من العنوان ويمكن تخصيصه.', 'Used by the public site pages. It is generated from the title and can be customized.')"
        >
          <PublicUrlField
            v-model="sharedSlug"
            :titles="titlePair"
            :path-prefix="publicSlugPath"
            :locales="locales"
            :active-locale="locale"
            :errors="slugErrors"
            :disabled="form.processing"
          />
        </FormSection>

        <FormSection
          :title="tr('المحتوى', 'Content')"
          :hint="tr('أكمل المحتوى بكل لغة متاحة. استخدم التبويبات للتنقل بين اللغات.', 'Complete the content for each available locale. Use the tabs to switch languages.')"
        >
          <template #actions>
            <div class="pc-lang-tabs" role="tablist">
              <button
                v-for="code in locales"
                :key="code"
                type="button"
                role="tab"
                class="pc-lang-tab"
                :class="{ 'is-active': activeLocale === code }"
                :aria-selected="activeLocale === code"
                @click="activeLocale = code"
              >
                {{ code === 'ar' ? tr('العربية', 'Arabic') : tr('الإنجليزية', 'English') }}
              </button>
            </div>
          </template>

          <div
            v-for="code in locales"
            v-show="activeLocale === code"
            :key="code"
            class="pc-stack"
          >
            <label class="pc-field">
              <span class="pc-field__label">
                {{ fieldLabel(translationFields[0]) }}
                <span class="pc-field__required" aria-hidden="true">*</span>
              </span>
              <input v-model="form.translations[code].title" class="pc-input" type="text">
              <span v-if="errorFor(`translations.${code}.title`)" class="pc-field__error">{{ errorFor(`translations.${code}.title`) }}</span>
            </label>

            <label
              v-for="field in translationFields.filter((item) => item.key !== 'title' && item.key !== 'slug')"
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

        <div class="pc-form-actions pc-form-layout__actions">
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
