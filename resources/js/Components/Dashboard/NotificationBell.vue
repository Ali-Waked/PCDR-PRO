<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useI18n } from '../../composables/useI18n'
import UiIcon from './UiIcon.vue'

const POLL_INTERVAL_MS = 45_000

const { page, localPath } = useI18n()

const root = ref(null)
const open = ref(false)
const loading = ref(false)
const error = ref('')
const summary = ref({ unread_count: 0, notifications: [] })

let pollTimer = null
let summaryInFlight = false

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

function openItem(item) {
    open.value = false

    if (! item.read_at) {
        markOne(item.id)
    }
}

function onDocumentClick(event) {
    if (open.value && root.value && ! root.value.contains(event.target)) {
        open.value = false
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && open.value) {
        open.value = false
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

onMounted(() => {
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
    document.removeEventListener('click', onDocumentClick)
    document.removeEventListener('keydown', onKeydown)
    document.removeEventListener('visibilitychange', onVisibilityChange)
})
</script>

<template>
    <div ref="root" class="pc-notify" :dir="page.props.direction || undefined">
        <button
            type="button"
            class="pc-icon-button pc-notify__trigger"
            :aria-label="nt('bell_label', 'Notifications')"
            :aria-expanded="open ? 'true' : 'false'"
            aria-haspopup="dialog"
            @click="toggle"
        >
            <UiIcon name="bell" :size="19" />
            <span v-if="unreadCount > 0" class="pc-notify__badge" aria-hidden="true">
                {{ unreadCount > 99 ? '99+' : unreadCount }}
            </span>
        </button>

        <div v-if="open" class="pc-notify__panel" role="dialog" :aria-label="nt('title', 'Notifications')">
            <div class="pc-notify__head">
                <strong>{{ nt('title', 'Notifications') }}</strong>
                <button
                    v-if="unreadCount > 0"
                    type="button"
                    class="pc-notify__mark-all"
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
    align-items: center;
}

.pc-notify__trigger {
    position: relative;
    display: inline-grid;
    width: 38px;
    height: 38px;
    padding: 0;
    place-items: center;
    border: 1px solid rgba(62, 81, 114, 0.16);
    border-radius: 10px;
    background: #f8f6f1;
    color: #3e5172;
    cursor: pointer;
    transition: background-color 160ms ease, color 160ms ease;
}

.pc-notify__trigger:hover,
.pc-notify__trigger:focus-visible {
    background: #d7c5a1;
    color: #122a43;
}

.pc-notify__badge {
    position: absolute;
    inset-block-start: -3px;
    inset-inline-end: -3px;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    border-radius: 999px;
    background: #71bcb7;
    color: #122a43;
    font-size: 10px;
    font-weight: 800;
    line-height: 18px;
    text-align: center;
    box-shadow: 0 0 0 2px #fff;
}

.pc-notify__panel {
    position: absolute;
    inset-block-start: calc(100% + 10px);
    inset-inline-end: 0;
    z-index: 70;
    width: min(23rem, calc(100vw - 2rem));
    overflow: hidden;
    border: 1px solid rgba(62, 81, 114, 0.18);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 18px 48px rgba(18, 42, 67, 0.18);
    color: #1d2b3f;
}

.pc-notify__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.9rem 1rem;
    background: #3e5172;
    color: #fff;
}

.pc-notify__head strong {
    font-size: 0.95rem;
}

.pc-notify__mark-all {
    border: 0;
    background: transparent;
    color: #dac3a3;
    cursor: pointer;
    font-size: 0.78rem;
    font-weight: 700;
}

.pc-notify__mark-all:hover {
    color: #fff;
    text-decoration: underline;
}

.pc-notify__error {
    margin: 0;
    padding: 0.65rem 1rem;
    background: #fff4f2;
    color: #a33126;
    font-size: 0.78rem;
}

.pc-notify__state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.4rem;
    padding: 1.75rem 1rem;
    color: #5a6a80;
    font-size: 0.82rem;
    text-align: center;
}

.pc-notify__state strong {
    color: #3e5172;
    font-size: 0.9rem;
}

.pc-notify__list {
    max-height: 22rem;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    list-style: none;
}

.pc-notify__item {
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    padding: 0.8rem 1rem;
    border-block-end: 1px solid #edf0f4;
    background: #fff;
}

.pc-notify__item.is-unread {
    background: #f7fbfa;
}

.pc-notify__dot {
    flex: 0 0 auto;
    width: 8px;
    height: 8px;
    margin-block-start: 0.4rem;
    border-radius: 50%;
    background: transparent;
}

.pc-notify__item.is-unread .pc-notify__dot {
    background: #71bcb7;
}

.pc-notify__body {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 0.2rem;
    min-width: 0;
}

.pc-notify__title {
    color: #3e5172;
    font-size: 0.86rem;
    font-weight: 700;
    line-height: 1.35;
    text-decoration: none;
}

.pc-notify__title:hover {
    color: #1d2b3f;
    text-decoration: underline;
}

.pc-notify__preview,
.pc-notify__time {
    color: #64748b;
    font-size: 0.74rem;
    line-height: 1.4;
}

.pc-notify__time {
    color: #8a98a9;
}

.pc-notify__read {
    flex: 0 0 auto;
    border: 0;
    border-radius: 8px;
    background: #edf7f5;
    color: #3e5172;
    cursor: pointer;
    padding: 0.35rem;
}

.pc-notify__read:hover {
    background: #d7c5a1;
}

.pc-notify__footer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    padding: 0.75rem 1rem;
    background: #f8f6f1;
    color: #3e5172;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
}

.pc-notify__footer:hover {
    background: #d7c5a1;
}
</style>
