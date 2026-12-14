<script setup>
import { computed, ref, useId } from 'vue'
import IconInput from '../Ui/IconInput.vue'
import UiIcon from '../Dashboard/UiIcon.vue'

const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, required: true },
    name: { type: String, default: 'password' },
    autocomplete: { type: String, default: 'current-password' },
    showLabel: { type: String, required: true },
    hideLabel: { type: String, required: true },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const generatedId = useId()
const inputId = computed(() => `auth-password-${props.name}-${generatedId}`)
const errorId = computed(() => `${inputId.value}-error`)
const revealed = ref(false)
const inputType = computed(() => revealed.value ? 'text' : 'password')
</script>

<template>
    <div class="auth-password">
        <label class="pcdr-label pcdr-form-label" :for="inputId">
            {{ label }}
            <span v-if="required" aria-hidden="true">*</span>
        </label>
        <IconInput
            class="auth-password__control"
            :id="inputId"
            :model-value="modelValue"
            :name="name"
            :type="inputType"
            :autocomplete="autocomplete"
            :disabled="disabled"
            :required="required"
            :error="Boolean(error)"
            :aria-describedby="error ? errorId : undefined"
            @update:model-value="emit('update:modelValue', $event)"
        >
            <template #trailing>
                <button
                    class="pc-icon-input__action"
                    type="button"
                    :aria-label="revealed ? hideLabel : showLabel"
                    :aria-pressed="String(revealed)"
                    @click="revealed = !revealed"
                >
                    <UiIcon :name="revealed ? 'eyeOff' : 'eye'" :size="20" />
                </button>
            </template>
        </IconInput>
        <p v-if="error" :id="errorId" class="pcdr-form-error mt-1.5 flex items-start gap-1.5 text-sm" role="alert">
            <svg class="mt-0.5 h-4 w-4 flex-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.5a.75.75 0 0 0-1.5 0v4.25a.75.75 0 0 0 1.5 0V6.5ZM10 14a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <span>{{ error }}</span>
        </p>
    </div>
</template>
