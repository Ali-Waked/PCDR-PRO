<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import CheckboxField from '../../../Components/Ui/CheckboxField.vue'
import EmptyState from '../../../Components/Dashboard/EmptyState.vue'
import PageHeader from '../../../Components/Dashboard/PageHeader.vue'
import SelectField from '../../../Components/Ui/SelectField.vue'
import TextField from '../../../Components/Ui/TextField.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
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
    year: { type: Object, default: null },
    reportTypes: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
})

const { t, localePath } = useLocale()
const { confirmDelete, finishConfirmation } = useAdminNotifications()
const url = (path) => localePath(path)
const editingMetricId = ref(null)

const yearForm = useForm({
    year: props.year?.year ?? new Date().getFullYear(),
    title_ar: props.year?.title_ar ?? '',
    title_en: props.year?.title_en ?? '',
    description_ar: props.year?.description_ar ?? '',
    description_en: props.year?.description_en ?? '',
    report_type: props.year?.report_type ?? 'target',
    status: props.year?.status ?? 'draft',
    is_default: Boolean(props.year?.is_default),
})

const metricForm = useForm({
    key: '',
    label_ar: '',
    label_en: '',
    value: 0,
    unit_ar: '',
    unit_en: '',
    description_ar: '',
    description_en: '',
    icon: '',
    sort_order: 0,
    is_visible: true,
})

const isEdit = computed(() => Boolean(props.year?.id))
const metrics = computed(() => props.year?.metrics ?? [])
const headerTitle = computed(() => isEdit.value
    ? `${t('ui.edit')}: ${yearForm.year}`
    : `${t('ui.new')}: ${yearForm.year}`)
const breadcrumb = computed(() => [
    { label: t('ui.achievements.annual_achievements'), href: url('/admin/achievements') },
    { label: headerTitle.value },
])

function saveYear() {
    if (isEdit.value) {
        yearForm.put(url(`/admin/achievements/${props.year.id}`), { preserveScroll: true })
    } else {
        yearForm.post(url('/admin/achievements'), { preserveScroll: true })
    }
}

function resetMetric() {
    editingMetricId.value = null
    metricForm.reset()
    metricForm.is_visible = true
    metricForm.sort_order = metrics.value.length
}

function editMetric(metric) {
    editingMetricId.value = metric.id
    metricForm.key = metric.key ?? ''
    metricForm.label_ar = metric.label_ar ?? ''
    metricForm.label_en = metric.label_en ?? ''
    metricForm.value = metric.value ?? 0
    metricForm.unit_ar = metric.unit_ar ?? ''
    metricForm.unit_en = metric.unit_en ?? ''
    metricForm.description_ar = metric.description_ar ?? ''
    metricForm.description_en = metric.description_en ?? ''
    metricForm.icon = metric.icon ?? ''
    metricForm.sort_order = metric.sort_order ?? 0
    metricForm.is_visible = Boolean(metric.is_visible)
}

function saveMetric() {
    if (!props.year?.id) return
    const path = editingMetricId.value
        ? `/admin/achievements/${props.year.id}/metrics/${editingMetricId.value}`
        : `/admin/achievements/${props.year.id}/metrics`
    const method = editingMetricId.value ? 'put' : 'post'
    metricForm[method](url(path), { preserveScroll: true, onSuccess: resetMetric })
}

async function removeMetric(metric) {
    if (!await confirmDelete(metric.label_ar || metric.label_en || metric.key)) return
    router.delete(url(`/admin/achievements/${props.year.id}/metrics/${metric.id}`), { preserveScroll: true, onFinish: finishConfirmation })
}

function moveMetric(index, dir) {
    const ids = metrics.value.map((m) => m.id)
    const target = index + dir
    if (target < 0 || target >= ids.length) return
    ;[ids[index], ids[target]] = [ids[target], ids[index]]
    router.post(url(`/admin/achievements/${props.year.id}/metrics/reorder`), { ids }, { preserveScroll: true })
}
</script>

<template>
    <Head :title="t('ui.achievements.annual_achievements')" />
    <div class="pc-stack pcdr-enter">
        <PageHeader
            :eyebrow="t('ui.admin_nav.content_website')"
            :title="headerTitle"
            :breadcrumb="breadcrumb"
        >
            <template #actions>
                <Link :href="url('/admin/achievements')" class="pc-btn pc-btn--secondary pc-btn--sm">
                    <UiIcon name="arrowBack" :size="16" />
                    {{ t('ui.back') }}
                </Link>
            </template>
        </PageHeader>

        <form class="pc-card" @submit.prevent="saveYear">
            <div class="pc-card__head">
                <h2 class="pc-card__title">{{ t('ui.achievements.year') }}</h2>
            </div>
            <div class="pc-card__body pc-form-grid">
                <TextField v-model="yearForm.year" name="year" :label="t('ui.achievements.year')" type="number" :error="yearForm.errors.year" required />
                <SelectField v-model="yearForm.report_type" name="report_type" :label="t('ui.achievements.report_type')" :options="reportTypes" :error="yearForm.errors.report_type" :searchable="false" />
                <SelectField v-model="yearForm.status" name="status" :label="t('ui.status')" :options="statuses" :error="yearForm.errors.status" :searchable="false" />
                <div class="pc-field pc-field--full">
                    <CheckboxField v-model="yearForm.is_default" name="is_default" :label="t('ui.achievements.default_year')" />
                    <p v-if="yearForm.errors.is_default" class="pc-error" role="alert">{{ yearForm.errors.is_default }}</p>
                </div>
                <TextField v-model="yearForm.title_ar" name="title_ar" :label="t('ui.board_page.title_ar')" dir="rtl" :error="yearForm.errors.title_ar" />
                <TextField v-model="yearForm.title_en" name="title_en" :label="t('ui.board_page.title_en')" dir="ltr" :error="yearForm.errors.title_en" />
                <label class="pc-field pc-field--full">
                    <span class="pc-label">{{ t('ui.achievements.description_ar') }}</span>
                    <textarea v-model="yearForm.description_ar" class="pc-textarea" dir="rtl" rows="3" />
                </label>
                <label class="pc-field pc-field--full">
                    <span class="pc-label">{{ t('ui.achievements.description_en') }}</span>
                    <textarea v-model="yearForm.description_en" class="pc-textarea" dir="ltr" rows="3" />
                </label>
            </div>
            <div class="pc-form-actions" style="padding:0 1.25rem 1.25rem">
                <button type="submit" class="pc-btn pc-btn--primary" :disabled="yearForm.processing">{{ t('ui.save') }}</button>
            </div>
        </form>

        <section v-if="isEdit" class="pc-card">
            <div class="pc-card__head">
                <h2 class="pc-card__title">{{ t('ui.achievements.metrics') }}</h2>
                <span class="pc-badge pc-badge--slate">{{ metrics.length }}</span>
            </div>
            <div v-if="!metrics.length" class="pc-card__body">
                <EmptyState :title="t('ui.achievements.no_metrics')" icon="inbox" />
            </div>
            <div v-else class="pc-table-wrap">
                <table class="pc-table">
                    <thead>
                        <tr>
                            <th>{{ t('ui.achievements.metric') }}</th>
                            <th>{{ t('ui.achievements.value') }}</th>
                            <th>{{ t('ui.status') }}</th>
                            <th class="is-end">{{ t('ui.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(metric, index) in metrics" :key="metric.id">
                            <td>
                                <span class="pc-cell-title">{{ metric.label_ar || metric.label_en }}</span>
                                <span class="pc-cell-muted">{{ metric.key }}</span>
                            </td>
                            <td>{{ metric.value }} {{ metric.unit_ar || metric.unit_en || '' }}</td>
                            <td><span class="pc-badge" :class="metric.is_visible ? 'pc-badge--teal' : 'pc-badge--slate'">{{ metric.is_visible ? t('ui.achievements.visible') : t('ui.hidden', locale === 'ar' ? 'مخفي' : 'Hidden') }}</span></td>
                            <td class="is-end">
                                <div class="pc-row-actions">
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.board_page.move_up')" @click="moveMetric(index, -1)">↑</button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.board_page.move_down')" @click="moveMetric(index, 1)">↓</button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="editMetric(metric)">{{ t('ui.edit') }}</button>
                                    <button type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="removeMetric(metric)">{{ t('ui.delete') }}</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <form class="pc-card__body pc-form-grid" @submit.prevent="saveMetric">
                <h3 class="pc-field--full" style="margin:0;font-size:1rem;color:var(--pc-text)">{{ editingMetricId ? t('ui.achievements.edit_metric') : t('ui.achievements.add_metric') }}</h3>
                <TextField v-model="metricForm.key" name="metric_key" :label="t('ui.achievements.key')" :error="metricForm.errors.key" required />
                <TextField v-model="metricForm.value" name="metric_value" :label="t('ui.achievements.value')" type="number" step="0.01" :error="metricForm.errors.value" required />
                <TextField v-model="metricForm.label_ar" name="metric_label_ar" :label="t('ui.achievements.label_ar')" dir="rtl" :error="metricForm.errors.label_ar" required />
                <TextField v-model="metricForm.label_en" name="metric_label_en" :label="t('ui.achievements.label_en')" dir="ltr" :error="metricForm.errors.label_en" required />
                <TextField v-model="metricForm.unit_ar" name="metric_unit_ar" :label="t('ui.achievements.unit_ar')" dir="rtl" :error="metricForm.errors.unit_ar" />
                <TextField v-model="metricForm.unit_en" name="metric_unit_en" :label="t('ui.achievements.unit_en')" dir="ltr" :error="metricForm.errors.unit_en" />
                <TextField v-model="metricForm.icon" name="metric_icon" :label="t('ui.achievements.icon')" :error="metricForm.errors.icon" />
                <TextField v-model="metricForm.sort_order" name="metric_sort_order" :label="t('ui.achievements.sort_order')" type="number" :error="metricForm.errors.sort_order" />
                <label class="pc-field pc-field--full">
                    <span class="pc-label">{{ t('ui.achievements.description_ar') }}</span>
                    <textarea v-model="metricForm.description_ar" class="pc-textarea" dir="rtl" rows="2" />
                </label>
                <label class="pc-field pc-field--full">
                    <span class="pc-label">{{ t('ui.achievements.description_en') }}</span>
                    <textarea v-model="metricForm.description_en" class="pc-textarea" dir="ltr" rows="2" />
                </label>
                <div class="pc-field pc-field--full">
                    <CheckboxField v-model="metricForm.is_visible" name="metric_visible" :label="t('ui.achievements.visible')" />
                </div>
                <div class="pc-form-actions pc-field--full">
                    <button type="submit" class="pc-btn pc-btn--primary" :disabled="metricForm.processing">{{ t('ui.save') }}</button>
                    <button v-if="editingMetricId" type="button" class="pc-btn pc-btn--ghost" @click="resetMetric">{{ t('ui.cancel') }}</button>
                </div>
            </form>
        </section>
    </div>
</template>
