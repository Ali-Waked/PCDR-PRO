<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../../Layouts/AppLayout.vue'
import TermFields from '../../../../Components/Dashboard/Forms/TermFields.vue'
import DashboardFormDialog from '../../../../Components/Dashboard/DashboardFormDialog.vue'
import CheckboxField from '../../../../Components/Ui/CheckboxField.vue'
import DataTable from '../../../../Components/Dashboard/DataTable.vue'
import EmptyState from '../../../../Components/Dashboard/EmptyState.vue'
import MetricCard from '../../../../Components/Dashboard/MetricCard.vue'
import PageHeader from '../../../../Components/Dashboard/PageHeader.vue'
import TextField from '../../../../Components/Ui/TextField.vue'
import UiIcon from '../../../../Components/Dashboard/UiIcon.vue'
import { useDashboardCrudDialog } from '../../../../composables/useDashboardCrudDialog'
import { useLocale } from '../../../../Composables/useLocale'
import { useAdminNotifications } from '../../../../composables/useAdminNotifications'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.board_page.terms_title',
        subtitleKey: 'ui.board_page.terms_subtitle',
        eyebrowKey: 'ui.admin_nav.board',
        showHeader: false,
    }, () => page),
})

const props = defineProps({
    terms: { type: Array, default: () => [] },
    currentMembers: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { t, locale, localePath } = useLocale()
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

function freshTerm() {
    const year = new Date().getFullYear()

    return {
        dialog: true,
        start_year: String(year),
        end_year: String(year + 3),
        is_current: false,
        status: 'draft',
        sort_order: 0,
        translations: {
            ar: { title: '', description: '' },
            en: { title: '', description: '' },
        },
    }
}

function translation(term, code, field) {
    return (term.translations ?? []).find((item) => item.locale === code)?.[field]
        ?? term[`${field}_${code}`]
        ?? ''
}

function fillTerm(form, term) {
    Object.assign(form, {
        start_year: term.start_year,
        end_year: term.end_year,
        is_current: Boolean(term.is_current),
        status: term.status ?? 'draft',
        sort_order: term.sort_order ?? 0,
        translations: {
            ar: { title: translation(term, 'ar', 'title'), description: translation(term, 'ar', 'description') },
            en: { title: translation(term, 'en', 'title'), description: translation(term, 'en', 'description') },
        },
    })
}

const editor = useDashboardCrudDialog({
    create: freshTerm,
    fill: fillTerm,
    url: (term) => term ? url(`/admin/board/terms/${term.id}`) : url('/admin/board/terms'),
    method: 'put',
    onSuccess: () => notify.action(editor.editing.value ? 'updated' : 'created'),
})

const dialogTitle = computed(() => (
    `${t(editor.editing.value ? 'ui.board_page.edit_term' : 'ui.board_page.new_term', editor.editing.value ? (locale.value === 'ar' ? 'تعديل الدورة' : 'Edit term') : (locale.value === 'ar' ? 'دورة جديدة' : 'New term'))}`
))
const discardMessage = computed(() => t('ui.unsaved_changes_message', locale.value === 'ar' ? 'لديك تغييرات غير محفوظة. هل تريد تجاهلها؟' : 'You have unsaved changes. Discard them?'))
const discardLabel = computed(() => t('ui.discard', locale.value === 'ar' ? 'تجاهل التغييرات' : 'Discard changes'))
const keepEditingLabel = computed(() => t('ui.keep_editing', locale.value === 'ar' ? 'متابعة التحرير' : 'Keep editing'))
</script>

<template>
    <Head :title="t('ui.board_page.terms_title')" />

    <div class="pc-stack pcdr-enter">
        <PageHeader
            :eyebrow="t('ui.admin_nav.board')"
            :title="t('ui.board_page.terms_title')"
            :subtitle="t('ui.board_page.terms_subtitle')"
        >
            <template #actions>
                <button v-if="can.create" type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="editor.openCreate()">
                    {{ t('ui.board_page.new_term') }}
                </button>
                <Link
                    v-if="can.viewMembers"
                    :href="url('/admin/board/members')"
                    class="pc-btn pc-btn--secondary pc-btn--sm"
                >
                    <UiIcon name="users" :size="16" />
                    {{ t('ui.board_page.manage_members') }}
                    <span v-if="currentMembers.length" class="pc-badge pc-badge--slate">{{ currentMembers.length }}</span>
                </Link>
            </template>
        </PageHeader>

        <div class="pc-info-alert" role="note">
            <UiIcon name="info" :size="18" />
            <p>{{ t('ui.board_page.terms_info_notice') }}</p>
        </div>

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
                    <button type="submit" class="pc-btn pc-btn--primary">{{ t('ui.board_page.start_next') }}</button>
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
                        <button v-if="can.create" type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="editor.openCreate()">
                            {{ t('ui.board_page.new_term') }}
                        </button>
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
                            <button v-if="can.update" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="editor.openEdit(term)">
                                {{ t('ui.edit') }}
                            </button>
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

    <DashboardFormDialog
        :open="editor.open.value"
        :title="dialogTitle"
        :subtitle="t('ui.board_page.form_term_subtitle')"
        :busy="editor.busy.value"
        :close-label="t('ui.cancel')"
        size="lg"
        @request-close="editor.requestClose()"
    >
        <form id="pcdr-term-dialog-form" @submit.prevent="editor.submit()">
            <TermFields :form="editor.form" :statuses="statuses" />
            <p v-if="editor.form.errors.message" class="pc-error" role="alert">{{ editor.form.errors.message }}</p>
        </form>
        <template #footer>
            <div v-if="editor.discardPrompt.value" class="pc-form-dialog__discard" role="alertdialog">
                <p>{{ discardMessage }}</p>
                <div class="pc-form-dialog__discard-actions">
                    <button type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="editor.discard()">{{ discardLabel }}</button>
                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="editor.keepEditing()">{{ keepEditingLabel }}</button>
                </div>
            </div>
            <button type="button" class="pc-btn pc-btn--ghost" :disabled="editor.busy.value" @click="editor.requestClose()">{{ t('ui.cancel') }}</button>
            <button type="submit" form="pcdr-term-dialog-form" class="pc-btn pc-btn--primary" :disabled="editor.busy.value" :aria-busy="editor.busy.value">
                {{ t('ui.save') }}
            </button>
        </template>
    </DashboardFormDialog>
</template>
