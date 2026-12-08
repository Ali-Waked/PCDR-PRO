<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  items: { type: Object, default: () => ({ data: [] }) },
  types: { type: Array, default: () => [] },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const rows = computed(() => props.items?.data || [])

function typeLabel(value) {
  return (props.types || []).find((x) => x.value === value)?.label || value
}

function destroyItem(item) {
  if (!confirm(t('حذف هذا المنشور/التقرير؟', 'Delete this publication/report?'))) return
  router.delete(localPath(`cms/publications/${item.id}`), { preserveScroll: true })
}

function toggleStatus(item) {
  const next = item.status === 'published' ? 'draft' : 'published'
  router.post(localPath(`cms/publications/${item.id}/status`), { status: next }, { preserveScroll: true })
}
</script>

<template>
  <CmsDashboardLayout :title="t('الدراسات والتقارير / مركز المعلومات', 'Studies, Reports & Information Center')" :subtitle="t('إدارة التقارير والدراسات وأوراق السياسات المنشورة في الموقع ومركز المعلومات.', 'Manage reports, studies, and policy papers published on the website and information center.')">
    <div v-if="$page.props.errors && Object.keys($page.props.errors).length" style="margin-bottom:1rem;padding:.85rem 1rem;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;">
      <p v-for="(msg, key) in $page.props.errors" :key="key" style="margin:.15rem 0;">{{ msg }}</p>
    </div>
    <div v-if="$page.props.flash?.success" style="margin-bottom:1rem;padding:.85rem 1rem;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:700;">
      {{ $page.props.flash.success }}
    </div>
    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:1rem;">
      <div></div>
      <Link :href="localPath('cms/publications/create')" class="btn btn-primary" style="display:inline-flex;padding:.7rem 1rem;border-radius:10px;background:#3E5172;color:#fff;text-decoration:none;font-weight:700;">
        {{ t('إضافة منشور', 'Add publication') }}
      </Link>
    </div>

    <div style="overflow:auto;background:#fff;border:1px solid #e5e7eb;border-radius:14px;">
      <table style="width:100%;border-collapse:collapse;min-width:760px;">
        <thead>
          <tr style="background:#f9fafb;text-align:inherit;">
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('العنوان', 'Title') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('النوع', 'Type') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('التاريخ', 'Date') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('الحالة', 'Status') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('عام', 'Public') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('إجراءات', 'Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in rows" :key="item.id">
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;">
              <strong style="color:#3E5172;">{{ item.title }}</strong>
              <div v-if="item.hasFile" style="font-size:.8rem;color:#6b7280;">{{ t('يوجد ملف', 'Has file') }}</div>
            </td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;color:#4b5563;font-size:.9rem;">{{ typeLabel(item.type) }}</td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;color:#4b5563;">{{ item.publicationDate || '—' }}</td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;">
              <span :style="{padding:'.2rem .6rem',borderRadius:'999px',fontSize:'.8rem',fontWeight:'700',background: item.status==='published' ? '#ecfdf5':'#f3f4f6', color: item.status==='published' ? '#065f46':'#374151'}">{{ item.status }}</span>
            </td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;">{{ item.isPublic ? t('نعم','Yes') : t('لا','No') }}</td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;">
              <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <Link :href="localPath(`cms/publications/${item.id}/edit`)" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ t('تعديل','Edit') }}</Link>
                <button type="button" @click="toggleStatus(item)" style="background:none;border:none;color:#0f766e;font-weight:700;cursor:pointer;padding:0;">{{ item.status==='published' ? t('إلغاء النشر','Unpublish') : t('نشر','Publish') }}</button>
                <button type="button" @click="destroyItem(item)" style="background:none;border:none;color:#b91c1c;font-weight:700;cursor:pointer;padding:0;">{{ t('حذف','Delete') }}</button>
              </div>
            </td>
          </tr>
          <tr v-if="!rows.length">
            <td colspan="6" style="padding:1.25rem;color:#6b7280;text-align:center;">{{ t('لا توجد منشورات بعد.', 'No publications yet.') }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </CmsDashboardLayout>
</template>
