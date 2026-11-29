<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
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

let pollTimer = null
let summaryInFlight = false
let mobileMql = null
let onMobileMql = null
let previousBodyOverflow = ''
let bodyLocked = false

const loggedIn = computed(() => Boolean(page.props.auth?.user))
const canView = computed(() => {
    const permissions = Array.isArray(page.props.auth?.permissions) ? page.props.auth.permissions : []
    return permissions.includes('*') || permissions.includes('notifications.view')
})
const unreadCount = computed(() => Number(summary.value.unread_count ?? 0))
const notifications = computed(() => Array.isArray(summary.value.notifications) ? summary.value.notifications : [])
const viewAllPath = computed(() => localPath('operations/phase5/notifications'))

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

watch(open, async (isOpen, wasOpen) => {
    if (isOpen) {
        if (isMobile.value) {
            lockBodyScroll()
        }

        await nextTick()
        const initialFocus = panelRef.value?.querySelector('[data-notify-initial-focus]') || panelRef.value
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
            class="pc-icon-button pc-notify__trigger shrink-0 size-11 aspect-square"
            :aria-label="nt('bell_label', 'Notifications')"
            :aria-expanded="open ? 'true' : 'false'"
            aria-controls="pc-notifications-panel"
            aria-haspopup="dialog"
            @click="toggle"
        >
            <UiIcon name="bell" :size="19" />
            <span v-if="unreadCount > 0" class="pc-notify__badge" aria-hidden="true">
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <div v-if="open" class="pc-notify__backdrop" aria-hidden="true" @click="open = false" />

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
                <strong>{{ nt('title', 'Notifications') }}</strong>
                <button
                    type="button"
                    class="pc-notify__mark-all"
                    data-notify-initial-focus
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
                <UiIcon name="inbox" :size="22" />
                <strong>{{ nt('empty', 'You have no notifications yet.') }}</strong>
                <span>{{ nt('empty_hint', '') }}</span>
            </div>
            <ul v-else class="pc-notify__list">
                <li
                    v-for="item in notifications"
                    :key="item.id"
                    class="pc-notify__item"
                    :class="{ 'is-unread': ! item.read_at }"
                >
                    <span class="pc-notify__dot" aria-hidden="true" />
                    <div class="pc-notify__body">
                        <Link
                            v-if="item.url"
                            :href="item.url"
                            class="pc-notify__title"
                            @click="openItem(item)"
                        >
                            {{ nt(item.title_key, item.title_key) }}
                        </Link>
                        <span v-else class="pc-notify__title">{{ nt(item.title_key, item.title_key) }}</span>
                        <span class="pc-notify__preview">{{ nt(item.preview_key, '') }}</span>
                        <span class="pc-notify__time">{{ relativeTime(item.created_at) }}</span>
                    </div>
                    <button
                        v-if="! item.read_at"
                        type="button"
                        class="pc-notify__read"
                        :aria-label="nt('mark_read', 'Mark as read')"
                        @click="markOne(item.id)"
                    >
                        <UiIcon name="check" :size="15" />
                    </button>
                </li>
            </ul>

            <Link :href="viewAllPath" class="pc-notify__footer" @click="open = false">
                {{ nt('view_all', 'View all notifications') }}
                <UiIcon name="chevronForward" :size="15" />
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
}

.pc-notify__trigger {
    position: relative;
    display: inline-grid;
    flex: 0 0 auto;
    inline-size: 38px;
    block-size: 38px;
    aspect-ratio: 1 / 1;
    padding: 0;
    place-items: center;
    border: 1px solid var(--pc-border);
    border-radius: 10px;
    background: var(--pc-surface);
    color: var(--pc-text-soft);
    cursor: pointer;
    transition: background-color 160ms ease, color 160ms ease;
}

.pc-notify__trigger:hover,
.pc-notify__trigger:focus-visible {
    background: var(--pc-teal-soft);
    color: var(--pc-teal);
}

.pc-notify__badge {
    position: absolute;
    inset-block-start: -3px;
    inset-inline-end: -3px;
    z-index: 1;
    min-inline-size: 18px;
    block-size: 18px;
    padding-inline: 4px;
    border-radius: 999px;
    background: var(--pc-teal-bright);
    color: var(--pc-navy);
    font-size: 10px;
    font-weight: 800;
    line-height: 18px;
    text-align: center;
    box-shadow: 0 0 0 2px var(--pc-surface);
    pointer-events: none;
}

.pc-notify__backdrop {
    display: none;
}

.pc-notify__panel {
    --pc-notify-surface: var(--pc-surface-elevated);
    --pc-notify-text: var(--pc-text);
    --pc-notify-border: var(--pc-border);
    position: absolute;
    inset-block-start: calc(100% + 10px);
    inset-inline-end: 0;
    z-index: 70;
    display: flex;
    flex-direction: column;
    inline-size: min(24rem, calc(100vw - 2rem));
    max-block-size: min(70dvh, 520px, calc(100dvh - var(--topbar-h) - 24px));
    overflow: hidden;
    border: 1px solid var(--pc-notify-border);
    border-radius: 14px;
    background: var(--pc-notify-surface);
    box-shadow: var(--pc-shadow);
    color: var(--pc-notify-text);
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
    padding: 12px 14px;
    background: var(--pc-primary);
    color: var(--pc-sand);
}

.pc-notify__head strong {
    min-inline-size: 0;
    font-size: 0.95rem;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.pc-notify__mark-all {
    flex: 0 0 auto;
    min-block-size: 32px;
    padding: 4px 6px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--pc-sand);
    cursor: pointer;
    font-size: 0.78rem;
    font-weight: 700;
    line-height: 1.3;
    text-align: end;
    overflow-wrap: anywhere;
}

.pc-notify__mark-all:hover,
.pc-notify__mark-all:focus-visible {
    background: color-mix(in srgb, var(--pc-on-primary) 12%, transparent);
    color: var(--pc-on-primary);
    text-decoration: underline;
}

.pc-notify__error {
    margin: 0;
    padding: 10px 14px;
    background: var(--pc-danger-soft);
    color: var(--pc-danger-ink);
    font-size: 0.78rem;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.pc-notify__state {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 28px 14px;
    color: var(--pc-muted);
    font-size: 0.82rem;
    text-align: center;
    overflow-wrap: anywhere;
}

.pc-notify__state strong {
    color: var(--pc-text);
    font-size: 0.9rem;
}

.pc-notify__list {
    flex: 1 1 auto;
    min-block-size: 0;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    list-style: none;
}

.pc-notify__item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border-block-end: 1px solid var(--pc-notify-border);
    background: var(--pc-notify-surface);
}

.pc-notify__item.is-unread {
    background: color-mix(in srgb, var(--pc-teal-soft) 55%, var(--pc-notify-surface));
}

.pc-notify__dot {
    flex: 0 0 auto;
    inline-size: 8px;
    block-size: 8px;
    margin-block-start: 6px;
    border-radius: 50%;
    background: transparent;
}

.pc-notify__item.is-unread .pc-notify__dot {
    background: var(--pc-teal);
}

.pc-notify__body {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 3px;
    min-inline-size: 0;
    overflow-wrap: anywhere;
}

.pc-notify__title {
    color: var(--pc-text-soft);
    font-size: 0.86rem;
    font-weight: 700;
    line-height: 1.35;
    text-decoration: none;
    overflow-wrap: anywhere;
}

.pc-notify__title:hover {
    color: var(--pc-text);
    text-decoration: underline;
}

.pc-notify__preview,
.pc-notify__time {
    color: var(--pc-muted);
    font-size: 0.74rem;
    line-height: 1.4;
    overflow-wrap: anywhere;
}

.pc-notify__time {
    color: var(--pc-muted);
}

.pc-notify__read {
    flex: 0 0 auto;
    display: inline-grid;
    min-inline-size: 32px;
    min-block-size: 32px;
    padding: 4px;
    place-items: center;
    border: 0;
    border-radius: 8px;
    background: var(--pc-teal-soft);
    color: var(--pc-teal);
    cursor: pointer;
}

.pc-notify__read:hover {
    background: var(--pc-sand-soft);
    color: var(--pc-teal-hover);
}

.pc-notify__footer {
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 12px 14px;
    background: var(--pc-surface-2);
    color: var(--pc-text-soft);
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
    overflow-wrap: anywhere;
}

.pc-notify__footer:hover {
    background: var(--pc-sand-soft);
    color: var(--pc-text);
}

@media (max-width: 639px) {
    .pc-notify__backdrop {
        display: block;
        position: fixed;
        inset: 0;
        z-index: 55;
        padding: 0;
        border: 0;
        background: var(--pc-overlay);
    }

    .pc-notify__trigger {
        inline-size: 44px;
        block-size: 44px;
        border-radius: 12px;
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
        border-radius: 16px;
    }

    .pc-notify__head {
        gap: 6px;
        padding: 12px;
    }

    .pc-notify__mark-all,
    .pc-notify__read {
        min-block-size: 44px;
    }

    .pc-notify__mark-all {
        padding-inline: 8px;
    }

    .pc-notify__item {
        padding: 12px;
    }

    .pc-notify__footer {
        padding-block: 14px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pc-notify__trigger {
        transition: none;
    }
}
</style>
