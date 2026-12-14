<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Phase5Shell from '../../../Components/Phase5/Phase5Shell.vue'
import Phase5Section from '../../../Components/Phase5/Phase5Section.vue'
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
const pageCount = computed(() => Number(props.notifications?.total ?? rows.value.length))

const filterFields = computed(() => [
    { name: 'category', type: 'select', options: props.categories ?? [] },
    { name: 'priority', type: 'select', options: props.priorities ?? [] },
    {
        name: 'unread',
        type: 'select',
        options: [{ value: '1', label: nt('unread', label('unread', locale.value)) }],
    },
])

const categoryIcons = {
    task: 'check',
    task_follow_up: 'check',
    document: 'file',
    document_review: 'file',
    workflow: 'layers',
    workflow_step: 'layers',
    collaboration: 'users',
    accountability: 'shield',
    referral: 'arrowForward',
    automation: 'spark',
    integration: 'grid',
    system: 'settings',
    meeting: 'clock',
    communication: 'mail',
    reporting: 'newspaper',
    partner_system: 'users',
    utility: 'grid',
}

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

function iconFor(category) {
    return categoryIcons[String(category ?? '')] || 'bell'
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
            <button v-if="unreadCount" type="button" class="pc-btn pc-btn--primary pc-btn--sm" :disabled="busy" @click="markAll">
                <UiIcon name="check" :size="15" />
                {{ nt('mark_all_read', label('mark_all_read', locale)) }}
            </button>
        </template>

        <div class="pc-notif-page">
            <div class="pc-notif-summary" role="status">
                <span class="pc-notif-summary__count">
                    <b>{{ unreadCount }}</b>
                    {{ nt('unread', label('unread', locale)) }}
                </span>
                <span class="pc-notif-summary__spacer" />
                <span class="pc-badge pc-badge--slate">
                    {{ pageCount }} {{ locale === 'ar' ? 'إجمالي' : 'total' }}
                </span>
            </div>

            <div v-if="busy" class="pc-notif-loading" role="status" :aria-label="nt('loading', 'Loading notifications…')">
                <span class="pc-notif-loading__spinner" aria-hidden="true" />
                {{ nt('loading', 'Loading notifications…') }}
            </div>

            <p v-if="serverError" class="pc-error" role="alert">{{ serverError }}</p>

            <Phase5Section :title="label('filters', locale)">
                <Phase5FilterBar
                    :action="phase5Url('notifications.index', {}, locale)"
                    :fields="filterFields"
                />
            </Phase5Section>

            <Phase5Section :title="title" flush>
                <div v-if="rows.length === 0" class="pc-notif-empty">
                    <span class="pc-notif-empty__icon" aria-hidden="true">
                        <UiIcon name="inbox" :size="28" />
                    </span>
                    <strong>{{ nt('empty', 'You have no notifications yet.') }}</strong>
                    <span>{{ nt('empty_hint', '') }}</span>
                </div>

                <template v-else>
                    <ul class="pc-notif-list">
                        <li
                            v-for="row in rows"
                            :key="row.id"
                            class="pc-notif-card"
                            :class="{ 'is-unread': !row.read_at }"
                        >
                            <span class="pc-notif-card__icon" aria-hidden="true">
                                <UiIcon :name="iconFor(row.category)" :size="19" />
                            </span>

                            <div class="pc-notif-card__body">
                                <div class="pc-notif-card__head">
                                    <h3 class="pc-notif-card__title">
                                        <Link v-if="row.url" :href="row.url" class="pc-notif-card__link">
                                            {{ safeTitle(row) }}
                                        </Link>
                                        <span v-else>{{ safeTitle(row) }}</span>
                                    </h3>
                                    <span v-if="!row.read_at" class="pc-notif-dot" aria-hidden="true" />
                                </div>

                                <p v-if="safePreview(row)" class="pc-notif-card__preview">{{ safePreview(row) }}</p>

                                <div class="pc-notif-card__meta">
                                    <Badge :tone="toneFor(row.category)">{{ categoryLabel(row.category) }}</Badge>
                                    <Badge :tone="toneFor(row.priority)">{{ label(row.priority, locale, row.priority) }}</Badge>
                                    <span class="pc-notif-card__time">
                                        <UiIcon name="clock" :size="13" />
                                        {{ formatDate(row.created_at) }}
                                    </span>
                                    <span v-if="row.sensitive" class="pc-badge pc-badge--amber">
                                        {{ label('sensitive', locale) }}
                                    </span>
                                </div>
                            </div>

                            <div class="pc-notif-card__actions">
                                <button
                                    v-if="!row.read_at"
                                    type="button"
                                    class="pc-btn pc-btn--secondary pc-btn--sm"
                                    :disabled="busy"
                                    @click="markRead(row.id)"
                                >
                                    <UiIcon name="check" :size="14" />
                                    {{ nt('mark_read', label('save', locale)) }}
                                </button>
                                <Link v-if="row.url" :href="row.url" class="pc-btn pc-btn--ghost pc-btn--sm">
                                    <UiIcon name="chevronForward" :size="14" />
                                    {{ label('open', locale) }}
                                </Link>
                                <span v-else-if="row.read_at" class="pc-notif-card__read">
                                    {{ nt('read', '—') }}
                                </span>
                            </div>
                        </li>
                    </ul>

                    <div class="pc-notif-pagination">
                        <Phase5Pagination :paginator="notifications" />
                    </div>
                </template>
            </Phase5Section>
        </div>
    </Phase5Shell>
</template>

<style scoped>
.pc-notif-loading {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.6rem 0.85rem;
    border: 1px solid rgba(113, 188, 183, 0.35);
    border-radius: 10px;
    background: color-mix(in srgb, var(--pc-teal-soft) 60%, var(--pc-surface));
    color: var(--pc-navy);
    font-size: 0.82rem;
}

.pc-notif-loading__spinner {
    inline-size: 14px;
    block-size: 14px;
    border: 2px solid rgba(62, 81, 114, 0.2);
    border-block-start-color: var(--pc-teal);
    border-radius: 50%;
    animation: pc-notify-spin 0.8s linear infinite;
}

.pc-notif-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.45rem;
    padding: 3rem 1rem;
    color: var(--pc-text-soft);
    text-align: center;
}

.pc-notif-empty__icon {
    display: inline-flex;
    inline-size: 56px;
    block-size: 56px;
    align-items: center;
    justify-content: center;
    border-radius: 16px;
    background: var(--pc-surface-2);
    color: var(--pc-navy);
}

.pc-notif-empty strong {
    color: var(--pc-text);
}

.pc-notif-empty span {
    max-inline-size: 32rem;
    font-size: 0.82rem;
}

.pc-notif-card__link {
    color: inherit;
    text-decoration: none;
}

.pc-notif-card__link:hover {
    text-decoration: underline;
}

.pc-notif-card__time {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.pc-notif-card__read {
    color: var(--pc-muted);
    font-size: 0.74rem;
}

.pc-notif-pagination {
    padding: 0 1.25rem 1.25rem;
}

@keyframes pc-notify-spin {
    to {
        transform: rotate(360deg);
    }
}
</style>
