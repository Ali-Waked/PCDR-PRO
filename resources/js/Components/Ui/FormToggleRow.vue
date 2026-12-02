<script setup>
import { computed, useId } from 'vue'

const props = defineProps({
    modelValue: { type: [Boolean, String, Number], default: false },
    label: { type: String, required: true },
    name: { type: String, required: true },
    description: { type: String, default: '' },
    control: {
        type: String,
        default: 'switch',
        validator: (value) => ['switch', 'checkbox', 'radio'].includes(value),
    },
    value: { type: [String, Number, Boolean], default: true },
    disabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const generatedId = useId()
const inputId = computed(() => `toggle-${props.name}-${generatedId}`)
const isRadio = computed(() => props.control === 'radio')
const isSwitch = computed(() => props.control === 'switch')

const isChecked = computed(() => {
    if (isRadio.value) {
        return String(props.modelValue ?? '') === String(props.value ?? '')
    }

    return Boolean(props.modelValue)
})

function onChange(event) {
    if (isRadio.value) {
        if (event.target.checked) {
            emit('update:modelValue', props.value)
        }
        return
    }

    emit('update:modelValue', event.target.checked)
}
</script>

<template>
    <label
        class="pc-toggle-row"
        :class="[
            `pc-toggle-row--${control}`,
            { 'is-disabled': disabled, 'is-checked': isChecked },
        ]"
        :for="inputId"
    >
        <span class="pc-toggle-row__control">
            <input
                :id="inputId"
                class="pc-toggle-row__input"
                :name="name"
                :type="isSwitch ? 'checkbox' : control"
                :value="isRadio ? value : undefined"
                :checked="isChecked"
                :disabled="disabled"
                :required="required"
                :role="isSwitch ? 'switch' : undefined"
                :aria-checked="isSwitch ? (isChecked ? 'true' : 'false') : undefined"
                @change="onChange"
            >
        </span>

        <span class="pc-toggle-row__copy">
            <span class="pc-toggle-row__label">{{ label }}</span>
            <span v-if="description" class="pc-toggle-row__description">{{ description }}</span>
        </span>
    </label>
</template>
