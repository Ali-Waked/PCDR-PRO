<script setup>
import CheckboxField from '../../Ui/CheckboxField.vue'
import SelectField from '../../Ui/SelectField.vue'
import TextField from '../../Ui/TextField.vue'
import { useLocale } from '../../../Composables/useLocale'

const props = defineProps({
    form: { type: Object, required: true },
    reportTypes: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
})

const { t } = useLocale()
</script>

<template>
    <div class="pc-form-grid">
        <TextField
            v-model="props.form.year"
            name="year"
            :label="t('ui.achievements.year')"
            type="number"
            required
            :error="props.form.errors.year"
        />
        <SelectField
            v-model="props.form.report_type"
            name="report_type"
            :label="t('ui.achievements.report_type')"
            :options="props.reportTypes"
            :searchable="false"
            :error="props.form.errors.report_type"
        />
        <SelectField
            v-model="props.form.status"
            name="status"
            :label="t('ui.status')"
            :options="props.statuses"
            :searchable="false"
            :error="props.form.errors.status"
        />
        <div class="pc-field pc-field--full">
            <CheckboxField
                v-model="props.form.is_default"
                name="is_default"
                :label="t('ui.achievements.default_year')"
            />
            <span v-if="props.form.errors.is_default" class="pc-error" role="alert">{{ props.form.errors.is_default }}</span>
        </div>
        <TextField
            v-model="props.form.title_ar"
            name="title_ar"
            :label="t('ui.board_page.title_ar')"
            dir="rtl"
            :error="props.form.errors.title_ar"
        />
        <TextField
            v-model="props.form.title_en"
            name="title_en"
            :label="t('ui.board_page.title_en')"
            dir="ltr"
            :error="props.form.errors.title_en"
        />
        <label class="pc-field pc-field--full">
            <span class="pc-label">{{ t('ui.achievements.description_ar') }}</span>
            <textarea v-model="props.form.description_ar" class="pc-textarea" dir="rtl" lang="ar" rows="3" />
            <span v-if="props.form.errors.description_ar" class="pc-error" role="alert">{{ props.form.errors.description_ar }}</span>
        </label>
        <label class="pc-field pc-field--full">
            <span class="pc-label">{{ t('ui.achievements.description_en') }}</span>
            <textarea v-model="props.form.description_en" class="pc-textarea" dir="ltr" lang="en" rows="3" />
            <span v-if="props.form.errors.description_en" class="pc-error" role="alert">{{ props.form.errors.description_en }}</span>
        </label>
    </div>
</template>
