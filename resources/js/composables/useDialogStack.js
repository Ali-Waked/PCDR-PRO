import { ref } from 'vue'

/**
 * Shared, module-level dialog stack.
 *
 * Every modal rendered through `ModalShell` registers itself here. This keeps
 * the global behaviour predictable:
 *  - the page behind the modals is scroll-locked only while at least one modal
 *    is open (reference counted, so nested modals do not unlock it early),
 *  - only the top-most modal reacts to the Escape key,
 *  - previous focus is restored layer by layer.
 */
const layers = ref([])

let locks = 0
let previousOverflow = ''
let previousPaddingInlineEnd = ''

function canUseDom() {
    return typeof document !== 'undefined' && typeof window !== 'undefined'
}

export function useDialogStack() {
    function push(id) {
        if (!layers.value.includes(id)) {
            layers.value = [...layers.value, id]
        }
    }

    function remove(id) {
        layers.value = layers.value.filter((layer) => layer !== id)
    }

    function isTop(id) {
        return layers.value[layers.value.length - 1] === id
    }

    function lockScroll() {
        if (!canUseDom()) {
            return
        }

        locks += 1
        if (locks > 1) {
            return
        }

        previousOverflow = document.body.style.overflow
        previousPaddingInlineEnd = document.body.style.paddingInlineEnd

        // Compensate for the removed scrollbar so the layout does not jump.
        const scrollbar = window.innerWidth - document.documentElement.clientWidth
        document.body.classList.add('pc-dialog-open')
        document.body.style.overflow = 'hidden'
        if (scrollbar > 0) {
            document.body.style.paddingInlineEnd = `${scrollbar}px`
        }
    }

    function unlockScroll() {
        if (!canUseDom()) {
            return
        }

        locks = Math.max(0, locks - 1)
        if (locks > 0) {
            return
        }

        document.body.classList.remove('pc-dialog-open')
        document.body.style.overflow = previousOverflow
        document.body.style.paddingInlineEnd = previousPaddingInlineEnd
        previousOverflow = ''
        previousPaddingInlineEnd = ''
    }

    return { layers, push, remove, isTop, lockScroll, unlockScroll }
}
