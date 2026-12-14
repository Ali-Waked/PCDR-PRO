<script setup>
import { computed, useId } from 'vue'
import IconInput from './IconInput.vue'

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, required: true },
    name: { type: String, required: true },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    autocomplete: { type: String, default: null },
    inputmode: { type: String, default: null },
    dir: { type: String, default: null },
    disabled: { type: Boolean, default: false },
    leadingIcon: { type: String, default: '' },
    trailingIcon: { type: String, default: '' },
    clearable: { type: Boolean, default: false },
})

defineEmits(['update:modelValue'])

const generatedId = useId()
const inputId = computed(() => `field-${props.name}-${generatedId}`)
const errorId = computed(() => `${inputId.value}-error`)
</script>

<template>
    <div>
        <label class="pcdr-label pcdr-form-label" :for="inputId">
            {{ label }}
            <span v-if="required" aria-hidden="true">*</span>
        </label>
        <IconInput
            :id="inputId"
            :model-value="modelValue"
            :name="name"
            :type="type"
            :leading-icon="leadingIcon"
            :trailing-icon="trailingIcon"
            :clearable="clearable"
            :autocomplete="autocomplete"
            :inputmode="inputmode"
            :dir="dir"
            :disabled="disabled"
            :required="required"
            :error="Boolean(error)"
            :aria-describedby="error ? errorId : undefined"
            @update:model-value="$emit('update:modelValue', $event)"
        />
        <p v-if="error" :id="errorId" class="pcdr-form-error mt-1.5 flex items-start gap-1.5 text-sm" role="alert">
            <svg class="mt-0.5 h-4 w-4 flex-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.5a.75.75 0 0 0-1.5 0v4.25a.75.75 0 0 0 1.5 0V6.5ZM10 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <span>{{ error }}</span>
        </p>
    </div>
</template>
