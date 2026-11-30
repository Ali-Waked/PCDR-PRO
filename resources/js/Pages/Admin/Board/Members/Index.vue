<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../../Layouts/AppLayout.vue'
import DataTable from '../../../../Components/Dashboard/DataTable.vue'
import EmptyState from '../../../../Components/Dashboard/EmptyState.vue'
import MediaVisual from '../../../../Components/Cms/Media/MediaVisual.vue'
import MetricCard from '../../../../Components/Dashboard/MetricCard.vue'
import PageHeader from '../../../../Components/Dashboard/PageHeader.vue'
import SelectField from '../../../../Components/Ui/SelectField.vue'
import TextField from '../../../../Components/Ui/TextField.vue'
import { useLocale } from '../../../../Composables/useLocale'
import { useAdminNotifications } from '../../../../composables/useAdminNotifications'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.board_page.members_title',
        subtitleKey: 'ui.board_page.members_subtitle',
        eyebrowKey: 'ui.admin_nav.board',
        showHeader: false,
    }, () => page),
})

const props = defineProps({
    members: { type: Array, default: () => [] },
    terms: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ term: null, search: '', status: '', position: '' }) },
    positions: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { t, localePath } = useLocale()
const { confirm } = useAdminNotifications()

const orderedMembers = ref([...props.members])
const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? '')
const position = ref(props.filters.position ?? '')
const termId = ref(props.filters.term ?? '')

watch(() => props.members, (members) => {
    orderedMembers.value = [...members]
})

const columns = computed(() => [
    { key: 'member', label: t('ui.board_page.member') },
    { key: 'position', label: t('ui.board_page.position') },
    { key: 'term', label: t('ui.board_page.term') },
    { key: 'status', label: t('ui.board_page.status') },
    { key: 'consent', label: t('ui.board_page.consent') },
    { key: 'actions', label: t('ui.board_page.actions'), align: 'end' },
])

const termOptions = computed(() => [
    { value: '', label: t('ui.board_page.all_terms') },
    ...props.terms.map((term) => ({
        value: term.id,
        label: term.title ?? `${term.start_year}–${term.end_year}`,
    })),
])

const statusOptions = computed(() => [
    { value: '', label: t('ui.board_page.all_statuses') },
    ...props.statuses,
])

const positionOptions = computed(() => [
    { value: '', label: t('ui.board_page.all_positions') },
    ...props.positions,
])

const metrics = computed(() => [
    {
        label: t('ui.board_page.members'),
        value: props.members.length,
        icon: 'users',
        tone: 'teal',
    },
    {
        label: t('ui.board_page.published_members'),
        value: Number(props.summary.published ?? 0),
        icon: 'check',
        tone: 'navy',
    },
    {
        label: t('ui.board_page.draft_members'),
        value: Number(props.summary.draft ?? 0),
        icon: 'file',
        tone: 'sand',
    },
    {
        label: t('ui.board_page.missing_consent'),
        value: Number(props.summary.missing_consent ?? 0),
        icon: 'alert',
        tone: 'sand',
    },
])

let filterTimer = null
const savingOrder = ref(false)

function applyFilters() {
    router.get(localePath('/admin/board/members'), {
        term: termId.value || undefined,
        search: search.value || undefined,
        status: status.value || undefined,
        position: position.value || undefined,
    }, { preserveScroll: true, preserveState: true, replace: true })
}

function scheduleFilters() {
    if (filterTimer !== null) {
        window.clearTimeout(filterTimer)
    }
    filterTimer = window.setTimeout(applyFilters, 250)
}

function url(path) {
    return localePath(path)
}

function post(path, data = {}) {
    router.post(url(path), data, { preserveScroll: true })
}

async function publish(member) {
    if (!member.consent_obtained || !member.consent_date) {
        return
    }

    if (await confirm({
        title: t('ui.board_page.confirm_publish'),
        message: t('ui.board_page.confirm_publish_message'),
        confirmLabel: t('ui.board_page.publish'),
    }) === false) {
        return
    }

    post(`/admin/board/members/${member.id}/publish`)
}

async function archive(member) {
    if (await confirmArchive() === false) {
        return
    }

    post(`/admin/board/members/${member.id}/archive`)
}

function confirmArchive() {
    return confirm({
        title: t('ui.board_page.confirm_archive'),
        message: t('ui.board_page.confirm_archive_message'),
        confirmLabel: t('ui.board_page.archive'),
    })
}

async function remove(member) {
    if (await confirmDelete() === false) {
        return
    }

    router.delete(url(`/admin/board/members/${member.id}`), { preserveScroll: true })
}

function confirmDelete() {
    return confirm({
        title: t('ui.board_page.confirm_delete_member'),
        message: t('ui.board_page.confirm_delete_member_message'),
        danger: true,
    })
}

function move(index, direction) {
    const target = index + direction
    if (target < 0 || target >= orderedMembers.value.length) {
        return
    }

    const reordered = [...orderedMembers.value]
    const [moved] = reordered.splice(index, 1)
    reordered.splice(target, 0, moved)
    orderedMembers.value = reordered.map((member, order) => ({ ...member, sort_order: order }))
}

function saveOrder() {
    const activeTermId = termId.value || props.summary.current_term?.id
    if (! activeTermId || savingOrder.value) {
        return
    }

    savingOrder.value = true
    router.post(url(`/admin/board/members/${activeTermId}/reorder`), {
        orders: orderedMembers.value.map((member, index) => ({
            id: member.id,
            sort_order: index,
        })),
    }, {
        preserveScroll: true,
        onFinish: () => {
            savingOrder.value = false
        },
    })
}
</script>

<template>
    <Head :title="t('ui.board_page.members_title')" />

    <div class="pc-stack pcdr-enter">
        <PageHeader
            :eyebrow="t('ui.admin_nav.board')"
            :title="t('ui.board_page.members_title')"
            :subtitle="t('ui.board_page.members_subtitle')"
        >
            <template #actions>
                <Link :href="url('/admin/board/terms')" class="pc-btn pc-btn--ghost pc-btn--sm">
                    {{ t('ui.board_page.back_to_terms') }}
                </Link>
                <Link v-if="can.create" :href="url(`/admin/board/members/create${termId ? `?term=${termId}` : ''}`)" class="pc-btn pc-btn--primary pc-btn--sm">
                    {{ t('ui.board_page.new_member') }}
                </Link>
            </template>
        </PageHeader>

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
                <h2 class="pc-card__title">{{ t('ui.board_page.members') }}</h2>
                <span class="pc-badge pc-badge--slate">{{ orderedMembers.length }}</span>
            </div>
            <div class="pc-card__body pc-filter-bar">
                <label class="pc-field">
                    <span class="pc-label">{{ t('ui.board_page.search') }}</span>
                    <input v-model="search" class="pc-input" type="search" :placeholder="t('ui.board_page.search_placeholder')" @input="scheduleFilters" />
                </label>
                <SelectField v-model="termId" name="board_term" :label="t('ui.board_page.term')" :options="termOptions" :searchable="false" @update:model-value="applyFilters" />
                <SelectField v-model="status" name="board_status" :label="t('ui.board_page.status')" :options="statusOptions" :searchable="false" @update:model-value="applyFilters" />
                <SelectField v-model="position" name="board_position" :label="t('ui.board_page.position')" :options="positionOptions" :searchable="false" @update:model-value="applyFilters" />
            </div>
            <div v-if="can.reorder && orderedMembers.length > 1" class="pc-card__body pc-row">
                <p class="pc-hint">{{ t('ui.board_page.reorder_hint') }}</p>
                <button
                    type="button"
                    class="pc-btn pc-btn--secondary"
                    :disabled="savingOrder"
                    :aria-busy="savingOrder"
                    @click="saveOrder"
                >
                    {{ t('ui.board_page.save_order') }}
                </button>
            </div>
            <DataTable :columns="columns" :empty="orderedMembers.length === 0">
                <template #empty>
                    <EmptyState :title="t('ui.board_page.no_members')" :message="t('ui.board_page.no_members_hint')" icon="users">
                        <Link v-if="can.create" :href="url('/admin/board/members/create')" class="pc-btn pc-btn--primary pc-btn--sm">
                            {{ t('ui.board_page.new_member') }}
                        </Link>
                    </EmptyState>
                </template>
                <tr v-for="(member, index) in orderedMembers" :key="member.id">
                    <td>
                        <div class="pc-person">
                            <MediaVisual
                                v-if="member.photo"
                                :item="{ id: member.photo.id, name: member.name, alt: member.photo.alt }"
                                :src="member.photo.url"
                                variant="list"
                            />
                            <span v-else class="pc-person__placeholder" aria-hidden="true">{{ (member.name ?? '?').slice(0, 1) }}</span>
                            <div>
                                <span class="pc-cell-title">{{ member.name }}</span>
                                <span v-if="member.lead" class="pc-cell-muted">{{ member.lead }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="pc-cell-title">{{ member.position_label ?? member.position }}</span>
                        <span v-if="member.chair" class="pc-badge pc-badge--teal">{{ t('ui.board_page.chair') }}</span>
                    </td>
                    <td><span class="pc-cell-muted">{{ member.term?.title ?? '—' }}</span></td>
                    <td><span class="pc-badge pc-badge--sand">{{ member.status_label ?? member.status }}</span></td>
                    <td>
                        <span v-if="member.consent_obtained && member.consent_date" class="pc-badge pc-badge--teal">{{ t('ui.board_page.consent_ok') }}</span>
                        <span v-else class="pc-badge pc-badge--danger">{{ t('ui.board_page.consent_missing') }}</span>
                    </td>
                    <td class="is-end">
                        <div class="pc-row-actions">
                            <button v-if="can.reorder" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.board_page.move_up')" @click="move(index, -1)">↑</button>
                            <button v-if="can.reorder" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.board_page.move_down')" @click="move(index, 1)">↓</button>
                            <button
                                v-if="can.publish && member.status !== 'published' && member.consent_obtained && member.consent_date"
                                type="button"
                                class="pc-btn pc-btn--primary pc-btn--sm"
                                @click="publish(member)"
                            >
                                {{ t('ui.board_page.publish') }}
                            </button>
                            <button v-if="can.update && member.status === 'published'" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="archive(member)">
                                {{ t('ui.board_page.archive') }}
                            </button>
                            <Link v-if="can.update" :href="url(`/admin/board/members/${member.id}/edit`)" class="pc-btn pc-btn--ghost pc-btn--sm">
                                {{ t('ui.edit') }}
                            </Link>
                            <button v-if="can.restore && member.deleted_at" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="post(`/admin/board/members/${member.id}/restore`)">
                                {{ t('ui.board_page.restore') }}
                            </button>
                            <button v-if="can.delete" type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="remove(member)">
                                {{ t('ui.delete') }}
                            </button>
                        </div>
                    </td>
                </tr>
            </DataTable>
        </section>
    </div>
</template>
