<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../../Layouts/AppLayout.vue'
import Button from '../../../../Components/Ui/Button.vue'
import CheckboxField from '../../../../Components/Ui/CheckboxField.vue'
import DataTable from '../../../../Components/Dashboard/DataTable.vue'
import EmptyState from '../../../../Components/Dashboard/EmptyState.vue'
import MetricCard from '../../../../Components/Dashboard/MetricCard.vue'
import TextField from '../../../../Components/Ui/TextField.vue'
import { useLocale } from '../../../../Composables/useLocale'
import { useAdminNotifications } from '../../../../composables/useAdminNotifications'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.board_page.terms_title',
        subtitleKey: 'ui.board_page.terms_subtitle',
        eyebrowKey: 'ui.admin_nav.board',
    }, () => page),
})

const props = defineProps({
    terms: { type: Array, default: () => [] },
    currentMembers: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { t, localePath } = useLocale()
const { confirm, notify } = useAdminNotifications()

const currentTerm = computed(() => props.terms.find((term) => term.is_current) ?? props.summary.current_term ?? null)
const selectedMemberIds = ref(props.currentMembers.map((member) => member.id))
const nextStartYear = ref(String((Number(currentTerm.value?.end_year) || 2026) + 1))
const nextEndYear = ref(String((Number(currentTerm.value?.end_year) || 2026) + 4))
const copyPrivateData = ref(false)

const columns = computed(() => [
    { key: 'term', label: t('ui.board_page.term') },
    { key: 'years', label: t('ui.board_page.years') },
    { key: 'status', label: t('ui.board_page.status') },
    { key: 'members', label: t('ui.board_page.members') },
    { key: 'actions', label: t('ui.board_page.actions'), align: 'end' },
])

const metrics = computed(() => [
    {
        label: t('ui.board_page.terms'),
        value: props.terms.length,
        icon: 'layers',
        tone: 'teal',
    },
    {
        label: t('ui.board_page.current_term'),
        value: currentTerm.value?.title ?? t('ui.board_page.none'),
        icon: 'check',
        tone: 'sand',
    },
    {
        label: t('ui.board_page.published_members'),
        value: Number(props.summary.published ?? 0),
        icon: 'users',
        tone: 'navy',
    },
    {
        label: t('ui.board_page.missing_consent'),
        value: Number(props.summary.missing_consent ?? 0),
        icon: 'alert',
        tone: 'sand',
    },
])

function sorted(term) {
    return Number(term.sort_order ?? 0)
}

const orderedTerms = computed(() => [...props.terms].sort((a, b) => sorted(a) - sorted(b)))

function url(path) {
    return localePath(path)
}

function post(path, data = {}, options = {}) {
    router.post(url(path), data, { preserveScroll: true, ...options })
}

function makeCurrent(term) {
    post(`/admin/board/terms/${term.id}/make-current`)
}

async function deleteTerm(term) {
    if (await confirm({
        title: t('ui.board_page.confirm_delete_term'),
        message: t('ui.board_page.confirm_delete_term_message', { title: term.title }),
        danger: true,
    }) === false) {
        return
    }

    router.delete(url(`/admin/board/terms/${term.id}`), { preserveScroll: true })
}

function startNext() {
    if (! currentTerm.value) {
        return
    }

    post(`/admin/board/terms/${currentTerm.value.id}/start-next`, {
        start_year: Number(nextStartYear.value),
        end_year: Number(nextEndYear.value),
        member_ids: selectedMemberIds.value.map(Number),
        copy_private_data: copyPrivateData.value,
        is_current: true,
        status: 'draft',
    }, {
        onSuccess: () => notify.action('created'),
    })
}
</script>

<template>
    <Head :title="t('ui.board_page.terms_title')" />

    <div class="pc-stack pcdr-enter">
        <div class="pc-page-heading">
            <div>
                <p class="pc-eyebrow">{{ t('ui.admin_nav.board') }}</p>
                <h1>{{ t('ui.board_page.terms_title') }}</h1>
                <p>{{ t('ui.board_page.terms_subtitle') }}</p>
            </div>
            <div class="pc-toolbar">
                <Link :href="url('/admin/board/members')" class="pc-btn pc-btn--ghost pc-btn--sm">
                    {{ t('ui.board_page.view_members') }}
                </Link>
                <Link v-if="can.create" :href="url('/admin/board/terms/create')" class="pc-btn pc-btn--primary pc-btn--sm">
                    {{ t('ui.board_page.new_term') }}
                </Link>
            </div>
        </div>

        <p class="pc-advisory" role="note">
            <span>{{ t('ui.board_page.sample_notice') }}</span>
        </p>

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

        <section v-if="currentTerm && can.create" class="pc-card">
            <div class="pc-card__head">
                <div>
                    <h2 class="pc-card__title">{{ t('ui.board_page.start_next') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.start_next_hint') }} {{ currentTerm.title }}</p>
                </div>
            </div>
            <form class="pc-card__body pc-form-grid" @submit.prevent="startNext">
                <TextField v-model="nextStartYear" name="start_year" :label="t('ui.board_page.start_year')" inputmode="numeric" required />
                <TextField v-model="nextEndYear" name="end_year" :label="t('ui.board_page.end_year')" inputmode="numeric" required />
                <CheckboxField
                    v-model="copyPrivateData"
                    name="copy_private_data"
                    :label="t('ui.board_page.copy_private_data')"
                />
                <div class="pc-field pc-field--full">
                    <span class="pc-label">{{ t('ui.board_page.copy_members') }}</span>
                    <div class="pc-board-member-checks">
                        <label v-for="member in currentMembers" :key="member.id" class="pc-check">
                            <input v-model="selectedMemberIds" type="checkbox" :value="member.id" />
                            <span>{{ member.name ?? `#${member.id}` }}</span>
                        </label>
                    </div>
                </div>
                <div class="pc-form-actions pc-field--full">
                    <Button type="submit">{{ t('ui.board_page.start_next') }}</Button>
                </div>
            </form>
        </section>

        <section class="pc-card">
            <div class="pc-card__head">
                <h2 class="pc-card__title">{{ t('ui.board_page.terms') }}</h2>
                <span class="pc-badge pc-badge--slate">{{ orderedTerms.length }}</span>
            </div>
            <DataTable :columns="columns" :empty="orderedTerms.length === 0">
                <template #empty>
                    <EmptyState :title="t('ui.board_page.no_terms')" :message="t('ui.board_page.no_terms_hint')" icon="layers">
                        <Link v-if="can.create" :href="url('/admin/board/terms/create')" class="pc-btn pc-btn--primary pc-btn--sm">
                            {{ t('ui.board_page.new_term') }}
                        </Link>
                    </EmptyState>
                </template>
                <tr v-for="term in orderedTerms" :key="term.id">
                    <td>
                        <span class="pc-cell-title">{{ term.title }}</span>
                        <span v-if="term.is_current" class="pc-badge pc-badge--teal">{{ t('ui.board_page.current_badge') }}</span>
                    </td>
                    <td><span class="pc-cell-muted" dir="ltr">{{ term.start_year }}–{{ term.end_year }}</span></td>
                    <td><span class="pc-badge pc-badge--sand">{{ term.status_label ?? term.status }}</span></td>
                    <td>
                        <Link :href="url(`/admin/board/members?term=${term.id}`)" class="pc-link">
                            {{ term.members_count ?? 0 }}
                        </Link>
                    </td>
                    <td class="is-end">
                        <div class="pc-row-actions">
                            <Link :href="url(`/admin/board/members?term=${term.id}`)" class="pc-btn pc-btn--ghost pc-btn--sm">
                                {{ t('ui.board_page.view_members') }}
                            </Link>
                            <button
                                v-if="can.update && !term.is_current"
                                type="button"
                                class="pc-btn pc-btn--ghost pc-btn--sm"
                                @click="makeCurrent(term)"
                            >
                                {{ t('ui.board_page.make_current') }}
                            </button>
                            <Link v-if="can.update" :href="url(`/admin/board/terms/${term.id}/edit`)" class="pc-btn pc-btn--ghost pc-btn--sm">
                                {{ t('ui.edit') }}
                            </Link>
                            <button
                                v-if="can.restore && term.deleted_at"
                                type="button"
                                class="pc-btn pc-btn--ghost pc-btn--sm"
                                @click="post(`/admin/board/terms/${term.id}/restore`)"
                            >
                                {{ t('ui.board_page.restore') }}
                            </button>
                            <button
                                v-if="can.delete"
                                type="button"
                                class="pc-btn pc-btn--danger pc-btn--sm"
                                @click="deleteTerm(term)"
                            >
                                {{ t('ui.delete') }}
                            </button>
                        </div>
                    </td>
                </tr>
            </DataTable>
        </section>
    </div>
</template>
