<script setup>
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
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
const dialog = ref(null)
const body = ref(null)
const generatedId = useId()
const titleId = `pc-form-dialog-title-${generatedId}`
const subtitleId = `pc-form-dialog-subtitle-${generatedId}`
let previousFocus = null

function focusables() {
    const root = dialog.value
    if (!root) {
        return []
    }

    return [...root.querySelectorAll(
        'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])',
    )].filter((element) => !element.closest('[inert]') && element.getClientRects().length > 0)
}

function onKeydown(event) {
    if (!props.open) {
        return
    }

    if (event.key === 'Escape') {
        event.preventDefault()
        if (!props.busy) {
            emit('request-close')
        }
        return
    }

    if (event.key !== 'Tab') {
        return
    }

    const items = focusables()
    if (!items.length) {
        event.preventDefault()
        return
    }

    const first = items[0]
    const last = items[items.length - 1]

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
    }
}

function activate() {
    previousFocus = document.activeElement
    document.addEventListener('keydown', onKeydown)
    document.body.classList.add('pc-dialog-open')
    nextTick(() => {
        const firstField = body.value?.querySelector('input:not([type="hidden"]),select,textarea')
        ;(firstField || focusables()[0] || dialog.value)?.focus?.()
    })
}

function deactivate() {
    document.removeEventListener('keydown', onKeydown)
    document.body.classList.remove('pc-dialog-open')
    if (previousFocus?.isConnected) {
        previousFocus.focus?.()
    }
    previousFocus = null
}

watch(() => props.open, (open) => {
    if (open) {
        activate()
    } else {
        deactivate()
    }
})

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown)
    document.body.classList.remove('pc-dialog-open')
    if (previousFocus?.isConnected) {
        previousFocus.focus?.()
    }
    previousFocus = null
})
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="pc-modal-backdrop pc-form-dialog-backdrop"
            @click.self="!busy && emit('request-close')"
        >
            <section
                ref="dialog"
                class="pc-modal pc-modal--form"
                :class="`pc-modal--${size}`"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                :aria-describedby="subtitle ? subtitleId : undefined"
                :aria-busy="busy ? 'true' : undefined"
                tabindex="-1"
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

                <div ref="body" class="pc-modal__body pc-form-dialog__body">
                    <slot />
                </div>

                <footer v-if="$slots.footer" class="pc-modal__foot pc-form-dialog__foot">
                    <slot name="footer" />
                </footer>
            </section>
        </div>
    </Teleport>
</template>
