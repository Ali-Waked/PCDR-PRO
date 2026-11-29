<script setup>
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    translations: { type: Object, required: true },
    locales: { type: Array, default: () => ['ar', 'en'] },
})

const { t, localPath } = useI18n()
const submitError = ref('')

const form = useForm({
    translations: JSON.parse(JSON.stringify(props.translations)),
})

const previewCopy = {
    ar: { vision: 'رؤيتنا', mission: 'رسالتنا' },
    en: { vision: 'Our vision', mission: 'Our mission' },
}

const previewLocales = computed(() => props.locales.filter((code) => code === 'ar' || code === 'en'))

function fieldValue(locale, field) {
    return form.translations[locale]?.[field] ?? ''
}

function fieldError(locale, field) {
    return form.errors[`translations.${locale}.${field}`] ?? ''
}

function submit() {
    submitError.value = ''

    form.put(localPath('cms/vision-mission'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            submitError.value = t('cms_vision_mission_error')
        },
    })
}
</script>

<template>
    <CmsDashboardLayout
        :title="t('ui.vision_mission')"
        :subtitle="t('cms_vision_mission_intro')"
    >
        <template #actions>
            <Link :href="localPath('cms')" class="pc-btn pc-btn--ghost pc-btn--sm">
                {{ t('back') }}
            </Link>
        </template>

        <form class="pc-stack pcdr-enter pcdr-vision-mission" data-testid="cms-vision-mission-form" @submit.prevent="submit">
            <div v-if="submitError" class="pc-callout pc-callout--warning" role="alert" data-testid="cms-vision-mission-submit-error">
                <UiIcon name="alert" :size="17" />
                <span>{{ submitError }}</span>
            </div>

            <section class="pc-card" aria-labelledby="vision-mission-editor-title">
                <div class="pc-card__head">
                    <div>
                        <h2 id="vision-mission-editor-title" class="pc-card__title">{{ t('cms_vision_mission_editor_title') }}</h2>
                        <p class="pc-card__subtitle">{{ t('cms_vision_mission_intro') }}</p>
                    </div>
                    <UiIcon name="eye" :size="18" />
                </div>

                <div class="pc-card__body pc-form-grid">
                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('cms_vision_mission_vision_ar') }}</span>
                        <textarea
                            v-model="form.translations.ar.vision"
                            class="pc-textarea"
                            dir="rtl"
                            lang="ar"
                            rows="6"
                            maxlength="10000"
                            required
                            :aria-invalid="fieldError('ar', 'vision') ? 'true' : 'false'"
                            data-testid="cms-vision-mission-vision-ar"
                        />
                        <span class="pc-hint">{{ t('cms_vision_mission_ar_hint') }}</span>
                        <span v-if="fieldError('ar', 'vision')" class="pc-error" role="alert">{{ fieldError('ar', 'vision') }}</span>
                    </label>

                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('cms_vision_mission_mission_ar') }}</span>
                        <textarea
                            v-model="form.translations.ar.mission"
                            class="pc-textarea"
                            dir="rtl"
                            lang="ar"
                            rows="8"
                            maxlength="10000"
                            required
                            :aria-invalid="fieldError('ar', 'mission') ? 'true' : 'false'"
                            data-testid="cms-vision-mission-mission-ar"
                        />
                        <span class="pc-hint">{{ t('cms_vision_mission_ar_hint') }}</span>
                        <span v-if="fieldError('ar', 'mission')" class="pc-error" role="alert">{{ fieldError('ar', 'mission') }}</span>
                    </label>

                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('cms_vision_mission_vision_en') }}</span>
                        <textarea
                            v-model="form.translations.en.vision"
                            class="pc-textarea"
                            dir="ltr"
                            lang="en"
                            rows="6"
                            maxlength="10000"
                            required
                            :aria-invalid="fieldError('en', 'vision') ? 'true' : 'false'"
                            data-testid="cms-vision-mission-vision-en"
                        />
                        <span class="pc-hint">{{ t('cms_vision_mission_en_hint') }}</span>
                        <span v-if="fieldError('en', 'vision')" class="pc-error" role="alert">{{ fieldError('en', 'vision') }}</span>
                    </label>

                    <label class="pc-field pc-field--full">
                        <span class="pc-label">{{ t('cms_vision_mission_mission_en') }}</span>
                        <textarea
                            v-model="form.translations.en.mission"
                            class="pc-textarea"
                            dir="ltr"
                            lang="en"
                            rows="8"
                            maxlength="10000"
                            required
                            :aria-invalid="fieldError('en', 'mission') ? 'true' : 'false'"
                            data-testid="cms-vision-mission-mission-en"
                        />
                        <span class="pc-hint">{{ t('cms_vision_mission_en_hint') }}</span>
                        <span v-if="fieldError('en', 'mission')" class="pc-error" role="alert">{{ fieldError('en', 'mission') }}</span>
                    </label>
                </div>
            </section>

            <section class="pc-card" aria-labelledby="vision-mission-preview-title">
                <div class="pc-card__head">
                    <div>
                        <h2 id="vision-mission-preview-title" class="pc-card__title">{{ t('cms_vision_mission_preview_title') }}</h2>
                        <p class="pc-card__subtitle">{{ t('cms_vision_mission_preview_hint') }}</p>
                    </div>
                </div>
                <div class="pc-card__body pc-grid pc-grid--2">
                    <div
                        v-for="code in previewLocales"
                        :key="code"
                        class="pcdr-vision-mission__preview"
                        :dir="code === 'ar' ? 'rtl' : 'ltr'"
                        :lang="code"
                    >
                        <article class="panel">
                            <h3>{{ previewCopy[code].vision }}</h3>
                            <p>{{ fieldValue(code, 'vision') }}</p>
                        </article>
                        <article class="panel">
                            <h3>{{ previewCopy[code].mission }}</h3>
                            <p>{{ fieldValue(code, 'mission') }}</p>
                        </article>
                    </div>
                </div>
            </section>

            <div class="pc-form-actions">
                <span v-if="form.recentlySuccessful" class="pc-hint" role="status" data-testid="cms-vision-mission-saved">
                    {{ t('cms_vision_mission_saved') }}
                </span>
                <span v-else-if="form.isDirty" class="pc-hint" data-testid="cms-vision-mission-dirty">
                    {{ t('cms_vision_mission_unsaved') }}
                </span>
                <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing" data-testid="cms-vision-mission-save">
                    <span v-if="form.processing" class="pc-btn__spinner" aria-hidden="true" />
                    {{ form.processing ? t('cms_vision_mission_saving') : t('cms_save') }}
                </button>
            </div>
        </form>
    </CmsDashboardLayout>
</template>

<style scoped>
.pcdr-vision-mission__preview{display:grid;gap:12px;min-inline-size:0}
.pcdr-vision-mission__preview .panel{border-block-start:0;padding:16px;box-shadow:var(--shadow)}
.pcdr-vision-mission__preview h3{font:700 17px/1.5 var(--f-head);margin-block-end:8px}
.pcdr-vision-mission__preview p{white-space:pre-line;line-height:1.8;color:var(--ink-soft);overflow-wrap:anywhere}
@media (max-width: 740px){.pc-form-actions{flex-direction:column;align-items:stretch}.pc-form-actions .pc-btn{inline-size:100%}}
</style>
