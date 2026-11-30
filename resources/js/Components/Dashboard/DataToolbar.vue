<script setup>
import IconInput from '../Ui/IconInput.vue'

defineProps({
    search: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    summary: { type: String, default: '' },
})

defineEmits(['update:search'])
</script>

<template>
    <div class="pc-toolbar">
        <IconInput
            class="pc-search"
            :model-value="search"
            leading-icon="search"
            search
            clearable
            :label="placeholder"
            :placeholder="placeholder"
            @update:model-value="$emit('update:search', $event)"
        />
        <div class="pc-toolbar__spacer" />
        <slot />
        <p v-if="summary" class="pc-filter-summary">{{ summary }}</p>
    </div>
</template>
