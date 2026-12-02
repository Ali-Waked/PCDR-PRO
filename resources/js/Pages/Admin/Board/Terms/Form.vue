<script setup>
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../../Layouts/AppLayout.vue'
import CheckboxField from '../../../../Components/Ui/CheckboxField.vue'
import PageHeader from '../../../../Components/Dashboard/PageHeader.vue'
import SelectField from '../../../../Components/Ui/SelectField.vue'
import TextField from '../../../../Components/Ui/TextField.vue'
import UiIcon from '../../../../Components/Dashboard/UiIcon.vue'
import { useLocale } from '../../../../Composables/useLocale'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.board_page.form_term',
        subtitleKey: 'ui.board_page.form_term_subtitle',
        eyebrowKey: 'ui.admin_nav.board',
        showHeader: false,
    }, () => page),
})

const props = defineProps({
    term: { type: Object, default: null },
    statuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { t, localePath } = useLocale()

function translationFor(localeCode) {
    return (props.term?.translations ?? []).find((translation) => translation.locale === localeCode) ?? {}
}

const form = useForm({
    _method: props.term ? 'put' : undefined,
    start_year: props.term?.start_year ?? String(new Date().getFullYear()),
    end_year: props.term?.end_year ?? String(new Date().getFullYear() + 3),
    is_current: Boolean(props.term?.is_current),
    status: props.term?.status ?? 'draft',
    sort_order: props.term?.sort_order ?? 0,
    translations: {
        ar: {
            title: translationFor('ar').title ?? props.term?.title_ar ?? '',
            description: translationFor('ar').description ?? props.term?.description_ar ?? '',
        },
        en: {
            title: translationFor('en').title ?? props.term?.title_en ?? '',
            description: translationFor('en').description ?? props.term?.description_en ?? '',
        },
    },
})

const backUrl = computed(() => localePath('/admin/board/terms'))
const formUrl = computed(() => props.term
    ? localePath(`/admin/board/terms/${props.term.id}`)
    : localePath('/admin/board/terms'))

function submit() {
    form.post(formUrl.value, { preserveScroll: true })
}
</script>

<template>
    <Head :title="t(props.term ? 'ui.board_page.edit_term' : 'ui.board_page.new_term')" />

    <div class="pc-stack pcdr-enter">
        <PageHeader
            :eyebrow="t('ui.admin_nav.board')"
            :title="t(props.term ? 'ui.board_page.edit_term' : 'ui.board_page.new_term')"
            :subtitle="t('ui.board_page.form_term_subtitle')"
        >
            <template #actions>
                <Link :href="backUrl" class="pc-btn pc-btn--secondary pc-btn--sm">
                    <UiIcon name="arrowBack" :size="16" />
                    {{ t('ui.board_page.back_to_terms') }}
                </Link>
            </template>
        </PageHeader>

        <form class="pc-stack" @submit.prevent="submit">
            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.term_dates') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.term_dates_hint') }}</p>
                </div>
                <div class="pc-card__body pc-form-grid">
                    <TextField v-model="form.start_year" name="start_year" :label="t('ui.board_page.start_year')" inputmode="numeric" required :error="form.errors.start_year" />
                    <TextField v-model="form.end_year" name="end_year" :label="t('ui.board_page.end_year')" inputmode="numeric" required :error="form.errors.end_year" />
                    <SelectField
                        v-model="form.status"
                        name="status"
                        :label="t('ui.board_page.status')"
                        :options="statuses"
                        :error="form.errors.status"
                        :searchable="false"
                    />
                    <TextField v-model.number="form.sort_order" name="sort_order" :label="t('ui.board_page.sort_order')" inputmode="numeric" :error="form.errors.sort_order" />
                    <CheckboxField v-model="form.is_current" name="is_current" :label="t('ui.board_page.is_current')" />
                </div>
            </section>

            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.term_translations') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.sample_notice') }}</p>
                </div>
                <div class="pc-card__body pc-form-grid">
                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('ui.board_page.title_ar') }}</span>
                        <input v-model="form.translations.ar.title" class="pc-input" type="text" dir="rtl" lang="ar" required />
                        <span v-if="form.errors['translations.ar.title']" class="pc-error" role="alert">{{ form.errors['translations.ar.title'] }}</span>
                    </label>
                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('ui.board_page.description_ar') }}</span>
                        <textarea v-model="form.translations.ar.description" class="pc-textarea" dir="rtl" lang="ar" rows="4" />
                        <span v-if="form.errors['translations.ar.description']" class="pc-error" role="alert">{{ form.errors['translations.ar.description'] }}</span>
                    </label>
                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('ui.board_page.title_en') }}</span>
                        <input v-model="form.translations.en.title" class="pc-input" type="text" dir="ltr" lang="en" required />
                        <span v-if="form.errors['translations.en.title']" class="pc-error" role="alert">{{ form.errors['translations.en.title'] }}</span>
                    </label>
                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('ui.board_page.description_en') }}</span>
                        <textarea v-model="form.translations.en.description" class="pc-textarea" dir="ltr" lang="en" rows="4" />
                        <span v-if="form.errors['translations.en.description']" class="pc-error" role="alert">{{ form.errors['translations.en.description'] }}</span>
                    </label>
                </div>
            </section>

            <div class="pc-form-actions">
                <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing" :aria-busy="form.processing">
                    {{ t('ui.save') }}
                </button>
                <Link :href="backUrl" class="pc-btn pc-btn--secondary">{{ t('ui.cancel') }}</Link>
            </div>
        </form>
    </div>
</template>
