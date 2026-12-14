<script setup>
import { useId } from 'vue'
import ModalShell from './ModalShell.vue'
import UiIcon from './UiIcon.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    size: { type: String, default: 'md' },
    busy: { type: Boolean, default: false },
    closeLabel: { type: String, default: 'Close' },
})

const emit = defineEmits(['request-close'])
const generatedId = useId()
const titleId = `pc-form-dialog-title-${generatedId}`
const subtitleId = `pc-form-dialog-subtitle-${generatedId}`
</script>

<template>
    <ModalShell
        :open="open"
        :busy="busy"
        :labelledby="titleId"
        :describedby="subtitle ? subtitleId : ''"
        backdrop-class="pc-modal-backdrop pc-form-dialog-backdrop"
        :panel-class="['pc-modal pc-modal--form', `pc-modal--${size}`]"
        initial-focus="input:not([type=hidden]),select,textarea,button"
        @close="!busy && emit('request-close')"
    >
        <header class="pc-modal__head">
            <div class="pc-form-dialog__heading">
                <h2 :id="titleId" class="pc-modal__title">{{ title }}</h2>
                <p v-if="subtitle" :id="subtitleId" class="pc-modal__subtitle">{{ subtitle }}</p>
            </div>
            <button
                type="button"
                class="pc-icon-button"
                :aria-label="closeLabel"
                :disabled="busy"
                @click="emit('request-close')"
            >
                <UiIcon name="close" :size="16" />
            </button>
        </header>

        <div class="pc-modal__body pc-form-dialog__body">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="pc-modal__foot pc-form-dialog__foot">
            <slot name="footer" />
        </footer>
    </ModalShell>
</template>
