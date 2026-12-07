<script setup>
import { computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  publication: { type: Object, default: null },
  types: { type: Array, default: () => [] },
  statuses: { type: Array, default: () => [] },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const isEdit = computed(() => !!props.publication?.id)

const form = useForm({
  type: props.publication?.type || 'general',
  status: props.publication?.status || 'draft',
  publicationDate: props.publication?.publicationDate || '',
  sourceName: props.publication?.sourceName || '',
  authorName: props.publication?.authorName || '',
  geographicScope: props.publication?.geographicScope || '',
  isFeatured: !!props.publication?.isFeatured,
  isPublic: props.publication?.isPublic ?? true,
  displayOrder: props.publication?.displayOrder ?? 0,
  coverMediaId: props.publication?.coverMediaId || null,
  fileMediaId: props.publication?.fileMediaId || null,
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

function submit() {
  if (isEdit.value) {
    form.put(localPath(`cms/publications/${props.publication.id}`))
  } else {
    form.post(localPath('cms/publications'))
  }
}

const inputStyle = 'width:100%;padding:.7rem .85rem;border:1px solid #d1d5db;border-radius:10px;background:#fff;'
const labelStyle = 'display:block;font-size:.85rem;font-weight:700;color:#374151;margin-bottom:.35rem;'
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
        </div>
        <div>
          <label :style="labelStyle">{{ t('الترتيب', 'Display order') }}</label>
          <input v-model.number="form.displayOrder" type="number" min="0" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('المصدر', 'Source name') }}</label>
          <input v-model="form.sourceName" type="text" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('الجهة/المؤلف', 'Author/organization') }}</label>
          <input v-model="form.authorName" type="text" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('النطاق الجغرافي', 'Geographic scope') }}</label>
          <input v-model="form.geographicScope" type="text" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('معرف ملف الغلاف (Media ID)', 'Cover media ID') }}</label>
          <input v-model.number="form.coverMediaId" type="number" min="1" :style="inputStyle">
        </div>
        <div>
          <label :style="labelStyle">{{ t('معرف ملف PDF/المرفق (Media ID)', 'File media ID') }}</label>
          <input v-model.number="form.fileMediaId" type="number" min="1" :style="inputStyle">
        </div>
        <label style="display:flex;gap:.5rem;align-items:center;padding-top:1.8rem;font-weight:700;color:#374151;">
          <input v-model="form.isPublic" type="checkbox">
          <span>{{ t('منشور للعامة (معتمد للعرض العام)', 'Public (approved for public display)') }}</span>
        </label>
        <label style="display:flex;gap:.5rem;align-items:center;padding-top:1.8rem;font-weight:700;color:#374151;">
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
  </CmsDashboardLayout>
</template>
