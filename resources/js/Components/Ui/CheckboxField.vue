<script setup>
import FormToggleRow from './FormToggleRow.vue'

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    label: { type: String, required: true },
    name: { type: String, required: true },
    description: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
})

defineEmits(['update:modelValue'])
</script>

<template>
    <FormToggleRow
        :model-value="props.modelValue"
        :label="label"
        :name="name"
        :description="description"
        :disabled="disabled"
        control="checkbox"
        @update:model-value="$emit('update:modelValue', $event)"
    />
</template>
