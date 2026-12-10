<script setup>
defineProps({
  title: { type: String, default: '' },
  body: { type: String, default: '' },
})
</script>

<template>
  <div class="pub-empty" role="status" aria-live="polite">
    <div class="pub-empty__icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A2.5 2.5 0 0 1 20 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5v-9Z"/>
        <path d="M8 9h8M8 13h5" stroke-linecap="round"/>
      </svg>
    </div>
    <h3 v-if="title" class="pub-empty__title">{{ title }}</h3>
    <p v-if="body" class="pub-empty__body">{{ body }}</p>
    <div v-if="$slots.actions" class="pub-empty__actions">
      <slot name="actions" />
    </div>
  </div>
</template>

<style scoped>
.pub-empty{
  background: var(--surface, #fff);
  border: 1px dashed color-mix(in srgb, var(--line, #d8d2c8) 85%, var(--accent, #237E7A));
  border-radius: 16px;
  padding: 1.5rem 1.25rem;
  text-align: center;
  color: var(--ink-soft, #4B5873);
}
.pub-empty__icon{
  width: 52px;
  height: 52px;
  margin: 0 auto .75rem;
  border-radius: 14px;
  display: grid;
  place-items: center;
  background: color-mix(in srgb, var(--accent, #237E7A) 10%, transparent);
  color: var(--accent, #237E7A);
}
.pub-empty__title{ margin: 0; color: var(--ink, #14213B); font-size: 1.05rem; line-height: 1.6; }
.pub-empty__body{ margin: .45rem auto 0; max-width: 60ch; line-height: 1.85; }
.pub-empty__actions{ margin-top: 1rem; display: flex; gap: .75rem; justify-content: center; flex-wrap: wrap; }
</style>
