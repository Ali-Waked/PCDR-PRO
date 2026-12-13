<script setup>
import { computed } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import PublicUrlField from '../../../Components/Cms/PublicUrlField.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    pageTitle: { type: String, default: '' },
    publicPath: { type: String, default: '' },
    record: { type: Object, required: true },
    strategicPillars: { type: Array, default: () => [] },
    media: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)
const isEdit = computed(() => !!props.record?.id)
const isPublished = computed(() => form.status === 'published')

function translation(code) {
    return {
        title: props.record.translations?.[code]?.title || '',
        slug: props.record.translations?.[code]?.slug || '',
        summary: props.record.translations?.[code]?.summary || '',
        objectives: props.record.translations?.[code]?.objectives || '',
        target_groups: props.record.translations?.[code]?.target_groups || '',
        activities: props.record.translations?.[code]?.activities || '',
        expected_results: props.record.translations?.[code]?.expected_results || '',
        seo_title: props.record.translations?.[code]?.seo_title || '',
        seo_description: props.record.translations?.[code]?.seo_description || '',
    }
}

const form = useForm({
    status: props.record.status || 'draft',
    display_order: props.record.display_order ?? 0,
    strategic_pillar_id: props.record.strategic_pillar_id ?? '',
    cover_media_id: props.record.cover_media_id ?? '',
    is_featured: !!props.record.is_featured,
    translations: {
        ar: translation('ar'),
        en: translation('en'),
    },
})

const sharedSlug = computed({
    get: () => form.translations?.[locale.value]?.slug
        || form.translations?.en?.slug
        || form.translations?.ar?.slug
        || '',
    set: (value) => {
        for (const code of ['ar', 'en']) {
            if (form.translations?.[code]) {
                form.translations[code].slug = value
            }
        }
    },
})

const titlePair = computed(() => ({
    ar: form.translations?.ar?.title || '',
    en: form.translations?.en?.title || '',
}))

const slugErrors = computed(() => ({
    ar: form.errors?.['translations.ar.slug'] || '',
    en: form.errors?.['translations.en.slug'] || '',
}))

function submit() {
    const payload = {
        ...form.data(),
        strategic_pillar_id: form.strategic_pillar_id === '' ? null : form.strategic_pillar_id,
        cover_media_id: form.cover_media_id === '' ? null : form.cover_media_id,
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
                        <label class="pc-field">
                            <span>{{ t('صورة الغلاف','Cover image') }}</span>
                            <select v-model="form.cover_media_id" class="pc-input">
                                <option value="">{{ t('بدون صورة','No image') }}</option>
                                <option v-for="asset in media" :key="asset.id" :value="asset.id">{{ asset.name }}</option>
                            </select>
                        </label>
                        <label class="pc-field" style="align-self:end">
                            <span style="display:flex;align-items:center;gap:.5rem">
                                <input v-model="form.is_featured" type="checkbox">
                                {{ t('برنامج مميز','Featured program') }}
                            </span>
                        </label>
                    </div>

                    <p v-if="isPublished" class="pc-hint" style="margin:0;color:#6b7280;font-size:.85rem">
                        {{ t('سيظهر البرنامج للعامة بعد الحفظ. تأكد من اعتماد المحتوى قبل النشر.', 'The program becomes publicly visible after saving. Confirm the content is approved before publishing.') }}
                    </p>

                    <div v-if="publicPath" style="border:1px solid var(--pcdr-id-form-border,#d8e3ee);border-radius:12px;padding:14px">
                        <PublicUrlField
                            v-model="sharedSlug"
                            :titles="titlePair"
                            :path-prefix="publicPath"
                            :active-locale="locale"
                            :errors="slugErrors"
                            :disabled="form.processing"
                        />
                    </div>

                    <div v-for="code in ['ar', 'en']" :key="code" style="display:grid;gap:12px;border:1px solid var(--pcdr-id-form-border,#d8e3ee);border-radius:12px;padding:14px">
                        <h3 style="margin:0;font-weight:700">{{ code === 'ar' ? t('المحتوى العربي','Arabic content') : t('المحتوى الإنجليزي','English content') }}</h3>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px">
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('العنوان','Title') }} *</span>
                                <input v-model="form.translations[code].title" class="pc-input" type="text" :required="code === 'ar'">
                                <small v-if="form.errors[`translations.${code}.title`]" class="pc-error">{{ form.errors[`translations.${code}.title`] }}</small>
                            </label>
                        </div>
                        <label class="pc-field" style="display:grid;gap:6px">
                            <span>{{ t('الوصف المختصر','Short description') }}</span>
                            <textarea v-model="form.translations[code].summary" class="pc-input" rows="3" maxlength="1000"></textarea>
                        </label>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px">
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('الأهداف','Objectives') }}</span>
                                <textarea v-model="form.translations[code].objectives" class="pc-input" rows="4"></textarea>
                            </label>
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('الفئات المستهدفة','Target groups') }}</span>
                                <textarea v-model="form.translations[code].target_groups" class="pc-input" rows="4"></textarea>
                            </label>
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('الأنشطة','Activities') }}</span>
                                <textarea v-model="form.translations[code].activities" class="pc-input" rows="4"></textarea>
                            </label>
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('النتائج المتوقعة','Expected results') }}</span>
                                <textarea v-model="form.translations[code].expected_results" class="pc-input" rows="4"></textarea>
                            </label>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px">
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('عنوان SEO','SEO title') }}</span>
                                <input v-model="form.translations[code].seo_title" class="pc-input" type="text" maxlength="255">
                            </label>
                            <label class="pc-field" style="display:grid;gap:6px">
                                <span>{{ t('وصف SEO','SEO description') }}</span>
                                <input v-model="form.translations[code].seo_description" class="pc-input" type="text" maxlength="500">
                            </label>
                        </div>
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
