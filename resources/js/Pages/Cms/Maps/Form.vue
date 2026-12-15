<script setup>
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import FormSection from '../../../Components/Dashboard/FormSection.vue'
import FormToggleRow from '../../../Components/Ui/FormToggleRow.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import MapCreationGuide from '../../../Components/Cms/MapCreationGuide.vue'
import MapPreviewDialog from '../../../Components/Cms/MapPreviewDialog.vue'
import MediaPickerModal from '../../../Components/Cms/MediaPickerModal.vue'
import PublicUrlField from '../../../Components/Cms/PublicUrlField.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    title: { type: Object, default: () => ({ ar: '', en: '' }) },
    path: { type: String, required: true },
    record: { type: Object, required: true },
    fields: { type: Array, default: () => [] },
    translationFields: { type: Array, default: () => [] },
    locales: { type: Array, default: () => ['ar', 'en'] },
    publicSlugPath: { type: String, default: '' },
    options: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
})

const { t, locale, localPath, formatDate } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const tr = (ar, en) => (isAr.value ? ar : en)

const isEdit = computed(() => Boolean(props.record?.id))
const fieldMap = computed(() => Object.fromEntries((props.fields || []).map((field) => [field.key, field])))
const translationMap = computed(() => Object.fromEntries((props.translationFields || []).map((field) => [field.key, field])))

const pageTitle = computed(() => (props.title?.[locale.value] || props.title?.ar || props.title?.en || ''))
const singular = computed(() => (isEdit.value
    ? tr('تعديل الخريطة', 'Edit map')
    : tr('خريطة جديدة', 'New map')))

const breadcrumb = computed(() => [
    { label: t('ui.cms_goals_page.breadcrumb'), href: localPath('cms') },
    { label: pageTitle.value, href: localPath(props.path) },
    { label: singular.value },
])

function initialTranslations() {
    const source = props.record?.translations || {}
    const output = {}

    for (const code of props.locales) {
        output[code] = {
            title: source[code]?.title ?? '',
            slug: source[code]?.slug ?? '',
            description: source[code]?.description ?? '',
            caption: source[code]?.caption ?? '',
        }
    }

    return output
}

function normaliseAttachment(attachment, index) {
    return {
        media_id: Number(attachment.media_id),
        kind: ['image', 'pdf', 'document'].includes(attachment.kind) ? attachment.kind : 'document',
        display_order: Number(attachment.display_order ?? index),
        name: attachment.name || `#${attachment.media_id}`,
        url: attachment.url || '',
        previewUrl: attachment.previewUrl || attachment.url || '',
    }
}

const form = useForm({
    map_type: props.record?.map_type ?? 'intervention_areas',
    publication_mode: props.record?.publication_mode ?? 'interactive',
    status: props.record?.status ?? 'draft',
    verification_status: props.record?.verification_status ?? 'unverified',
    source_name: props.record?.source_name ?? '',
    source_url: props.record?.source_url ?? '',
    collection_date: props.record?.collection_date ?? '',
    last_updated_date: props.record?.last_updated_date ?? '',
    display_order: Number(props.record?.display_order ?? 0),
    static_media_id: props.record?.static_media_id ? String(props.record.static_media_id) : '',
    is_demo: Boolean(props.record?.is_demo),
    safety_reviewed: Boolean(props.record?.safety_reviewed),
    is_public: Boolean(props.record?.is_public),
    translations: initialTranslations(),
    attachments: Array.isArray(props.record?.attachments)
        ? props.record.attachments.map(normaliseAttachment)
        : [],
})

const activeLocale = ref(props.locales.includes('ar') ? 'ar' : (props.locales[0] || 'ar'))
const previewOpen = ref(false)
const pickerOpen = ref(false)
const submitted = ref(false)

const previewUrl = computed(() => (isEdit.value ? localPath(`${props.path}/${props.record.id}/preview`) : ''))

const hasPublicSlug = computed(() => props.publicSlugPath !== ''
    && props.translationFields.some((field) => field.key === 'slug'))

const sharedSlug = computed({
    get: () => form.translations?.[locale.value]?.slug
        || form.translations?.en?.slug
        || form.translations?.ar?.slug
        || '',
    set: (value) => {
        for (const code of props.locales) {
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

const slugErrors = computed(() => {
    const errors = {}

    for (const code of props.locales) {
        errors[code] = form.errors?.[`translations.${code}.slug`] || ''
    }

    return errors
})

const mapTypeOptions = computed(() => fieldMap.value.map_type?.options || [])
const modeOptions = computed(() => fieldMap.value.publication_mode?.options || [])
const statusOptions = computed(() => fieldMap.value.status?.options || [])
const verificationOptions = computed(() => fieldMap.value.verification_status?.options || [])
const staticMediaOptions = computed(() => fieldMap.value.static_media_id?.options || [])
const attachmentKinds = computed(() => props.options?.attachmentKinds || [
    { value: 'image', label: { ar: 'صورة', en: 'Image' } },
    { value: 'pdf', label: { ar: 'ملف PDF', en: 'PDF' } },
    { value: 'document', label: { ar: 'مستند', en: 'Document' } },
])

const isStatic = computed(() => form.publication_mode === 'static')
const showAttachments = computed(() => form.publication_mode !== 'static')

const selectedMapTypeLabel = computed(() => optionLabel(mapTypeOptions.value.find((option) => option.value === form.map_type)))
const selectedModeLabel = computed(() => optionLabel(modeOptions.value.find((option) => option.value === form.publication_mode)))
const selectedStatusLabel = computed(() => optionLabel(statusOptions.value.find((option) => option.value === form.status)))
const selectedVerificationLabel = computed(() => optionLabel(verificationOptions.value.find((option) => option.value === form.verification_status)))

const titleValue = computed(() => form.translations?.[activeLocale.value]?.title || '')

const previewReady = computed(() => isEdit.value && (form.status === 'published' || form.status === 'draft' || form.status === 'pending_review'))

function optionLabel(option) {
    if (!option) {
        return '—'
    }

    return option.label?.[locale.value] || option.label?.ar || option.label?.en || option.value
}

function translationFieldLabel(key, fallbackAr, fallbackEn) {
    const field = translationMap.value[key]
    return field?.label?.[locale.value] || field?.label?.ar || tr(fallbackAr, fallbackEn)
}

function translationError(key) {
    return form.errors?.[`translations.${activeLocale.value}.${key}`] || ''
}

function mainError(key) {
    return form.errors?.[key] || ''
}

function attachmentsError(index, key) {
    return form.errors?.[`attachments.${index}.${key}`] || ''
}

function guessKind(item) {
    if (['image', 'pdf', 'document'].includes(item.kind)) {
        return item.kind
    }

    if (item.type === 'image') {
        return 'image'
    }

    if (String(item.mime || '').includes('pdf')) {
        return 'pdf'
    }

    return 'document'
}

function openPicker() {
    pickerOpen.value = true
}

function addAttachments(items) {
    const existing = new Set(form.attachments.map((attachment) => Number(attachment.media_id)))
    let order = form.attachments.length

    for (const item of items || []) {
        const id = Number(item.id)
        if (!id || existing.has(id)) {
            continue
        }

        existing.add(id)
        form.attachments.push({
            media_id: id,
            kind: guessKind(item),
            display_order: order,
            name: item.name || item.fileName || `#${id}`,
            url: item.url || '',
            previewUrl: item.previewUrl || item.url || '',
        })
        order += 1
    }

    pickerOpen.value = false
}

function removeAttachment(index) {
    form.attachments.splice(index, 1)
    normaliseOrder()
}

function moveAttachment(index, direction) {
    const target = index + direction
    if (target < 0 || target >= form.attachments.length) {
        return
    }

    const [item] = form.attachments.splice(index, 1)
    form.attachments.splice(target, 0, item)
    normaliseOrder()
}

function normaliseOrder() {
    form.attachments.forEach((attachment, index) => {
        attachment.display_order = index
    })
}

function submit() {
    submitted.value = true
    normaliseOrder()

    const options = {
        preserveScroll: true,
        onSuccess: () => { submitted.value = false },
        onError: () => { submitted.value = false },
    }

    if (isEdit.value) {
        form.put(localPath(`${props.path}/${props.record.id}`), options)
        return
    }

    form.post(localPath(props.path), options)
}
</script>

<template>
    <CmsDashboardLayout :title="singular" :breadcrumb="breadcrumb">
        <template #actions>
            <button
                v-if="isEdit"
                type="button"
                class="pc-btn pc-btn--secondary pc-btn--sm"
                @click="previewOpen = true"
            >
                <UiIcon name="eye" :size="15" />
                {{ tr('معاينة الخريطة', 'Preview map') }}
            </button>
            <button
                type="button"
                class="pc-btn pc-btn--primary"
                :disabled="form.processing"
                @click="submit"
            >
                <UiIcon name="check" :size="16" />
                {{ form.processing ? tr('جارٍ الحفظ…', 'Saving…') : tr('حفظ الخريطة', 'Save map') }}
            </button>
        </template>

        <form class="pc-stack pcdr-enter" @submit.prevent="submit">
            <MapCreationGuide default-open />

            <p v-if="Object.keys(form.errors).length && submitted" class="pc-error" role="alert">
                {{ tr('تعذّر حفظ الخريطة. راجع الحقول المظللة بالأحمر.', 'The map could not be saved. Review the fields marked in red.') }}
            </p>

            <div class="pc-form-layout">
                <div class="pc-form-layout__main">
                    <FormSection
                        :title="tr('هوية الخريطة', 'Map identity')"
                        :hint="tr('اختر النوع وطريقة العرض والحالة قبل إضافة المحتوى.', 'Choose the type, publication mode, and status before adding content.')"
                    >
                        <div class="pc-form-grid">
                            <label class="pc-field">
                                <span class="pc-label">{{ tr('نوع الخريطة', 'Map type') }} <span class="pc-required">*</span></span>
                                <select v-model="form.map_type" class="pc-select">
                                    <option v-for="option in mapTypeOptions" :key="option.value" :value="option.value">
                                        {{ optionLabel(option) }}
                                    </option>
                                </select>
                                <span v-if="mainError('map_type')" class="pc-hint pc-hint--error">{{ mainError('map_type') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('طريقة العرض', 'Publication mode') }} <span class="pc-required">*</span></span>
                                <select v-model="form.publication_mode" class="pc-select">
                                    <option v-for="option in modeOptions" :key="option.value" :value="option.value">
                                        {{ optionLabel(option) }}
                                    </option>
                                </select>
                                <span v-if="mainError('publication_mode')" class="pc-hint pc-hint--error">{{ mainError('publication_mode') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('الحالة', 'Status') }} <span class="pc-required">*</span></span>
                                <select v-model="form.status" class="pc-select">
                                    <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                        {{ optionLabel(option) }}
                                    </option>
                                </select>
                                <span v-if="mainError('status')" class="pc-hint pc-hint--error">{{ mainError('status') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('ترتيب العرض', 'Display order') }}</span>
                                <input v-model.number="form.display_order" type="number" min="0" max="100000" class="pc-input">
                                <span v-if="mainError('display_order')" class="pc-hint pc-hint--error">{{ mainError('display_order') }}</span>
                            </label>
                        </div>
                    </FormSection>

                    <FormSection
                        :title="tr('المحتوى بالعربية والإنجليزية', 'Arabic and English content')"
                        :hint="tr('العنوان العربي إلزامي. استخدم علامات تبويب اللغة للتبديل.', 'The Arabic title is required. Use the language tabs to switch.')"
                    >
                        <template #actions>
                            <div class="pc-lang-tabs" role="tablist" :aria-label="tr('لغة المحتوى', 'Content language')">
                                <button
                                    v-for="code in locales"
                                    :key="code"
                                    type="button"
                                    role="tab"
                                    class="pc-lang-tab"
                                    :class="{ 'is-active': activeLocale === code }"
                                    :aria-selected="activeLocale === code ? 'true' : 'false'"
                                    @click="activeLocale = code"
                                >
                                    {{ code === 'ar' ? tr('العربية', 'Arabic') : tr('الإنجليزية', 'English') }}
                                </button>
                            </div>
                        </template>

                        <div class="pc-form-grid">
                            <label class="pc-field">
                                <span class="pc-label">
                                    {{ translationFieldLabel('title', 'العنوان', 'Title') }}
                                    <span v-if="activeLocale === 'ar'" class="pc-required">*</span>
                                </span>
                                <input
                                    v-model="form.translations[activeLocale].title"
                                    type="text"
                                    maxlength="255"
                                    class="pc-input"
                                    :dir="activeLocale === 'ar' ? 'rtl' : 'ltr'"
                                >
                                <span v-if="translationError('title')" class="pc-hint pc-hint--error">{{ translationError('title') }}</span>
                            </label>

                            <PublicUrlField
                                v-if="hasPublicSlug"
                                v-model="sharedSlug"
                                :titles="titlePair"
                                :path-prefix="publicSlugPath"
                                :locales="locales"
                                :active-locale="activeLocale"
                                :errors="slugErrors"
                                :disabled="form.processing"
                            />

                            <label class="pc-field pc-field--full">
                                <span class="pc-label">{{ translationFieldLabel('description', 'وصف الخريطة', 'Map description') }}</span>
                                <textarea
                                    v-model="form.translations[activeLocale].description"
                                    rows="4"
                                    class="pc-textarea"
                                    :dir="activeLocale === 'ar' ? 'rtl' : 'ltr'"
                                />
                                <span v-if="translationError('description')" class="pc-hint pc-hint--error">{{ translationError('description') }}</span>
                            </label>

                            <label class="pc-field pc-field--full">
                                <span class="pc-label">{{ translationFieldLabel('caption', 'تعليق مختصر', 'Short caption') }}</span>
                                <textarea
                                    v-model="form.translations[activeLocale].caption"
                                    rows="2"
                                    class="pc-textarea"
                                    :dir="activeLocale === 'ar' ? 'rtl' : 'ltr'"
                                />
                                <span v-if="translationError('caption')" class="pc-hint pc-hint--error">{{ translationError('caption') }}</span>
                            </label>
                        </div>
                    </FormSection>

                    <FormSection
                        :title="tr('المصدر والبيانات', 'Source and data')"
                        :hint="tr('اسم المصدر مطلوب قبل النشر العام.', 'A source name is required before public publishing.')"
                    >
                        <div class="pc-form-grid">
                            <label class="pc-field">
                                <span class="pc-label">{{ tr('اسم المصدر', 'Source name') }} <span class="pc-required">*</span></span>
                                <input v-model="form.source_name" type="text" maxlength="255" class="pc-input">
                                <span v-if="mainError('source_name')" class="pc-hint pc-hint--error">{{ mainError('source_name') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('رابط المصدر', 'Source URL') }}</span>
                                <input v-model="form.source_url" type="url" maxlength="2048" class="pc-input" dir="ltr">
                                <span v-if="mainError('source_url')" class="pc-hint pc-hint--error">{{ mainError('source_url') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('تاريخ جمع البيانات', 'Data collection date') }}</span>
                                <input v-model="form.collection_date" type="date" class="pc-input">
                                <span v-if="mainError('collection_date')" class="pc-hint pc-hint--error">{{ mainError('collection_date') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('تاريخ آخر تحديث', 'Last updated date') }}</span>
                                <input v-model="form.last_updated_date" type="date" class="pc-input">
                                <span v-if="mainError('last_updated_date')" class="pc-hint pc-hint--error">{{ mainError('last_updated_date') }}</span>
                            </label>

                            <label class="pc-field">
                                <span class="pc-label">{{ tr('حالة التحقق', 'Verification status') }} <span class="pc-required">*</span></span>
                                <select v-model="form.verification_status" class="pc-select">
                                    <option v-for="option in verificationOptions" :key="option.value" :value="option.value">
                                        {{ optionLabel(option) }}
                                    </option>
                                </select>
                                <span v-if="mainError('verification_status')" class="pc-hint pc-hint--error">{{ mainError('verification_status') }}</span>
                            </label>
                        </div>
                    </FormSection>

                    <FormSection
                        :title="tr('الخريطة الثابتة', 'Static map')"
                        :hint="tr('مطلوب لطريقة العرض الثابتة: صورة أو ملف PDF مرفوع في المكتبة الإعلامية.', 'Required for the static mode: an image or PDF uploaded in the media library.')"
                    >
                        <label class="pc-field">
                            <span class="pc-label">{{ tr('اختر الملف الثابت', 'Select the static file') }}</span>
                            <select v-model="form.static_media_id" class="pc-select" :disabled="!isStatic && !form.static_media_id">
                                <option value="">{{ tr('بدون ملف ثابت', 'No static file') }}</option>
                                <option v-for="option in staticMediaOptions" :key="option.value" :value="option.value">
                                    {{ optionLabel(option) }}
                                </option>
                            </select>
                            <span v-if="isStatic && !form.static_media_id" class="pc-hint">
                                {{ tr('لن تتمكن من النشر كخريطة ثابتة قبل اختيار الملف.', 'You cannot publish as a static map until a file is selected.') }}
                            </span>
                            <span v-if="mainError('static_media_id')" class="pc-hint pc-hint--error">{{ mainError('static_media_id') }}</span>
                        </label>
                    </FormSection>

                    <FormSection
                        v-if="showAttachments"
                        :title="tr('المرفقات الداعمة', 'Supporting attachments')"
                        :hint="tr('أضف صوراً أو ملفات PDF أو مستندات. رتّبها كما ستظهر في الصفحة العامة.', 'Add images, PDFs, or documents. Order them as they appear on the public page.')"
                    >
                        <template #actions>
                            <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="openPicker">
                                <UiIcon name="plus" :size="15" />
                                {{ tr('إضافة مرفق', 'Add attachment') }}
                            </button>
                        </template>

                        <ul v-if="form.attachments.length" class="pc-attachment-list">
                            <li v-for="(attachment, index) in form.attachments" :key="attachment.media_id" class="pc-attachment-item">
                                <span class="pc-attachment-item__thumb">
                                    <img v-if="attachment.previewUrl" :src="attachment.previewUrl" :alt="attachment.name" loading="lazy">
                                    <UiIcon v-else name="file" :size="18" />
                                </span>
                                <div class="pc-attachment-item__body">
                                    <span class="pc-attachment-item__name">{{ attachment.name }}</span>
                                    <label class="pc-attachment-item__kind">
                                        <span class="sr-only">{{ tr('نوع المرفق', 'Attachment kind') }}</span>
                                        <select v-model="attachment.kind" class="pc-select" style="min-block-size: 30px; padding: 3px 8px; font-size: 0.72rem;">
                                            <option v-for="kind in attachmentKinds" :key="kind.value" :value="kind.value">
                                                {{ optionLabel(kind) }}
                                            </option>
                                        </select>
                                    </label>
                                    <span v-if="attachmentsError(index, 'media_id')" class="pc-hint pc-hint--error">
                                        {{ attachmentsError(index, 'media_id') }}
                                    </span>
                                </div>
                                <div class="pc-attachment-item__actions">
                                    <button
                                        type="button"
                                        class="pc-icon-button"
                                        :disabled="index === 0"
                                        :aria-label="tr('تحريك للأعلى', 'Move up')"
                                        @click="moveAttachment(index, -1)"
                                    >
                                        <UiIcon name="arrowForward" :size="15" style="transform: rotate(-90deg)" />
                                    </button>
                                    <button
                                        type="button"
                                        class="pc-icon-button"
                                        :disabled="index === form.attachments.length - 1"
                                        :aria-label="tr('تحريك للأسفل', 'Move down')"
                                        @click="moveAttachment(index, 1)"
                                    >
                                        <UiIcon name="arrowForward" :size="15" style="transform: rotate(90deg)" />
                                    </button>
                                    <button
                                        type="button"
                                        class="pc-icon-button pc-icon-button--danger"
                                        :aria-label="tr('إزالة', 'Remove')"
                                        @click="removeAttachment(index)"
                                    >
                                        <UiIcon name="trash" :size="15" />
                                    </button>
                                </div>
                            </li>
                        </ul>
                        <p v-else class="pc-empty">{{ tr('لا توجد مرفقات بعد.', 'No attachments yet.') }}</p>
                    </FormSection>

                    <FormSection
                        :title="tr('السلامة والنشر', 'Safety and publishing')"
                        :hint="tr('لا تظهر الخريطة للعامة إلا إذا كانت منشورة وعامة ومراجعة للسلامة.', 'A map is only public when published, public, and safety-reviewed.')"
                    >
                        <div class="pc-stack">
                            <FormToggleRow
                                v-model="form.safety_reviewed"
                                name="safety_reviewed"
                                :label="tr('تمت مراجعة السلامة والخصوصية', 'Safety and privacy reviewed')"
                                :description="tr('تأكد أن الخريطة لا تكشف مواقع حساسة أو بيانات شخصية قبل النشر العام.', 'Confirm the map exposes no sensitive locations or personal data before public publishing.')"
                            />
                            <FormToggleRow
                                v-model="form.is_public"
                                name="is_public"
                                :label="tr('خريطة عامة معتمدة', 'Approved public map')"
                                :description="tr('عند التفعيل مع النشر ومراجعة السلامة تظهر الخريطة في الموقع العام.', 'When enabled with publishing and safety review, the map appears on the public site.')"
                            />
                            <FormToggleRow
                                v-model="form.is_demo"
                                name="is_demo"
                                :label="tr('بيانات تجريبية', 'Demo data')"
                                :description="tr('تُظهر لافتة واضحة بأن البيانات توضيحية وليست ميدانية.', 'Shows a clear banner that the data is illustrative, not field data.')"
                            />
                        </div>
                        <p v-if="mainError('status')" class="pc-error" role="alert">{{ mainError('status') }}</p>
                        <p v-if="mainError('is_public')" class="pc-error" role="alert">{{ mainError('is_public') }}</p>
                    </FormSection>
                </div>

                <aside class="pc-form-layout__aside">
                    <section class="pc-card">
                        <div class="pc-card__head">
                            <div>
                                <h2 class="pc-card__title">{{ tr('ملخص الخريطة', 'Map summary') }}</h2>
                                <p class="pc-card__subtitle">{{ tr('تحديث مباشر حسب القيم المختارة.', 'Updates live with the selected values.') }}</p>
                            </div>
                        </div>
                        <div class="pc-card__body">
                            <dl class="pc-form-summary">
                                <div class="pc-form-summary__row">
                                    <dt>{{ tr('العنوان', 'Title') }}</dt>
                                    <dd>{{ titleValue || tr('بدون عنوان', 'Untitled') }}</dd>
                                </div>
                                <div class="pc-form-summary__row">
                                    <dt>{{ tr('النوع', 'Type') }}</dt>
                                    <dd>{{ selectedMapTypeLabel }}</dd>
                                </div>
                                <div class="pc-form-summary__row">
                                    <dt>{{ tr('طريقة العرض', 'Mode') }}</dt>
                                    <dd>{{ selectedModeLabel }}</dd>
                                </div>
                                <div class="pc-form-summary__row">
                                    <dt>{{ tr('الحالة', 'Status') }}</dt>
                                    <dd>{{ selectedStatusLabel }}</dd>
                                </div>
                                <div class="pc-form-summary__row">
                                    <dt>{{ tr('التحقق', 'Verification') }}</dt>
                                    <dd>{{ selectedVerificationLabel }}</dd>
                                </div>
                                <div v-if="showAttachments" class="pc-form-summary__row">
                                    <dt>{{ tr('المرفقات', 'Attachments') }}</dt>
                                    <dd>{{ form.attachments.length }}</dd>
                                </div>
                                <div v-if="form.last_updated_date" class="pc-form-summary__row">
                                    <dt>{{ tr('آخر تحديث', 'Last updated') }}</dt>
                                    <dd>{{ formatDate(form.last_updated_date) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    <section class="pc-card">
                        <div class="pc-card__head">
                            <div>
                                <h2 class="pc-card__title">{{ tr('المعاينة', 'Preview') }}</h2>
                                <p class="pc-card__subtitle">
                                    {{ isEdit
                                        ? tr('تفتح معاينة قراءة فقط دون مغادرة الصفحة.', 'Opens a read-only preview without leaving the page.')
                                        : tr('احفظ الخريطة أولاً لتفعيل المعاينة.', 'Save the map first to enable the preview.') }}
                                </p>
                            </div>
                        </div>
                        <div class="pc-card__body">
                            <button
                                type="button"
                                class="pc-btn pc-btn--secondary"
                                :disabled="!previewReady"
                                @click="previewOpen = true"
                            >
                                <UiIcon name="eye" :size="16" />
                                {{ tr('معاينة الخريطة', 'Preview map') }}
                            </button>
                        </div>
                    </section>
                </aside>
            </div>

            <div class="pc-form-layout__actions">
                <Link :href="localPath(path)" class="pc-btn pc-btn--ghost">
                    {{ tr('إلغاء', 'Cancel') }}
                </Link>
                <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing">
                    <UiIcon name="check" :size="16" />
                    {{ form.processing ? tr('جارٍ الحفظ…', 'Saving…') : tr('حفظ الخريطة', 'Save map') }}
                </button>
            </div>
        </form>

        <MapPreviewDialog
            :open="previewOpen"
            :url="previewUrl"
            :title="titleValue || tr('معاينة الخريطة', 'Map preview')"
            @close="previewOpen = false"
        />

        <MediaPickerModal
            :open="pickerOpen"
            :url="options.mediaPickerUrl"
            accept=""
            :multiple="true"
            @close="pickerOpen = false"
            @confirm="addAttachments"
        />
    </CmsDashboardLayout>
</template>
