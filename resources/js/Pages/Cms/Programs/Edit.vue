<script setup>
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import FormSection from '../../../Components/Dashboard/FormSection.vue'
import PublicUrlField from '../../../Components/Cms/PublicUrlField.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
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
const activeLocale = ref(locale.value === 'en' ? 'en' : 'ar')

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
    <CmsDashboardLayout :title="pageTitle || t('برنامج', 'Program')">
        <div class="pc-stack">
            <header class="pc-page-head">
                <div class="pc-page-head__copy">
                    <span class="pc-eyebrow">{{ t('البرامج', 'Programs') }}</span>
                    <h1>{{ isEdit ? t('تعديل برنامج', 'Edit program') : t('إضافة برنامج', 'Add program') }}</h1>
                    <p>{{ t('حرّر بيانات البرنامج بالعربية والإنجليزية ثم احفظ النشر.', 'Edit the program details in Arabic and English, then save the publication.') }}</p>
                </div>
                <div class="pc-page-actions">
                    <Link class="pc-btn pc-btn--secondary" :href="localPath('cms/programs')">
                        <UiIcon name="arrowBack" :size="16" />
                        {{ t('رجوع', 'Back') }}
                    </Link>
                </div>
            </header>

            <form class="pc-form-layout" @submit.prevent="submit">
                <div class="pc-form-layout__main">
                    <FormSection
                        :title="t('بيانات البرنامج', 'Program details')"
                        :hint="t('الحالة والترتيب والمحور الاستراتيجي وصورة الغلاف.', 'Status, order, strategic axis, and cover image.')"
                    >
                        <div class="pc-form-grid pc-form-grid--2">
                            <label class="pc-field">
                                <span>{{ t('الحالة', 'Status') }}</span>
                                <select v-model="form.status" class="pc-input">
                                    <option value="draft">{{ t('مسودة', 'Draft') }}</option>
                                    <option value="published">{{ t('منشور', 'Published') }}</option>
                                </select>
                            </label>
                            <label class="pc-field">
                                <span>{{ t('الترتيب', 'Display order') }}</span>
                                <input v-model.number="form.display_order" class="pc-input" type="number" min="0">
                            </label>
                            <label class="pc-field">
                                <span>{{ t('المحور الاستراتيجي (اختياري)', 'Strategic axis (optional)') }}</span>
                                <select v-model="form.strategic_pillar_id" class="pc-input">
                                    <option value="">{{ t('بدون', 'None') }}</option>
                                    <option v-for="pillar in strategicPillars" :key="pillar.id" :value="pillar.id">{{ pillar.title }}</option>
                                </select>
                            </label>
                            <label class="pc-field">
                                <span>{{ t('صورة الغلاف', 'Cover image') }}</span>
                                <select v-model="form.cover_media_id" class="pc-input">
                                    <option value="">{{ t('بدون صورة', 'No image') }}</option>
                                    <option v-for="asset in media" :key="asset.id" :value="asset.id">{{ asset.name }}</option>
                                </select>
                            </label>
                            <label class="pc-checkbox pc-field--full">
                                <input v-model="form.is_featured" type="checkbox">
                                <span>{{ t('برنامج مميز', 'Featured program') }}</span>
                            </label>
                        </div>
                    </FormSection>

                    <FormSection
                        v-if="publicPath"
                        :title="t('الرابط العام', 'Public URL')"
                        :hint="t('يُستخدم الرابط في صفحة البرنامج العامة.', 'The slug is used on the public program page.')"
                    >
                        <PublicUrlField
                            v-model="sharedSlug"
                            :titles="titlePair"
                            :path-prefix="publicPath"
                            :active-locale="locale"
                            :errors="slugErrors"
                            :disabled="form.processing"
                        />
                    </FormSection>

                    <FormSection
                        :title="t('المحتوى', 'Content')"
                        :hint="t('أكمل المحتوى العربي والإنجليزي. الحقول العربية إلزامية.', 'Complete the Arabic and English content. Arabic fields are required.')"
                    >
                        <template #actions>
                            <div class="pc-lang-tabs" role="tablist">
                                <button
                                    v-for="code in ['ar', 'en']"
                                    :key="code"
                                    type="button"
                                    role="tab"
                                    class="pc-lang-tab"
                                    :class="{ 'is-active': activeLocale === code }"
                                    :aria-selected="activeLocale === code"
                                    @click="activeLocale = code"
                                >
                                    {{ code === 'ar' ? t('العربية', 'Arabic') : t('الإنجليزية', 'English') }}
                                </button>
                            </div>
                        </template>

                        <div
                            v-for="code in ['ar', 'en']"
                            v-show="activeLocale === code"
                            :key="code"
                            class="pc-stack"
                        >
                            <label class="pc-field">
                                <span>{{ t('العنوان', 'Title') }} <template v-if="code === 'ar'">*</template></span>
                                <input v-model="form.translations[code].title" class="pc-input" type="text" :required="code === 'ar'">
                                <small v-if="form.errors[`translations.${code}.title`]" class="pc-error">{{ form.errors[`translations.${code}.title`] }}</small>
                            </label>
                            <label class="pc-field">
                                <span>{{ t('الوصف المختصر', 'Short description') }}</span>
                                <textarea v-model="form.translations[code].summary" class="pc-input" rows="3" maxlength="1000" />
                            </label>
                            <div class="pc-form-grid pc-form-grid--2">
                                <label class="pc-field">
                                    <span>{{ t('الأهداف', 'Objectives') }}</span>
                                    <textarea v-model="form.translations[code].objectives" class="pc-input" rows="4" />
                                </label>
                                <label class="pc-field">
                                    <span>{{ t('الفئات المستهدفة', 'Target groups') }}</span>
                                    <textarea v-model="form.translations[code].target_groups" class="pc-input" rows="4" />
                                </label>
                                <label class="pc-field">
                                    <span>{{ t('الأنشطة', 'Activities') }}</span>
                                    <textarea v-model="form.translations[code].activities" class="pc-input" rows="4" />
                                </label>
                                <label class="pc-field">
                                    <span>{{ t('النتائج المتوقعة', 'Expected results') }}</span>
                                    <textarea v-model="form.translations[code].expected_results" class="pc-input" rows="4" />
                                </label>
                            </div>
                            <div class="pc-form-grid pc-form-grid--2">
                                <label class="pc-field">
                                    <span>{{ t('عنوان SEO', 'SEO title') }}</span>
                                    <input v-model="form.translations[code].seo_title" class="pc-input" type="text" maxlength="255">
                                </label>
                                <label class="pc-field">
                                    <span>{{ t('وصف SEO', 'SEO description') }}</span>
                                    <input v-model="form.translations[code].seo_description" class="pc-input" type="text" maxlength="500">
                                </label>
                            </div>
                        </div>
                    </FormSection>
                </div>

                <aside class="pc-form-layout__aside">
                    <FormSection :title="t('ملخص النشر', 'Publication summary')">
                        <dl class="pc-form-summary">
                            <div class="pc-form-summary__row">
                                <dt>{{ t('الحالة', 'Status') }}</dt>
                                <dd>{{ isPublished ? t('منشور', 'Published') : t('مسودة', 'Draft') }}</dd>
                            </div>
                            <div class="pc-form-summary__row">
                                <dt>{{ t('الترتيب', 'Order') }}</dt>
                                <dd>{{ form.display_order }}</dd>
                            </div>
                            <div class="pc-form-summary__row">
                                <dt>{{ t('مميز', 'Featured') }}</dt>
                                <dd>{{ form.is_featured ? t('نعم', 'Yes') : t('لا', 'No') }}</dd>
                            </div>
                            <div class="pc-form-summary__row">
                                <dt>{{ t('الرابط', 'Slug') }}</dt>
                                <dd dir="ltr">{{ sharedSlug || '—' }}</dd>
                            </div>
                        </dl>
                    </FormSection>

                    <p v-if="isPublished" class="pc-info-alert" role="note">
                        <UiIcon name="info" :size="17" />
                        <span>{{ t('سيظهر البرنامج للعامة بعد الحفظ. تأكد من اعتماد المحتوى قبل النشر.', 'The program becomes publicly visible after saving. Confirm the content is approved before publishing.') }}</span>
                    </p>

                    <div class="pc-form-layout__actions">
                        <Link class="pc-btn pc-btn--secondary" :href="localPath('cms/programs')">{{ t('إلغاء', 'Cancel') }}</Link>
                        <button class="pc-btn pc-btn--primary" type="submit" :disabled="form.processing">
                            {{ t('حفظ', 'Save') }}
                        </button>
                    </div>

                    <p v-if="form.hasErrors" class="pc-error" role="alert">
                        {{ t('يرجى مراجعة الحقول المطلوبة.', 'Please review required fields.') }}
                    </p>
                </aside>
            </form>
        </div>
    </CmsDashboardLayout>
</template>
