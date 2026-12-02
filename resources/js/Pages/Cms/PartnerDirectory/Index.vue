<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import CmsPagination from '../../../Components/Dashboard/CmsPagination.vue'
import CmsStatusBadge from '../../../Components/Dashboard/CmsStatusBadge.vue'
import DataTable from '../../../Components/Dashboard/DataTable.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import IconInput from '../../../Components/Ui/IconInput.vue'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    view: { type: String, default: 'partners' },
    items: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
    form: { type: Object, default: () => ({}) },
    editing: { type: [Number, String], default: null },
    can: { type: Object, default: () => ({}) },
})

const { t, localPath, page } = useI18n()
const { confirm, finishConfirmation, setConfirmationBusy } = useAdminNotifications()

function clone(value) {
    return JSON.parse(JSON.stringify(value ?? {}))
}

function formState(value, categories = props.view === 'categories') {
    const state = clone(value)
    if (categories) {
        state.translations = {
            ar: { name: state.translations?.ar?.name ?? '', description: state.translations?.ar?.description ?? '' },
            en: { name: state.translations?.en?.name ?? '', description: state.translations?.en?.description ?? '' },
        }
    } else {
        delete state.translations
    }
    state.logo = null

    return state
}

const form = useForm(formState(props.form))
const localEditing = ref(null)
const localView = ref(null)
const basePath = computed(() => localPath('cms/partner-directory'))
const categoriesPath = computed(() => `${basePath.value}/categories`)
const activeEditing = computed(() => localEditing.value ?? props.editing)
const activeView = computed(() => localView.value ?? props.view)
const isCategories = computed(() => activeView.value === 'categories')
const isEditing = computed(() => activeEditing.value !== null && activeEditing.value !== 'new')
const currentQuery = computed(() => {
    const url = String(page.url ?? '')
    const index = url.indexOf('?')

    return index >= 0 ? url.slice(index) : ''
})
const withQuery = (url) => `${url}${currentQuery.value}`

const breadcrumb = computed(() => [
    { label: t('ui.cms_dashboard'), href: localPath('cms') },
    { label: t('ui.partner_directory.cms_page_title') },
])

const partnerColumns = computed(() => [
    { key: 'partner', label: t('ui.partner_directory.partner') },
    { key: 'category', label: t('ui.partner_directory.category') },
    { key: 'status', label: t('ui.partner_directory.status') },
    { key: 'actions', label: t('ui.partner_directory.actions'), align: 'end' },
])

const categoryColumns = computed(() => [
    { key: 'name', label: t('name') },
    { key: 'status', label: t('ui.partner_directory.status') },
    { key: 'partners', label: t('ui.partner_directory.partners_tab') },
    { key: 'order', label: t('ui.partner_directory.order') },
    { key: 'actions', label: t('ui.partner_directory.actions'), align: 'end' },
])

const statusOptions = computed(() => [
    { value: 'all', label: t('ui.partner_directory.all_statuses') },
    { value: 'draft', label: t('draft') },
    { value: 'published', label: t('published') },
    { value: 'archived', label: t('archived') },
])

const categoryFilterOptions = computed(() => [
    { value: '', label: t('ui.partner_directory.all_categories') },
    ...props.categories.map((category) => ({ value: category.slug, label: category.label })),
])

const sortOptions = computed(() => [
    { value: 'display_order', label: t('ui.partner_directory.sort_display_order') },
    { value: 'status', label: t('ui.partner_directory.sort_status') },
    { value: 'updated_at', label: t('ui.partner_directory.sort_updated') },
])

const formStatusOptions = computed(() => statusOptions.value.slice(1).filter((option) => {
    if (option.value === 'draft') {
        return true
    }
    if (option.value === 'published') {
        return activeEditing.value !== null && activeEditing.value !== 'new'
            ? (Boolean(props.form.status === 'published') || Boolean(props.can.publish))
            : Boolean(props.can.publish)
    }
    return Boolean(props.can.unpublish) || props.form.status !== 'published'
}))

const statusChips = computed(() => [
    { key: 'all', label: t('ui.all'), value: props.counts?.all ?? 0 },
    { key: 'published', label: t('published'), value: props.counts?.published ?? 0 },
    { key: 'draft', label: t('draft'), value: props.counts?.draft ?? 0 },
    { key: 'archived', label: t('archived'), value: props.counts?.archived ?? 0 },
])

const hasActiveFilters = computed(() => Boolean(
    searchTerm.value
    || (!isCategories.value && statusFilter.value !== 'all')
    || (!isCategories.value && categoryFilter.value)
    || (!isCategories.value && sort.value !== 'display_order')
    || (!isCategories.value && direction.value !== 'asc')
    || Number(perPage.value) !== 20,
))

const summary = computed(() => {
    let value = String(t('ui.cms_content_page.showing') ?? '')
    for (const [name, replacement] of Object.entries({
        from: props.pagination?.from ?? 0,
        to: props.pagination?.to ?? 0,
        total: props.pagination?.total ?? 0,
    })) {
        value = value.replaceAll(`:${name}`, String(replacement))
    }

    return value
})

const searchTerm = ref(props.filters?.search ?? '')
const statusFilter = ref(props.filters?.status ?? 'all')
const categoryFilter = ref(props.filters?.category ?? '')
const sort = ref(props.filters?.sort ?? 'display_order')
const direction = ref(props.filters?.direction ?? 'asc')
const perPage = ref(Number(props.filters?.per_page ?? props.pagination?.perPage ?? 20))
const processing = ref(false)
const actionBusy = ref(false)
const formOpen = ref(props.editing !== null)
const reorderDrafts = ref({})
const logoInput = ref(null)
const logoPreviewUrl = ref('')
let debounceTimer = null

function releaseLogoPreview() {
    if (logoPreviewUrl.value.startsWith('blob:')) {
        URL.revokeObjectURL(logoPreviewUrl.value)
    }
    logoPreviewUrl.value = ''
}

watch(() => props.form, (value) => {
    releaseLogoPreview()
    if (logoInput.value) {
        logoInput.value.value = ''
    }

    const values = formState(value)
    form.defaults(values)
    form.reset()
    form.clearErrors()
}, { deep: true })

watch(() => props.editing, (value) => {
    localEditing.value = null
    localView.value = null
    formOpen.value = value !== null
}, { immediate: true })

watch(formOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : ''
    if (open) {
        window.requestAnimationFrame(() => {
            document.querySelector('[data-partner-dialog] input, [data-partner-dialog] select, [data-partner-dialog] textarea, [data-partner-dialog] button')?.focus?.()
        })
    }
})

watch(() => props.filters, (filters) => {
    searchTerm.value = filters?.search ?? ''
    statusFilter.value = filters?.status ?? 'all'
    categoryFilter.value = filters?.category ?? ''
    sort.value = filters?.sort ?? 'display_order'
    direction.value = filters?.direction ?? 'asc'
    perPage.value = Number(filters?.per_page ?? props.pagination?.perPage ?? 20)
}, { deep: true })

watch(() => props.items, (items) => {
    const drafts = {}
    for (const item of items) {
        drafts[item.id] = item.displayOrder
    }
    reorderDrafts.value = drafts
}, { deep: true, immediate: true })

function fieldError(path) {
    return form.errors?.[path] ?? ''
}

function translate(key, replacements = {}) {
    let value = String(t(key) ?? '')
    for (const [name, replacement] of Object.entries(replacements)) {
        value = value.replaceAll(`:${name}`, String(replacement ?? ''))
    }

    return value
}

function applyFilters() {
    window.clearTimeout(debounceTimer)

    const query = {}
    const search = String(searchTerm.value).trim()
    if (search !== '') {
        query.search = search
    }

    if (isCategories.value) {
        if (Number(perPage.value) !== 20) {
            query.per_page = Number(perPage.value)
        }

        router.get(categoriesPath.value, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => { processing.value = true },
            onFinish: () => { processing.value = false },
        })

        return
    }

    if (statusFilter.value && statusFilter.value !== 'all') {
        query.status = statusFilter.value
    }
    if (categoryFilter.value) {
        query.category = categoryFilter.value
    }
    if (sort.value !== 'display_order') {
        query.sort = sort.value
    }
    if (direction.value !== 'asc') {
        query.direction = direction.value
    }
    if (Number(perPage.value) !== 20) {
        query.per_page = Number(perPage.value)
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
    debounceTimer = window.setTimeout(() => applyFilters(), 350)
}

function clearFilters() {
    searchTerm.value = ''
    statusFilter.value = 'all'
    categoryFilter.value = ''
    sort.value = 'display_order'
    direction.value = 'asc'
    perPage.value = 20
    applyFilters()
}

function setStatusFilter(status) {
    statusFilter.value = status
    applyFilters()
}

function toggleDirection() {
    direction.value = direction.value === 'asc' ? 'desc' : 'asc'
    applyFilters()
}

function chooseLogo(event) {
    const file = event.target.files?.[0] ?? null
    releaseLogoPreview()
    form.logo = file
    if (file) {
        logoPreviewUrl.value = URL.createObjectURL(file)
    }
}

function clearLogoSelection() {
    form.logo = null
    releaseLogoPreview()
    if (logoInput.value) {
        logoInput.value.value = ''
    }
}

function closeForm(force = false) {
    if (!force && form.isDirty && !window.confirm(t('ui.partner_directory.unsaved_confirm', 'You have unsaved changes. Close without saving?'))) {
        return
    }

    formOpen.value = false
    localEditing.value = null
    localView.value = null
}

function openPartnerCreate() {
    form.defaults(formState({
        directory_partner_category_id: '',
        status: 'draft',
        published_at: '',
        display_order: 0,
        logo: null,
        currentLogo: null,
    }, false))
    form.reset()
    form.clearErrors()
    clearLogoSelection()
    localView.value = 'partners'
    localEditing.value = 'new'
    formOpen.value = true
}

function openCategoryCreate() {
    form.defaults(formState({
        slug: '',
        is_active: true,
        display_order: 0,
        translations: {
            ar: { name: '', description: '' },
            en: { name: '', description: '' },
        },
    }, true))
    form.reset()
    form.clearErrors()
    clearLogoSelection()
    localView.value = 'categories'
    localEditing.value = 'new'
    formOpen.value = true
}

function onFormKeydown(event) {
    if (event.key === 'Escape' && formOpen.value) {
        event.preventDefault()
        closeForm()
    }
}

function submitForm() {
    const url = isCategories.value
        ? (isEditing.value
            ? `${basePath.value}/categories/${activeEditing.value}`
            : `${basePath.value}/categories`)
        : (isEditing.value
            ? `${basePath.value}/partners/${activeEditing.value}`
            : `${basePath.value}/partners`)

    form[isEditing.value ? 'put' : 'post'](withQuery(url), {
        preserveScroll: true,
        forceFormData: !isCategories.value,
        onSuccess: () => {
            formOpen.value = false
            localEditing.value = null
            localView.value = null
            clearLogoSelection()
        },
    })
}

function finishAction() {
    actionBusy.value = false
    setConfirmationBusy(false)
    finishConfirmation()
}

function submitPartnerStatus(row, status) {
    actionBusy.value = true
    router.post(withQuery(`${basePath.value}/partners/${row.id}/status`), { status }, {
        preserveScroll: true,
        onFinish: finishAction,
    })
}

function requestPartnerStatus(row, status) {
    const messageKey = status === 'archived'
        ? 'confirm_archive_partner'
        : status === 'draft' && row.status === 'published'
            ? 'confirm_unpublish_partner'
            : null

    if (! messageKey) {
        submitPartnerStatus(row, status)

        return
    }

    confirm({ message: t(`ui.partner_directory.${messageKey}`), danger: status === 'archived' }).then((accepted) => {
        if (! accepted) {
            return
        }

        setConfirmationBusy(true)
        submitPartnerStatus(row, status)
    })
}

function requestCategoryStatus(row) {
    if (row.isActive) {
        confirm({ message: t('ui.partner_directory.confirm_deactivate_category') }).then((accepted) => {
            if (! accepted) {
                return
            }

            setConfirmationBusy(true)
            submitCategoryStatus(row)
        })

        return
    }

    submitCategoryStatus(row)
}

function submitCategoryStatus(row) {
    actionBusy.value = true
    router.post(withQuery(`${basePath.value}/categories/${row.id}/status`), {
        is_active: ! row.isActive,
    }, {
        preserveScroll: true,
        onFinish: finishAction,
    })
}

function updateOrder(row) {
    const segment = isCategories.value ? 'categories' : 'partners'
    actionBusy.value = true
    router.post(withQuery(`${basePath.value}/${segment}/reorder`), {
        id: row.id,
        display_order: Number(reorderDrafts.value[row.id] ?? row.displayOrder),
    }, {
        preserveScroll: true,
        onFinish: () => { actionBusy.value = false },
    })
}

function requestDelete(row) {
    const message = isCategories.value
        ? t('ui.partner_directory.confirm_delete_category')
        : t('ui.partner_directory.confirm_delete_partner')

    confirm({ message, danger: true }).then((accepted) => {
        if (! accepted) {
            return
        }

        setConfirmationBusy(true)
        actionBusy.value = true
        const segment = isCategories.value ? 'categories' : 'partners'
        router.delete(withQuery(`${basePath.value}/${segment}/${row.id}`), {
            preserveScroll: true,
            onFinish: () => {
                actionBusy.value = false
                setConfirmationBusy(false)
                finishConfirmation()
            },
        })
    })
}

onMounted(() => {
    window.addEventListener('keydown', onFormKeydown)
})

onBeforeUnmount(() => {
    window.clearTimeout(debounceTimer)
    releaseLogoPreview()
    window.removeEventListener('keydown', onFormKeydown)
    document.body.style.overflow = ''
})
</script>

<template>
    <CmsDashboardLayout
        :title="t('ui.partner_directory.cms_page_title')"
        :subtitle="t('ui.partner_directory.cms_page_description')"
        :eyebrow="t('ui.dashboard_content_studio')"
        :breadcrumb="breadcrumb"
    >
        <div class="pc-stack pdd-page pcdr-enter">
            <section class="pc-card pdd-notice">
                <div class="pdd-notice__icon" aria-hidden="true">
                    <UiIcon name="info" :size="18" />
                </div>
                <p>{{ t('ui.partner_directory.cms_disclaimer') }}</p>
            </section>

            <section
                class="pc-card"
                :aria-busy="processing || actionBusy || form.processing ? 'true' : undefined"
            >
                <div class="pc-card__head pdd-head">
                    <div>
                        <h2 class="pc-card__title">{{ t('ui.partner_directory.cms_page_title') }}</h2>
                        <p class="pc-card__subtitle">{{ summary }}</p>
                    </div>

                    <div class="pdd-head__actions">
                        <button
                            v-if="can.create"
                            type="button"
                            class="pc-btn pc-btn--primary pc-btn--sm"
                            @click="openPartnerCreate"
                        >
                            <UiIcon name="plus" :size="14" />
                            {{ t('ui.partner_directory.new_partner') }}
                        </button>
                        <button
                            v-if="can.create"
                            type="button"
                            class="pc-btn pc-btn--secondary pc-btn--sm"
                            @click="openCategoryCreate"
                        >
                            <UiIcon name="layers" :size="14" />
                            {{ t('ui.partner_directory.new_category') }}
                        </button>
                    </div>
                </div>

                <div class="pdd-tabs" role="tablist" :aria-label="t('ui.partner_directory.cms_page_title')">
                    <Link
                        :href="withQuery(basePath)"
                        class="pdd-tab"
                        :class="{ 'is-active': !isCategories }"
                        :aria-current="!isCategories ? 'page' : undefined"
                        role="tab"
                        :aria-selected="!isCategories ? 'true' : 'false'"
                    >
                        {{ t('ui.partner_directory.partners_tab') }}
                    </Link>
                    <Link
                        :href="withQuery(categoriesPath)"
                        class="pdd-tab"
                        :class="{ 'is-active': isCategories }"
                        :aria-current="isCategories ? 'page' : undefined"
                        role="tab"
                        :aria-selected="isCategories ? 'true' : 'false'"
                    >
                        {{ t('ui.partner_directory.categories_tab') }}
                    </Link>
                </div>

                <div class="pc-toolbar pdd-toolbar">
                    <IconInput
                        v-model="searchTerm"
                        class="pc-search"
                        leading-icon="search"
                        search
                        clearable
                        :label="t('ui.partner_directory.search')"
                        :placeholder="t('ui.partner_directory.search')"
                        :disabled="processing || actionBusy || form.processing"
                        @input="queueSearch"
                    />

                    <template v-if="!isCategories">
                        <label class="pc-field">
                            <span class="pc-label">{{ t('ui.partner_directory.status') }}</span>
                            <select
                                v-model="statusFilter"
                                class="pc-select pc-select--sm"
                                :disabled="processing || actionBusy || form.processing"
                                @change="applyFilters"
                            >
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </label>

                        <label class="pc-field">
                            <span class="pc-label">{{ t('ui.partner_directory.category') }}</span>
                            <select
                                v-model="categoryFilter"
                                class="pc-select pc-select--sm"
                                :disabled="processing || actionBusy || form.processing"
                                @change="applyFilters"
                            >
                                <option v-for="option in categoryFilterOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </label>

                        <label class="pc-field">
                            <span class="pc-label">{{ t('ui.partner_directory.sort') }}</span>
                            <select
                                v-model="sort"
                                class="pc-select pc-select--sm"
                                :disabled="processing || actionBusy || form.processing"
                                @change="applyFilters"
                            >
                                <option v-for="option in sortOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </label>

                        <button
                            class="pc-btn pc-btn--ghost pc-btn--sm pdd-direction"
                            type="button"
                            :disabled="processing || actionBusy || form.processing"
                            :aria-label="direction === 'asc' ? t('ui.partner_directory.descending') : t('ui.partner_directory.ascending')"
                            @click="toggleDirection"
                        >
                            {{ direction === 'asc' ? '↑' : '↓' }}
                            <span class="pdd-action-label">{{ direction === 'asc' ? t('ui.partner_directory.ascending') : t('ui.partner_directory.descending') }}</span>
                        </button>
                    </template>

                    <label class="pc-field pdd-per-page">
                        <span class="pc-label">{{ t('ui.partner_directory.per_page') }}</span>
                        <select
                            v-model.number="perPage"
                            class="pc-select pc-select--sm"
                            :disabled="processing || actionBusy || form.processing"
                            @change="applyFilters"
                        >
                            <option v-for="size in [10, 20, 50]" :key="size" :value="size">{{ size }}</option>
                        </select>
                    </label>

                    <button
                        v-if="hasActiveFilters"
                        class="pc-btn pc-btn--ghost pc-btn--sm"
                        type="button"
                        :disabled="processing || actionBusy || form.processing"
                        @click="clearFilters"
                    >
                        <UiIcon name="refresh" :size="14" />
                        {{ t('ui.clear') }}
                    </button>
                </div>

                <div v-if="!isCategories" class="pdd-chips" role="group" :aria-label="t('ui.partner_directory.status')">
                    <button
                        v-for="chip in statusChips"
                        :key="chip.key"
                        type="button"
                        class="pc-badge pdd-chip"
                        :class="{ 'pc-badge--teal': chip.key === 'published' }"
                        :aria-pressed="statusFilter === chip.key ? 'true' : 'false'"
                        :disabled="processing || actionBusy || form.processing"
                        @click="setStatusFilter(chip.key)"
                    >
                        {{ chip.label }} · {{ chip.value }}
                    </button>
                </div>

                <div v-if="processing || actionBusy || form.processing" class="pdd-loading" role="status">
                    <span class="pc-btn__spinner" aria-hidden="true" />
                    {{ t('ui.loading') }}
                </div>

                <template v-if="!isCategories">
                    <DataTable
                        v-if="items.length"
                        :columns="partnerColumns"
                        :empty-title="t('ui.partner_directory.no_partners')"
                    >
                        <tr v-for="row in items" :key="row.id">
                            <td>
                                <div class="pdd-identity">
                                    <span class="pdd-thumb">
                                        <img v-if="row.logoUrl" :src="row.logoUrl" :alt="row.label" loading="lazy">
                                        <UiIcon v-else name="image" :size="16" />
                                    </span>
                                    <span>
                                        <span class="pc-table__primary">{{ row.label }}</span>
                                        <span class="pc-table__secondary" dir="auto">{{ row.logoName || `partner-${row.id}` }}</span>
                                    </span>
                                </div>
                            </td>
                            <td>{{ row.category || t('ui.partner_directory.other_partners') }}</td>
                            <td><CmsStatusBadge :status="row.status" /></td>
                            <td>
                                <div class="pc-table__actions pdd-actions">
                                    <Link
                                        v-if="can.update"
                                        :href="withQuery(`${basePath}/partners/${row.id}/edit`)"
                                        class="pc-btn pc-btn--secondary pc-btn--sm"
                                    >
                                        <UiIcon name="edit" :size="14" />
                                        <span class="pdd-action-label">{{ t('ui.edit') }}</span>
                                    </Link>
                                    <button
                                        v-if="can.publish && row.status !== 'published'"
                                        class="pc-btn pc-btn--ghost pc-btn--sm"
                                        type="button"
                                        :disabled="actionBusy"
                                        @click="requestPartnerStatus(row, 'published')"
                                    >
                                        <UiIcon name="eye" :size="14" />
                                        {{ t('ui.partner_directory.publish') }}
                                    </button>
                                    <button
                                        v-if="can.unpublish && row.status === 'published'"
                                        class="pc-btn pc-btn--ghost pc-btn--sm"
                                        type="button"
                                        :disabled="actionBusy"
                                        @click="requestPartnerStatus(row, 'draft')"
                                    >
                                        <UiIcon name="eyeOff" :size="14" />
                                        {{ t('ui.partner_directory.unpublish') }}
                                    </button>
                                    <button
                                        v-if="can.update && row.status !== 'archived' && (row.status !== 'published' || can.unpublish)"
                                        class="pc-btn pc-btn--ghost pc-btn--sm"
                                        type="button"
                                        :disabled="actionBusy"
                                        @click="requestPartnerStatus(row, 'archived')"
                                    >
                                        <UiIcon name="inbox" :size="14" />
                                        {{ t('ui.partner_directory.archive') }}
                                    </button>
                                    <form class="pdd-order" @submit.prevent="updateOrder(row)">
                                        <label class="sr-only" :for="`partner-order-${row.id}`">
                                            {{ t('ui.partner_directory.order') }}
                                        </label>
                                        <input
                                            :id="`partner-order-${row.id}`"
                                            v-model.number="reorderDrafts[row.id]"
                                            class="pc-input pdd-order__input"
                                            type="number"
                                            min="0"
                                            max="100000"
                                            :disabled="!can.update || actionBusy"
                                        >
                                        <button
                                            class="pc-btn pc-btn--ghost pc-btn--sm"
                                            type="submit"
                                            :disabled="!can.update || actionBusy"
                                        >
                                            {{ t('ui.partner_directory.reorder') }}
                                        </button>
                                    </form>
                                    <button
                                        v-if="can.delete"
                                        class="pc-btn pc-btn--danger pc-btn--sm"
                                        type="button"
                                        :disabled="actionBusy"
                                        @click="requestDelete(row)"
                                    >
                                        <UiIcon name="trash" :size="14" />
                                        <span class="pdd-action-label">{{ t('ui.delete') }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </DataTable>
                    <EmptyState
                        v-else
                        :title="t('ui.partner_directory.no_partners')"
                        :message="hasActiveFilters
                            ? t('ui.partner_directory.no_partners_hint')
                            : t('ui.partner_directory.cms_page_description')"
                        icon="image"
                    />
                </template>

                <template v-else>
                    <DataTable
                        v-if="items.length"
                        :columns="categoryColumns"
                        :empty-title="t('ui.partner_directory.no_categories')"
                    >
                        <tr v-for="row in items" :key="row.id">
                            <td>
                                <span class="pc-table__primary">{{ row.name }}</span>
                                <span class="pc-table__secondary" dir="auto">{{ row.slug }}</span>
                            </td>
                            <td>
                                <CmsStatusBadge
                                    :status="row.isActive ? 'active' : 'inactive'"
                                    :label="row.isActive ? t('ui.partner_directory.active') : t('inactive')"
                                />
                            </td>
                            <td>{{ row.partnerCount }}</td>
                            <td>{{ row.displayOrder }}</td>
                            <td>
                                <div class="pc-table__actions pdd-actions">
                                    <Link
                                        v-if="can.update"
                                        :href="withQuery(`${basePath}/categories/${row.id}/edit`)"
                                        class="pc-btn pc-btn--secondary pc-btn--sm"
                                    >
                                        <UiIcon name="edit" :size="14" />
                                        <span class="pdd-action-label">{{ t('ui.edit') }}</span>
                                    </Link>
                                    <button
                                        v-if="can.update"
                                        class="pc-btn pc-btn--ghost pc-btn--sm"
                                        type="button"
                                        :disabled="actionBusy"
                                        @click="requestCategoryStatus(row)"
                                    >
                                        <UiIcon :name="row.isActive ? 'eyeOff' : 'eye'" :size="14" />
                                        {{ row.isActive ? t('ui.partner_directory.deactivate') : t('ui.partner_directory.activate') }}
                                    </button>
                                    <form class="pdd-order" @submit.prevent="updateOrder(row)">
                                        <label class="sr-only" :for="`category-order-${row.id}`">
                                            {{ t('ui.partner_directory.order') }}
                                        </label>
                                        <input
                                            :id="`category-order-${row.id}`"
                                            v-model.number="reorderDrafts[row.id]"
                                            class="pc-input pdd-order__input"
                                            type="number"
                                            min="0"
                                            max="100000"
                                            :disabled="!can.update || actionBusy"
                                        >
                                        <button
                                            class="pc-btn pc-btn--ghost pc-btn--sm"
                                            type="submit"
                                            :disabled="!can.update || actionBusy"
                                        >
                                            {{ t('ui.partner_directory.reorder') }}
                                        </button>
                                    </form>
                                    <button
                                        v-if="can.delete"
                                        class="pc-btn pc-btn--danger pc-btn--sm"
                                        type="button"
                                        :disabled="actionBusy || row.partnerCount > 0"
                                        :title="row.partnerCount > 0 ? t('ui.partner_directory.category_has_partners') : undefined"
                                        @click="requestDelete(row)"
                                    >
                                        <UiIcon name="trash" :size="14" />
                                        <span class="pdd-action-label">{{ t('ui.delete') }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </DataTable>
                    <EmptyState
                        v-else
                        :title="t('ui.partner_directory.no_categories')"
                        :message="t('ui.partner_directory.cms_page_description')"
                        icon="layers"
                    />
                </template>

                <CmsPagination
                    :pagination="pagination"
                    :summary="summary"
                    page-key="page"
                />
            </section>

            <div v-if="formOpen" class="pc-dialog" role="dialog" aria-modal="true" :aria-labelledby="isCategories ? 'pdd-category-form-title' : 'pdd-partner-form-title'" data-partner-dialog>
                <div class="pc-dialog__backdrop" @click="closeForm()" />
            <section class="pc-card pdd-form pc-dialog__panel" :aria-label="isCategories ? t('ui.partner_directory.edit_category') : t('ui.partner_directory.edit_partner')">
                <div class="pc-card__head">
                    <div>
                        <h2 :id="isCategories ? 'pdd-category-form-title' : 'pdd-partner-form-title'" class="pc-card__title">
                            {{ isCategories ? t('ui.partner_directory.edit_category') : t('ui.partner_directory.edit_partner') }}
                        </h2>
                        <p class="pc-card__subtitle">{{ t('ui.partner_directory.cms_disclaimer') }}</p>
                    </div>
                    <button class="pc-btn pc-btn--ghost pc-btn--sm" type="button" @click="closeForm()">
                        <UiIcon name="close" :size="14" />
                        {{ t('cms_close') }}
                    </button>
                </div>

                <form class="pdd-form__body" @submit.prevent="submitForm">
                    <template v-if="!isCategories">
                        <div class="pdd-form__grid">
                            <label class="pc-field">
                                <span class="pc-label">{{ t('ui.partner_directory.category') }}</span>
                                <select
                                    v-model="form.directory_partner_category_id"
                                    class="pc-select"
                                    :aria-invalid="fieldError('directory_partner_category_id') ? 'true' : undefined"
                                >
                                    <option value="">{{ t('ui.partner_directory.all_categories') }}</option>
                                    <option v-for="category in categories" :key="category.value" :value="category.value">
                                        {{ category.label }}
                                    </option>
                                </select>
                                <span v-if="fieldError('directory_partner_category_id')" class="pc-hint pc-hint--error">
                                    {{ fieldError('directory_partner_category_id') }}
                                </span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ t('ui.partner_directory.status') }}</span>
                                <select v-model="form.status" class="pc-select">
                                    <option v-for="option in formStatusOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                                <span v-if="fieldError('status')" class="pc-hint pc-hint--error">{{ fieldError('status') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ t('ui.partner_directory.order') }}</span>
                                <input v-model.number="form.display_order" class="pc-input" type="number" min="0" max="100000">
                                <span class="pc-hint">{{ t('ui.partner_directory.order_hint') }}</span>
                            </label>

                            <label v-if="form.status === 'published'" class="pc-field">
                                <span class="pc-label">{{ t('published_on') }}</span>
                                <input v-model="form.published_at" class="pc-input" type="date">
                            </label>
                        </div>

                        <div class="pdd-logo-field">
                            <div class="pc-content-media__head">
                                <span class="pc-label">{{ t('ui.partner_directory.logo') }}</span>
                                <button
                                    v-if="form.currentLogo || form.logo"
                                    class="pc-btn pc-btn--ghost pc-btn--sm"
                                    type="button"
                                    @click="clearLogoSelection"
                                >
                                    {{ t('ui.partner_directory.clear_logo_selection') }}
                                </button>
                            </div>

                            <div class="pc-content-media__current">
                                <img
                                    v-if="logoPreviewUrl || form.currentLogo?.url"
                                    class="pdd-logo-preview"
                                    :src="logoPreviewUrl || form.currentLogo.url"
                                    :alt="t('ui.partner_directory.current_logo')"
                                >
                                <span v-else class="pc-content-media__placeholder" aria-hidden="true">
                                    <UiIcon name="image" :size="18" />
                                </span>
                                <span class="pc-content-media__name">
                                    {{ form.logo?.name || form.currentLogo?.name || t('ui.partner_directory.choose_logo') }}
                                </span>
                            </div>

                            <label class="pc-btn pc-btn--secondary pc-btn--sm pdd-logo-picker">
                                <UiIcon name="image" :size="14" />
                                {{ form.currentLogo ? t('ui.partner_directory.replace_logo') : t('ui.partner_directory.choose_logo') }}
                                <input
                                    ref="logoInput"
                                    class="sr-only"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,image/gif"
                                    :aria-invalid="fieldError('logo') ? 'true' : undefined"
                                    @change="chooseLogo"
                                >
                            </label>
                            <p class="pc-hint">{{ t('ui.partner_directory.logo_hint') }}</p>
                            <p v-if="fieldError('logo')" class="pc-hint pc-hint--error">{{ fieldError('logo') }}</p>
                        </div>
                    </template>

                    <template v-else>
                        <div class="pdd-form__grid">
                            <label class="pc-field">
                                <span class="pc-label">{{ t('ui.partner_directory.slug') }}</span>
                                <input
                                    v-model="form.slug"
                                    class="pc-input"
                                    dir="ltr"
                                    autocomplete="off"
                                    :aria-invalid="fieldError('slug') ? 'true' : undefined"
                                >
                                <span class="pc-hint">{{ t('ui.partner_directory.slug_hint') }}</span>
                                <span v-if="fieldError('slug')" class="pc-hint pc-hint--error">{{ fieldError('slug') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ t('ui.partner_directory.order') }}</span>
                                <input v-model.number="form.display_order" class="pc-input" type="number" min="0" max="100000">
                                <span class="pc-hint">{{ t('ui.partner_directory.order_hint') }}</span>
                            </label>
                        </div>

                        <label class="pc-check">
                            <input v-model="form.is_active" type="checkbox">
                            <span>{{ t('ui.partner_directory.active') }}</span>
                        </label>
                    </template>

                    <div v-if="isCategories" class="pdd-translations">
                        <div
                            v-for="locale in ['ar', 'en']"
                            :key="locale"
                            class="pdd-translation"
                            :lang="locale"
                            :dir="locale === 'ar' ? 'rtl' : 'ltr'"
                        >
                            <h3 class="pc-card__title">{{ locale === 'ar' ? t('cms_arabic_content') : t('cms_english_content') }}</h3>

                            <label class="pc-field">
                                <span class="pc-label">{{ t('name') }}</span>
                                <input
                                    v-model="form.translations[locale].name"
                                    class="pc-input"
                                    :aria-invalid="fieldError(`translations.${locale}.name`) ? 'true' : undefined"
                                >
                                <span v-if="fieldError(`translations.${locale}.name`)" class="pc-hint pc-hint--error">
                                    {{ fieldError(`translations.${locale}.name`) }}
                                </span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ t('description') }}</span>
                                <textarea
                                    v-model="form.translations[locale].description"
                                    class="pc-input"
                                    rows="3"
                                    :aria-invalid="fieldError(`translations.${locale}.description`) ? 'true' : undefined"
                                />
                                <span v-if="fieldError(`translations.${locale}.description`)" class="pc-hint pc-hint--error">
                                    {{ fieldError(`translations.${locale}.description`) }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="pdd-form__footer">
                        <button class="pc-btn pc-btn--primary pc-btn--sm" type="submit" :disabled="form.processing">
                            <span v-if="form.processing" class="pc-btn__spinner" aria-hidden="true" />
                            {{ form.processing ? t('ui.partner_directory.saving') : t('cms_save') }}
                        </button>
                        <button class="pc-btn pc-btn--ghost pc-btn--sm" type="button" @click="closeForm()">
                            {{ t('ui.cancel') }}
                        </button>
                    </div>
                </form>
            </section>
            </div>
        </div>
    </CmsDashboardLayout>
</template>

<style scoped>
.pc-dialog { position: fixed; inset: 0; z-index: 1200; display: grid; place-items: center; padding: 16px; }
.pc-dialog__backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.45); }
.pc-dialog__panel { position: relative; width: min(100%, 980px); max-height: calc(100dvh - 32px); overflow: auto; margin: 0; }
@media (max-width: 760px) {
    .pc-dialog { padding: 8px; }
    .pc-dialog__panel { max-height: calc(100dvh - 16px); }
}
</style>
