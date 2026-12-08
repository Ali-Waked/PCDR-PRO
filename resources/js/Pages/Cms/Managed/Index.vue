<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  title: { type: Object, default: () => ({ ar: '', en: '' }) },
  path: { type: String, required: true },
  columns: { type: Array, default: () => [] },
  items: { type: Object, default: () => ({ data: [], links: [] }) },
  can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const rows = computed(() => props.items?.data || [])
const links = computed(() => props.items?.links || [])
const pageTitle = computed(() => props.title?.[locale.value] || props.title?.ar || '')

function label(value) {
  if (value === 'public') return t('عام', 'Public')
  if (value === 'private') return t('خاص', 'Private')
  return value ?? '—'
}

function columnLabel(column) {
  return column?.label?.[locale.value] || column?.label?.ar || column?.key
}

function destroyItem(item) {
  if (!confirm(t('حذف هذا السجل؟ لا يمكن التراجع.', 'Delete this record? This cannot be undone.'))) return
  router.delete(localPath(`${props.path}/${item.id}`), { preserveScroll: true })
}

function toggleStatus(item) {
  const next = item.status === 'published' ? 'draft' : 'published'
  router.post(localPath(`${props.path}/${item.id}/status`), { status: next }, { preserveScroll: true })
}
</script>

<template>
  <CmsDashboardLayout :title="pageTitle">
    <div v-if="$page.props.errors && Object.keys($page.props.errors).length" style="margin-bottom:1rem;padding:.85rem 1rem;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;">
      <p v-for="(msg, key) in $page.props.errors" :key="key" style="margin:0;">{{ msg }}</p>
    </div>
    <div v-if="$page.props.flash?.success" style="margin-bottom:1rem;padding:.85rem 1rem;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:700;">
      {{ $page.props.flash.success }}
    </div>
    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:1rem;">
      <p style="margin:0;color:#6b7280;font-size:.9rem;">{{ t('يدير هذا القسم المحتوى ثنائي اللغة ويظهر للعامة بعد النشر والاعتماد فقط.', 'This section manages bilingual content which appears publicly only after publication and approval.') }}</p>
      <Link
        v-if="can.create"
        :href="localPath(`${path}/create`)"
        class="btn btn-primary"
        style="display:inline-flex;padding:.7rem 1rem;border-radius:10px;background:#3E5172;color:#fff;text-decoration:none;font-weight:700;"
      >
        {{ t('إضافة جديد', 'Add new') }}
      </Link>
    </div>

    <div style="overflow:auto;background:#fff;border:1px solid #e5e7eb;border-radius:14px;">
      <table style="width:100%;border-collapse:collapse;min-width:760px;">
        <thead>
          <tr style="background:#f9fafb;text-align:inherit;">
            <th v-for="column in columns" :key="column.key" style="padding:.85rem;border-bottom:1px solid #e5e7eb;white-space:nowrap;">{{ columnLabel(column) }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('إجراءات', 'Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in rows" :key="item.id">
            <td v-for="column in columns" :key="column.key" style="padding:.85rem;border-bottom:1px solid #f1f5f9;vertical-align:top;">
              <template v-if="column.key === 'title'">
                <strong style="color:#3E5172;">{{ item.title }}</strong>
              </template>
              <template v-else-if="column.key === 'statusLabel'">
                <span :style="{padding:'.2rem .6rem',borderRadius:'999px',fontSize:'.8rem',fontWeight:'700',background: item.status==='published' ? '#ecfdf5':'#f3f4f6', color: item.status==='published' ? '#065f46':'#374151'}">{{ item.statusLabel }}</span>
              </template>
              <template v-else>
                <span style="color:#4b5563;">{{ label(item[column.key]) }}</span>
              </template>
            </td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;">
              <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <Link v-if="can.update" :href="localPath(`${path}/${item.id}/edit`)" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ t('تعديل', 'Edit') }}</Link>
                <button
                  v-if="item.status === 'published' ? can.unpublish : can.publish"
                  type="button"
                  @click="toggleStatus(item)"
                  style="background:none;border:none;color:#0f766e;font-weight:700;cursor:pointer;padding:0;"
                >
                  {{ item.status === 'published' ? t('إلغاء النشر', 'Unpublish') : t('نشر', 'Publish') }}
                </button>
                <button v-if="can.delete" type="button" @click="destroyItem(item)" style="background:none;border:none;color:#b91c1c;font-weight:700;cursor:pointer;padding:0;">{{ t('حذف', 'Delete') }}</button>
              </div>
            </td>
          </tr>
          <tr v-if="!rows.length">
            <td :colspan="columns.length + 1" style="padding:1.25rem;color:#6b7280;text-align:center;">{{ t('لا توجد سجلات بعد.', 'No records yet.') }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav v-if="links.length > 3" :aria-label="t('ترقيم الصفحات', 'Pagination')" style="display:flex;gap:.35rem;flex-wrap:wrap;margin-top:1rem;">
      <template v-for="(link, index) in links" :key="index">
        <Link
          v-if="link.url"
          :href="link.url"
          preserve-scroll
          :style="{padding:'.45rem .75rem',borderRadius:'8px',border:'1px solid #e5e7eb',textDecoration:'none',fontWeight:'700',background: link.active ? '#3E5172' : '#fff', color: link.active ? '#fff' : '#3E5172'}"
          v-html="link.label"
        />
        <span v-else style="padding:.45rem .75rem;color:#9ca3af;" v-html="link.label" />
      </template>
    </nav>
  </CmsDashboardLayout>
</template>
