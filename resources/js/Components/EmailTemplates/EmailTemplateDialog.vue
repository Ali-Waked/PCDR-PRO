<script setup>
import ModalShell from '../Dashboard/ModalShell.vue'
import UiIcon from '../Dashboard/UiIcon.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    size: { type: String, default: 'standard' },
    closeLabel: { type: String, default: 'Close' },
})

const emit = defineEmits(['close'])
</script>

<template>
    <ModalShell
        :open="open"
        :aria-label="title"
        backdrop-class="et-backdrop"
        :panel-class="['et-dialog', `et-dialog--${size}`]"
        @close="emit('close')"
    >
        <header class="et-head">
            <div class="et-head__text">
                <h2 class="et-head__title">{{ title }}</h2>
                <p v-if="subtitle" class="et-head__subtitle">{{ subtitle }}</p>
            </div>
            <div class="et-head__actions">
                <slot name="toolbar" />
                <button type="button" class="pc-icon-button" :aria-label="closeLabel" @click="emit('close')">
                    <UiIcon name="close" :size="16" />
                </button>
            </div>
        </header>

        <div class="et-body">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="et-foot">
            <slot name="footer" />
        </footer>
    </ModalShell>
</template>

<style scoped>
.et-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1400;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: max(12px, env(safe-area-inset-top, 0px)) max(12px, env(safe-area-inset-right, 0px))
        max(12px, env(safe-area-inset-bottom, 0px)) max(12px, env(safe-area-inset-left, 0px));
    background: var(--pc-overlay);
    backdrop-filter: blur(3px);
}

.et-dialog {
    --et-width: 560px;

    display: flex;
    flex-direction: column;
    inline-size: min(100%, var(--et-width));
    min-block-size: 0;
    max-block-size: min(92vh, 900px);
    overflow: hidden;
    border: 1px solid var(--pc-border);
    border-radius: 16px;
    background: var(--pc-surface);
    box-shadow: var(--pcdr-shadow-strong);
}

.et-dialog--wide { --et-width: 860px; }
.et-dialog--preview { --et-width: 1020px; }
.et-dialog--wizard { --et-width: 980px; max-block-size: 96vh; }

.et-head {
    display: flex;
    flex: 0 0 auto;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 18px 22px;
    border-block-end: 1px solid var(--pc-border);
    background: var(--pc-surface);
}

.et-head__text { min-inline-size: 0; }

.et-head__title {
    margin: 0;
    font-size: 1.08rem;
    font-weight: 700;
    color: var(--pc-text);
    overflow-wrap: anywhere;
}

.et-head__subtitle {
    margin: 4px 0 0;
    color: var(--pc-muted);
    font-size: 0.82rem;
    line-height: 1.6;
}

.et-head__actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
    min-inline-size: 0;
}

.et-body {
    flex: 1 1 auto;
    min-block-size: 0;
    overflow: auto;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
    padding: 22px;
    background: var(--pc-surface-2);
}

.et-foot {
    flex: 0 0 auto;
    padding: 14px 22px;
    border-block-start: 1px solid var(--pc-border);
    background: var(--pc-surface);
}

@media (max-width: 640px) {
    .et-backdrop { padding: 0; }

    .et-dialog,
    .et-dialog--wizard {
        inline-size: 100%;
        block-size: 100dvh;
        max-block-size: 100dvh;
        border: 0;
        border-radius: 0;
    }

    .et-head {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
        padding-block-start: calc(14px + env(safe-area-inset-top, 0px));
        padding-block-end: 12px;
        padding-inline: 16px;
    }

    .et-head__actions {
        inline-size: 100%;
        flex-wrap: wrap;
        justify-content: space-between;
    }

    .et-head__actions > :not(.pc-icon-button) {
        min-inline-size: 0;
    }

    .et-foot {
        padding-block-start: 12px;
        padding-block-end: calc(12px + env(safe-area-inset-bottom, 0px));
        padding-inline: 16px;
    }

    .et-body { padding: 16px; }
}
</style>
