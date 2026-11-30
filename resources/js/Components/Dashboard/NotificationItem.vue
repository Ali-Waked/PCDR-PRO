<script setup>
import { Link } from '@inertiajs/vue3'
import UiIcon from './UiIcon.vue'

const props = defineProps({
    item: { type: Object, required: true },
    title: { type: String, default: '' },
    preview: { type: String, default: '' },
    time: { type: String, default: '' },
    icon: { type: String, default: 'bell' },
    tone: { type: String, default: 'neutral' },
    markReadLabel: { type: String, default: 'Mark as read' },
    unreadLabel: { type: String, default: 'Unread' },
})

const emit = defineEmits(['open', 'mark-read'])

function openItem() {
    emit('open', props.item)
}

function markRead() {
    emit('mark-read', props.item.id)
}
</script>

<template>
    <li
        class="pc-notify__item"
        :class="[`pc-notify__item--${tone}`, { 'is-unread': ! item.read_at }]"
        :data-notification-id="item.id"
        :data-notify-row="item.read_at ? 'read' : 'unread'"
    >
        <Link
            v-if="item.url"
            :href="item.url"
            class="pc-notify__link"
            @click="openItem"
        >
            <span class="pc-notify__type" :class="`pc-notify__type--${tone}`" aria-hidden="true">
                <UiIcon :name="icon" :size="20" />
            </span>
            <span class="pc-notify__body">
                <span class="pc-notify__title">{{ title }}</span>
                <span v-if="preview" class="pc-notify__preview">{{ preview }}</span>
                <span class="pc-notify__time" data-notify-time>{{ time }}</span>
            </span>
        </Link>
        <div v-else class="pc-notify__link">
            <span class="pc-notify__type" :class="`pc-notify__type--${tone}`" aria-hidden="true">
                <UiIcon :name="icon" :size="20" />
            </span>
            <span class="pc-notify__body">
                <span class="pc-notify__title">{{ title }}</span>
                <span v-if="preview" class="pc-notify__preview">{{ preview }}</span>
                <span class="pc-notify__time" data-notify-time>{{ time }}</span>
            </span>
        </div>

        <span v-if="! item.read_at" class="pc-notify__actions">
            <span class="pc-notify__dot" :aria-label="unreadLabel" role="img" />
            <button
                type="button"
                class="pc-notify__read"
                :aria-label="markReadLabel"
                :title="markReadLabel"
                @click.stop="markRead"
            >
                <UiIcon name="check" :size="16" />
            </button>
        </span>
    </li>
</template>

<style scoped>
.pc-notify__item {
    --notify-row-bg: var(--pc-notify-surface);
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    border-block-end: 1px solid var(--pc-notify-border);
    border-inline-start: 3px solid transparent;
    background: var(--notify-row-bg);
    transition: background-color 140ms ease;
}

.pc-notify__item.is-unread {
    --notify-row-bg: var(--pc-notify-accent-tint);
    border-inline-start-color: var(--pc-notify-accent);
}

.pc-notify__item:hover {
    background: var(--pc-notify-surface-hover);
}

.pc-notify__link {
    display: flex;
    flex: 1 1 auto;
    align-items: flex-start;
    gap: 12px;
    min-inline-size: 0;
    color: inherit;
    text-decoration: none;
}

a.pc-notify__link::after {
    position: absolute;
    inset: 0;
    content: '';
}

.pc-notify__link:hover,
.pc-notify__link:focus-visible {
    color: inherit;
    text-decoration: none;
}

.pc-notify__type {
    display: inline-grid;
    flex: 0 0 auto;
    inline-size: 40px;
    block-size: 40px;
    place-items: center;
    border-radius: 50%;
    background: var(--pc-notify-surface-hover);
    color: var(--pc-notify-ink-soft);
}

.pc-notify__type--danger {
    background: var(--pc-notify-danger-tint);
    color: var(--pc-notify-danger);
}

.pc-notify__type--accent {
    background: var(--pc-notify-accent-soft);
    color: var(--pc-notify-accent);
}

.pc-notify__type--sand {
    background: var(--pc-notify-sand-tint);
    color: var(--pc-notify-sand-ink);
}

.pc-notify__body {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 3px;
    min-inline-size: 0;
}

.pc-notify__title {
    display: block;
    overflow: hidden;
    color: var(--pc-notify-ink);
    font-size: 15px;
    font-weight: 600;
    line-height: 1.35;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.pc-notify__item:not(.is-unread) .pc-notify__title {
    font-weight: 500;
}

.pc-notify__preview {
    display: -webkit-box;
    overflow: hidden;
    color: var(--pc-notify-ink-soft);
    font-size: 14px;
    line-height: 1.45;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.pc-notify__time {
    color: var(--pc-notify-ink-soft);
    font-size: 12.5px;
    line-height: 1.4;
    white-space: nowrap;
}

.pc-notify__actions {
    position: relative;
    z-index: 1;
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    gap: 8px;
}

.pc-notify__dot {
    inline-size: 8px;
    block-size: 8px;
    border-radius: 50%;
    background: var(--pc-notify-accent);
}

.pc-notify__read {
    display: inline-grid;
    inline-size: 36px;
    block-size: 36px;
    padding: 0;
    place-items: center;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--pc-notify-ink-soft);
    cursor: pointer;
    transition: background-color 140ms ease, color 140ms ease;
}

.pc-notify__read:hover,
.pc-notify__read:focus-visible {
    background: var(--pc-notify-accent-soft);
    color: var(--pc-notify-accent);
}

@media (max-width: 639px) {
    .pc-notify__item {
        padding: 14px 12px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pc-notify__item,
    .pc-notify__read {
        transition: none;
    }
}
</style>
