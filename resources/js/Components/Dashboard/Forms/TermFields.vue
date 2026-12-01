<script setup>
import CheckboxField from '../../Ui/CheckboxField.vue'
import SelectField from '../../Ui/SelectField.vue'
import TextField from '../../Ui/TextField.vue'
import { useLocale } from '../../../Composables/useLocale'

const props = defineProps({
    form: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
})

const { t } = useLocale()
</script>

<template>
    <div class="pc-form-grid">
        <TextField
            v-model="props.form.start_year"
            name="dialog_start_year"
            :label="t('ui.board_page.start_year')"
            inputmode="numeric"
            required
            :error="props.form.errors.start_year"
        />
        <TextField
            v-model="props.form.end_year"
            name="dialog_end_year"
            :label="t('ui.board_page.end_year')"
            inputmode="numeric"
            required
            :error="props.form.errors.end_year"
        />
        <SelectField
            v-model="props.form.status"
            name="dialog_term_status"
            :label="t('ui.board_page.status')"
            :options="props.statuses"
            :searchable="false"
            :error="props.form.errors.status"
        />
        <TextField
            v-model.number="props.form.sort_order"
            name="dialog_term_sort_order"
            :label="t('ui.board_page.sort_order')"
            inputmode="numeric"
            :error="props.form.errors.sort_order"
        />
        <div class="pc-field pc-field--full">
            <CheckboxField v-model="props.form.is_current" name="dialog_is_current" :label="t('ui.board_page.is_current')" />
        </div>
        <label class="pc-field pc-field--full">
            <span class="pc-label">{{ t('ui.board_page.title_ar') }}</span>
            <input v-model="props.form.translations.ar.title" class="pc-input" type="text" dir="rtl" lang="ar" required />
            <span v-if="props.form.errors['translations.ar.title']" class="pc-error" role="alert">{{ props.form.errors['translations.ar.title'] }}</span>
        </label>
        <label class="pc-field pc-field--full">
            <span class="pc-label">{{ t('ui.board_page.description_ar') }}</span>
            <textarea v-model="props.form.translations.ar.description" class="pc-textarea" dir="rtl" lang="ar" rows="3" />
            <span v-if="props.form.errors['translations.ar.description']" class="pc-error" role="alert">{{ props.form.errors['translations.ar.description'] }}</span>
        </label>
        <label class="pc-field pc-field--full">
            <span class="pc-label">{{ t('ui.board_page.title_en') }}</span>
            <input v-model="props.form.translations.en.title" class="pc-input" type="text" dir="ltr" lang="en" required />
            <span v-if="props.form.errors['translations.en.title']" class="pc-error" role="alert">{{ props.form.errors['translations.en.title'] }}</span>
        </label>
        <label class="pc-field pc-field--full">
            <span class="pc-label">{{ t('ui.board_page.description_en') }}</span>
            <textarea v-model="props.form.translations.en.description" class="pc-textarea" dir="ltr" lang="en" rows="3" />
            <span v-if="props.form.errors['translations.en.description']" class="pc-error" role="alert">{{ props.form.errors['translations.en.description'] }}</span>
        </label>
    </div>
</template>
