<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { router, useHttp } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import CmsStatusBadge from '../../../Components/Dashboard/CmsStatusBadge.vue'
import ConfirmDialog from '../../../Components/Dashboard/ConfirmDialog.vue'
import EmailPreviewDialog from '../../../Components/EmailTemplates/EmailPreviewDialog.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    workflows: { type: Array, default: () => [] },
    locales: { type: Array, default: () => ['ar', 'en'] },
    strings: { type: Object, required: true },
    can: { type: Object, default: () => ({}) },
})

const { locale, localPath } = useI18n()

const submissionsPath = localPath('cms/submission-emails')
const templatesPath = localPath('cms/email-templates')
const previewPath = `${templatesPath}/preview`
const sendTestPath = `${templatesPath}/send-test`

const defaultLocale = computed(() => props.locales.includes(locale.value) ? locale.value : (props.locales[0] || 'ar'))
const workflowByKey = computed(() => Object.fromEntries(props.workflows.map((workflow) => [workflow.key, workflow])))
const localeOptions = computed(() => props.locales.map((code) => ({ value: code, label: code.toUpperCase() })))

function s(key, fallback = '') {
    return props.strings?.[key] ?? fallback
}

function translationFor(workflow, code) {
    return workflow?.template?.translations?.[code] || {}
}

function initialDraft(workflow) {
    const activeLocale = defaultLocale.value
    const translation = translationFor(workflow, activeLocale)

    return {
        locale: activeLocale,
        subject: translation.subject || '',
        body: translation.body || '',
        is_active: Boolean(workflow.template.active),
        recipient: '',
        notice: '',
        busy: '',
    }
}

const drafts = reactive(Object.fromEntries(props.workflows.map((workflow) => [workflow.key, initialDraft(workflow)])))

watch(() => props.workflows, (workflows) => {
    workflows.forEach((workflow) => {
        const draft = drafts[workflow.key]

        if (!draft) {
            drafts[workflow.key] = initialDraft(workflow)
            return
        }

        const translation = translationFor(workflow, draft.locale)
        draft.subject = translation.subject || ''
        draft.body = translation.body || ''
        draft.is_active = Boolean(workflow.template.active)
    })
}, { deep: true })

const previewOpen = ref(false)
const previewData = ref(null)
const previewBusy = ref(false)
const previewError = ref('')
const previewLocale = ref(defaultLocale.value)
const imagesBlocked = ref(false)
const activeKey = ref('')
const testBusy = ref(false)
const testNotice = ref('')
const restoreKey = ref('')

const previewHttp = useHttp({ subject: '', body: '', locale: '', images_blocked: false })
const testHttp = useHttp({ template_id: null, subject: '', body: '', locale: '', recipient: '' })

function workflow(key) {
    return workflowByKey.value[key]
}

function selectLocale(key, code) {
    const draft = drafts[key]
    const translation = translationFor(workflow(key), code)

    draft.locale = code
    draft.subject = translation.subject || ''
    draft.body = translation.body || ''

    if (previewOpen.value && activeKey.value === key) {
        previewLocale.value = code
        loadPreview()
    }
}

function insertVariable(key, token) {
    const draft = drafts[key]
    const separator = draft.body.trim() === '' ? '' : (draft.body.endsWith('\n') ? '' : '\n')

    draft.body = `${draft.body}${separator}${token}`
}

function toggleStatus(key) {
    const draft = drafts[key]

    if (draft.busy || !props.can.update) {
        return
    }

    draft.busy = 'status'
    router.patch(`${templatesPath}/${workflow(key).template.id}/status`, { is_active: !draft.is_active }, {
        preserveScroll: true,
        onFinish: () => { draft.busy = '' },
        onSuccess: () => router.reload({ only: ['workflows'] }),
    })
}

function savePayload(key) {
    const draft = drafts[key]
    const translations = {}

    props.locales.forEach((code) => {
        const saved = translationFor(workflow(key), code)

        translations[code] = {
            name: saved.name || workflow(key).title,
            description: saved.description || workflow(key).description,
            subject: code === draft.locale ? draft.subject : (saved.subject || ''),
            body: code === draft.locale ? draft.body : (saved.body || ''),
        }
    })

    return { is_active: draft.is_active, translations }
}

function save(key) {
    const draft = drafts[key]

    if (draft.busy || !props.can.update) {
        return
    }

    draft.busy = 'save'
    router.put(`${submissionsPath}/${workflow(key).template.id}`, savePayload(key), {
        preserveScroll: true,
        onFinish: () => { draft.busy = '' },
        onSuccess: () => {
            draft.notice = s('saved')
            router.reload({ only: ['workflows'] })
        },
    })
}

function requestRestore(key) {
    if (props.can.update) {
        restoreKey.value = key
    }
}

function confirmRestore() {
    const key = restoreKey.value

    if (!key) {
        return
    }

    const draft = drafts[key]
    draft.busy = 'restore'
    router.post(`${templatesPath}/${workflow(key).template.id}/restore`, {}, {
        preserveScroll: true,
        onFinish: () => {
            draft.busy = ''
            restoreKey.value = ''
        },
        onSuccess: () => {
            draft.notice = s('restored')
            router.reload({ only: ['workflows'] })
        },
    })
}

async function loadPreview() {
    const draft = drafts[activeKey.value]

    if (!draft) {
        return
    }

    previewBusy.value = true
    previewError.value = ''
    Object.assign(previewHttp, {
        subject: draft.subject,
        body: draft.body,
        locale: previewLocale.value || draft.locale,
        images_blocked: imagesBlocked.value,
    })

    try {
        previewData.value = await previewHttp.post(previewPath)
    } catch {
        previewError.value = s('preview_failed')
    } finally {
        previewBusy.value = false
    }
}

function openPreview(key) {
    activeKey.value = key
    previewLocale.value = drafts[key].locale
    previewData.value = null
    previewError.value = ''
    testNotice.value = ''
    previewOpen.value = true
    loadPreview()
}

function changePreviewLocale(value) {
    previewLocale.value = value
    loadPreview()
}

function toggleImagesBlocked(value) {
    imagesBlocked.value = value
    loadPreview()
}

async function sendTest(key = activeKey.value) {
    const draft = drafts[key]

    if (!draft) {
        return
    }

    activeKey.value = key
    draft.notice = ''

    if (draft.recipient.trim() === '') {
        draft.notice = s('test_failed')
        testNotice.value = draft.notice
        return
    }

    testBusy.value = true
    testNotice.value = ''
    Object.assign(testHttp, {
        template_id: null,
        subject: draft.subject,
        body: draft.body,
        locale: previewLocale.value || draft.locale,
        recipient: draft.recipient,
    })

    try {
        await testHttp.post(sendTestPath)
        draft.notice = s('test_sent')
        testNotice.value = draft.notice
    } catch {
        draft.notice = s('test_failed')
        testNotice.value = draft.notice
    } finally {
        testBusy.value = false
    }
}
</script>

<template>
    <CmsDashboardLayout
        :title="s('page_title')"
        :subtitle="s('page_description')"
        :eyebrow="s('page_eyebrow')"
    >
        <div class="pc-stack se-page">
            <section class="pc-card se-intro">
                <div class="se-intro__icon"><UiIcon name="mail" :size="20" /></div>
                <div>
                    <h2>{{ s('page_title') }}</h2>
                    <p>{{ s('design_note') }}</p>
                </div>
            </section>

            <section class="se-grid">
                <article
                    v-for="workflow in workflows"
                    :key="workflow.key"
                    class="pc-card se-card"
                    :data-testid="`submission-email-${workflow.type}`"
                >
                    <header class="se-card__head">
                        <span class="se-card__icon"><UiIcon name="mail" :size="18" /></span>
                        <div class="se-card__heading">
                            <h2>{{ workflow.title }}</h2>
                            <p>{{ workflow.description }}</p>
                        </div>
                        <CmsStatusBadge
                            :label="drafts[workflow.key].is_active ? s('status_on') : s('status_off')"
                            :status="drafts[workflow.key].is_active ? 'active' : 'inactive'"
                        />
                    </header>

                    <div class="se-toggle-row">
                        <label class="se-switch">
                            <input
                                type="checkbox"
                                :checked="drafts[workflow.key].is_active"
                                :disabled="!can.update || Boolean(drafts[workflow.key].busy)"
                                :aria-label="s('enable_label')"
                                @change="toggleStatus(workflow.key)"
                            >
                            <span class="se-switch__track" aria-hidden="true" />
                        </label>
                        <div>
                            <strong>{{ s('enable_label') }}</strong>
                            <small>{{ drafts[workflow.key].is_active ? s('status_on') : s('status_off') }}</small>
                        </div>
                    </div>

                    <div class="se-locale-tabs" role="group" :aria-label="s('locale_label')">
                        <button
                            v-for="option in localeOptions"
                            :key="option.value"
                            type="button"
                            :class="{ 'is-active': drafts[workflow.key].locale === option.value }"
                            :aria-pressed="drafts[workflow.key].locale === option.value ? 'true' : 'false'"
                            @click="selectLocale(workflow.key, option.value)"
                        >
                            {{ option.label }}
                        </button>
                    </div>

                    <div class="pc-field">
                        <label :for="`subject-${workflow.key}`">{{ s('subject_label') }}</label>
                        <input
                            :id="`subject-${workflow.key}`"
                            v-model="drafts[workflow.key].subject"
                            type="text"
                            maxlength="255"
                            :dir="drafts[workflow.key].locale === 'ar' ? 'rtl' : 'ltr'"
                            :disabled="!can.update"
                        >
                    </div>

                    <div class="pc-field">
                        <label :for="`body-${workflow.key}`">{{ s('body_label') }}</label>
                        <textarea
                            :id="`body-${workflow.key}`"
                            v-model="drafts[workflow.key].body"
                            rows="11"
                            maxlength="10000"
                            :dir="drafts[workflow.key].locale === 'ar' ? 'rtl' : 'ltr'"
                            :disabled="!can.update"
                        />
                        <small>{{ s('body_help') }}</small>
                    </div>

                    <div class="se-variables">
                        <h3>{{ s('variables_label') }}</h3>
                        <p>{{ s('variables_description') }}</p>
                        <div class="se-variable-list">
                            <button
                                v-for="variable in Object.values(workflow.variables || {})"
                                :key="variable.key"
                                type="button"
                                :title="variable.description"
                                :disabled="!can.update"
                                @click="insertVariable(workflow.key, variable.token)"
                            >
                                <code dir="ltr">{{ variable.token }}</code>
                                <span>{{ variable.label }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="pc-field">
                        <label :for="`recipient-${workflow.key}`">{{ s('test_recipient_label') }}</label>
                        <input
                            :id="`recipient-${workflow.key}`"
                            v-model="drafts[workflow.key].recipient"
                            type="email"
                            autocomplete="off"
                            dir="ltr"
                            :placeholder="s('test_recipient_placeholder')"
                        >
                    </div>

                    <p v-if="drafts[workflow.key].notice" class="se-notice" role="status">
                        {{ drafts[workflow.key].notice }}
                    </p>

                    <footer class="se-actions">
                        <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" data-testid="submission-email-preview" @click="openPreview(workflow.key)">
                            <UiIcon name="eye" :size="14" />
                            {{ s('preview') }}
                        </button>
                        <button
                            type="button"
                            class="pc-btn pc-btn--secondary pc-btn--sm"
                            :disabled="testBusy"
                            @click="sendTest(workflow.key)"
                        >
                            <UiIcon name="mail" :size="14" />
                            {{ testBusy && activeKey === workflow.key ? s('test_sending') : s('send_test') }}
                        </button>
                        <button
                            v-if="can.update"
                            type="button"
                            class="pc-btn pc-btn--secondary pc-btn--sm"
                            :disabled="Boolean(drafts[workflow.key].busy)"
                            @click="requestRestore(workflow.key)"
                        >
                            <UiIcon name="refresh" :size="14" />
                            {{ drafts[workflow.key].busy === 'restore' ? s('restoring') : s('restore_default') }}
                        </button>
                        <button
                            v-if="can.update"
                            type="button"
                            class="pc-btn pc-btn--primary pc-btn--sm"
                            :disabled="Boolean(drafts[workflow.key].busy)"
                            data-testid="submission-email-save"
                            @click="save(workflow.key)"
                        >
                            <UiIcon name="check" :size="14" />
                            {{ drafts[workflow.key].busy === 'save' ? s('saving') : s('save') }}
                        </button>
                    </footer>
                </article>
            </section>
        </div>

        <EmailPreviewDialog
            :open="previewOpen"
            :preview="previewData"
            :strings="strings"
            :busy="previewBusy"
            :error="previewError"
            :locales="locales"
            :active-locale="previewLocale"
            :images-blocked="imagesBlocked"
            :test-busy="testBusy"
            :test-notice="testNotice"
            @close="previewOpen = false"
            @refresh="loadPreview"
            @change-locale="changePreviewLocale"
            @toggle-images-blocked="toggleImagesBlocked"
            @send-test="sendTest(activeKey)"
        />

        <ConfirmDialog
            :open="Boolean(restoreKey)"
            :title="s('restore_title')"
            :message="s('restore_message')"
            :confirm-label="s('restore_default')"
            :cancel-label="s('cancel')"
            @close="restoreKey = ''"
            @confirm="confirmRestore"
        />
    </CmsDashboardLayout>
</template>

<style scoped>
.se-page { min-inline-size: 0; }
.se-intro { display: flex; align-items: flex-start; gap: 14px; }
.se-intro__icon {
    display: grid;
    place-items: center;
    inline-size: 40px;
    block-size: 40px;
    flex-shrink: 0;
    border-radius: 12px;
    background: var(--pc-teal-soft);
    color: var(--pc-teal);
}
.se-intro h2 { margin: 0 0 4px; font-size: 1rem; }
.se-intro p { margin: 0; color: var(--pc-muted); font-size: 0.82rem; line-height: 1.7; }
.se-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.se-card { display: grid; align-content: start; gap: 16px; min-inline-size: 0; padding: 18px; }
.se-card__head { display: flex; align-items: flex-start; gap: 12px; }
.se-card__icon {
    display: grid;
    place-items: center;
    inline-size: 36px;
    block-size: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: var(--pc-sand-soft);
    color: var(--pc-warning);
}
.se-card__heading { min-inline-size: 0; flex: 1; }
.se-card__heading h2 { margin: 0 0 3px; font-size: 0.98rem; }
.se-card__heading p { margin: 0; color: var(--pc-muted); font-size: 0.78rem; line-height: 1.6; }
.se-toggle-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border: 1px solid var(--pc-border);
    border-radius: var(--pc-radius-sm, 9px);
    background: var(--pc-surface-2);
}
.se-toggle-row strong { display: block; font-size: 0.82rem; }
.se-toggle-row small { display: block; margin-top: 2px; color: var(--pc-muted); font-size: 0.72rem; }
.se-switch { position: relative; display: inline-flex; flex-shrink: 0; }
.se-switch input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
.se-switch__track {
    position: relative;
    display: block;
    inline-size: 40px;
    block-size: 22px;
    border-radius: 999px;
    background: var(--pc-border);
    transition: background-color 0.18s ease;
}
.se-switch__track::after {
    content: '';
    position: absolute;
    inset-block-start: 3px;
    inset-inline-start: 3px;
    inline-size: 16px;
    block-size: 16px;
    border-radius: 50%;
    background: var(--pc-surface);
    transition: transform 0.18s ease;
}
.se-switch input:checked + .se-switch__track { background: var(--pc-teal); }
.se-switch input:checked + .se-switch__track::after { transform: translateX(18px); }
[dir='rtl'] .se-switch input:checked + .se-switch__track::after { transform: translateX(-18px); }
.se-switch input:focus-visible + .se-switch__track { outline: 2px solid var(--pc-teal); outline-offset: 2px; }
.se-switch input:disabled + .se-switch__track { opacity: 0.5; cursor: not-allowed; }
.se-locale-tabs { display: inline-flex; gap: 4px; padding: 3px; border: 1px solid var(--pc-border); border-radius: 999px; }
.se-locale-tabs button {
    min-inline-size: 54px;
    padding: 6px 12px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: var(--pc-muted);
    font: inherit;
    font-size: 0.74rem;
    cursor: pointer;
}
.se-locale-tabs button.is-active { background: var(--pc-navy); color: var(--pc-on-primary); font-weight: 700; }
.se-variables { display: grid; gap: 8px; }
.se-variables h3 { margin: 0; font-size: 0.84rem; }
.se-variables p { margin: 0; color: var(--pc-muted); font-size: 0.74rem; line-height: 1.6; }
.se-variable-list { display: flex; flex-wrap: wrap; gap: 6px; }
.se-variable-list button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border: 1px solid var(--pc-border);
    border-radius: 8px;
    background: var(--pc-surface);
    color: var(--pc-text-soft);
    font: inherit;
    font-size: 0.72rem;
    cursor: pointer;
}
.se-variable-list button:hover:not(:disabled) { border-color: var(--pc-teal); color: var(--pc-teal); }
.se-variable-list button:disabled { opacity: 0.6; cursor: not-allowed; }
.se-variable-list code { font-size: 0.7rem; }
.se-notice { margin: 0; padding: 8px 11px; border-radius: 8px; background: var(--pc-teal-soft); color: var(--pc-teal); font-size: 0.76rem; line-height: 1.6; }
.se-actions { display: flex; flex-wrap: wrap; gap: 7px; padding-top: 2px; }

@media (max-width: 1100px) {
    .se-grid { grid-template-columns: minmax(0, 1fr); }
}
</style>
