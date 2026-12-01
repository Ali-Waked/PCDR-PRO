<script setup>
import { ref, watch } from 'vue'
import CheckboxField from '../../Ui/CheckboxField.vue'
import RichTextEditor from '../../Cms/RichTextEditor.vue'
import SelectField from '../../Ui/SelectField.vue'
import TextField from '../../Ui/TextField.vue'
import MemberPhotoField from './MemberPhotoField.vue'
import { useLocale } from '../../../Composables/useLocale'

const props = defineProps({
    form: { type: Object, required: true },
    terms: { type: Array, default: () => [] },
    positions: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    socialLinkKeys: { type: Array, default: () => [] },
    photoOptions: { type: Array, default: () => [] },
    termLocked: { type: Boolean, default: false },
})

const { t } = useLocale()

const termOptions = props.terms.map((term) => ({
    value: term.id,
    label: term.title ?? `${term.start_year}–${term.end_year}`,
}))

const languages = ['ar', 'en']

const photoChoices = ref([...props.photoOptions])

watch(() => props.photoOptions, (options) => {
    photoChoices.value = [...options]
})

function addUploadedPhoto(media) {
    if (! photoChoices.value.some((item) => String(item.id) === String(media.id))) {
        photoChoices.value.push(media)
    }
}
</script>

<template>
    <div class="pc-stack">
        <fieldset class="pc-form-section">
            <legend class="pc-form-section__title">{{ t('ui.board_page.member_identity') }}</legend>
            <div class="pc-form-grid">
                <TextField v-model="props.form.translations.ar.name" name="dialog_name_ar" :label="t('ui.board_page.member_name_ar')" dir="rtl" required :error="props.form.errors['translations.ar.name']" />
                <TextField v-model="props.form.translations.en.name" name="dialog_name_en" :label="t('ui.board_page.member_name_en')" dir="ltr" required :error="props.form.errors['translations.en.name']" />
                <SelectField v-model="props.form.position" name="dialog_position" :label="t('ui.board_page.position')" :options="props.positions" :searchable="false" :error="props.form.errors.position" />
                <SelectField v-model="props.form.term_id" name="dialog_term" :label="t('ui.board_page.term')" :options="termOptions" :disabled="props.termLocked" :error="props.form.errors.term_id" />
                <TextField v-model="props.form.position_label_ar" name="dialog_position_label_ar" :label="t('ui.board_page.position_label_ar')" dir="rtl" :error="props.form.errors.position_label_ar" />
                <TextField v-model="props.form.position_label_en" name="dialog_position_label_en" :label="t('ui.board_page.position_label_en')" dir="ltr" :error="props.form.errors.position_label_en" />
                <TextField v-model="props.form.member_since" name="dialog_member_since" :label="t('ui.board_page.member_since')" inputmode="numeric" :error="props.form.errors.member_since" />
                <TextField v-model.number="props.form.sort_order" name="dialog_sort_order" :label="t('ui.board_page.sort_order')" inputmode="numeric" :error="props.form.errors.sort_order" />
            </div>
        </fieldset>

        <fieldset class="pc-form-section">
            <legend class="pc-form-section__title">{{ t('ui.board_page.biography') }}</legend>
            <MemberPhotoField
                v-model="props.form.photo_media_id"
                :label="t('ui.board_page.photo')"
                :options="photoChoices"
                :alt-text="props.form.translations.ar?.name || ''"
                @uploaded="addUploadedPhoto"
            />
            <div class="pc-board-translations">
                <div v-for="code in languages" :key="code" class="pc-board-translation">
                    <h3>{{ t(`ui.board_page.language_${code}`) }}</h3>
                    <div class="pc-form-grid">
                        <TextField v-model="props.form.translations[code].role" :name="`dialog_role_${code}`" :label="t('ui.board_page.role')" :dir="code === 'ar' ? 'rtl' : 'ltr'" :error="props.form.errors[`translations.${code}.role`]" />
                        <TextField v-model="props.form.translations[code].lead" :name="`dialog_lead_${code}`" :label="t('ui.board_page.lead')" :dir="code === 'ar' ? 'rtl' : 'ltr'" :error="props.form.errors[`translations.${code}.lead`]" />
                        <TextField v-model="props.form.translations[code].qual" :name="`dialog_qual_${code}`" :label="t('ui.board_page.qualification')" :dir="code === 'ar' ? 'rtl' : 'ltr'" :error="props.form.errors[`translations.${code}.qual`]" />
                        <TextField v-model="props.form.translations[code].job" :name="`dialog_job_${code}`" :label="t('ui.board_page.current_job')" :dir="code === 'ar' ? 'rtl' : 'ltr'" :error="props.form.errors[`translations.${code}.job`]" />
                        <label class="pc-field pc-field--full">
                            <span class="pc-label">{{ t('ui.board_page.body') }}</span>
                            <RichTextEditor v-model="props.form.translations[code].body" :locale="code" :error="props.form.errors[`translations.${code}.body`]" />
                        </label>
                    </div>
                </div>
            </div>
        </fieldset>

        <fieldset class="pc-form-section">
            <legend class="pc-form-section__title">{{ t('ui.board_page.contact_and_consent') }}</legend>
            <div class="pc-form-grid">
                <TextField v-model="props.form.email" name="dialog_email" :label="t('ui.board_page.email')" type="email" dir="ltr" :error="props.form.errors.email" />
                <TextField v-model="props.form.phone" name="dialog_phone" :label="t('ui.board_page.phone')" type="tel" dir="ltr" :error="props.form.errors.phone" />
                <TextField v-model="props.form.consent_date" name="dialog_consent_date" :label="t('ui.board_page.consent_date')" type="date" :error="props.form.errors.consent_date" />
                <TextField v-model="props.form.consent_note" name="dialog_consent_note" :label="t('ui.board_page.consent_note')" :error="props.form.errors.consent_note" />
            </div>
            <div class="pc-form-grid pc-form-grid--checks">
                <CheckboxField v-model="props.form.show_contact" name="dialog_show_contact" :label="t('ui.board_page.show_contact')" />
                <CheckboxField v-model="props.form.consent_obtained" name="dialog_consent_obtained" :label="t('ui.board_page.consent_obtained')" />
            </div>
            <p v-if="!props.form.consent_obtained" class="pc-hint pc-hint--warning">{{ t('ui.board_page.publish_requires_consent') }}</p>
        </fieldset>

        <fieldset v-if="props.socialLinkKeys.length" class="pc-form-section">
            <legend class="pc-form-section__title">{{ t('ui.board_page.social_links') }}</legend>
            <div class="pc-form-grid">
                <TextField
                    v-for="key in props.socialLinkKeys"
                    :key="key"
                    v-model="props.form.social_links[key]"
                    :name="`dialog_social_${key}`"
                    :label="t(`ui.board_page.social_${key}`)"
                    type="url"
                    dir="ltr"
                    :error="props.form.errors[`social_links.${key}`]"
                />
            </div>
        </fieldset>

        <fieldset class="pc-form-section">
            <legend class="pc-form-section__title">{{ t('ui.board_page.publishing') }}</legend>
            <div class="pc-form-grid">
                <SelectField v-model="props.form.status" name="dialog_member_status" :label="t('ui.board_page.status')" :options="props.statuses" :searchable="false" :error="props.form.errors.status" />
            </div>
        </fieldset>

        <p v-if="props.form.errors.message" class="pc-error" role="alert">{{ props.form.errors.message }}</p>
    </div>
</template>
