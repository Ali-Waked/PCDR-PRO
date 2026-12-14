<script setup>
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { useDialogStack } from '../../composables/useDialogStack'

const props = defineProps({
    open: { type: Boolean, default: false },
    role: { type: String, default: 'dialog' },
    ariaLabel: { type: String, default: '' },
    labelledby: { type: String, default: '' },
    describedby: { type: String, default: '' },
    busy: { type: Boolean, default: false },
    closeOnBackdrop: { type: Boolean, default: true },
    backdropClass: { type: String, default: 'pc-modal-backdrop' },
    panelClass: { type: String, default: 'pc-modal' },
    initialFocus: { type: String, default: '' },
})

defineOptions({ inheritAttrs: false })

const emit = defineEmits(['close'])
const stack = useDialogStack()
const layerId = `pc-dialog-layer-${useId()}`
const panel = ref(null)
let previousFocus = null
let active = false

function focusables() {
    const root = panel.value
    if (!root) {
        return []
    }

    return [...root.querySelectorAll(
        'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[contenteditable="true"],[tabindex]:not([tabindex="-1"])',
    )].filter((element) => !element.closest('[inert]') && element.getClientRects().length > 0)
}

function onKeydown(event) {
    if (!active) {
        return
    }

    if (event.key === 'Escape') {
        if (!stack.isTop(layerId)) {
            return
        }

        event.preventDefault()
        if (!props.busy) {
            emit('close')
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
    if (active) {
        return
    }

    active = true
    previousFocus = document.activeElement
    stack.push(layerId)
    stack.lockScroll()
    document.addEventListener('keydown', onKeydown)

    nextTick(() => {
        const preferred = props.initialFocus ? panel.value?.querySelector(props.initialFocus) : null
        ;(preferred || focusables()[0] || panel.value)?.focus?.()
    })
}

function deactivate() {
    if (!active) {
        return
    }

    active = false
    document.removeEventListener('keydown', onKeydown)
    stack.remove(layerId)
    stack.unlockScroll()

    if (previousFocus?.isConnected) {
        previousFocus.focus?.()
    }

    previousFocus = null
}

function onBackdropClick() {
    if (props.closeOnBackdrop && !props.busy) {
        emit('close')
    }
}

watch(() => props.open, (open) => {
    if (open) {
        activate()
    } else {
        deactivate()
    }
}, { immediate: true })

onBeforeUnmount(deactivate)
</script>

<template>
    <Teleport to="body">
        <div v-if="open" :class="backdropClass" @click.self="onBackdropClick">
            <section
                ref="panel"
                v-bind="$attrs"
                :class="panelClass"
                :role="role"
                aria-modal="true"
                :aria-label="ariaLabel || undefined"
                :aria-labelledby="labelledby || undefined"
                :aria-describedby="describedby || undefined"
                :aria-busy="busy ? 'true' : undefined"
                tabindex="-1"
            >
                <slot />
            </section>
        </div>
    </Teleport>
</template>
