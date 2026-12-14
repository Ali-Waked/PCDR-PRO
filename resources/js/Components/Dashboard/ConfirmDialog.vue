<script setup>
import ModalShell from './ModalShell.vue'
import UiIcon from './UiIcon.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, default: '' },
    confirmLabel: { type: String, required: true },
    cancelLabel: { type: String, required: true },
    busy: { type: Boolean, default: false },
    danger: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'confirm'])
</script>

<template>
    <ModalShell
        :open="open"
        :busy="busy"
        role="alertdialog"
        :aria-label="title"
        panel-class="pc-modal pc-modal--confirm"
        initial-focus=".pc-modal__foot .pc-btn"
        @close="emit('close')"
    >
        <div class="pc-modal__head">
            <h2 class="pc-modal__title">{{ title }}</h2>
            <button type="button" class="pc-icon-button" :aria-label="cancelLabel" @click="emit('close')">
                <UiIcon name="close" :size="16" />
            </button>
        </div>
        <div class="pc-modal__body">
            <p v-if="message" class="pc-page-subtitle">{{ message }}</p>
        </div>
        <div class="pc-modal__foot">
            <button type="button" class="pc-btn pc-btn--secondary" :disabled="busy" @click="emit('close')">
                {{ cancelLabel }}
            </button>
            <button
                type="button"
                class="pc-btn"
                :class="danger ? 'pc-btn--danger' : 'pc-btn--primary'"
                :disabled="busy"
                :aria-busy="busy ? 'true' : 'false'"
                @click="emit('confirm')"
            >
                {{ busy ? '…' : confirmLabel }}
            </button>
        </div>
    </ModalShell>
</template>
