<script setup>
import EmptyState from '../Dashboard/EmptyState.vue'

defineProps({
    title: { type: String, required: true },
    message: { type: String, default: '' },
    icon: { type: String, default: 'inbox' },
})
</script>

<template>
    <div class="public-empty">
        <EmptyState :title="title" :message="message" :icon="icon" />
    </div>
</template>

<style scoped>
.public-empty {
    margin-block: 18px;
    padding: 6px 0;
}

.public-empty :deep(.pc-empty) {
    display: grid;
    justify-items: center;
    gap: 8px;
    padding: 22px 18px;
    border: 1px dashed var(--line);
    border-radius: 16px;
    background: var(--surface);
    text-align: center;
}

.public-empty :deep(.pc-empty__icon) {
    inline-size: 42px;
    block-size: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--sand);
    color: var(--sand-ink);
}

.public-empty :deep(.pc-empty__title) {
    margin: 0;
    color: var(--rule);
    font: 700 15px/1.5 var(--f-head);
}

.public-empty :deep(.pc-empty__text) {
    margin: 0;
    max-inline-size: 46ch;
    color: var(--ink-soft);
    font-size: 13px;
    line-height: 1.7;
}

.public-empty :deep(.pc-empty__actions) {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    margin-block-start: 2px;
}
</style>
