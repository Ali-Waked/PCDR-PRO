<script setup>
import { computed, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../../Layouts/AppLayout.vue'
import CheckboxField from '../../../../Components/Ui/CheckboxField.vue'
import MemberPhotoField from '../../../../Components/Dashboard/Forms/MemberPhotoField.vue'
import PageHeader from '../../../../Components/Dashboard/PageHeader.vue'
import RichTextEditor from '../../../../Components/Cms/RichTextEditor.vue'
import SelectField from '../../../../Components/Ui/SelectField.vue'
import TextField from '../../../../Components/Ui/TextField.vue'
import UiIcon from '../../../../Components/Dashboard/UiIcon.vue'
import { useLocale } from '../../../../Composables/useLocale'

defineOptions({
    layout: (h, page) => h(AppLayout, {
        titleKey: 'ui.board_page.form_member',
        subtitleKey: 'ui.board_page.form_member_subtitle',
        eyebrowKey: 'ui.admin_nav.board',
        showHeader: false,
    }, () => page),
})

const props = defineProps({
    member: { type: Object, default: null },
    term: { type: Object, default: null },
    terms: { type: Array, default: () => [] },
    positions: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    socialLinkKeys: { type: Array, default: () => ['linkedin', 'x', 'facebook', 'website'] },
    can: { type: Object, default: () => ({}) },
})

const { t, localePath } = useLocale()

function translationFor(localeCode) {
    return (props.member?.translations ?? []).find((translation) => translation.locale === localeCode) ?? {}
}

const form = useForm({
    _method: props.member ? 'put' : undefined,
    term_id: props.member?.term_id ?? props.term?.id ?? props.terms[0]?.id ?? '',
    position: props.member?.position ?? 'member',
    position_label_ar: props.member?.translations?.find((item) => item.locale === 'ar')?.position_label ?? '',
    position_label_en: props.member?.translations?.find((item) => item.locale === 'en')?.position_label ?? '',
    photo_media_id: props.member?.photo_media_id ?? '',
    member_since: props.member?.since ?? '',
    sort_order: props.member?.sort_order ?? 0,
    social_links: {
        linkedin: props.member?.social_links?.linkedin ?? '',
        x: props.member?.social_links?.x ?? '',
        facebook: props.member?.social_links?.facebook ?? '',
        website: props.member?.social_links?.website ?? '',
    },
    email: props.member?.email ?? '',
    phone: props.member?.phone ?? '',
    show_contact: Boolean(props.member?.show_contact),
    consent_obtained: Boolean(props.member?.consent_obtained),
    consent_date: props.member?.consent_date ?? '',
    consent_note: props.member?.consent_note ?? '',
    status: props.member?.status ?? 'draft',
    translations: {
        ar: {
            name: translationFor('ar').name ?? '',
            role: translationFor('ar').position_label ?? '',
            lead: translationFor('ar').lead ?? '',
            body: translationFor('ar').bio ?? '',
            qual: translationFor('ar').qualification ?? '',
            job: translationFor('ar').current_job ?? '',
        },
        en: {
            name: translationFor('en').name ?? '',
            role: translationFor('en').position_label ?? '',
            lead: translationFor('en').lead ?? '',
            body: translationFor('en').bio ?? '',
            qual: translationFor('en').qualification ?? '',
            job: translationFor('en').current_job ?? '',
        },
    },
})

const termOptions = computed(() => props.terms.map((item) => ({
    value: item.id,
    label: item.title ?? `${item.start_year}–${item.end_year}`,
})))

const uploadedPhotos = ref([])

const photoOptions = computed(() => {
    const existing = props.member?.photo
        ? [{ id: props.member.photo.id, name: props.member.photo.alt ?? t('ui.board_page.photo'), url: props.member.photo.url }]
        : []

    for (const media of uploadedPhotos.value) {
        if (! existing.some((item) => String(item.id) === String(media.id))) {
            existing.push(media)
        }
    }

    return existing
})

function addUploadedPhoto(media) {
    uploadedPhotos.value = [...uploadedPhotos.value, media]
}

const membersUrl = computed(() => localePath('/admin/board/members'))
const formUrl = computed(() => props.member
    ? localePath(`/admin/board/members/${props.member.id}`)
    : localePath('/admin/board/members'))

function submit() {
    form.post(formUrl.value, { preserveScroll: true })
}
</script>

<template>
    <Head :title="t(props.member ? 'ui.board_page.edit_member' : 'ui.board_page.new_member')" />

    <div class="pc-stack pcdr-enter">
        <PageHeader
            :eyebrow="t('ui.admin_nav.board')"
            :title="t(props.member ? 'ui.board_page.edit_member' : 'ui.board_page.new_member')"
            :subtitle="t('ui.board_page.form_member_subtitle')"
        >
            <template #actions>
                <Link :href="membersUrl" class="pc-btn pc-btn--secondary pc-btn--sm">
                    <UiIcon name="arrowBack" :size="16" />
                    {{ t('ui.board_page.back_to_members') }}
                </Link>
            </template>
        </PageHeader>

        <p class="pc-advisory" role="note">
            <span>{{ t('ui.board_page.sample_notice') }}</span>
        </p>

        <form class="pc-stack" @submit.prevent="submit">
            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.member_identity') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.member_identity_hint') }}</p>
                </div>
                <div class="pc-card__body pc-form-grid">
                    <TextField v-model="form.translations.ar.name" name="name_ar" :label="t('ui.board_page.member_name_ar')" dir="rtl" required :error="form.errors['translations.ar.name']" />
                    <TextField v-model="form.translations.en.name" name="name_en" :label="t('ui.board_page.member_name_en')" dir="ltr" required :error="form.errors['translations.en.name']" />
                    <SelectField v-model="form.position" name="position" :label="t('ui.board_page.position')" :options="positions" :error="form.errors.position" :searchable="false" />
                    <SelectField v-model="form.term_id" name="term_id" :label="t('ui.board_page.term')" :options="termOptions" :error="form.errors.term_id" :disabled="Boolean(props.member)" />
                    <TextField v-model="form.position_label_ar" name="position_label_ar" :label="t('ui.board_page.position_label_ar')" dir="rtl" :error="form.errors.position_label_ar" />
                    <TextField v-model="form.position_label_en" name="position_label_en" :label="t('ui.board_page.position_label_en')" dir="ltr" :error="form.errors.position_label_en" />
                    <TextField v-model="form.member_since" name="member_since" :label="t('ui.board_page.member_since')" inputmode="numeric" :error="form.errors.member_since" />
                    <TextField v-model.number="form.sort_order" name="sort_order" :label="t('ui.board_page.sort_order')" inputmode="numeric" :error="form.errors.sort_order" />
                </div>
            </section>

            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.biography') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.biography_hint') }}</p>
                </div>
                <div class="pc-card__body pc-stack">
                    <MemberPhotoField
                        v-model="form.photo_media_id"
                        :label="t('ui.board_page.photo')"
                        :options="photoOptions"
                        :alt-text="form.translations.ar?.name || ''"
                        @uploaded="addUploadedPhoto"
                    />
                    <div class="pc-board-translations">
                        <div v-for="localeCode in ['ar', 'en']" :key="localeCode" class="pc-board-translation">
                            <h3>{{ t(`ui.board_page.language_${localeCode}`) }}</h3>
                            <div class="pc-form-grid">
                                <TextField v-model="form.translations[localeCode].role" :name="`role_${localeCode}`" :label="t('ui.board_page.role')" :dir="localeCode === 'ar' ? 'rtl' : 'ltr'" :error="form.errors[`translations.${localeCode}.role`]" />
                                <TextField v-model="form.translations[localeCode].lead" :name="`lead_${localeCode}`" :label="t('ui.board_page.lead')" :dir="localeCode === 'ar' ? 'rtl' : 'ltr'" :error="form.errors[`translations.${localeCode}.lead`]" />
                                <TextField v-model="form.translations[localeCode].qual" :name="`qual_${localeCode}`" :label="t('ui.board_page.qualification')" :dir="localeCode === 'ar' ? 'rtl' : 'ltr'" :error="form.errors[`translations.${localeCode}.qual`]" />
                                <TextField v-model="form.translations[localeCode].job" :name="`job_${localeCode}`" :label="t('ui.board_page.current_job')" :dir="localeCode === 'ar' ? 'rtl' : 'ltr'" :error="form.errors[`translations.${localeCode}.job`]" />
                                <label class="pc-field pc-field--full">
                                    <span class="pc-label">{{ t('ui.board_page.body') }}</span>
                                    <RichTextEditor
                                        v-model="form.translations[localeCode].body"
                                        :locale="localeCode"
                                        :error="form.errors[`translations.${localeCode}.body`]"
                                    />
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.contact_and_consent') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.contact_and_consent_hint') }}</p>
                </div>
                <div class="pc-card__body pc-stack">
                    <div class="pc-form-grid">
                        <TextField v-model="form.email" name="email" :label="t('ui.board_page.email')" type="email" dir="ltr" :error="form.errors.email" />
                        <TextField v-model="form.phone" name="phone" :label="t('ui.board_page.phone')" type="tel" dir="ltr" :error="form.errors.phone" />
                        <TextField v-model="form.consent_date" name="consent_date" :label="t('ui.board_page.consent_date')" type="date" :error="form.errors.consent_date" />
                        <TextField v-model="form.consent_note" name="consent_note" :label="t('ui.board_page.consent_note')" :error="form.errors.consent_note" />
                    </div>
                    <CheckboxField v-model="form.show_contact" name="show_contact" :label="t('ui.board_page.show_contact')" />
                    <p class="pc-hint">{{ t('ui.board_page.private_contact_hint') }}</p>
                    <CheckboxField v-model="form.consent_obtained" name="consent_obtained" :label="t('ui.board_page.consent_obtained')" />
                    <p v-if="!form.consent_obtained" class="pc-hint pc-hint--warning">{{ t('ui.board_page.publish_requires_consent') }}</p>
                </div>
            </section>

            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.social_links') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.social_links_hint') }}</p>
                </div>
                <div class="pc-card__body pc-form-grid">
                    <TextField
                        v-for="key in socialLinkKeys"
                        :key="key"
                        v-model="form.social_links[key]"
                        :name="`social_${key}`"
                        :label="t(`ui.board_page.social_${key}`)"
                        type="url"
                        dir="ltr"
                        :error="form.errors[`social_links.${key}`]"
                    />
                </div>
            </section>

            <section class="pc-card">
                <div class="pc-card__head">
                    <h2 class="pc-card__title">{{ t('ui.board_page.publishing') }}</h2>
                    <p class="pc-card__subtitle">{{ t('ui.board_page.publishing_hint') }}</p>
                </div>
                <div class="pc-card__body pc-form-grid">
                    <SelectField v-model="form.status" name="status" :label="t('ui.board_page.status')" :options="statuses" :error="form.errors.status" :searchable="false" />
                </div>
            </section>

            <div class="pc-form-actions">
                <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing" :aria-busy="form.processing">
                    {{ t('ui.save') }}
                </button>
                <Link :href="membersUrl" class="pc-btn pc-btn--secondary">{{ t('ui.cancel') }}</Link>
            </div>
        </form>
    </div>
</template>
