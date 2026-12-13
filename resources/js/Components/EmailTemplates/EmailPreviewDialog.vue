<script setup>
import { computed, ref, watch } from 'vue'
import EmailTemplateDialog from './EmailTemplateDialog.vue'
import LocaleSegmented from './LocaleSegmented.vue'
import UiIcon from '../Dashboard/UiIcon.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    preview: { type: Object, default: null },
    strings: { type: Object, required: true },
    busy: { type: Boolean, default: false },
    error: { type: String, default: '' },
    locales: { type: Array, default: () => [] },
    activeLocale: { type: String, default: '' },
    imagesBlocked: { type: Boolean, default: false },
    testBusy: { type: Boolean, default: false },
    testNotice: { type: String, default: '' },
    mailHealth: { type: Object, default: null },
    mailHealthBusy: { type: Boolean, default: false },
    mailHealthError: { type: String, default: '' },
})

const emit = defineEmits(['close', 'refresh', 'change-locale', 'toggle-images-blocked', 'send-test', 'check-mail'])

const mode = ref('desktop')
const tab = ref('visual')
const refreshKey = ref(0)

const healthTone = computed(() => {
    if (! props.mailHealth) {
        return 'unknown'
    }

    if (! props.mailHealth.deliverable || ! props.mailHealth.configured) {
        return 'warn'
    }

    if (props.mailHealth.connectivity) {
        if (! props.mailHealth.connectivity.supported) {
            return 'unknown'
        }

        return props.mailHealth.connectivity.ok ? 'ok' : 'error'
    }

    return 'ready'
})

const healthLabel = computed(() => {
    const strings = props.strings || {}
    const health = props.mailHealth

    if (! health) {
        return strings.mail_status_unknown || 'Mail status unavailable'
    }

    if (! health.deliverable) {
        return health.problem === 'array_mailer'
            ? (strings.mail_status_problem_array_mailer || strings.mail_status_log || 'The array mailer does not deliver email.')
            : (strings.mail_status_problem_log_mailer || strings.mail_status_log || 'The log mailer does not deliver email.')
    }

    if (! health.configured) {
        const problem = strings[`mail_status_problem_${health.problem}`]

        return problem
            ? `${strings.mail_status_not_configured || 'Mail is not fully configured'} — ${problem}`
            : (strings.mail_status_not_configured || 'Mail is not fully configured')
    }

    if (health.connectivity) {
        if (! health.connectivity.supported) {
            return strings.mail_status_unsupported || 'This mailer cannot be tested with a connection check.'
        }

        if (health.connectivity.ok) {
            return (strings.mail_status_connected || 'Connected to :host (port :port)')
                .replace(':host', health.host || '')
                .replace(':port', String(health.port || ''))
        }

        return `${strings.mail_status_unreachable || 'Cannot reach the mail server'}: ${health.connectivity.message}`
    }

    return (strings.mail_status_ready || 'Ready to send via :mailer').replace(':mailer', health.mailer || health.transport)
})

watch(() => props.open, (open) => {
    if (open) {
        mode.value = 'desktop'
        tab.value = 'visual'
    }
})

function refresh() {
    refreshKey.value += 1
    emit('refresh')
}
</script>

<template>
    <EmailTemplateDialog
        :open="open"
        :title="strings.preview_title"
        :subtitle="strings.preview_no_email"
        :close-label="strings.close"
        size="preview"
        @close="emit('close')"
    >
        <template #toolbar>
            <div class="preview-head-tools">
                <LocaleSegmented
                    v-if="locales.length"
                    :model-value="activeLocale"
                    :locales="locales"
                    :label="strings.locale_label"
                    @update:model-value="emit('change-locale', $event)"
                />
                <div class="et-segmented" role="group" :aria-label="strings.preview_title">
                    <button type="button" :class="{ 'is-active': mode === 'desktop' }" :aria-pressed="mode === 'desktop'" @click="mode = 'desktop'">
                        <UiIcon name="monitor" :size="15" />
                        <span>{{ strings.preview_desktop }}</span>
                    </button>
                    <button type="button" :class="{ 'is-active': mode === 'mobile' }" :aria-pressed="mode === 'mobile'" @click="mode = 'mobile'">
                        <UiIcon name="phone" :size="15" />
                        <span>{{ strings.preview_mobile }}</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="preview-shell" data-testid="email-preview" :dir="preview?.direction || 'ltr'">
            <div v-if="preview" class="preview-meta">
                <div class="preview-meta__subject">
                    <span class="pc-eyebrow">{{ strings.review_subject }}</span>
                    <strong dir="auto">{{ preview.subject || '—' }}</strong>
                </div>
                <div class="preview-meta__chips">
                    <span class="preview-chip">{{ preview.locale.toUpperCase() }}</span>
                    <span class="preview-chip">{{ preview.isDraft ? strings.preview_draft : strings.preview_saved }}</span>
                    <span class="preview-chip preview-chip--soft">{{ strings.preview_sample }}</span>
                </div>
            </div>

            <div class="preview-toolbar">
                <div class="et-tabs" role="tablist" :aria-label="strings.preview_title">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'visual'"
                        :class="{ 'is-active': tab === 'visual' }"
                        @click="tab = 'visual'"
                    >
                        {{ strings.preview_visual }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="tab === 'text'"
                        :class="{ 'is-active': tab === 'text' }"
                        @click="tab = 'text'"
                    >
                        {{ strings.preview_text }}
                    </button>
                </div>
                <div class="preview-toolbar__actions">
                    <button
                        type="button"
                        class="pc-btn pc-btn--secondary pc-btn--sm"
                        :aria-pressed="imagesBlocked ? 'true' : 'false'"
                        @click="emit('toggle-images-blocked', !imagesBlocked)"
                    >
                        <UiIcon name="eyeOff" :size="15" />
                        {{ imagesBlocked ? strings.preview_images_on : strings.preview_images_blocked }}
                    </button>
                    <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" :disabled="busy" @click="refresh">
                        <UiIcon name="refresh" :size="15" />
                        {{ strings.preview_refresh }}
                    </button>
                </div>
            </div>

            <div v-if="busy" class="preview-state" role="status" aria-live="polite">{{ strings.preview_loading }}</div>
            <div v-else-if="error" class="preview-state preview-state--error" role="alert">{{ error }}</div>
            <template v-else-if="preview">
                <div v-show="tab === 'visual'" class="preview-stage" :class="`preview-stage--${mode}`">
                    <iframe
                        :key="refreshKey"
                        class="preview-frame"
                        :srcdoc="preview.html"
                        sandbox=""
                        referrerpolicy="no-referrer"
                        :title="strings.preview_visual"
                    />
                </div>
                <pre v-show="tab === 'text'" class="preview-text" :dir="preview.direction">{{ preview.plainBody }}</pre>
            </template>
            <div v-else class="preview-state">{{ strings.preview_no_email }}</div>

            <p class="preview-footer-note">
                <UiIcon name="lock" :size="13" />
                {{ strings.preview_no_email }}
            </p>
        </div>

        <template #footer>
            <div class="preview-footer">
                <div class="preview-mail" :class="`preview-mail--${healthTone}`" role="status" aria-live="polite">
                    <span class="preview-mail__dot" aria-hidden="true" />
                    <span class="preview-mail__text">
                        <span class="preview-mail__label">{{ strings.mail_status_title }}</span>
                        {{ healthLabel }}
                        <span v-if="mailHealthError" class="preview-mail__error">· {{ mailHealthError }}</span>
                    </span>
                    <button
                        v-if="mailHealth?.transport === 'smtp'"
                        type="button"
                        class="pc-btn pc-btn--ghost pc-btn--sm preview-mail__check"
                        :disabled="mailHealthBusy"
                        @click="emit('check-mail')"
                    >
                        {{ mailHealthBusy ? strings.mail_status_checking : strings.mail_status_check }}
                    </button>
                </div>

                <div class="et-footer-actions">
                    <span v-if="testNotice" class="preview-test-notice" role="status">{{ testNotice }}</span>
                    <button
                        type="button"
                        class="pc-btn pc-btn--secondary"
                        :disabled="testBusy || busy"
                        :aria-busy="testBusy ? 'true' : 'false'"
                        @click="emit('send-test')"
                    >
                        <UiIcon :name="testBusy ? 'refresh' : 'mail'" :size="15" />
                        {{ testBusy ? strings.preview_loading : strings.preview_send_test }}
                    </button>
                    <button type="button" class="pc-btn pc-btn--primary" @click="emit('close')">{{ strings.close }}</button>
                </div>
            </div>
        </template>
    </EmailTemplateDialog>
</template>

<style scoped>
.preview-shell { display: grid; gap: 12px; min-inline-size: 0; }
.preview-head-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.preview-test-notice { margin-inline-end: auto; color: var(--pc-teal); font-size: 0.8rem; }
.preview-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border: 1px solid var(--pc-border);
    border-radius: var(--pc-radius-sm, 9px);
    background: var(--pc-surface);
}
.preview-meta__subject { display: grid; gap: 4px; min-inline-size: 0; }
.preview-meta__subject strong { font-size: 1rem; overflow-wrap: anywhere; }
.preview-meta__chips { display: flex; flex-wrap: wrap; gap: 6px; }
.preview-chip {
    padding: 3px 9px;
    border-radius: 999px;
    background: var(--pc-teal-soft);
    color: var(--pc-teal);
    font-size: 0.72rem;
    font-weight: 700;
}
.preview-chip--soft { background: var(--pc-sand-soft); color: var(--pc-warning); }
.preview-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.preview-toolbar__actions { display: flex; flex-wrap: wrap; gap: 8px; }
.et-tabs, .et-segmented {
    display: inline-flex;
    gap: 3px;
    padding: 3px;
    border: 1px solid var(--pc-border);
    border-radius: 999px;
    background: var(--pc-surface);
}
.et-tabs {
    max-inline-size: 100%;
    overflow-x: auto;
    scrollbar-width: thin;
}
.et-tabs button, .et-segmented button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-block-size: 40px;
    padding: 6px 12px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: var(--pc-muted);
    font: inherit;
    font-size: 0.78rem;
    white-space: nowrap;
    cursor: pointer;
}
.et-tabs button.is-active, .et-segmented button.is-active {
    background: var(--pc-navy);
    color: var(--pc-on-primary);
}
.preview-stage {
    display: flex;
    justify-content: center;
    min-inline-size: 0;
    padding: 14px;
    border: 1px solid var(--pc-border);
    border-radius: var(--pc-radius, 14px);
    background:
        linear-gradient(45deg, color-mix(in srgb, var(--pc-teal) 3.5%, transparent) 25%, transparent 25%, transparent 75%, color-mix(in srgb, var(--pc-teal) 3.5%, transparent) 75%),
        var(--pc-surface-2);
    background-size: 18px 18px;
}
.preview-frame {
    display: block;
    inline-size: 100%;
    block-size: clamp(340px, 54vh, 600px);
    border: 0;
    border-radius: 10px;
    background: var(--pcdr-white);
}
.preview-stage--mobile .preview-frame {
    inline-size: min(390px, 100%);
    block-size: clamp(400px, 62vh, 680px);
    border-radius: 22px;
    box-shadow: var(--pcdr-shadow-strong);
}
.preview-text {
    margin: 0;
    padding: 18px;
    max-block-size: clamp(340px, 54vh, 600px);
    overflow: auto;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    border: 1px solid var(--pc-border);
    border-radius: var(--pc-radius, 14px);
    background: var(--pc-surface);
    color: var(--pc-text);
    font: inherit;
    line-height: 1.8;
}
.preview-state {
    padding: 44px 18px;
    text-align: center;
    color: var(--pc-muted);
}
.preview-state--error { color: var(--pc-danger); }
.preview-footer-note {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0 2px;
    color: var(--pc-muted);
    font-size: 0.76rem;
}
.preview-footer { display: grid; gap: 10px; }
.preview-mail {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    min-inline-size: 0;
    padding: 8px 10px;
    border: 1px solid var(--pc-border);
    border-radius: var(--pc-radius-sm, 9px);
    background: var(--pc-surface-2);
    color: var(--pc-muted);
    font-size: 0.77rem;
    line-height: 1.5;
}
.preview-mail__dot {
    flex: none;
    inline-size: 9px;
    block-size: 9px;
    border-radius: 50%;
    background: var(--pc-muted);
}
.preview-mail__text { min-inline-size: 0; flex: 1 1 180px; overflow-wrap: anywhere; }
.preview-mail__label { font-weight: 800; color: var(--pc-text); }
.preview-mail__label::after { content: '·'; margin-inline: 6px; color: var(--pc-muted); font-weight: 400; }
.preview-mail__error { color: var(--pc-danger); }
.preview-mail__check { margin-inline-start: auto; flex: none; }
.preview-mail--ok .preview-mail__dot { background: var(--pc-teal); }
.preview-mail--ready .preview-mail__dot { background: var(--pc-teal); }
.preview-mail--warn { border-color: color-mix(in srgb, var(--pc-warning) 45%, var(--pc-border)); }
.preview-mail--warn .preview-mail__dot { background: var(--pc-warning); }
.preview-mail--error { border-color: color-mix(in srgb, var(--pc-danger) 45%, var(--pc-border)); }
.preview-mail--error .preview-mail__dot { background: var(--pc-danger); }
.et-footer-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }

@media (max-width: 640px) {
    .preview-head-tools { inline-size: 100%; justify-content: space-between; }
    .preview-toolbar { align-items: stretch; }
    .preview-toolbar__actions { inline-size: 100%; }
    .preview-toolbar__actions .pc-btn { flex: 1 1 auto; justify-content: center; }
    .et-tabs { inline-size: 100%; }
    .et-tabs button { flex: 1 0 auto; justify-content: center; }
    .preview-stage { padding: 8px; }
    .preview-frame, .preview-stage--mobile .preview-frame {
        block-size: min(56dvh, 520px);
        border-radius: 10px;
    }
    .et-segmented button { padding: 6px 9px; }
    .et-footer-actions { justify-content: stretch; }
    .et-footer-actions .pc-btn { flex: 1 1 auto; justify-content: center; }
    .preview-test-notice { flex-basis: 100%; margin-inline-end: 0; }
    .preview-mail { align-items: flex-start; }
    .preview-mail__check { inline-size: 100%; justify-content: center; }
}
</style>
