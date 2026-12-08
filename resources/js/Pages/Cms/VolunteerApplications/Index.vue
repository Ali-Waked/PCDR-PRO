<script setup>
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
  items: { type: Object, default: () => ({ data: [], links: [] }) },
  statuses: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)

const search = ref(props.filters?.q || '')
const status = ref(props.filters?.status || '')

const rows = computed(() => props.items?.data || [])
const links = computed(() => props.items?.links || [])

function applyFilters() {
  const query = {}
  if (search.value) query.q = search.value
  if (status.value) query.status = status.value
  router.get(localPath('cms/volunteer-applications'), query, { preserveState: true, replace: true })
}

function statusStyle(value) {
  return {
    padding: '.2rem .6rem',
    borderRadius: '999px',
    fontSize: '.8rem',
    fontWeight: '700',
    background: value === 'accepted' ? '#ecfdf5' : value === 'declined' ? '#fef2f2' : value === 'archived' ? '#f3f4f6' : '#eff6ff',
    color: value === 'accepted' ? '#065f46' : value === 'declined' ? '#991b1b' : value === 'archived' ? '#374151' : '#1e3a8a',
  }
}
</script>

<template>
  <CmsDashboardLayout :title="t('طلبات التطوع', 'Volunteer Applications')" :subtitle="t('مراجعة طلبات التطوع ومتابعتها. تُعرض البيانات الشخصية للأغراض الإدارية فقط.', 'Review and follow up on volunteer applications. Personal data is shown for administrative use only.')">

    <div v-if="$page.props.flash?.success" style="margin-bottom:1rem;padding:.85rem 1rem;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:700;">
      {{ $page.props.flash.success }}
    </div>
    <form style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem;align-items:end;" @submit.prevent="applyFilters">
      <label style="display:grid;gap:4px;">
        <span style="font-size:.85rem;color:#374151;font-weight:700;">{{ t('بحث', 'Search') }}</span>
        <input v-model="search" type="search" :placeholder="t('الاسم أو البريد أو الهاتف', 'Name, email or phone')" style="padding:.55rem .7rem;border:1px solid #d1d5db;border-radius:8px;min-width:240px;">
      </label>
      <label style="display:grid;gap:4px;">
        <span style="font-size:.85rem;color:#374151;font-weight:700;">{{ t('الحالة', 'Status') }}</span>
        <select v-model="status" style="padding:.55rem .7rem;border:1px solid #d1d5db;border-radius:8px;">
          <option value="">{{ t('الكل', 'All') }}</option>
          <option v-for="option in statuses" :key="option.value" :value="option.value">{{ option.label }}</option>
        </select>
      </label>
      <button type="submit" style="padding:.6rem 1rem;border-radius:8px;border:none;background:#3E5172;color:#fff;font-weight:700;cursor:pointer;">{{ t('تصفية', 'Filter') }}</button>
    </form>

    <div style="overflow:auto;background:#fff;border:1px solid #e5e7eb;border-radius:14px;">
      <table style="width:100%;border-collapse:collapse;min-width:820px;">
        <thead>
          <tr style="background:#f9fafb;text-align:inherit;">
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('المرجع', 'Reference') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('مقدم الطلب', 'Applicant') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('التواصل', 'Contact') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('الفرصة', 'Opportunity') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('الحالة', 'Status') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('التاريخ', 'Date') }}</th>
            <th style="padding:.85rem;border-bottom:1px solid #e5e7eb;">{{ t('إجراءات', 'Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in rows" :key="item.id">
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;font-family:ui-monospace, monospace;font-size:.78rem;color:#6b7280;">{{ item.reference }}</td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;"><strong style="color:#3E5172;">{{ item.fullName }}</strong></td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;color:#4b5563;font-size:.88rem;">
              <span style="display:block;" dir="ltr">{{ item.email }}</span>
              <span style="display:block;" dir="ltr">{{ item.phone }}</span>
            </td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;color:#4b5563;">{{ item.opportunity || '—' }}</td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;"><span :style="statusStyle(item.status)">{{ item.statusLabel }}</span></td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;color:#4b5563;">{{ item.createdAt || '—' }}</td>
            <td style="padding:.85rem;border-bottom:1px solid #f1f5f9;">
              <Link :href="localPath(`cms/volunteer-applications/${item.id}`)" style="color:#3E5172;font-weight:700;text-decoration:none;">{{ t('عرض', 'View') }}</Link>
            </td>
          </tr>
          <tr v-if="!rows.length">
            <td colspan="7" style="padding:1.25rem;color:#6b7280;text-align:center;">{{ t('لا توجد طلبات تطوع بعد.', 'No volunteer applications yet.') }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav v-if="links.length > 3" :aria-label="t('ترقيم الصفحات', 'Pagination')" style="display:flex;gap:.35rem;flex-wrap:wrap;margin-top:1rem;">
      <template v-for="(link, index) in links" :key="index">
        <Link v-if="link.url" :href="link.url" preserve-scroll :style="{padding:'.45rem .75rem',borderRadius:'8px',border:'1px solid #e5e7eb',textDecoration:'none',fontWeight:'700',background: link.active ? '#3E5172' : '#fff', color: link.active ? '#fff' : '#3E5172'}" v-html="link.label" />
        <span v-else style="padding:.45rem .75rem;color:#9ca3af;" v-html="link.label" />
      </template>
    </nav>
  </CmsDashboardLayout>
</template>
