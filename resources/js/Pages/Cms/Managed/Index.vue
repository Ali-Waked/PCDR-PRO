<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import CmsPagination from '../../../Components/Dashboard/CmsPagination.vue'
import CmsStatusBadge from '../../../Components/Dashboard/CmsStatusBadge.vue'
import DataTable from '../../../Components/Dashboard/DataTable.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import DataToolbar from '../../../Components/Dashboard/DataToolbar.vue'
import { useI18n } from '../../../composables/useI18n'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { formatCount, renderSummary } from '../../../Support/pagination'

const props = defineProps({
  title: { type: Object, default: () => ({ ar: '', en: '' }) },
  path: { type: String, required: true },
  columns: { type: Array, default: () => [] },
  items: { type: Object, default: () => ({ data: [], links: [] }) },
  filters: { type: Object, default: () => ({ search: '', status: 'all' }) },
  counts: { type: Object, default: () => ({}) },
  statuses: { type: Array, default: () => [] },
  can: { type: Object, default: () => ({}) },
})

const { t, locale, localPath, formatDate } = useI18n()
const { confirmDelete, finishConfirmation } = useAdminNotifications()

const pageTitle = computed(() => props.title?.[locale.value] || props.title?.ar || props.title?.en || '')
const addLabel = computed(() => {
  const byPath = {
    'cms/volunteer-opportunities': 'ui.cms_add_volunteer_opportunity',
    'cms/indicators': 'ui.cms_add_indicator',
    'cms/map-layers': 'ui.cms_add_map_layer',
    'cms/funding-opportunities': 'ui.cms_add_funding_opportunity',
  }
  return t(byPath[props.path] || 'ui.cms_add_item')
})
const basePath = computed(() => localPath(props.path))
const rows = computed(() => props.items?.data || [])
const searchTerm = ref(props.filters?.search ?? '')
const selectedStatus = ref(props.filters?.status ?? 'all')
const processing = ref(false)
const deleteBusy = ref(false)
let debounceTimer = null

const breadcrumb = computed(() => [
  { label: t('ui.cms_goals_page.breadcrumb'), href: localPath('cms') },
  { label: pageTitle.value },
])

const hasFilters = computed(() => Boolean(String(searchTerm.value || '').trim()) || selectedStatus.value !== 'all')

const statusTabs = computed(() => [
  { value: 'all', label: t('ui.all'), count: props.counts?.all ?? 0 },
  ...props.statuses.map((s) => ({
    value: s.value,
    label: s.label || s.value,
    count: props.counts?.[s.value] ?? 0,
  })),
])

const summary = computed(() => {
  const total = props.items?.total ?? 0
  if (!total) return t('ui.no_results_found')
  const template = t('ui.pagination.showing', locale.value === 'ar' ? 'عرض :from إلى :to من :total' : 'Showing :from–:to of :total')
  return renderSummary(template, {
    from: props.items?.from ?? 0,
    to: props.items?.to ?? 0,
    total,
    locale: locale.value,
  })
})

const tableColumns = computed(() => [
  ...props.columns.map((column) => ({
    key: column.key,
    label: column?.label?.[locale.value] || column?.label?.ar || column?.key,
  })),
  { key: 'actions', label: t('ui.cms_actions'), align: 'end' },
])

const emptyCopy = computed(() => {
  const byPath = {
    'cms/volunteer-opportunities': { title: 'ui.cms_empty_volunteer_opportunities_title', message: 'ui.cms_empty_volunteer_opportunities_message' },
    'cms/indicators': { title: 'ui.cms_empty_indicators_title', message: 'ui.cms_empty_indicators_message' },
    'cms/map-layers': { title: 'ui.cms_empty_map_layers_title', message: 'ui.cms_empty_map_layers_message' },
    'cms/funding-opportunities': { title: 'ui.cms_empty_funding_opportunities_title', message: 'ui.cms_empty_funding_opportunities_message' },
  }
  return byPath[props.path] || { title: 'ui.no_results', message: '' }
})

const emptyTitle = computed(() => hasFilters.value ? t('ui.no_results_matching') : t(emptyCopy.value.title))
const emptyMessage = computed(() => hasFilters.value ? t('ui.no_results_matching_message') : t(emptyCopy.value.message))

function applyFilters(resetPage = true) {
  window.clearTimeout(debounceTimer)
  const query = {}
  const search = String(searchTerm.value || '').trim()
  if (search !== '') query.search = search
  if (selectedStatus.value && selectedStatus.value !== 'all') query.status = selectedStatus.value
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
  applyFilters(true)
}

function statusTone(status) {
  return status === 'published' ? 'green' : status === 'pending_review' ? 'amber' : 'slate'
}

function columnValue(item, key) {
  if (key === 'statusLabel') return item.statusLabel || item.status || '—'
  if (key === 'visibility') {
    const v = item.visibility ?? item.is_public
    return v === 'public' || v === true ? t('ui.cms_public') : t('ui.cms_private')
  }
  if (key === 'updatedAt') return formatDate(item.updatedAt)
  const value = item[key]
  return value === null || value === undefined || value === '' ? '—' : value
}

function canToggle(item) {
  const permission = item.status === 'published' ? 'unpublish' : 'publish'
  return props.can?.[permission] !== false
}

function toggleStatus(item) {
  if (!canToggle(item)) return
  const next = item.status === 'published' ? 'draft' : 'published'
  router.post(localPath(`${props.path}/${item.id}/status`), { status: next }, { preserveScroll: true })
}

async function remove(item) {
  if (deleteBusy.value) return
  const accepted = await confirmDelete(item.title || `#${item.id}`, {
    message: t('ui.cms_goals_page.delete_confirm'),
  })
  if (!accepted) return
  deleteBusy.value = true
  router.delete(localPath(`${props.path}/${item.id}`), {
    preserveScroll: true,
    onFinish: () => {
      deleteBusy.value = false
      finishConfirmation()
    },
  })
}

watch(() => [props.filters?.search, props.filters?.status], ([search, status]) => {
  searchTerm.value = search ?? ''
  selectedStatus.value = status ?? 'all'
})

onBeforeUnmount(() => window.clearTimeout(debounceTimer))
</script>

<template>
  <CmsDashboardLayout :title="pageTitle" :breadcrumb="breadcrumb">
    <template #actions>
      <Link v-if="can.create" :href="localPath(`${path}/create`)" class="pc-btn pc-btn--primary">
        <UiIcon name="plus" :size="16" />
        <span>{{ addLabel }}</span>
      </Link>
    </template>
    <div class="pc-stack pcdr-enter">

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

          <DataTable :columns="tableColumns">
            <tr v-for="item in rows" :key="item.id">
              <td v-for="column in columns" :key="column.key" :class="{ 'pc-table__primary': column.key === 'title' }">
                <template v-if="column.key === 'title'">
                  <span class="pc-table__title">{{ item.title || '—' }}</span>
                </template>
                <template v-else-if="column.key === 'statusLabel'">
                  <CmsStatusBadge :label="item.statusLabel || item.status" :tone="statusTone(item.status)" />
                </template>
                <template v-else-if="column.key === 'visibility'">
                  <span class="pc-badge" :class="(item.visibility === 'public') ? 'pc-badge--green' : 'pc-badge--slate'">
                    {{ columnValue(item, column.key) }}
                  </span>
                </template>
                <template v-else>
                  <span class="pc-directional">{{ columnValue(item, column.key) }}</span>
                </template>
              </td>
              <td>
                <div class="pc-table__actions">
                  <Link v-if="can.update" :href="localPath(`${path}/${item.id}/edit`)" class="pc-icon-button" :aria-label="t('ui.edit')" :title="t('ui.edit')">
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
              <td :colspan="tableColumns.length">
                <EmptyState :title="emptyTitle" :message="emptyMessage" icon="inbox">
                  <template #actions>
                    <button v-if="hasFilters" type="button" class="pc-btn pc-btn--secondary" @click="clearFilters">{{ t('ui.clear') }}</button>
                    <Link v-else-if="can.create" :href="localPath(`${path}/create`)" class="pc-btn pc-btn--primary">{{ addLabel }}</Link>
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
