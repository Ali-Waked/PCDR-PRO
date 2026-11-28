<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Phase5Shell from '../../../Components/Phase5/Phase5Shell.vue'
import Phase5Section from '../../../Components/Phase5/Phase5Section.vue'
import Phase5Table from '../../../Components/Phase5/Phase5Table.vue'
import Phase5Pagination from '../../../Components/Phase5/Phase5Pagination.vue'
import Phase5FilterBar from '../../../Components/Phase5/Phase5FilterBar.vue'
import Badge from '../../../Components/Ui/Badge.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import { useI18n } from '../../../composables/useI18n'
import { label, phase5Url, rowsOf, toneFor } from '../../../Components/Phase5/phase5'

const props = defineProps({
    notifications: { type: Object, default: () => ({}) },
    unreadCount: { type: Number, default: 0 },
    categories: { type: Array, default: () => [] },
    priorities: { type: Array, default: () => [] },
})

const { page, locale, formatDate } = useI18n()
const busy = ref(false)

let stopStart = null
let stopFinish = null

const title = computed(() => nt('title', label('notifications', locale.value)))
const rows = computed(() => rowsOf(props.notifications))
const serverError = computed(() => String(page.props.flash?.error ?? ''))

const columns = computed(() => [
    { key: 'title_key' },
    { key: 'preview_key' },
    { key: 'category', badge: true },
    { key: 'priority', badge: true },
    { key: 'created_at', format: 'date' },
    { key: 'read_at' },
    { key: 'actions' },
])

const filterFields = computed(() => [
    { name: 'category', type: 'select', options: props.categories ?? [] },
    { name: 'priority', type: 'select', options: props.priorities ?? [] },
    {
        name: 'unread',
        type: 'select',
        options: [{ value: '1', label: nt('unread', label('unread', locale.value)) }],
    },
])

function nt(key, fallback = '') {
    const bag = page.props.translations?.ui?.notifications_center ?? {}
    return bag[key] ?? fallback ?? key
}

function centerText(key, fallback = '') {
    const shortKey = String(key ?? '').split('.').pop()
    return nt(shortKey, fallback)
}

function categoryLabel(value) {
    return nt(`category_${value}`, label(value, locale.value, value))
}

function safeTitle(item) {
    return centerText(item.title_key, label(item.category, locale.value, item.title_key))
}

function safePreview(item) {
    return centerText(item.preview_key, '')
}

function markRead(id) {
    busy.value = true
    router.post(
        phase5Url('notifications.read', { notification: id }, locale.value),
        {},
        { preserveScroll: true, onFinish: () => { busy.value = false } },
    )
}

function markAll() {
    busy.value = true
    router.post(
        phase5Url('notifications.read-all', {}, locale.value),
        {},
        { preserveScroll: true, onFinish: () => { busy.value = false } },
    )
}

onMounted(() => {
    stopStart = router.on('start', () => { busy.value = true })
    stopFinish = router.on('finish', () => { busy.value = false })
})

onBeforeUnmount(() => {
    stopStart?.()
    stopFinish?.()
})
</script>

<template>
    <Phase5Shell :title="title">
        <template #actions>
            <Link :href="phase5Url('notifications.preferences', {}, locale)" class="btn btn-secondary btn-small">
                {{ label('notification_preferences', locale) }}
            </Link>
            <button v-if="unreadCount" type="button" class="btn btn-primary btn-small" :disabled="busy" @click="markAll">
                {{ nt('mark_all_read', label('mark_all_read', locale)) }}
            </button>
        </template>

        <div
            v-if="busy"
            class="pc-notify-center__loading"
            role="status"
            :aria-label="nt('loading', 'Loading notifications…')"
        >
            <span class="pc-notify-center__spinner" aria-hidden="true" />
            {{ nt('loading', 'Loading notifications…') }}
        </div>

        <p v-if="serverError" class="pc-notify-center__error" role="alert">{{ serverError }}</p>

        <div class="phase5-stats">
            <div class="phase5-stat">
                <span class="phase5-stat__value">{{ unreadCount }}</span>
                <span class="phase5-stat__label">{{ nt('unread', label('unread', locale)) }}</span>
            </div>
            <div class="phase5-stat">
                <span class="phase5-stat__value">{{ rows.length }}</span>
                <span class="phase5-stat__label">{{ locale === 'ar' ? 'في هذه الصفحة' : 'On this page' }}</span>
            </div>
        </div>

        <Phase5Section :title="label('filters', locale)">
            <Phase5FilterBar
                :action="phase5Url('notifications.index', {}, locale)"
                :fields="filterFields"
            />
        </Phase5Section>

        <Phase5Section :title="title" flush>
            <div v-if="rows.length === 0" class="pc-notify-center__empty">
                <UiIcon name="inbox" :size="28" />
                <strong>{{ nt('empty', 'You have no notifications yet.') }}</strong>
                <span>{{ nt('empty_hint', '') }}</span>
            </div>

            <template v-else>
                <Phase5Table :columns="columns" :rows="rows" compact>
                    <template #cell-title_key="{ row }">
                        <Link v-if="row.url" :href="row.url" class="phase5-inline">{{ safeTitle(row) }}</Link>
                        <span v-else>{{ safeTitle(row) }}</span>
                    </template>
                    <template #cell-preview_key="{ row }">
                        <span class="phase5-muted">{{ safePreview(row) || '—' }}</span>
                    </template>
                    <template #cell-category="{ value }">
                        <Badge :tone="toneFor(value)">{{ categoryLabel(value) }}</Badge>
                    </template>
                    <template #cell-priority="{ value }">
                        <Badge :tone="toneFor(value)">{{ label(value, locale, value) }}</Badge>
                    </template>
                    <template #cell-read_at="{ value }">
                        <Badge :tone="value ? 'success' : 'warning'">
                            {{ value ? formatDate(value) : nt('unread', label('unread', locale)) }}
                        </Badge>
                    </template>
                    <template #cell-actions="{ row }">
                        <button
                            v-if="!row.read_at"
                            type="button"
                            class="btn btn-ghost btn-small"
                            :disabled="busy"
                            @click="markRead(row.id)"
                        >
                            {{ nt('mark_read', label('save', locale)) }}
                        </button>
                        <span v-else>{{ nt('read', '—') }}</span>
                    </template>
                </Phase5Table>
                <div style="padding: 0 1.25rem 1.25rem">
                    <Phase5Pagination :paginator="notifications" />
                </div>
            </template>
        </Phase5Section>
    </Phase5Shell>
</template>

<style scoped>
.pc-notify-center__loading {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    margin-bottom: 1rem;
    padding: 0.6rem 0.85rem;
    border: 1px solid rgba(113, 188, 183, 0.35);
    border-radius: 10px;
    background: #f4faf9;
    color: #3e5172;
    font-size: 0.82rem;
}

.pc-notify-center__spinner {
    width: 14px;
    height: 14px;
    border: 2px solid rgba(62, 81, 114, 0.2);
    border-block-start-color: #71bcb7;
    border-radius: 50%;
    animation: pc-notify-spin 0.8s linear infinite;
}

.pc-notify-center__error {
    margin: 0 0 1rem;
    padding: 0.7rem 0.9rem;
    border: 1px solid rgba(163, 49, 38, 0.25);
    border-radius: 10px;
    background: #fff4f2;
    color: #a33126;
    font-size: 0.82rem;
}

.pc-notify-center__empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.45rem;
    padding: 3rem 1rem;
    color: #5a6a80;
    text-align: center;
}

.pc-notify-center__empty strong {
    color: #3e5172;
}

.pc-notify-center__empty span {
    max-width: 32rem;
    font-size: 0.82rem;
}

@keyframes pc-notify-spin {
    to {
        transform: rotate(360deg);
    }
}
</style>
