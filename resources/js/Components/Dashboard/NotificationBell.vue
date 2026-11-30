<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import NotificationItem from './NotificationItem.vue'
import UiIcon from './UiIcon.vue'

const POLL_INTERVAL_MS = 45_000

const { page, localPath } = useI18n()

const root = ref(null)
const triggerRef = ref(null)
const panelRef = ref(null)
const open = ref(false)
const isMobile = ref(false)
const loading = ref(false)
const error = ref('')
const summary = ref({ unread_count: 0, notifications: [] })
const pulse = ref(false)

let pollTimer = null
let summaryInFlight = false
let mobileMql = null
let onMobileMql = null
let previousBodyOverflow = ''
let bodyLocked = false
let pulseTimer = null

const loggedIn = computed(() => Boolean(page.props.auth?.user))
const canView = computed(() => {
    const permissions = Array.isArray(page.props.auth?.permissions) ? page.props.auth.permissions : []
    return permissions.includes('*') || permissions.includes('notifications.view')
})
const unreadCount = computed(() => Number(summary.value.unread_count ?? 0))
const notifications = computed(() => Array.isArray(summary.value.notifications) ? summary.value.notifications : [])
const viewAllPath = computed(() => localPath('operations/phase5/notifications'))
const bellLabel = computed(() => unreadCount.value > 0
    ? withCount('bell_unread_label', unreadCount.value)
    : nt('bell_label', 'Notifications'))

function nt(key, fallback = '') {
    const bag = page.props.translations?.ui?.notifications_center ?? {}
    const shortKey = String(key ?? '').split('.').pop()
    return bag[shortKey] ?? fallback ?? shortKey ?? ''
}

function withCount(key, count) {
    return nt(key, key).replace(':count', String(count))
}

function csrfToken() {
    if (typeof document === 'undefined') {
        return ''
    }

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)
    return match ? decodeURIComponent(match[1]) : ''
}

async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        method: options.method ?? 'GET',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(options.headers ?? {}),
        },
        body: options.body ?? undefined,
    })

    if (! response.ok) {
        throw new Error(`Notification request failed: ${response.status}`)
    }

    return response.json()
}

async function loadSummary() {
    if (! loggedIn.value || ! canView.value || summaryInFlight) {
        return
    }

    summaryInFlight = true
    loading.value = true
    error.value = ''

    try {
        summary.value = await requestJson(localPath('operations/phase5/notifications/summary'))
    } catch {
        error.value = nt('error', 'Notifications could not be loaded.')
    } finally {
        summaryInFlight = false
        loading.value = false
    }
}

function poll() {
    if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
        loadSummary()
    }
}

function onVisibilityChange() {
    if (typeof document === 'undefined') {
        return
    }

    if (document.visibilityState === 'hidden') {
        stopPolling()
        return
    }

    if (loggedIn.value && canView.value) {
        startPolling()
        loadSummary()
    }
}

function stopPolling() {
    if (pollTimer !== null && typeof window !== 'undefined') {
        window.clearInterval(pollTimer)
    }
    pollTimer = null
}

function startPolling() {
    stopPolling()

    if (! loggedIn.value || ! canView.value || typeof window === 'undefined') {
        return
    }

    pollTimer = window.setInterval(poll, POLL_INTERVAL_MS)
}

function toggle() {
    open.value = ! open.value

    if (open.value) {
        loadSummary()
    }
}

function panelFocusables() {
    if (! panelRef.value) {
        return []
    }

    return [...panelRef.value.querySelectorAll('a[href],button:not([disabled]),[tabindex]:not([tabindex="-1"])')]
        .filter((element) => element.getClientRects().length > 0)
}

function lockBodyScroll() {
    if (bodyLocked || typeof document === 'undefined') {
        return
    }

    previousBodyOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    bodyLocked = true
}

function unlockBodyScroll() {
    if (! bodyLocked || typeof document === 'undefined') {
        return
    }

    document.body.style.overflow = previousBodyOverflow
    bodyLocked = false
}

function openItem(item) {
    open.value = false

    if (! item.read_at) {
        markOne(item.id)
    }
}

function onDocumentClick(event) {
    if (! open.value) {
        return
    }

    const insidePanel = panelRef.value?.contains(event.target)
    if (root.value && ! root.value.contains(event.target) && ! insidePanel) {
        open.value = false
    }
}

function onKeydown(event) {
    if (! open.value) {
        return
    }

    if (event.key === 'Escape') {
        event.preventDefault()
        open.value = false
        return
    }

    if (event.key !== 'Tab' || ! isMobile.value) {
        return
    }

    const items = panelFocusables()
    if (! items.length) {
        event.preventDefault()
        return
    }

    const first = items[0]
    const last = items[items.length - 1]

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
    } else if (! event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
    }
}

async function markOne(id) {
    try {
        const result = await requestJson(localPath(`operations/phase5/notifications/${id}/read-json`), {
            method: 'POST',
            body: JSON.stringify({}),
        })
        const markedAt = new Date().toISOString()

        summary.value = {
            unread_count: Number(result.unread_count ?? Math.max(0, unreadCount.value - 1)),
            notifications: notifications.value.map((item) => (
                item.id === id ? { ...item, read_at: item.read_at ?? markedAt } : item
            )),
        }
        error.value = ''
    } catch {
        error.value = nt('error', 'Notifications could not be updated.')
    }
}

async function markAll() {
    try {
        const result = await requestJson(localPath('operations/phase5/notifications/read-all-json'), {
            method: 'POST',
            body: JSON.stringify({}),
        })
        const markedAt = new Date().toISOString()

        summary.value = {
            unread_count: Number(result.unread_count ?? 0),
            notifications: notifications.value.map((item) => ({ ...item, read_at: item.read_at ?? markedAt })),
        }
        error.value = ''
    } catch {
        error.value = nt('error', 'Notifications could not be updated.')
    }
}

function relativeTime(value) {
    if (! value) {
        return ''
    }

    const timestamp = new Date(value).getTime()
    if (Number.isNaN(timestamp)) {
        return ''
    }

    const minutes = Math.max(0, Math.floor((Date.now() - timestamp) / 60_000))
    if (minutes < 1) {
        return nt('just_now', 'Just now')
    }
    if (minutes < 60) {
        return withCount('minutes_ago', minutes)
    }

    const hours = Math.floor(minutes / 60)
    if (hours < 24) {
        return withCount('hours_ago', hours)
    }

    return withCount('days_ago', Math.floor(hours / 24))
}

function notificationIcon(item) {
    const key = `${item.category ?? ''} ${item.title_key ?? ''}`.toLowerCase()
    if (key.includes('complaint')) {
        return 'alert'
    }
    if (key.includes('contact') || key.includes('message')) {
        return 'mail'
    }
    if (key.includes('volunteer')) {
        return 'users'
    }
    if (key.includes('application') || key.includes('content')) {
        return 'file'
    }
    return 'bell'
}

function notificationTone(item) {
    const key = `${item.category ?? ''} ${item.title_key ?? ''}`.toLowerCase()
    if (key.includes('complaint')) {
        return 'danger'
    }
    if (key.includes('contact') || key.includes('message')) {
        return 'accent'
    }
    if (key.includes('application') || key.includes('volunteer')) {
        return 'sand'
    }
    return 'neutral'
}

watch([loggedIn, canView], ([isLoggedIn, allowed]) => {
    if (! isLoggedIn || ! allowed) {
        stopPolling()
        open.value = false
        return
    }

    startPolling()
})

watch(() => page.url, () => {
    open.value = false

    if (! loggedIn.value || ! canView.value) {
        stopPolling()
    }
})

watch(unreadCount, (count, previous) => {
    if (count <= previous || typeof window === 'undefined' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return
    }

    pulse.value = true
    if (pulseTimer !== null) {
        window.clearTimeout(pulseTimer)
    }
    pulseTimer = window.setTimeout(() => { pulse.value = false }, 700)
})

watch(open, async (isOpen, wasOpen) => {
    if (isOpen) {
        if (isMobile.value) {
            lockBodyScroll()
        }

        await nextTick()
        const initialFocus = panelRef.value?.querySelector('[data-notify-initial-focus]:not([disabled])') || panelRef.value
        initialFocus?.focus?.()
        return
    }

    unlockBodyScroll()

    if (wasOpen) {
        triggerRef.value?.focus?.()
    }
})

watch(isMobile, (mobile) => {
    if (! mobile) {
        unlockBodyScroll()
        return
    }

    if (open.value) {
        lockBodyScroll()
    }
})

onMounted(() => {
    if (typeof window !== 'undefined') {
        mobileMql = window.matchMedia('(max-width: 639px)')
        isMobile.value = mobileMql.matches
        onMobileMql = (event) => { isMobile.value = event.matches }
        mobileMql.addEventListener?.('change', onMobileMql)
    }

    document.addEventListener('click', onDocumentClick)
    document.addEventListener('keydown', onKeydown)
    document.addEventListener('visibilitychange', onVisibilityChange)

    if (loggedIn.value && canView.value) {
        loadSummary()
        startPolling()
    }
})

onBeforeUnmount(() => {
    stopPolling()
    unlockBodyScroll()
    mobileMql?.removeEventListener?.('change', onMobileMql)
    if (pulseTimer !== null && typeof window !== 'undefined') {
        window.clearTimeout(pulseTimer)
    }
    document.removeEventListener('click', onDocumentClick)
    document.removeEventListener('keydown', onKeydown)
    document.removeEventListener('visibilitychange', onVisibilityChange)
})
</script>

<template>
    <div ref="root" class="pc-notify" :dir="page.props.direction || undefined">
        <button
            ref="triggerRef"
            type="button"
            class="pc-icon-button pc-notify__trigger"
            :class="{ 'is-open': open, 'is-pulsing': pulse }"
            :aria-label="bellLabel"
            :aria-expanded="open ? 'true' : 'false'"
            aria-controls="pc-notifications-panel"
            aria-haspopup="dialog"
            @click="toggle"
        >
            <UiIcon name="bell" :size="22" />
            <span v-if="unreadCount > 0" class="pc-notify__badge" data-notify-badge aria-hidden="true">
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <Teleport to="body">
            <div v-if="open && isMobile" class="pc-notify__backdrop" aria-hidden="true" @click="open = false" />
        </Teleport>

        <div
            v-if="open"
            id="pc-notifications-panel"
            ref="panelRef"
            class="pc-notify__panel"
            role="dialog"
            :aria-label="nt('title', 'Notifications')"
            :aria-modal="isMobile ? 'true' : undefined"
            :dir="page.props.direction || undefined"
            tabindex="-1"
        >
            <div class="pc-notify__head">
                <div class="pc-notify__title-group">
                    <strong>{{ nt('title', 'Notifications') }}</strong>
                    <span v-if="unreadCount > 0" class="pc-notify__count" data-notify-count :aria-label="bellLabel">
                        {{ unreadCount > 9 ? '9+' : unreadCount }}
                    </span>
                </div>
                <button
                    type="button"
                    class="pc-notify__mark-all"
                    data-notify-initial-focus
                    :disabled="unreadCount === 0"
                    @click="markAll"
                >
                    {{ nt('mark_all_read', 'Mark all as read') }}
                </button>
            </div>

            <p v-if="error" class="pc-notify__error" role="alert">{{ error }}</p>

            <div v-if="loading && notifications.length === 0" class="pc-notify__state">
                {{ nt('loading', 'Loading notifications…') }}
            </div>
            <div v-else-if="notifications.length === 0" class="pc-notify__state pc-notify__empty">
                <UiIcon name="bellOff" :size="26" />
                <span>{{ nt('empty', 'No new notifications') }}</span>
            </div>
            <ul v-else class="pc-notify__list">
                <NotificationItem
                    v-for="item in notifications"
                    :key="item.id"
                    :item="item"
                    :title="nt(item.title_key, item.title_key)"
                    :preview="nt(item.preview_key, '')"
                    :time="relativeTime(item.created_at)"
                    :icon="notificationIcon(item)"
                    :tone="notificationTone(item)"
                    :mark-read-label="nt('mark_read', 'Mark as read')"
                    :unread-label="nt('unread', 'Unread')"
                    @open="openItem"
                    @mark-read="markOne"
                />
            </ul>

            <Link :href="viewAllPath" class="pc-notify__footer" @click="open = false">
                {{ nt('view_all', 'View all notifications') }}
                <UiIcon name="chevronForward" :size="16" />
            </Link>
        </div>
    </div>
</template>

<style scoped>
.pc-notify {
    position: relative;
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    overflow: visible;
}

.pc-notify__trigger {
    position: relative;
    display: inline-grid;
    flex: 0 0 auto;
    inline-size: 44px;
    block-size: 44px;
    aspect-ratio: 1 / 1;
    padding: 0;
    place-items: center;
    border: 1px solid var(--pc-notify-border);
    border-radius: 12px;
    background: var(--pc-topbar-surface);
    color: var(--pc-notify-ink-soft);
    cursor: pointer;
    transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
}

.pc-notify__trigger:hover {
    background: color-mix(in srgb, var(--pc-notify-accent) 8%, var(--pc-topbar-surface));
    border-color: var(--pc-notify-accent-border);
    color: var(--pc-notify-ink);
}

.pc-notify__trigger.is-open {
    background: color-mix(in srgb, var(--pc-notify-accent) 12%, var(--pc-topbar-surface));
    border-color: var(--pc-notify-accent-border);
    color: var(--pc-notify-accent);
}

.pc-app .pc-notify__trigger:focus-visible {
    outline: 2px solid var(--pc-notify-accent);
    outline-offset: 2px;
}

.pc-notify__trigger.is-pulsing .pc-icon {
    animation: pc-notify-pulse 620ms var(--motion-ease-standard) 1;
}

.pc-notify__badge {
    position: absolute;
    inset-block-start: -4px;
    inset-inline-end: -4px;
    z-index: 2;
    display: inline-grid;
    min-inline-size: 18px;
    block-size: 18px;
    padding-inline: 4px;
    place-items: center;
    border-radius: 999px;
    background: var(--pc-notify-danger);
    box-shadow: 0 0 0 2px var(--pc-topbar-surface);
    color: var(--pcdr-id-notify-on-danger);
    font-size: 11px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
    line-height: 18px;
    text-align: center;
}

.pc-notify__backdrop {
    display: none;
}

.pc-notify__panel {
    position: absolute;
    inset-block-start: calc(100% + 14px + (var(--topbar-h) - 44px) / 2);
    inset-inline-end: 0;
    z-index: 70;
    display: flex;
    flex-direction: column;
    inline-size: min(24rem, calc(100vw - 2rem));
    max-block-size: min(70dvh, 520px, calc(100dvh - var(--topbar-h) - 24px));
    overflow: hidden;
    border: 1px solid var(--pc-notify-border);
    border-radius: 16px;
    background: var(--pc-notify-surface);
    box-shadow: var(--pc-notify-shadow);
    color: var(--pc-notify-ink);
}

.pc-notify__head {
    position: sticky;
    inset-block-start: 0;
    z-index: 2;
    display: flex;
    flex: 0 0 auto;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 12px 16px;
    border-block-end: 1px solid var(--pc-notify-border);
    background: var(--pc-notify-surface);
}

.pc-notify__title-group {
    display: inline-flex;
    flex: 1 1 auto;
    align-items: center;
    gap: 8px;
    min-inline-size: 0;
}

.pc-notify__title-group strong {
    min-inline-size: 0;
    color: var(--pc-notify-ink);
    font-size: 17px;
    font-weight: 700;
    line-height: 1.35;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.pc-notify__count {
    display: inline-grid;
    flex: 0 0 auto;
    min-inline-size: 24px;
    block-size: 24px;
    padding-inline: 7px;
    place-items: center;
    border-radius: 999px;
    background: var(--pc-notify-accent-soft);
    color: var(--pc-notify-accent);
    font-size: 12px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 24px;
}

.pc-notify__mark-all {
    flex: 0 0 auto;
    min-block-size: 44px;
    padding-inline: 8px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--pc-notify-accent);
    cursor: pointer;
    font: inherit;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.3;
    text-align: end;
    transition: background-color 140ms ease, color 140ms ease;
}

.pc-notify__mark-all:hover:not(:disabled) {
    background: var(--pc-notify-accent-soft);
}

.pc-notify__mark-all:disabled {
    cursor: not-allowed;
    opacity: 0.55;
}

.pc-notify__error {
    margin: 0;
    padding: 10px 16px;
    border-block-end: 1px solid var(--pc-notify-border);
    background: var(--pcdr-id-form-invalid-surface);
    color: var(--pcdr-id-form-invalid);
    font-size: 12.5px;
    line-height: 1.4;
}

.pc-notify__state {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 32px 16px;
    color: var(--pc-notify-ink-soft);
    font-size: 14px;
    line-height: 1.5;
    text-align: center;
}

.pc-notify__state .pc-icon {
    color: var(--pc-notify-ink-soft);
}

.pc-notify__list {
    flex: 1 1 auto;
    min-block-size: 0;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    list-style: none;
    scrollbar-color: var(--pc-notify-scrollbar) transparent;
    scrollbar-width: thin;
}

.pc-notify__footer {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-block-size: 48px;
    padding: 0 16px;
    border-block-start: 1px solid var(--pc-notify-border);
    background: var(--pc-notify-surface);
    color: var(--pc-notify-accent);
    font-size: 15px;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 140ms ease;
}

.pc-notify__footer:hover,
.pc-notify__footer:focus-visible {
    background: var(--pc-notify-accent-soft);
    text-decoration: none;
}

.pc-notify__footer .pc-icon {
    flex: 0 0 auto;
}

@keyframes pc-notify-pulse {
    0%, 100% { transform: scale(1); }
    45% { transform: scale(1.12); }
}

@media (max-width: 639px) {
    .pc-notify__backdrop {
        --topbar-h: 60px;

        display: block;
        position: fixed;
        inset-block-start: calc(var(--topbar-h) + env(safe-area-inset-top, 0px));
        inset-inline: 0;
        inset-block-end: 0;
        z-index: 55;
        padding: 0;
        border: 0;
        background: var(--pc-notify-scrim);
    }

    .pc-notify__panel {
        position: fixed;
        inset-block-start: calc(var(--topbar-h) + env(safe-area-inset-top, 0px) + 8px);
        inset-inline: 12px;
        inline-size: auto;
        max-inline-size: none;
        max-block-size: min(
            70dvh,
            520px,
            calc(100dvh - var(--topbar-h) - env(safe-area-inset-top, 0px) - 20px)
        );
        z-index: 70;
    }

    .pc-notify__head {
        padding-inline: 12px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pc-notify__trigger,
    .pc-notify__mark-all,
    .pc-notify__footer {
        transition: none;
    }

    .pc-notify__trigger.is-pulsing .pc-icon {
        animation: none;
    }
}
</style>
