<script setup>
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import FormSection from '../../../Components/Dashboard/FormSection.vue'
import SelectField from '../../../Components/Ui/SelectField.vue'
import FormToggleRow from '../../../Components/Ui/FormToggleRow.vue'
import MediaPickerModal from '../../../Components/Cms/MediaPickerModal.vue'
import PublicUrlField from '../../../Components/Cms/PublicUrlField.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  publication: { type: Object, default: null },
  publicPath: { type: String, default: '' },
  types: { type: Array, default: () => [] },
  statuses: { type: Array, default: () => [] },
  mediaPickerUrl: { type: String, default: '' },
})

const { locale, localPath, t } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const tr = (ar, en) => (isAr.value ? ar : en)
const isEdit = computed(() => !!props.publication?.id)
const activeLocale = ref(locale.value === 'en' ? 'en' : 'ar')

const coverMedia = ref(props.publication?.coverMedia || null)
const fileMedia = ref(props.publication?.fileMedia || null)
const pickerOpen = ref(false)
const pickerAccept = ref('image')
const pickerTarget = ref('cover')

const pickerSelected = computed(() => {
  const current = pickerTarget.value === 'cover' ? coverMedia.value : fileMedia.value
  return current?.id ? [current] : []
})

const form = useForm({
  type: props.publication?.type || 'general',
  status: props.publication?.status || 'draft',
  publicationDate: props.publication?.publicationDate || '',
  dataSourceDate: props.publication?.dataSourceDate || '',
  sourceName: props.publication?.sourceName || '',
  authorName: props.publication?.authorName || '',
  geographicScope: props.publication?.geographicScope || '',
  isFeatured: !!props.publication?.isFeatured,
  isPublic: props.publication?.isPublic ?? false,
  displayOrder: props.publication?.displayOrder ?? 0,
  coverMediaId: props.publication?.coverMediaId || null,
  fileMediaId: props.publication?.fileMediaId || null,
  safetyReviewNotes: props.publication?.safetyReviewNotes || '',
  safetyConfirmed: false,
  ar: {
    title: props.publication?.translations?.ar?.title || '',
    slug: props.publication?.translations?.ar?.slug || '',
    summary: props.publication?.translations?.ar?.summary || '',
    body: props.publication?.translations?.ar?.body || '',
    externalUrl: props.publication?.translations?.ar?.externalUrl || '',
    fileLabel: props.publication?.translations?.ar?.fileLabel || '',
    metaTitle: props.publication?.translations?.ar?.metaTitle || '',
    metaDescription: props.publication?.translations?.ar?.metaDescription || '',
  },
  en: {
    title: props.publication?.translations?.en?.title || '',
    slug: props.publication?.translations?.en?.slug || '',
    summary: props.publication?.translations?.en?.summary || '',
    body: props.publication?.translations?.en?.body || '',
    externalUrl: props.publication?.translations?.en?.externalUrl || '',
    fileLabel: props.publication?.translations?.en?.fileLabel || '',
    metaTitle: props.publication?.translations?.en?.metaTitle || '',
    metaDescription: props.publication?.translations?.en?.metaDescription || '',
  },
})

const typeOptions = computed(() => (props.types || []).map((opt) => ({ value: opt.value, label: opt.label || opt.value })))
const statusOptions = computed(() => (props.statuses || []).map((opt) => ({ value: opt.value, label: opt.label || opt.value })))

const sharedSlug = computed({
  get: () => form[locale.value]?.slug || form.en?.slug || form.ar?.slug || '',
  set: (value) => {
    form.ar.slug = value
    form.en.slug = value
  },
})

const titlePair = computed(() => ({
  ar: form.ar?.title || '',
  en: form.en?.title || '',
}))

const slugErrors = computed(() => ({
  ar: form.errors?.['ar.slug'] || '',
  en: form.errors?.['en.slug'] || '',
}))

const breadcrumb = computed(() => [
  { label: t('ui.cms_goals_page.breadcrumb'), href: localPath('cms') },
  { label: tr('المنشورات والتقارير', 'Publications & Reports'), href: localPath('cms/publications') },
  { label: isEdit.value ? tr('تعديل', 'Edit') : tr('إضافة جديد', 'Add new') },
])

const errorMessages = computed(() => Object.values(form.errors || {}).filter(Boolean))

function openPicker(target) {
  pickerTarget.value = target
  pickerAccept.value = target === 'cover' ? 'image' : 'document'
  pickerOpen.value = true
}

function onMediaSelect(item) {
  if (!item?.id) return
  if (pickerTarget.value === 'cover') {
    coverMedia.value = item
    form.coverMediaId = item.id
  } else {
    fileMedia.value = item
    form.fileMediaId = item.id
  }
  pickerOpen.value = false
}

function clearMedia(target) {
  if (target === 'cover') {
    coverMedia.value = null
    form.coverMediaId = null
  } else {
    fileMedia.value = null
    form.fileMediaId = null
  }
}

function submit() {
  if (isEdit.value) {
    form.put(localPath(`cms/publications/${props.publication.id}`), { preserveScroll: true })
  } else {
    form.post(localPath('cms/publications'), { preserveScroll: true })
  }
}
</script>

<template>
  <CmsDashboardLayout
    :title="isEdit ? tr('تعديل منشور/تقرير', 'Edit publication/report') : tr('إضافة منشور/تقرير', 'Add publication/report')"
    :breadcrumb="breadcrumb"
  >
    <template #actions>
      <Link :href="localPath('cms/publications')" class="pc-btn pc-btn--secondary">
        <UiIcon name="chevronBack" :size="16" />
        <span>{{ tr('رجوع', 'Back') }}</span>
      </Link>
    </template>

    <div class="pc-stack pcdr-enter">
      <form class="pc-form-layout" @submit.prevent="submit">
        <div class="pc-form-layout__main">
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
            :title="tr('بيانات المنشور', 'Publication details')"
            :hint="tr('أكمل البيانات الأساسية ثم احفظ.', 'Complete the main details, then save.')"
          >
            <div class="pc-form-grid pc-form-grid--2">
              <div class="pc-field">
                <SelectField
                  :model-value="form.type"
                  name="type"
                  :label="tr('النوع', 'Type')"
                  :options="typeOptions.length ? typeOptions : [{ value: '', label: tr('لا توجد خيارات متاحة', 'No options available'), disabled: true }]"
                  :error="form.errors.type || ''"
                  @update:model-value="form.type = $event"
                />
              </div>
              <div class="pc-field">
                <SelectField
                  :model-value="form.status"
                  name="status"
                  :label="tr('الحالة', 'Status')"
                  :options="statusOptions.length ? statusOptions : [{ value: '', label: tr('لا توجد خيارات متاحة', 'No options available'), disabled: true }]"
                  :error="form.errors.status || ''"
                  @update:model-value="form.status = $event"
                />
              </div>
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('تاريخ النشر', 'Publication date') }}</span>
                <input v-model="form.publicationDate" class="pc-input" type="date">
                <span v-if="form.errors.publicationDate" class="pc-field__error">{{ form.errors.publicationDate }}</span>
              </label>
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('تاريخ مصدر البيانات/التحديث', 'Data source/update date') }}</span>
                <input v-model="form.dataSourceDate" class="pc-input" type="date">
                <span v-if="form.errors.dataSourceDate" class="pc-field__error">{{ form.errors.dataSourceDate }}</span>
              </label>
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('الترتيب', 'Display order') }}</span>
                <input v-model.number="form.displayOrder" class="pc-input" type="number" min="0">
              </label>
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('المصدر (مطلوب للنشر العام)', 'Source name (required for public publish)') }}</span>
                <input v-model="form.sourceName" class="pc-input" type="text">
                <span v-if="form.errors.sourceName" class="pc-field__error">{{ form.errors.sourceName }}</span>
              </label>
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('الجهة/المؤلف', 'Author/organization') }}</span>
                <input v-model="form.authorName" class="pc-input" type="text">
              </label>
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('النطاق الجغرافي', 'Geographic scope') }}</span>
                <input v-model="form.geographicScope" class="pc-input" type="text">
              </label>
            </div>
          </FormSection>

          <FormSection
            :title="tr('الوسائط والملفات', 'Media and files')"
            :hint="tr('صورة الغلاف وملف التقرير المرفق.', 'Cover image and the attached report file.')"
          >
            <div class="pc-form-grid pc-form-grid--2">
              <div class="pc-field">
                <span class="pc-field__label">{{ tr('صورة الغلاف', 'Cover image') }}</span>
                <div class="pc-media-pick">
                  <div v-if="coverMedia" class="pc-media-pick__preview">
                    <img v-if="coverMedia.url" :src="coverMedia.url" alt="" style="inline-size: 64px; block-size: 64px; object-fit: cover; border-radius: 8px; border: 1px solid var(--pc-border, #e5e7eb);">
                    <div>
                      <div class="pc-table__title">{{ coverMedia.name || ('#' + coverMedia.id) }}</div>
                      <div class="pc-table__meta">ID: {{ coverMedia.id }}</div>
                    </div>
                  </div>
                  <div class="pc-form-actions" style="padding:0; border:0; margin-top:8px;">
                    <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="openPicker('cover')">{{ tr('اختيار من المكتبة', 'Choose from library') }}</button>
                    <button v-if="form.coverMediaId" type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="clearMedia('cover')">{{ tr('إزالة', 'Remove') }}</button>
                  </div>
                </div>
                <span v-if="form.errors.coverMediaId" class="pc-field__error">{{ form.errors.coverMediaId }}</span>
              </div>

              <div class="pc-field">
                <span class="pc-field__label">{{ tr('ملف التقرير/المرفق (PDF)', 'Report/attachment file (PDF)') }}</span>
                <div class="pc-media-pick">
                  <div v-if="fileMedia" class="pc-stack" style="gap:4px;">
                    <div class="pc-table__title">{{ fileMedia.name || ('#' + fileMedia.id) }}</div>
                    <div class="pc-table__meta">ID: {{ fileMedia.id }}<span v-if="fileMedia.mime"> · {{ fileMedia.mime }}</span></div>
                    <a v-if="fileMedia.url" :href="fileMedia.url" target="_blank" rel="noopener" class="pc-link">{{ tr('معاينة/تنزيل', 'Preview/Download') }}</a>
                  </div>
                  <div class="pc-form-actions" style="padding:0; border:0; margin-top:8px;">
                    <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="openPicker('file')">{{ tr('اختيار ملف من المكتبة', 'Choose file from library') }}</button>
                    <button v-if="form.fileMediaId" type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="clearMedia('file')">{{ tr('إزالة', 'Remove') }}</button>
                  </div>
                  <p class="pc-field__hint" style="margin-top:8px;">{{ tr('ارفع ملف PDF من مكتبة الوسائط أولاً (الوسائط > رفع)، ثم اختره هنا. لن يظهر للعامة إلا بعد نشر التقرير واعتماده.', 'Upload the PDF in Media Library first (Media > Upload), then select it here. It becomes public only after the report is published and approved for public display.') }}</p>
                </div>
                <span v-if="form.errors.fileMediaId" class="pc-field__error">{{ form.errors.fileMediaId }}</span>
              </div>
            </div>
          </FormSection>

          <FormSection
            v-if="publicPath"
            :title="tr('الرابط العام', 'Public URL')"
            :hint="tr('يُستخدم الرابط في صفحة التقارير العامة. يتم إنشاؤه تلقائياً من العنوان ويمكن تخصيصه.', 'Used by the public reports page. It is generated from the title and can be customized.')"
          >
            <PublicUrlField
              v-model="sharedSlug"
              :titles="titlePair"
              :path-prefix="publicPath"
              :active-locale="locale"
              :errors="slugErrors"
              :disabled="form.processing"
            />
          </FormSection>

          <FormSection
            :title="tr('المحتوى', 'Content')"
            :hint="tr('أكمل المحتوى العربي والإنجليزي. العنوان العربي إلزامي.', 'Complete the Arabic and English content. The Arabic title is required.')"
          >
            <template #actions>
              <div class="pc-lang-tabs" role="tablist">
                <button
                  v-for="code in ['ar', 'en']"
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

            <div v-show="activeLocale === 'ar'" class="pc-stack">
              <label class="pc-field">
                <span class="pc-field__label">{{ tr('العنوان (عربي) *', 'Title (Arabic) *') }}</span>
                <input v-model="form.ar.title" class="pc-input" type="text" required>
                <span v-if="form.errors['ar.title']" class="pc-field__error">{{ form.errors['ar.title'] }}</span>
              </label>
              <label class="pc-field"><span class="pc-field__label">{{ tr('الملخص', 'Summary') }}</span><textarea v-model="form.ar.summary" class="pc-textarea" rows="3" /></label>
              <label class="pc-field"><span class="pc-field__label">{{ tr('المحتوى', 'Body') }}</span><textarea v-model="form.ar.body" class="pc-textarea" rows="8" /></label>
              <div class="pc-form-grid pc-form-grid--2">
                <label class="pc-field"><span class="pc-field__label">{{ tr('رابط خارجي', 'External URL') }}</span><input v-model="form.ar.externalUrl" class="pc-input" type="url" dir="ltr"></label>
                <label class="pc-field"><span class="pc-field__label">{{ tr('تسمية الملف', 'File label') }}</span><input v-model="form.ar.fileLabel" class="pc-input" type="text"></label>
              </div>
              <div class="pc-form-grid pc-form-grid--2">
                <label class="pc-field"><span class="pc-field__label">{{ tr('عنوان SEO', 'SEO title') }}</span><input v-model="form.ar.metaTitle" class="pc-input" type="text" maxlength="255"></label>
                <label class="pc-field"><span class="pc-field__label">{{ tr('وصف SEO', 'SEO description') }}</span><input v-model="form.ar.metaDescription" class="pc-input" type="text" maxlength="500"></label>
              </div>
            </div>

            <div v-show="activeLocale === 'en'" class="pc-stack">
              <label class="pc-field"><span class="pc-field__label">{{ tr('العنوان (إنجليزي)', 'Title (English)') }}</span><input v-model="form.en.title" class="pc-input" type="text"></label>
              <label class="pc-field"><span class="pc-field__label">{{ tr('الملخص', 'Summary') }}</span><textarea v-model="form.en.summary" class="pc-textarea" rows="3" /></label>
              <label class="pc-field"><span class="pc-field__label">{{ tr('المحتوى', 'Body') }}</span><textarea v-model="form.en.body" class="pc-textarea" rows="8" /></label>
              <div class="pc-form-grid pc-form-grid--2">
                <label class="pc-field"><span class="pc-field__label">{{ tr('رابط خارجي', 'External URL') }}</span><input v-model="form.en.externalUrl" class="pc-input" type="url" dir="ltr"></label>
                <label class="pc-field"><span class="pc-field__label">{{ tr('تسمية الملف', 'File label') }}</span><input v-model="form.en.fileLabel" class="pc-input" type="text"></label>
              </div>
              <div class="pc-form-grid pc-form-grid--2">
                <label class="pc-field"><span class="pc-field__label">{{ tr('عنوان SEO', 'SEO title') }}</span><input v-model="form.en.metaTitle" class="pc-input" type="text" maxlength="255"></label>
                <label class="pc-field"><span class="pc-field__label">{{ tr('وصف SEO', 'SEO description') }}</span><input v-model="form.en.metaDescription" class="pc-input" type="text" maxlength="500"></label>
              </div>
            </div>
          </FormSection>

          <FormSection
            :title="tr('السلامة والنشر', 'Safety and publishing')"
            :hint="tr('مراجعة السلامة إلزامية قبل النشر العام.', 'The safety review is required before public publishing.')"
          >
            <div class="pc-info-alert" role="note">
              <UiIcon name="shield" :size="18" />
              <div>
                <strong>{{ tr('مراجعة السلامة والنشر الإنساني (إلزامية قبل النشر العام)', 'Humanitarian publication safety review (required before public publishing)') }}</strong>
                <p>{{ tr('تأكد قبل النشر: لا بيانات شخصية/تعريفية، لا مواقع حساسة دقيقة، لا معلومات تشغيلية تعرض الأشخاص للخطر، الصور خالية من دلائل تعريف/مواقع حساسة أو لديها تفويض موثق، وتم التحقق من المصدر والتاريخ.', 'Before publishing: no personal/identifying data, no precise sensitive locations, no operational details that could endanger people, images contain no identifying/sensitive clues or have documented authorization, and source/date are verified.') }}</p>
              </div>
            </div>

            <FormToggleRow
              :model-value="Boolean(form.safetyConfirmed)"
              :label="tr('أؤكد اكتمال مراجعة السلامة والتحقق من المصدر/التاريخ قبل النشر العام.', 'I confirm safety review and source/date verification are complete before public publication.')"
              @update:model-value="form.safetyConfirmed = $event"
            />
            <p v-if="form.errors.safetyConfirmed" class="pc-field__error">{{ form.errors.safetyConfirmed }}</p>

            <label class="pc-field">
              <span class="pc-field__label">{{ tr('ملاحظات المراجعة/حدود البيانات', 'Review notes / data limitations') }}</span>
              <textarea v-model="form.safetyReviewNotes" class="pc-textarea" rows="3" :placeholder="tr('مثال: تم تعميم الموقع الجغرافي، تمت إزالة أي بيانات تعريفية، المصدر موثق.', 'Example: location generalized, identifying data removed, source verified.')"></textarea>
            </label>

            <div class="pc-form-grid pc-form-grid--2">
              <FormToggleRow
                :model-value="Boolean(form.isPublic)"
                :label="tr('معتمد للعرض العام (بعد النشر)', 'Approved for public display (after publish)')"
                :hint="tr('لن يظهر للعامة إلا عند الحالة منشور + موافقة العرض العام + استيفاء بيانات السلامة.', 'Public only when status is Published + public display approved + safety metadata is complete.')"
                @update:model-value="form.isPublic = $event"
              />
              <FormToggleRow
                :model-value="Boolean(form.isFeatured)"
                :label="tr('مميز', 'Featured')"
                @update:model-value="form.isFeatured = $event"
              />
            </div>
          </FormSection>
        </div>

        <aside class="pc-form-layout__aside">
          <FormSection :title="tr('ملخص النشر', 'Publication summary')">
            <dl class="pc-form-summary">
              <div class="pc-form-summary__row">
                <dt>{{ tr('الحالة', 'Status') }}</dt>
                <dd>{{ statusOptions.find((opt) => opt.value === form.status)?.label || form.status }}</dd>
              </div>
              <div class="pc-form-summary__row">
                <dt>{{ tr('النوع', 'Type') }}</dt>
                <dd>{{ typeOptions.find((opt) => opt.value === form.type)?.label || form.type }}</dd>
              </div>
              <div class="pc-form-summary__row">
                <dt>{{ tr('تاريخ النشر', 'Publication date') }}</dt>
                <dd>{{ form.publicationDate || '—' }}</dd>
              </div>
              <div class="pc-form-summary__row">
                <dt>{{ tr('عام', 'Public') }}</dt>
                <dd>{{ form.isPublic ? tr('نعم', 'Yes') : tr('لا', 'No') }}</dd>
              </div>
              <div class="pc-form-summary__row">
                <dt>{{ tr('مميز', 'Featured') }}</dt>
                <dd>{{ form.isFeatured ? tr('نعم', 'Yes') : tr('لا', 'No') }}</dd>
              </div>
              <div class="pc-form-summary__row">
                <dt>{{ tr('الرابط', 'Slug') }}</dt>
                <dd dir="ltr">{{ sharedSlug || '—' }}</dd>
              </div>
            </dl>
          </FormSection>

          <div class="pc-form-layout__actions">
            <span v-if="form.isDirty" class="pc-field__hint">{{ tr('توجد تغييرات غير محفوظة.', 'You have unsaved changes.') }}</span>
            <span v-if="form.recentlySuccessful" class="pc-save-indicator is-saved">{{ tr('تم الحفظ', 'Saved') }}</span>
            <Link :href="localPath('cms/publications')" class="pc-btn pc-btn--secondary">{{ tr('إلغاء', 'Cancel') }}</Link>
            <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing">
              {{ form.processing ? tr('جارٍ الحفظ...', 'Saving...') : tr('حفظ', 'Save') }}
            </button>
          </div>
        </aside>
      </form>
    </div>

    <MediaPickerModal
      :open="pickerOpen"
      :url="mediaPickerUrl"
      :accept="pickerAccept"
      :selected="pickerSelected"
      @close="pickerOpen = false"
      @select="onMediaSelect"
    />
  </CmsDashboardLayout>
</template>
