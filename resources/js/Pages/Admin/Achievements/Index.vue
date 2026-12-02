<script setup>
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import AchievementYearFields from '../../../Components/Dashboard/Forms/AchievementYearFields.vue'
import DashboardFormDialog from '../../../Components/Dashboard/DashboardFormDialog.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import MetricCard from '../../../Components/Dashboard/MetricCard.vue'
import PageHeader from '../../../Components/Dashboard/PageHeader.vue'
import { useDashboardCrudDialog } from '../../../composables/useDashboardCrudDialog'
import { useLocale } from '../../../Composables/useLocale'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.achievements.annual_achievements',
        subtitleKey: 'ui.achievements.public_lead',
        eyebrowKey: 'ui.admin_nav.content_website',
        showHeader: false,
    }, () => page),
})

const props = defineProps({
    years: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    reportTypes: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { t, locale, localePath } = useLocale()
const { confirmDelete, finishConfirmation, notify } = useAdminNotifications()

const url = (path) => localePath(path)
const post = (path) => router.post(url(path), {}, { preserveScroll: true })

function freshYear() {
    return {
        dialog: true,
        year: new Date().getFullYear(),
        title_ar: '',
        title_en: '',
        description_ar: '',
        description_en: '',
        report_type: 'target',
        status: 'draft',
        is_default: false,
    }
}

function fillYear(form, year) {
    Object.assign(form, {
        year: year.year,
        title_ar: year.title_ar ?? '',
        title_en: year.title_en ?? '',
        description_ar: year.description_ar ?? '',
        description_en: year.description_en ?? '',
        report_type: year.report_type ?? 'target',
        status: year.status ?? 'draft',
        is_default: Boolean(year.is_default),
    })
}

const editor = useDashboardCrudDialog({
    create: freshYear,
    fill: fillYear,
    url: (year) => year ? url(`/admin/achievements/${year.id}`) : url('/admin/achievements'),
    method: 'put',
    onSuccess: () => notify.action(editor.editing.value ? 'updated' : 'created'),
})

const dialogTitle = computed(() => (
    `${t(editor.editing.value ? 'ui.edit' : 'ui.new', editor.editing.value ? (locale.value === 'ar' ? 'تعديل' : 'Edit') : (locale.value === 'ar' ? 'جديد' : 'New'))} ${t('ui.achievements.year', locale.value === 'ar' ? 'السنة' : 'Year')}`
))
const discardMessage = computed(() => t(
    'ui.unsaved_changes_message',
    locale.value === 'ar' ? 'لديك تغييرات غير محفوظة. هل تريد تجاهلها؟' : 'You have unsaved changes. Discard them?',
))
const discardLabel = computed(() => t('ui.discard', locale.value === 'ar' ? 'تجاهل التغييرات' : 'Discard changes'))
const keepEditingLabel = computed(() => t('ui.keep_editing', locale.value === 'ar' ? 'متابعة التحرير' : 'Keep editing'))

async function remove(year) {
    if (!await confirmDelete(String(year.year))) return
    router.delete(url(`/admin/achievements/${year.id}`), { preserveScroll: true, onFinish: finishConfirmation })
}
</script>

<template>
    <Head :title="t('ui.achievements.annual_achievements')" />
    <div class="pc-stack pcdr-enter">
        <PageHeader
            :eyebrow="t('ui.admin_nav.content_website')"
            :title="t('ui.achievements.annual_achievements')"
            :subtitle="t('ui.achievements.public_lead')"
        >
            <template #actions>
                <button v-if="can.create" type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="editor.openCreate()">
                    {{ t('ui.new', locale === 'ar' ? 'جديد' : 'New') }}
                </button>
            </template>
        </PageHeader>

        <div class="pc-metric-grid">
            <MetricCard :label="t('ui.achievements.year')" :value="summary.total ?? 0" icon="calendar" />
            <MetricCard :label="t('ui.achievements.status_published')" :value="summary.published ?? 0" icon="check" tone="teal" />
            <MetricCard :label="t('ui.achievements.status_draft')" :value="summary.draft ?? 0" icon="edit" tone="sand" />
            <MetricCard :label="t('ui.achievements.default_year')" :value="summary.default_year ?? '—'" icon="star" tone="navy" />
        </div>

        <section class="pc-card">
            <div class="pc-card__head">
                <h2 class="pc-card__title">{{ t('ui.achievements.annual_achievements') }}</h2>
                <span class="pc-badge pc-badge--slate">{{ years.length }}</span>
            </div>
            <div v-if="!years.length" class="pc-card__body">
                <EmptyState :title="t('ui.achievements.no_years')" icon="inbox">
                    <button v-if="can.create" type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="editor.openCreate()">
                        {{ t('ui.new', locale === 'ar' ? 'جديد' : 'New') }}
                    </button>
                </EmptyState>
            </div>
            <div v-else class="pc-table-wrap">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th>{{ t('ui.achievements.year') }}</th>
                            <th>{{ t('ui.achievements.report_type') }}</th>
                            <th>{{ t('ui.status') }}</th>
                            <th>{{ t('ui.achievements.metrics') }}</th>
                            <th class="is-end">{{ t('ui.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="year in years" :key="year.id">
                            <td>
                                <span class="pc-cell-title">{{ year.year }}</span>
                                <span v-if="year.is_default" class="pc-badge pc-badge--teal">{{ t('ui.achievements.default_year') }}</span>
                            </td>
                            <td><span class="pc-badge pc-badge--sand">{{ t(year.report_type === 'target' ? 'ui.achievements.report_type_target' : 'ui.achievements.report_type_achieved') }}</span></td>
                            <td><span class="pc-badge" :class="year.status === 'published' ? 'pc-badge--teal' : year.status === 'archived' ? 'pc-badge--slate' : 'pc-badge--sand'">{{ t(`ui.achievements.status_${year.status}`) }}</span></td>
                            <td>{{ year.metrics_count ?? 0 }}</td>
                            <td class="is-end">
                                <div class="pc-row-actions">
                                    <button v-if="can.update" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="editor.openEdit(year)">{{ t('ui.edit') }}</button>
                                    <Link :href="url(`/admin/achievements/${year.id}/edit`)" class="pc-btn pc-btn--ghost pc-btn--sm">{{ t('ui.achievements.metrics') }}</Link>
                                    <button v-if="can.publish && year.status !== 'published'" type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="post(`/admin/achievements/${year.id}/publish`)">{{ t('ui.achievements.publish') }}</button>
                                    <button v-if="can.publish && year.status === 'published'" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="post(`/admin/achievements/${year.id}/unpublish`)">{{ t('ui.achievements.unpublish') }}</button>
                                    <button v-if="can.publish && year.status === 'published' && !year.is_default" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="post(`/admin/achievements/${year.id}/default`)">{{ t('ui.achievements.make_default') }}</button>
                                    <button v-if="can.update && year.status !== 'archived'" type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="post(`/admin/achievements/${year.id}/archive`)">{{ t('ui.achievements.archive') }}</button>
                                    <button v-if="can.delete" type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="remove(year)">{{ t('ui.delete') }}</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <DashboardFormDialog
        :open="editor.open.value"
        :title="dialogTitle"
        :subtitle="t('ui.achievements.public_lead')"
        :busy="editor.busy.value"
        :close-label="t('ui.cancel')"
        size="lg"
        @request-close="editor.requestClose()"
    >
        <form id="pcdr-achievement-dialog-form" @submit.prevent="editor.submit()">
            <AchievementYearFields :form="editor.form" :report-types="reportTypes" :statuses="statuses" />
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
            <button type="submit" form="pcdr-achievement-dialog-form" class="pc-btn pc-btn--primary" :disabled="editor.busy.value" :aria-busy="editor.busy.value">
                {{ t('ui.save') }}
            </button>
        </template>
    </DashboardFormDialog>
</template>
