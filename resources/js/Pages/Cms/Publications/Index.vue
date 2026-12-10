<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import CmsPagination from '../../../Components/Dashboard/CmsPagination.vue'
import CmsStatusBadge from '../../../Components/Dashboard/CmsStatusBadge.vue'
import DataTable from '../../../Components/Dashboard/DataTable.vue'
import DataToolbar from '../../../Components/Dashboard/DataToolbar.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import PageHeader from '../../../Components/Dashboard/PageHeader.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import { useI18n } from '../../../composables/useI18n'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'

const props = defineProps({
  items: { type: Object, default: () => ({ data: [] }) },
  types: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({ search: '', status: 'all', type: 'all' }) },
  counts: { type: Object, default: () => ({}) },
  statuses: { type: Array, default: () => [] },
  can: { type: Object, default: () => ({}) },
})

const { t, locale, localPath, formatDate } = useI18n()
const { confirmDelete, finishConfirmation } = useAdminNotifications()

const pageTitle = computed(() => t('ui.cms_publications') || (locale.value === 'ar' ? 'المنشورات والتقارير' : 'Publications & Reports'))
const basePath = computed(() => localPath('cms/publications'))
const rows = computed(() => props.items?.data || [])
const searchTerm = ref(props.filters?.search ?? '')
const selectedStatus = ref(props.filters?.status ?? 'all')
const selectedType = ref(props.filters?.type ?? 'all')
const processing = ref(false)
const deleteBusy = ref(false)
let debounceTimer = null

const breadcrumb = computed(() => [
  { label: t('ui.cms_goals_page.breadcrumb'), href: localPath('cms') },
  { label: pageTitle.value },
])

const hasFilters = computed(() => Boolean(String(searchTerm.value || '').trim()) || selectedStatus.value !== 'all' || selectedType.value !== 'all')

const statusTabs = computed(() => [
  { value: 'all', label: t('ui.all'), count: props.counts?.all ?? 0 },
  ...props.statuses.map((s) => ({
    value: s.value,
    label: s.label || s.value,
    count: props.counts?.[s.value] ?? 0,
  })),
])

const typeOptions = computed(() => [
  { value: 'all', label: t('ui.all') },
  ...props.types.map((type) => ({ value: type.value, label: type.label || type.value })),
])

function translate(key, replacements = {}) {
  let value = String(t(key) ?? '')
  for (const [name, replacement] of Object.entries(replacements)) {
    value = value.replaceAll(`:${name}`, String(replacement ?? ''))
  }
  return value
}

const summary = computed(() => translate('ui.cms_goals_page.showing', {
  from: props.items?.from ?? 0,
  to: props.items?.to ?? 0,
  total: props.items?.total ?? 0,
}))

const columns = computed(() => [
  { key: 'cover', label: t('ui.cover_image') || (locale.value === 'ar' ? 'الغلاف' : 'Cover') },
  { key: 'title', label: t('ui.cms_title') || (locale.value === 'ar' ? 'العنوان' : 'Title') },
  { key: 'type', label: t('ui.type') || (locale.value === 'ar' ? 'النوع' : 'Type') },
  { key: 'date', label: t('ui.date') || (locale.value === 'ar' ? 'التاريخ' : 'Date') },
  { key: 'status', label: t('ui.cms_status') },
  { key: 'actions', label: t('ui.cms_actions'), align: 'end' },
])

function typeLabel(value) {
  return props.types.find((x) => x.value === value)?.label || value || '—'
}

function applyFilters(resetPage = true) {
  window.clearTimeout(debounceTimer)
  const query = {}
  const search = String(searchTerm.value || '').trim()
  if (search !== '') query.search = search
  if (selectedStatus.value && selectedStatus.value !== 'all') query.status = selectedStatus.value
  if (selectedType.value && selectedType.value !== 'all') query.type = selectedType.value
  if (!resetPage && Number(props.items?.current_page ?? 1) > 1) query.page = Number(props.items.current_page)
  router.get(basePath.value, query, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
    onStart: () => { processing.value = true },
    onFinish: () => { processing.value = false },
  })
}

function queueSearch() {
  window.clearTimeout(debounceTimer)
  debounceTimer = window.setTimeout(() => applyFilters(true), 350)
}

function changeStatus(value) {
  selectedStatus.value = value || 'all'
  applyFilters(true)
}

function clearFilters() {
  searchTerm.value = ''
  selectedStatus.value = 'all'
  selectedType.value = 'all'
  applyFilters(true)
}

function statusTone(status) {
  return status === 'published' ? 'green' : status === 'pending_review' ? 'amber' : status === 'approved' ? 'blue' : 'slate'
}

function canToggle(item) {
  const permission = item.status === 'published' ? 'unpublish' : 'publish'
  return props.can?.[permission] !== false
}

function toggleStatus(item) {
  if (!canToggle(item)) return
  const next = item.status === 'published' ? 'draft' : 'published'
  router.post(localPath(`cms/publications/${item.id}/status`), { status: next }, { preserveScroll: true })
}

async function remove(item) {
  if (deleteBusy.value) return
  const accepted = await confirmDelete(item.title || `#${item.id}`, {
    message: t('ui.cms_goals_page.delete_confirm'),
  })
  if (!accepted) return
  deleteBusy.value = true
  router.delete(localPath(`cms/publications/${item.id}`), {
    preserveScroll: true,
    onFinish: () => {
      deleteBusy.value = false
      finishConfirmation()
    },
  })
}

watch(() => [props.filters?.search, props.filters?.status, props.filters?.type], ([search, status, type]) => {
  searchTerm.value = search ?? ''
  selectedStatus.value = status ?? 'all'
  selectedType.value = type ?? 'all'
})

onBeforeUnmount(() => window.clearTimeout(debounceTimer))
</script>

<template>
  <CmsDashboardLayout :title="pageTitle">
    <div class="pc-stack pcdr-enter">
      <PageHeader :title="pageTitle" :breadcrumb="breadcrumb">
        <template #actions>
          <Link v-if="can.create" :href="localPath('cms/publications/create')" class="pc-btn pc-btn--primary">
            <UiIcon name="plus" :size="16" />
            <span>{{ locale === 'ar' ? 'إضافة منشور' : 'Add publication' }}</span>
          </Link>
        </template>
      </PageHeader>

      <section class="pc-card">
        <div class="pc-card__head">
          <div>
            <h2 class="pc-card__title">{{ pageTitle }}</h2>
            <p class="pc-card__subtitle">{{ summary }}</p>
          </div>
        </div>

        <div class="pc-card__body pc-stack" style="gap: 14px">
          <DataToolbar
            :search="searchTerm"
            :placeholder="t('ui.search')"
            @update:search="(value) => { searchTerm = value; queueSearch() }"
          >
            <label class="pc-select-wrap" style="min-inline-size: 180px">
              <span class="sr-only">{{ t('ui.type') || (locale === 'ar' ? 'النوع' : 'Type') }}</span>
              <select class="pc-select" :value="selectedType" @change="selectedType = $event.target.value; applyFilters(true)">
                <option v-for="option in typeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
              </select>
            </label>
            <button v-if="hasFilters" type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="clearFilters">
              {{ t('ui.clear') }}
            </button>
          </DataToolbar>

          <div class="pc-filter-chips" role="tablist" :aria-label="t('ui.cms_status')">
            <button
              v-for="tab in statusTabs"
              :key="tab.value"
              type="button"
              role="tab"
              :aria-selected="selectedStatus === tab.value"
              class="pc-filter-chip"
              :class="{ 'is-active': selectedStatus === tab.value }"
              @click="changeStatus(tab.value)"
            >
              <span>{{ tab.label }}</span>
              <span class="pc-filter-chip__count">{{ tab.count }}</span>
            </button>
          </div>

          <DataTable :columns="columns">
            <tr v-for="item in rows" :key="item.id">
              <td>
                <img v-if="item.coverUrl" :src="item.coverUrl" :alt="item.title || ''" style="inline-size: 44px; block-size: 44px; object-fit: cover; border-radius: 8px; border: 1px solid var(--pc-border, #e5e7eb); display: block;" loading="lazy">
                <span v-else class="pc-directional">—</span>
              </td>
              <td class="pc-table__primary">
                <span class="pc-table__title">{{ item.title || '—' }}</span>
                <span v-if="item.hasFile" class="pc-table__meta">{{ locale === 'ar' ? 'يوجد ملف' : 'Has file' }}</span>
              </td>
              <td>{{ typeLabel(item.type) }}</td>
              <td class="pc-directional">{{ formatDate(item.publicationDate) }}</td>
              <td>
                <CmsStatusBadge :label="item.statusLabel || item.status" :tone="statusTone(item.status)" />
              </td>
              <td>
                <div class="pc-table__actions">
                  <Link v-if="can.update" :href="localPath(`cms/publications/${item.id}/edit`)" class="pc-icon-button" :aria-label="t('ui.edit')" :title="t('ui.edit')">
                    <UiIcon name="edit" :size="16" />
                  </Link>
                  <button
                    v-if="item.status === 'published' ? can.unpublish : can.publish"
                    type="button"
                    class="pc-icon-button"
                    :aria-label="item.status === 'published' ? t('ui.unpublish') : t('ui.publish')"
                    :title="item.status === 'published' ? t('ui.unpublish') : t('ui.publish')"
                    @click="toggleStatus(item)"
                  >
                    <UiIcon :name="item.status === 'published' ? 'eye-off' : 'eye'" :size="16" />
                  </button>
                  <button
                    v-if="can.delete"
                    type="button"
                    class="pc-icon-button pc-icon-button--danger"
                    :aria-label="t('ui.delete')"
                    :title="t('ui.delete')"
                    @click="remove(item)"
                  >
                    <UiIcon name="trash" :size="16" />
                  </button>
                </div>
              </td>
            </tr>

            <tr v-if="!rows.length && !processing">
              <td :colspan="columns.length">
                <EmptyState
                  :title="hasFilters ? t('ui.cms_goals_page.empty_filtered_title') : t('ui.cms_goals_page.empty_title')"
                  :message="hasFilters ? t('ui.cms_goals_page.empty_filtered_message') : t('ui.cms_goals_page.empty_message')"
                  icon="inbox"
                >
                  <template #actions>
                    <button v-if="hasFilters" type="button" class="pc-btn pc-btn--secondary" @click="clearFilters">{{ t('ui.clear') }}</button>
                    <Link v-else-if="can.create" :href="localPath('cms/publications/create')" class="pc-btn pc-btn--primary">{{ locale === 'ar' ? 'إضافة منشور' : 'Add publication' }}</Link>
                  </template>
                </EmptyState>
              </td>
            </tr>
          </DataTable>

          <CmsPagination :pagination="items" :summary="summary" />
        </div>
      </section>
    </div>
  </CmsDashboardLayout>
</template>
