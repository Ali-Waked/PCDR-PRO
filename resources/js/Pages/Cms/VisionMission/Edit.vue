<script setup>
import { computed, ref, watch } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import DashboardFormDialog from '../../../Components/Dashboard/DashboardFormDialog.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { useDashboardCrudDialog } from '../../../composables/useDashboardCrudDialog'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    translations: { type: Object, required: true },
    principles: { type: Array, default: () => [] },
    locales: { type: Array, default: () => ['ar', 'en'] },
})

const { t, localPath, locale } = useI18n()
const notify = useAdminNotifications()
const submitError = ref('')

const form = useForm({
    translations: JSON.parse(JSON.stringify(props.translations)),
})

const previewCopy = {
    ar: { vision: 'رؤيتنا', mission: 'رسالتنا' },
    en: { vision: 'Our vision', mission: 'Our mission' },
}

const previewLocales = computed(() => props.locales.filter((code) => code === 'ar' || code === 'en'))

function fieldValue(loc, field) {
    return form.translations[loc]?.[field] ?? ''
}

function fieldError(loc, field) {
    return form.errors[`translations.${loc}.${field}`] ?? ''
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

const principleCopy = computed(() => locale.value === 'ar' ? {
    title: 'المبادئ المؤسسية',
    subtitle: 'إدارة المبادئ التي تظهر تحت تبويب الرسالة في الصفحة الرئيسية.',
    add: 'إضافة مبدأ',
    edit: 'تعديل المبدأ',
    create: 'مبدأ جديد',
    empty: 'لا توجد مبادئ حالياً.',
    arTitle: 'النص بالعربية',
    enTitle: 'النص بالإنجليزية',
    enabled: 'مفعّل',
    disabled: 'معطّل',
    status: 'الحالة',
    order: 'الترتيب',
    saveOrder: 'حفظ الترتيب',
    reorderHint: 'استخدم الأسهم لتغيير الترتيب ثم احفظ.',
    deleteTitle: 'حذف المبدأ',
    deleteMessage: 'هل تريد حذف هذا المبدأ؟ لا يمكن التراجع عن هذا الإجراء.',
    deleteConfirm: 'حذف',
    cancel: 'إلغاء',
} : {
    title: 'Institutional principles',
    subtitle: 'Manage the principles displayed under the Mission tab on the homepage.',
    add: 'Add principle',
    edit: 'Edit principle',
    create: 'New principle',
    empty: 'No principles yet.',
    arTitle: 'Arabic text',
    enTitle: 'English text',
    enabled: 'Enabled',
    disabled: 'Disabled',
    status: 'Status',
    order: 'Order',
    saveOrder: 'Save order',
    reorderHint: 'Use arrows to change order, then save.',
    deleteTitle: 'Delete principle',
    deleteMessage: 'Are you sure you want to delete this principle? This cannot be undone.',
    deleteConfirm: 'Delete',
    cancel: 'Cancel',
})

const orderedPrinciples = ref([])
const orderDirty = ref(false)

function syncPrinciples() {
    orderedPrinciples.value = [...props.principles]
        .sort((a, b) => (a.sort_order - b.sort_order) || (a.id - b.id))
        .map((item) => ({ ...item }))
    orderDirty.value = false
}
syncPrinciples()

watch(() => props.principles, syncPrinciples, { deep: true })

function freshPrinciple() {
    return {
        is_published: true,
        translations: {
            ar: { title: '' },
            en: { title: '' },
        },
    }
}

function fillPrinciple(form, principle) {
    form.is_published = Boolean(principle.is_published)
    form.translations = {
        ar: { title: principle.translations?.ar?.title ?? '' },
        en: { title: principle.translations?.en?.title ?? '' },
    }
}

const editor = useDashboardCrudDialog({
    create: freshPrinciple,
    fill: fillPrinciple,
    url: (record) => record
        ? localPath(`cms/vision-mission/principles/${record.id}`)
        : localPath('cms/vision-mission/principles'),
    method: 'put',
    onSuccess: () => notify.action(editor.editing.value ? 'updated' : 'created'),
})

function movePrinciple(index, direction) {
    const target = index + direction
    if (target < 0 || target >= orderedPrinciples.value.length) return
    const items = [...orderedPrinciples.value]
    const [moved] = items.splice(index, 1)
    items.splice(target, 0, moved)
    orderedPrinciples.value = items
    orderDirty.value = true
}

function saveOrder() {
    const order = orderedPrinciples.value.map((item, index) => ({
        id: item.id,
        sort_order: index,
    }))
    router.post(localPath('cms/vision-mission/principles/reorder'), { order }, {
        preserveScroll: true,
        onSuccess: () => { orderDirty.value = false },
    })
}

function togglePrinciple(principle) {
    router.patch(localPath(`cms/vision-mission/principles/${principle.id}/toggle`), {
        is_published: !principle.is_published,
    }, { preserveScroll: true })
}

async function deletePrinciple(principle) {
    const ok = await notify.confirm({
        title: principleCopy.value.deleteTitle,
        message: principleCopy.value.deleteMessage,
        confirmLabel: principleCopy.value.deleteConfirm,
        cancelLabel: principleCopy.value.cancel,
        danger: true,
    })
    if (!ok) return
    router.delete(localPath(`cms/vision-mission/principles/${principle.id}`), {
        preserveScroll: true,
    })
}

const dialogTitle = computed(() => editor.editing.value ? principleCopy.value.edit : principleCopy.value.create)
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

        <div class="pc-stack pcdr-enter pcdr-vision-mission">
            <form class="pc-stack" data-testid="cms-vision-mission-form" @submit.prevent="submit">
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

            <section class="pc-card" aria-labelledby="mission-principles-title">
                <div class="pc-card__head">
                    <div>
                        <h2 id="mission-principles-title" class="pc-card__title">{{ principleCopy.title }}</h2>
                        <p class="pc-card__subtitle">{{ principleCopy.subtitle }}</p>
                    </div>
                    <button type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="editor.openCreate()">
                        {{ principleCopy.add }}
                    </button>
                </div>
                <div class="pc-card__body">
                    <p v-if="!orderedPrinciples.length" class="pc-empty">{{ principleCopy.empty }}</p>
                    <template v-else>
                        <p v-if="orderDirty" class="pc-hint" style="margin-bottom:12px">{{ principleCopy.reorderHint }}</p>
                        <div class="pc-stack" style="gap:10px">
                            <div v-for="(principle, index) in orderedPrinciples" :key="principle.id" class="pc-item-row pc-principle-row">
                                <div class="pc-principle-row__main">
                                    <strong>{{ principle.translations?.ar?.title || principle.translations?.en?.title }}</strong>
                                    <span class="pc-hint">{{ principle.translations?.en?.title }}</span>
                                </div>
                                <div class="pc-row-actions">
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :disabled="index === 0" :aria-label="`${principleCopy.order} up`" @click="movePrinciple(index, -1)">↑</button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :disabled="index === orderedPrinciples.length - 1" :aria-label="`${principleCopy.order} down`" @click="movePrinciple(index, 1)">↓</button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="togglePrinciple(principle)">
                                        {{ principle.is_published ? principleCopy.enabled : principleCopy.disabled }}
                                    </button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="editor.openEdit(principle)">{{ t('ui.edit', locale === 'ar' ? 'تعديل' : 'Edit') }}</button>
                                    <button type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="deletePrinciple(principle)">{{ t('ui.delete', locale === 'ar' ? 'حذف' : 'Delete') }}</button>
                                </div>
                            </div>
                        </div>
                        <div v-if="orderDirty" class="pc-form-actions" style="margin-top:12px">
                            <button type="button" class="pc-btn pc-btn--primary pc-btn--sm" @click="saveOrder">{{ principleCopy.saveOrder }}</button>
                        </div>
                    </template>
                </div>
            </section>
        </div>

        <DashboardFormDialog
            :open="editor.open.value"
            :title="dialogTitle"
            :busy="editor.busy.value"
            :close-label="t('ui.cancel', locale === 'ar' ? 'إلغاء' : 'Cancel')"
            size="md"
            @request-close="editor.requestClose()"
        >
            <form id="principle-dialog-form" class="pc-stack" @submit.prevent="editor.submit()">
                <label class="pc-field pc-field--full">
                    <span class="pc-label">{{ principleCopy.arTitle }}</span>
                    <input v-model="editor.form.translations.ar.title" class="pc-input" type="text" dir="rtl" lang="ar" maxlength="500" required>
                    <span v-if="editor.form.errors['translations.ar.title']" class="pc-error" role="alert">{{ editor.form.errors['translations.ar.title'] }}</span>
                </label>
                <label class="pc-field pc-field--full">
                    <span class="pc-label">{{ principleCopy.enTitle }}</span>
                    <input v-model="editor.form.translations.en.title" class="pc-input" type="text" dir="ltr" lang="en" maxlength="500" required>
                    <span v-if="editor.form.errors['translations.en.title']" class="pc-error" role="alert">{{ editor.form.errors['translations.en.title'] }}</span>
                </label>
                <label class="pc-toggle">
                    <input v-model="editor.form.is_published" type="checkbox">
                    <span>{{ editor.form.is_published ? principleCopy.enabled : principleCopy.disabled }}</span>
                </label>
                <p v-if="editor.form.errors.message" class="pc-error" role="alert">{{ editor.form.errors.message }}</p>
            </form>
            <template #footer>
                <div v-if="editor.discardPrompt.value" class="pc-form-dialog__discard" role="alertdialog">
                    <p>{{ t('ui.unsaved_changes_message', locale === 'ar' ? 'لديك تغييرات غير محفوظة. هل تريد تجاهلها؟' : 'You have unsaved changes. Discard them?') }}</p>
                    <div class="pc-form-dialog__discard-actions">
                        <button type="button" class="pc-btn pc-btn--danger pc-btn--sm" @click="editor.discard()">{{ t('ui.discard', locale === 'ar' ? 'تجاهل التغييرات' : 'Discard changes') }}</button>
                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="editor.keepEditing()">{{ t('ui.keep_editing', locale === 'ar' ? 'متابعة التحرير' : 'Keep editing') }}</button>
                    </div>
                </div>
                <button type="button" class="pc-btn pc-btn--ghost" :disabled="editor.busy.value" @click="editor.requestClose()">{{ t('ui.cancel', locale === 'ar' ? 'إلغاء' : 'Cancel') }}</button>
                <button type="submit" form="principle-dialog-form" class="pc-btn pc-btn--primary" :disabled="editor.busy.value" :aria-busy="editor.busy.value">
                    {{ t('ui.save', locale === 'ar' ? 'حفظ' : 'Save') }}
                </button>
            </template>
        </DashboardFormDialog>
    </CmsDashboardLayout>
</template>

<style scoped>
.pcdr-vision-mission__preview{display:grid;gap:12px;min-inline-size:0}
.pcdr-vision-mission__preview .panel{border-block-start:0;padding:16px;box-shadow:var(--shadow)}
.pcdr-vision-mission__preview h3{font:700 17px/1.5 var(--f-head);margin-block-end:8px}
.pcdr-vision-mission__preview p{white-space:pre-line;line-height:1.8;color:var(--ink-soft);overflow-wrap:anywhere}
.pc-principle-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px;border:1px solid var(--pc-border);border-radius:var(--pc-radius-sm);background:var(--pc-surface-2)}
.pc-principle-row__main{display:grid;gap:2px;min-inline-size:0}
.pc-principle-row__main strong,.pc-principle-row__main span{overflow-wrap:anywhere}
@media (max-width: 740px){.pc-form-actions{flex-direction:column;align-items:stretch}.pc-form-actions .pc-btn{inline-size:100%}.pc-principle-row{flex-direction:column;align-items:stretch}}
</style>
