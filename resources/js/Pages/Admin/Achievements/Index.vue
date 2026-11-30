<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import MetricCard from '../../../Components/Dashboard/MetricCard.vue'
import PageHeader from '../../../Components/Dashboard/PageHeader.vue'
import { useLocale } from '../../../Composables/useLocale'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.achievements.annual_achievements',
        subtitleKey: 'ui.achievements.public_lead',
        eyebrowKey: 'ui.admin_nav.content_website',
    }, () => page),
})

const props = defineProps({
    years: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
})

const { t, locale, localePath } = useLocale()
const { confirmDelete, finishConfirmation } = useAdminNotifications()

const url = (path) => localePath(path)
const post = (path) => router.post(url(path), {}, { preserveScroll: true })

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
                <Link v-if="can.create" :href="url('/admin/achievements/create')" class="pc-btn pc-btn--primary pc-btn--sm">
                    {{ t('ui.new', locale === 'ar' ? 'جديد' : 'New') }}
                </Link>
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
                    <Link v-if="can.create" :href="url('/admin/achievements/create')" class="pc-btn pc-btn--primary pc-btn--sm">{{ t('ui.new', locale === 'ar' ? 'جديد' : 'New') }}</Link>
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
                                    <Link :href="url(`/admin/achievements/${year.id}/edit`)" class="pc-btn pc-btn--ghost pc-btn--sm">{{ t('ui.edit') }}</Link>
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
</template>
