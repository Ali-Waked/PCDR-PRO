import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

/**
 * Shared state machine for dashboard create/edit dialogs.
 *
 * The caller supplies a factory for a fresh form payload and a filler for the
 * edit payload. Everything else — busy state, unsaved-change detection,
 * duplicate-submit prevention and cleanup — is handled here so each module
 * only describes its own fields.
 */
export function useDashboardCrudDialog({ create, fill, url, method = 'put', onSuccess }) {
    const open = ref(false)
    const editing = ref(null)
    const discardPrompt = ref(false)
    const form = useForm(create())
    const snapshot = ref('')

    const dirty = computed(() => (
        open.value && !form.processing && JSON.stringify(form.data()) !== snapshot.value
    ))
    const busy = computed(() => form.processing)

    function capture() {
        snapshot.value = JSON.stringify(form.data())
    }

    function prepare(record = null) {
        editing.value = record
        discardPrompt.value = false
        form.reset()
        Object.assign(form, create())
        if (record) {
            fill(form, record)
        }
        form.clearErrors()
        capture()
        open.value = true
    }

    function openCreate(defaults = {}) {
        prepare(null)
        Object.assign(form, defaults)
        capture()
    }

    function openEdit(record) {
        prepare(record)
    }

    function close() {
        open.value = false
        discardPrompt.value = false
        form.reset()
        form.clearErrors()
        snapshot.value = ''
    }

    function requestClose() {
        if (form.processing) {
            return
        }
        if (dirty.value) {
            discardPrompt.value = true
            return
        }
        close()
    }

    function submit(options = {}) {
        if (form.processing) {
            return
        }

        const verb = editing.value ? method : 'post'
        form[verb](url(editing.value), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                close()
                onSuccess?.()
            },
            ...options,
        })
    }

    return {
        form,
        open,
        editing,
        busy,
        dirty,
        discardPrompt,
        openCreate,
        openEdit,
        requestClose,
        discard: close,
        keepEditing: () => { discardPrompt.value = false },
        submit,
    }
}
