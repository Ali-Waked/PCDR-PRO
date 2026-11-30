import { ref } from 'vue'

/**
 * Top-bar overlays share one position contract (`.pc-topbar-popover`) and one
 * open slot, so the bell, user menu and language menu never stack on top of
 * each other.
 */
const activeTopbarPopover = ref('')

export function useTopbarPopover(id) {
    function claim() {
        activeTopbarPopover.value = id
    }

    function release() {
        if (activeTopbarPopover.value === id) {
            activeTopbarPopover.value = ''
        }
    }

    function isActive() {
        return activeTopbarPopover.value === id
    }

    return { activeTopbarPopover, claim, release, isActive }
}
