<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import CmsPagination from '../../../Components/Dashboard/CmsPagination.vue'
import CmsStatusBadge from '../../../Components/Dashboard/CmsStatusBadge.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import MetricCard from '../../../Components/Dashboard/MetricCard.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import DataToolbar from '../../../Components/Dashboard/DataToolbar.vue'
import MapCreationGuide from '../../../Components/Cms/MapCreationGuide.vue'
import MapPreviewDialog from '../../../Components/Cms/MapPreviewDialog.vue'
import { useI18n } from '../../../composables/useI18n'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { renderSummary } from '../../../Support/pagination'

const props = defineProps({
    title: { type: Object, default: () => ({ ar: '', en: '' }) },
    path: { type: String, required: true },
    items: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
    mapTypes: { type: Array, default: () => [] },
    publicationModes: { type: Array, default: () => [] },
    verificationStatuses: { type: Array, default: () => [] },
})

const { t, locale, localPath, formatDate } = useI18n()
const { confirmDelete, finishConfirmation } = useAdminNotifications()

const isAr = computed(() => locale.value === 'ar')
const tr = (ar, en) => (isAr.value ? ar : en)

const pageTitle = computed(() => props.title?.[locale.value] || props.title?.ar || props.title?.en || '')
const basePath = computed(() => localPath(props.path))
const rows = computed(() => props.items?.data || [])

const breadcrumb = computed(() => [
    { label: t('ui.cms_goals_page.breadcrumb'), href: localPath('cms') },
    { label: pageTitle.value },
])

const filterState = ref({
    search: props.filters?.search ?? '',
    status: props.filters?.status ?? 'all',
    type: props.filters?.type ?? 'all',
    mode: props.filters?.mode ?? 'all',
    verification: props.filters?.verification ?? 'all',
    visibility: props.filters?.visibility ?? 'all',
})

const processing = ref(false)
const deleteBusy = ref(false)
let debounceTimer = null

const hasFilters = computed(() => (
    String(filterState.value.search || '').trim() !== ''
    || filterState.value.status !== 'all'
    || filterState.value.type !== 'all'
    || filterState.value.mode !== 'all'
    || filterState.value.verification !== 'all'
    || filterState.value.visibility !== 'all'
))

const statusTabs = computed(() => [
    { value: 'all', label: t('ui.all') || tr('الكل', 'All'), count: props.counts?.all ?? 0 },
    ...props.statuses.map((status) => ({
        value: status.value,
        label: status.label || status.value,
        count: props.counts?.[status.value] ?? 0,
    })),
])

const summary = computed(() => {
    const total = props.items?.total ?? 0
    if (!total) {
        return tr('لا توجد خرائط مطابقة', 'No maps match the current filters')
    }

    return renderSummary(tr('عرض :from إلى :to من :total', 'Showing :from–:to of :total'), {
        from: props.items?.from ?? 0,
        to: props.items?.to ?? 0,
        total,
        locale: locale.value,
    })
})

const metrics = computed(() => [
    {
        label: tr('إجمالي الخرائط', 'Total maps'),
        value: props.counts?.all ?? props.items?.total ?? 0,
        icon: 'globe',
        tone: 'teal',
    },
    {
        label: tr('منشورة', 'Published'),
        value: props.counts?.published ?? 0,
        icon: 'check',
        tone: 'sand',
    },
    {
        label: tr('مسودات', 'Drafts'),
        value: props.counts?.draft ?? 0,
        icon: 'file',
        tone: 'navy',
    },
])

const filterSelects = computed(() => [
    {
        key: 'type',
        label: tr('نوع الخريطة', 'Map type'),
        options: [{ value: 'all', label: tr('كل الأنواع', 'All types') }, ...props.mapTypes],
    },
    {
        key: 'mode',
        label: tr('طريقة العرض', 'Publication mode'),
        options: [{ value: 'all', label: tr('كل الطرق', 'All modes') }, ...props.publicationModes],
    },
    {
        key: 'verification',
        label: tr('حالة التحقق', 'Verification'),
        options: [{ value: 'all', label: tr('كل الحالات', 'All statuses') }, ...props.verificationStatuses],
    },
    {
        key: 'visibility',
        label: tr('الظهور', 'Visibility'),
        options: [
            { value: 'all', label: tr('الكل', 'All') },
            { value: 'public', label: tr('عامة', 'Public') },
            { value: 'private', label: tr('خاصة', 'Private') },
        ],
    },
])

function optionLabel(option) {
    return option?.label?.[locale.value] || option?.label?.ar || option?.value
}

function applyFilters(resetPage = true) {
    window.clearTimeout(debounceTimer)
    const query = {}

    const search = String(filterState.value.search || '').trim()
    if (search !== '') {
        query.search = search
    }

    for (const key of ['status', 'type', 'mode', 'verification', 'visibility']) {
        if (filterState.value[key] && filterState.value[key] !== 'all') {
            query[key] = filterState.value[key]
        }
    }

    if (!resetPage && Number(props.items?.current_page ?? 1) > 1) {
        query.page = Number(props.items.current_page)
    }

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
    filterState.value.status = value || 'all'
    applyFilters(true)
}

function clearFilters() {
    filterState.value = {
        search: '',
        status: 'all',
        type: 'all',
        mode: 'all',
        verification: 'all',
        visibility: 'all',
    }
    applyFilters(true)
}

function verificationTone(item) {
    if (item.isDemo) {
        return 'amber'
    }

    return item.verification === 'verified' ? 'green' : 'slate'
}

function toggleStatus(item) {
    const permission = item.status === 'published' ? 'unpublish' : 'publish'
    if (props.can?.[permission] === false) {
        return
    }

    const next = item.status === 'published' ? 'draft' : 'published'
    router.post(localPath(`${props.path}/${item.id}/status`), { status: next }, { preserveScroll: true })
}

async function remove(item) {
    if (deleteBusy.value) {
        return
    }

    const accepted = await confirmDelete(item.title || `#${item.id}`, {
        message: tr('سيتم نقل الخريطة إلى سلة المحذوفات. هل تريد المتابعة؟', 'The map will be moved to the trash. Continue?'),
    })
    if (!accepted) {
        return
    }

    deleteBusy.value = true
    router.delete(localPath(`${props.path}/${item.id}`), {
        preserveScroll: true,
        onFinish: () => {
            deleteBusy.value = false
            finishConfirmation()
        },
    })
}

const previewOpen = ref(false)
const previewUrl = ref('')
const previewTitle = ref('')

function openPreview(item) {
    previewUrl.value = localPath(`${props.path}/${item.id}/preview`)
    previewTitle.value = item.title || tr('معاينة الخريطة', 'Map preview')
    previewOpen.value = true
}

watch(() => props.filters, (filters) => {
    filterState.value = {
        search: filters?.search ?? '',
        status: filters?.status ?? 'all',
        type: filters?.type ?? 'all',
        mode: filters?.mode ?? 'all',
        verification: filters?.verification ?? 'all',
        visibility: filters?.visibility ?? 'all',
    }
}, { deep: true })

onBeforeUnmount(() => window.clearTimeout(debounceTimer))
</script>

<template>
    <CmsDashboardLayout :title="pageTitle" :breadcrumb="breadcrumb">
        <template #actions>
            <Link v-if="can.create" :href="localPath(`${path}/create`)" class="pc-btn pc-btn--primary">
                <UiIcon name="plus" :size="16" />
                <span>{{ tr('خريطة جديدة', 'New map') }}</span>
            </Link>
        </template>

        <div class="pc-stack pcdr-enter">
            <MapCreationGuide />

            <div class="pc-metric-grid">
                <MetricCard
                    v-for="metric in metrics"
                    :key="metric.label"
                    :label="metric.label"
                    :value="metric.value"
                    :icon="metric.icon"
                    :tone="metric.tone"
                />
            </div>

            <section class="pc-card">
                <div class="pc-card__head">
                    <div>
                        <h2 class="pc-card__title">{{ pageTitle }}</h2>
                        <p class="pc-card__subtitle">{{ summary }}</p>
                    </div>
                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :disabled="processing" @click="applyFilters(false)">
                        <UiIcon name="refresh" :size="15" />
                        {{ tr('تحديث', 'Refresh') }}
                    </button>
                </div>

                <div class="pc-card__body pc-stack" style="gap: 14px">
                    <DataToolbar
                        :search="filterState.search"
                        :placeholder="tr('ابحث بعنوان الخريطة أو المصدر…', 'Search by map title or source…')"
                        @update:search="(value) => { filterState.search = value; queueSearch() }"
                    >
                        <button v-if="hasFilters" type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="clearFilters">
                            {{ t('ui.clear') || tr('مسح', 'Clear') }}
                        </button>
                    </DataToolbar>

                    <div class="pc-filter-chips" role="tablist" :aria-label="tr('حالة الخريطة', 'Map status')">
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            :aria-selected="filterState.status === tab.value"
                            class="pc-filter-chip"
                            :class="{ 'is-active': filterState.status === tab.value }"
                            @click="changeStatus(tab.value)"
                        >
                            <span>{{ tab.label }}</span>
                            <span class="pc-filter-chip__count">{{ tab.count }}</span>
                        </button>
                    </div>

                    <div class="pc-map-filters">
                        <label v-for="select in filterSelects" :key="select.key">
                            <span>{{ select.label }}</span>
                            <select
                                v-model="filterState[select.key]"
                                :aria-label="select.label"
                                @change="applyFilters(true)"
                            >
                                <option v-for="option in select.options" :key="option.value" :value="option.value">
                                    {{ optionLabel(option) }}
                                </option>
                            </select>
                        </label>
                    </div>

                    <div v-if="rows.length" class="pc-map-grid">
                        <article v-for="item in rows" :key="item.id" class="pc-map-card">
                            <div class="pc-map-card__head">
                                <span class="pc-map-card__icon" aria-hidden="true">
                                    <UiIcon :name="item.mode === 'static' ? 'image' : 'globe'" :size="20" />
                                </span>
                                <div class="pc-map-card__heading">
                                    <h3 class="pc-map-card__title">{{ item.title || '—' }}</h3>
                                    <div class="pc-map-card__badges">
                                        <CmsStatusBadge :status="item.status" :label="item.statusLabel || item.status" />
                                        <span class="pc-badge" :class="`pc-badge--${verificationTone(item)}`">
                                            {{ item.verificationLabel }}
                                        </span>
                                        <span v-if="item.isDemo" class="pc-badge pc-badge--amber">
                                            {{ tr('بيانات تجريبية', 'Demo data') }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <dl class="pc-map-card__meta">
                                <div>
                                    <dt>{{ tr('النوع', 'Type') }}</dt>
                                    <dd>{{ item.mapTypeLabel }}</dd>
                                </div>
                                <div>
                                    <dt>{{ tr('طريقة العرض', 'Mode') }}</dt>
                                    <dd>{{ item.modeLabel }}</dd>
                                </div>
                                <div>
                                    <dt>{{ tr('الطبقات / المرفقات', 'Layers / attachments') }}</dt>
                                    <dd>{{ item.layerCount ?? 0 }} / {{ item.attachmentCount ?? 0 }}</dd>
                                </div>
                                <div>
                                    <dt>{{ tr('الظهور', 'Visibility') }}</dt>
                                    <dd>
                                        <span class="pc-badge" :class="item.isPublic ? 'pc-badge--green' : 'pc-badge--slate'">
                                            {{ item.isPublic ? tr('عامة', 'Public') : tr('خاصة', 'Private') }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt>{{ tr('آخر تحديث', 'Updated') }}</dt>
                                    <dd>{{ item.updatedAt ? formatDate(item.updatedAt) : '—' }}</dd>
                                </div>
                                <div>
                                    <dt>{{ tr('مراجعة السلامة', 'Safety review') }}</dt>
                                    <dd>{{ item.safetyReviewed ? tr('مكتملة', 'Completed') : tr('غير مكتملة', 'Pending') }}</dd>
                                </div>
                            </dl>

                            <div class="pc-map-card__actions">
                                <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="openPreview(item)">
                                    <UiIcon name="eye" :size="15" />
                                    {{ tr('معاينة الخريطة', 'Preview map') }}
                                </button>
                                <span class="pc-toolbar__spacer" />
                                <Link
                                    v-if="can.update"
                                    :href="localPath(`${path}/${item.id}/edit`)"
                                    class="pc-icon-button"
                                    :aria-label="tr('تعديل', 'Edit')"
                                    :title="tr('تعديل', 'Edit')"
                                >
                                    <UiIcon name="edit" :size="16" />
                                </Link>
                                <button
                                    v-if="item.status === 'published' ? can.unpublish !== false : can.publish !== false"
                                    type="button"
                                    class="pc-icon-button"
                                    :aria-label="item.status === 'published' ? tr('إلغاء النشر', 'Unpublish') : tr('نشر', 'Publish')"
                                    :title="item.status === 'published' ? tr('إلغاء النشر', 'Unpublish') : tr('نشر', 'Publish')"
                                    @click="toggleStatus(item)"
                                >
                                    <UiIcon :name="item.status === 'published' ? 'eyeOff' : 'eye'" :size="16" />
                                </button>
                                <button
                                    v-if="can.delete"
                                    type="button"
                                    class="pc-icon-button pc-icon-button--danger"
                                    :aria-label="tr('حذف', 'Delete')"
                                    :title="tr('حذف', 'Delete')"
                                    :disabled="deleteBusy"
                                    @click="remove(item)"
                                >
                                    <UiIcon name="trash" :size="16" />
                                </button>
                            </div>
                        </article>
                    </div>

                    <EmptyState
                        v-else
                        :title="hasFilters ? tr('لا توجد خرائط مطابقة', 'No maps match') : tr('لا توجد خرائط بعد', 'No maps yet')"
                        :message="hasFilters
                            ? tr('جرّب تعديل البحث أو عوامل التصفية.', 'Try adjusting the search or filters.')
                            : tr('أنشئ أول خريطة وابدأ من دليل الإنشاء أعلاه.', 'Create the first map and start from the guide above.')"
                        icon="globe"
                    >
                        <template #default>
                            <div class="pc-form-actions">
                                <button v-if="hasFilters" type="button" class="pc-btn pc-btn--secondary" @click="clearFilters">
                                    {{ t('ui.clear') || tr('مسح', 'Clear') }}
                                </button>
                                <Link v-else-if="can.create" :href="localPath(`${path}/create`)" class="pc-btn pc-btn--primary">
                                    <UiIcon name="plus" :size="16" />
                                    {{ tr('خريطة جديدة', 'New map') }}
                                </Link>
                            </div>
                        </template>
                    </EmptyState>

                    <CmsPagination :pagination="items" :summary="summary" />
                </div>
            </section>
        </div>

        <MapPreviewDialog
            :open="previewOpen"
            :url="previewUrl"
            :title="previewTitle"
            @close="previewOpen = false"
        />
    </CmsDashboardLayout>
</template>
