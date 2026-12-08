<script setup>
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import MediaPickerModal from '../../../Components/Cms/MediaPickerModal.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  publication: { type: Object, default: null },
  types: { type: Array, default: () => [] },
  statuses: { type: Array, default: () => [] },
  mediaPickerUrl: { type: String, default: '' },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const isEdit = computed(() => !!props.publication?.id)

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
    form.put(localPath(`cms/publications/${props.publication.id}`))
  } else {
    form.post(localPath('cms/publications'))
  }
}

const inputStyle = 'width:100%;padding:.7rem .85rem;border:1px solid #d1d5db;border-radius:10px;background:#fff;'
const labelStyle = 'display:block;font-size:.85rem;font-weight:700;color:#374151;margin-bottom:.35rem;'
const pickBtn = 'padding:.55rem .85rem;border-radius:8px;border:1px solid #3E5172;background:#fff;color:#3E5172;font-weight:700;cursor:pointer;'
const clearBtn = 'padding:.55rem .85rem;border-radius:8px;border:1px solid #fecaca;background:#fff;color:#b91c1c;font-weight:700;cursor:pointer;'
</script>

<template>
  <CmsDashboardLayout :title="isEdit ? t('تعديل منشور/تقرير', 'Edit publication/report') : t('إضافة منشور/تقرير', 'Add publication/report')">
    <form @submit.prevent="submit" style="display:grid;gap:1rem;max-width:1100px;">
      <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1rem;display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
        <div>
          <label :style="labelStyle">{{ t('النوع', 'Type') }}</label>
          <select v-model="form.type" :style="inputStyle">
            <option v-for="opt in types" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
          </select>
          <div v-if="form.errors.type" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors.type }}</div>
        </div>
        <div>
          <label :style="labelStyle">{{ t('الحالة', 'Status') }}</label>
          <select v-model="form.status" :style="inputStyle">
            <option v-for="opt in statuses" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
          </select>
        </div>
        <div>
          <label :style="labelStyle">{{ t('تاريخ النشر', 'Publication date') }}</label>
          <input v-model="form.publicationDate" type="date" :style="inputStyle">
          <div v-if="form.errors.publicationDate" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors.publicationDate }}</div>
        </div>
        <div>
          <label :style="labelStyle">{{ t('تاريخ مصدر البيانات/التحديث', 'Data source/update date') }}</label>
          <input v-model="form.dataSourceDate" type="date" :style="inputStyle">
          <div v-if="form.errors.dataSourceDate" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors.dataSourceDate }}</div>
        </div>
        <div>
          <label :style="labelStyle">{{ t('الترتيب', 'Display order') }}</label>
          <input v-model.number="form.displayOrder" type="number" min="0" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('المصدر (مطلوب للنشر العام)', 'Source name (required for public publish)') }}</label>
          <input v-model="form.sourceName" type="text" :style="inputStyle">
          <div v-if="form.errors.sourceName" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors.sourceName }}</div>
        </div>
        <div>
          <label :style="labelStyle">{{ t('الجهة/المؤلف', 'Author/organization') }}</label>
          <input v-model="form.authorName" type="text" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('النطاق الجغرافي', 'Geographic scope') }}</label>
          <input v-model="form.geographicScope" type="text" :style="inputStyle">
        </div>

        <div style="grid-column:1/-1;display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));">
          <div style="border:1px solid #e5e7eb;border-radius:10px;padding:.85rem;">
            <label :style="labelStyle">{{ t('صورة الغلاف', 'Cover image') }}</label>
            <div v-if="coverMedia" style="display:flex;gap:.75rem;align-items:center;margin-bottom:.6rem;">
              <img v-if="coverMedia.url && (coverMedia.type === 'image' || !coverMedia.type)" :src="coverMedia.url" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;">
              <div style="min-width:0;">
                <div style="font-weight:700;color:#374151;word-break:break-word;">{{ coverMedia.name || ('#'+coverMedia.id) }}</div>
                <div style="font-size:.8rem;color:#6b7280;">ID: {{ coverMedia.id }}</div>
              </div>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
              <button type="button" :style="pickBtn" @click="openPicker('cover')">{{ t('اختيار من المكتبة', 'Choose from library') }}</button>
              <button v-if="form.coverMediaId" type="button" :style="clearBtn" @click="clearMedia('cover')">{{ t('إزالة', 'Remove') }}</button>
            </div>
            <div v-if="form.errors.coverMediaId" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors.coverMediaId }}</div>
          </div>

          <div style="border:1px solid #e5e7eb;border-radius:10px;padding:.85rem;">
            <label :style="labelStyle">{{ t('ملف التقرير/المرفق (PDF)', 'Report/attachment file (PDF)') }}</label>
            <div v-if="fileMedia" style="margin-bottom:.6rem;">
              <div style="font-weight:700;color:#374151;word-break:break-word;">{{ fileMedia.name || ('#'+fileMedia.id) }}</div>
              <div style="font-size:.8rem;color:#6b7280;">ID: {{ fileMedia.id }}<span v-if="fileMedia.mime"> · {{ fileMedia.mime }}</span></div>
              <a v-if="fileMedia.url" :href="fileMedia.url" target="_blank" rel="noopener" style="font-size:.82rem;color:#3E5172;font-weight:700;">{{ t('معاينة/تنزيل', 'Preview/Download') }}</a>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
              <button type="button" :style="pickBtn" @click="openPicker('file')">{{ t('اختيار ملف من المكتبة', 'Choose file from library') }}</button>
              <button v-if="form.fileMediaId" type="button" :style="clearBtn" @click="clearMedia('file')">{{ t('إزالة', 'Remove') }}</button>
            </div>
            <p style="margin:.55rem 0 0;color:#6b7280;font-size:.78rem;line-height:1.5;">{{ t('ارفع ملف PDF من مكتبة الوسائط أولاً (الوسائط > رفع)، ثم اختره هنا. لن يظهر للعامة إلا بعد نشر التقرير واعتماده.', 'Upload the PDF in Media Library first (Media > Upload), then select it here. It becomes public only after the report is published and approved for public display.') }}</p>
            <div v-if="form.errors.fileMediaId" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors.fileMediaId }}</div>
          </div>
        </div>

        <div style="grid-column:1/-1;border:1px solid #fde68a;background:#fffbeb;border-radius:10px;padding:.9rem;display:grid;gap:.7rem;">
          <strong style="color:#92400e;">{{ t('مراجعة السلامة والنشر الإنساني (إلزامية قبل النشر العام)', 'Humanitarian publication safety review (required before public publishing)') }}</strong>
          <p style="margin:0;color:#78350f;font-size:.85rem;line-height:1.7;">{{ t('تأكد قبل النشر: لا بيانات شخصية/تعريفية، لا مواقع حساسة دقيقة، لا معلومات تشغيلية تعرض الأشخاص للخطر، الصور خالية من دلائل تعريف/مواقع حساسة أو لديها تفويض موثق، وتم التحقق من المصدر والتاريخ.', 'Before publishing: no personal/identifying data, no precise sensitive locations, no operational details that could endanger people, images contain no identifying/sensitive clues or have documented authorization, and source/date are verified.') }}</p>
          <label style="display:flex;gap:.5rem;align-items:flex-start;font-weight:700;color:#374151;">
            <input v-model="form.safetyConfirmed" type="checkbox" style="margin-top:.2rem;">
            <span>{{ t('أؤكد اكتمال مراجعة السلامة والتحقق من المصدر/التاريخ قبل النشر العام.', 'I confirm safety review and source/date verification are complete before public publication.') }}</span>
          </label>
          <div v-if="form.errors.safetyConfirmed" style="color:#b91c1c;font-size:.8rem;">{{ form.errors.safetyConfirmed }}</div>
          <div>
            <label :style="labelStyle">{{ t('ملاحظات المراجعة/حدود البيانات', 'Review notes / data limitations') }}</label>
            <textarea v-model="form.safetyReviewNotes" rows="3" :style="inputStyle" :placeholder="t('مثال: تم تعميم الموقع الجغرافي، تمت إزالة أي بيانات تعريفية، المصدر موثق.', 'Example: location generalized, identifying data removed, source verified.')"></textarea>
          </div>
        </div>

        <label style="display:flex;gap:.5rem;align-items:flex-start;font-weight:700;color:#374151;">
          <input v-model="form.isPublic" type="checkbox" style="margin-top:.2rem;">
          <span>
            {{ t('معتمد للعرض العام (بعد النشر)', 'Approved for public display (after publish)') }}
            <small style="display:block;font-weight:500;color:#6b7280;line-height:1.5;">{{ t('لن يظهر للعامة إلا عند الحالة منشور + موافقة العرض العام + استيفاء بيانات السلامة.', 'Public only when status is Published + public display approved + safety metadata is complete.') }}</small>
          </span>
        </label>
        <label style="display:flex;gap:.5rem;align-items:center;font-weight:700;color:#374151;">
          <input v-model="form.isFeatured" type="checkbox">
          <span>{{ t('مميز', 'Featured') }}</span>
        </label>
      </div>

      <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1rem;display:grid;gap:1rem;">
        <h2 style="margin:0;color:#3E5172;font-size:1.05rem;">{{ t('المحتوى العربي', 'Arabic content') }}</h2>
        <div><label :style="labelStyle">{{ t('العنوان (عربي) *', 'Title (Arabic) *') }}</label><input v-model="form.ar.title" type="text" :style="inputStyle" required><div v-if="form.errors['ar.title']" style="color:#b91c1c;font-size:.8rem;margin-top:.25rem;">{{ form.errors['ar.title'] }}</div></div>
        <div><label :style="labelStyle">{{ t('الرابط اللطيف (Slug)', 'Slug') }}</label><input v-model="form.ar.slug" type="text" :style="inputStyle"></div>
        <div><label :style="labelStyle">{{ t('الملخص', 'Summary') }}</label><textarea v-model="form.ar.summary" rows="3" :style="inputStyle"></textarea></div>
        <div><label :style="labelStyle">{{ t('المحتوى', 'Body') }}</label><textarea v-model="form.ar.body" rows="8" :style="inputStyle"></textarea></div>
        <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
          <div><label :style="labelStyle">{{ t('رابط خارجي', 'External URL') }}</label><input v-model="form.ar.externalUrl" type="url" :style="inputStyle"></div>
          <div><label :style="labelStyle">{{ t('تسمية الملف', 'File label') }}</label><input v-model="form.ar.fileLabel" type="text" :style="inputStyle"></div>
        </div>
      </div>

      <div style="background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:1rem;display:grid;gap:1rem;">
        <h2 style="margin:0;color:#3E5172;font-size:1.05rem;">{{ t('المحتوى الإنجليزي', 'English content') }}</h2>
        <div><label :style="labelStyle">{{ t('العنوان (إنجليزي)', 'Title (English)') }}</label><input v-model="form.en.title" type="text" :style="inputStyle"></div>
        <div><label :style="labelStyle">Slug</label><input v-model="form.en.slug" type="text" :style="inputStyle"></div>
        <div><label :style="labelStyle">{{ t('الملخص', 'Summary') }}</label><textarea v-model="form.en.summary" rows="3" :style="inputStyle"></textarea></div>
        <div><label :style="labelStyle">{{ t('المحتوى', 'Body') }}</label><textarea v-model="form.en.body" rows="8" :style="inputStyle"></textarea></div>
        <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
          <div><label :style="labelStyle">{{ t('رابط خارجي', 'External URL') }}</label><input v-model="form.en.externalUrl" type="url" :style="inputStyle"></div>
          <div><label :style="labelStyle">{{ t('تسمية الملف', 'File label') }}</label><input v-model="form.en.fileLabel" type="text" :style="inputStyle"></div>
        </div>
      </div>

      <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <button type="submit" :disabled="form.processing" style="padding:.8rem 1.2rem;border-radius:10px;border:none;background:#3E5172;color:#fff;font-weight:700;cursor:pointer;">
          {{ form.processing ? t('جارٍ الحفظ...', 'Saving...') : t('حفظ', 'Save') }}
        </button>
        <Link :href="localPath('cms/publications')" style="padding:.8rem 1.2rem;border-radius:10px;border:1px solid #d1d5db;color:#374151;text-decoration:none;font-weight:700;">{{ t('إلغاء', 'Cancel') }}</Link>
      </div>
    </form>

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
