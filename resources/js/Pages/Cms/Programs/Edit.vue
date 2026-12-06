<script setup>
import { computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    pageTitle: { type: String, default: '' },
    record: { type: Object, required: true },
    strategicPillars: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const isEdit = computed(() => !!props.record?.id)

const form = useForm({
    status: props.record.status || 'draft',
    display_order: props.record.display_order ?? 0,
    strategic_pillar_id: props.record.strategic_pillar_id ?? '',
    translations: {
        ar: { title: props.record.translations?.ar?.title || '', summary: props.record.translations?.ar?.summary || '' },
        en: { title: props.record.translations?.en?.title || '', summary: props.record.translations?.en?.summary || '' },
    },
})

function submit() {
    const payload = {
        ...form.data(),
        strategic_pillar_id: form.strategic_pillar_id === '' ? null : form.strategic_pillar_id,
    }
    if (isEdit.value) {
        form.transform(() => payload).put(localPath(`cms/programs/${props.record.id}`))
    } else {
        form.transform(() => payload).post(localPath('cms/programs'))
    }
}
</script>

<template>
    <CmsDashboardLayout :title="pageTitle || t('برنامج','Program')">
        <div class="pc-stack">
            <section class="pc-card">
                <header class="pc-card__head">
                    <h2 class="pc-card__title">{{ isEdit ? t('تعديل برنامج','Edit program') : t('إضافة برنامج','Add program') }}</h2>
                    <Link class="pc-btn pc-btn--secondary" :href="localPath('cms/programs')">{{ t('رجوع','Back') }}</Link>
                </header>

                <form class="pc-form" style="padding:1rem 1.25rem;display:grid;gap:16px" @submit.prevent="submit">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
                        <label class="pc-field">
                            <span>{{ t('الحالة','Status') }}</span>
                            <select v-model="form.status" class="pc-input">
                                <option value="draft">{{ t('مسودة','Draft') }}</option>
                                <option value="published">{{ t('منشور','Published') }}</option>
                            </select>
                        </label>
                        <label class="pc-field">
                            <span>{{ t('الترتيب','Display order') }}</span>
                            <input v-model.number="form.display_order" class="pc-input" type="number" min="0">
                        </label>
                        <label class="pc-field">
                            <span>{{ t('المحور الاستراتيجي (اختياري)','Strategic axis (optional)') }}</span>
                            <select v-model="form.strategic_pillar_id" class="pc-input">
                                <option value="">{{ t('بدون','None') }}</option>
                                <option v-for="pillar in strategicPillars" :key="pillar.id" :value="pillar.id">{{ pillar.title }}</option>
                            </select>
                        </label>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px">
                        <fieldset class="pc-fieldset" style="border:1px solid var(--pcdr-id-form-border,#d8e3ee);border-radius:12px;padding:14px">
                            <legend style="padding:0 6px;font-weight:700">{{ t('العربية','Arabic') }}</legend>
                            <label class="pc-field" style="display:grid;gap:6px;margin-bottom:10px">
                                <span>{{ t('العنوان (عربي)','Title (AR)') }}</span>
                                <input v-model="form.translations.ar.title" class="pc-input" type="text" required>
                                <small v-if="form.errors['translations.ar.title']" class="pc-error">{{ form.errors['translations.ar.title'] }}</small>
                            </label>
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('الوصف المختصر (عربي)','Short description (AR)') }}</span>
                                <textarea v-model="form.translations.ar.summary" class="pc-input" rows="4" maxlength="500"></textarea>
                            </label>
                        </fieldset>

                        <fieldset class="pc-fieldset" style="border:1px solid var(--pcdr-id-form-border,#d8e3ee);border-radius:12px;padding:14px">
                            <legend style="padding:0 6px;font-weight:700">{{ t('English','English') }}</legend>
                            <label class="pc-field" style="display:grid;gap:6px;margin-bottom:10px">
                                <span>{{ t('Title (EN)','Title (EN)') }}</span>
                                <input v-model="form.translations.en.title" class="pc-input" type="text" required>
                                <small v-if="form.errors['translations.en.title']" class="pc-error">{{ form.errors['translations.en.title'] }}</small>
                            </label>
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('Short description (EN)','Short description (EN)') }}</span>
                                <textarea v-model="form.translations.en.summary" class="pc-input" rows="4" maxlength="500"></textarea>
                            </label>
                        </fieldset>
                    </div>

                    <div style="display:flex;gap:10px;flex-wrap:wrap">
                        <button class="pc-btn pc-btn--primary" type="submit" :disabled="form.processing">{{ t('حفظ','Save') }}</button>
                        <Link class="pc-btn pc-btn--secondary" :href="localPath('cms/programs')">{{ t('إلغاء','Cancel') }}</Link>
                    </div>
                    <div v-if="form.hasErrors" class="pc-error">{{ t('يرجى مراجعة الحقول المطلوبة.', 'Please review required fields.') }}</div>
                </form>
            </section>
        </div>
    </CmsDashboardLayout>
</template>
