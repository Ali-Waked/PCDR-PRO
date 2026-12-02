<script setup>
import { computed, useId, useSlots } from 'vue'
import UiIcon from '../Dashboard/UiIcon.vue'

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    id: { type: String, default: '' },
    name: { type: String, default: '' },
    type: { type: String, default: 'text' },
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    leadingIcon: { type: String, default: '' },
    trailingIcon: { type: String, default: '' },
    clearable: { type: Boolean, default: false },
    clearLabel: { type: String, default: 'مسح' },
    search: { type: Boolean, default: false },
    autocomplete: { type: String, default: null },
    inputmode: { type: String, default: null },
    enterkeyhint: { type: String, default: null },
    dir: { type: String, default: null },
    disabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    error: { type: Boolean, default: false },
    ariaDescribedby: { type: String, default: '' },
    maxlength: { type: [String, Number], default: null },
})

const emit = defineEmits(['update:modelValue', 'input', 'clear'])
const slots = useSlots()

const generatedId = useId()
const inputId = computed(() => props.id || `icon-input-${String(generatedId).replace(/[^a-zA-Z0-9_-]/g, '')}`)
const resolvedType = computed(() => props.search ? 'search' : props.type)
const resolvedAutocomplete = computed(() => props.autocomplete ?? (props.search ? 'off' : null))
const resolvedInputmode = computed(() => props.inputmode ?? (props.search ? 'search' : null))
const resolvedEnterkeyhint = computed(() => props.enterkeyhint ?? (props.search ? 'search' : null))
const hasValue = computed(() => String(props.modelValue ?? '').length > 0)
const hasLeading = computed(() => Boolean(props.leadingIcon))
const hasTrailing = computed(() => Boolean(props.trailingIcon) || Boolean(props.clearable && hasValue.value) || Boolean(slots.trailing))

function onInput(event) {
    emit('update:modelValue', event.target.value)
    emit('input', event)
}

function clear() {
    if (props.disabled || ! hasValue.value) {
        return
    }

    emit('update:modelValue', '')
    emit('clear')
}
</script>

<template>
    <div
        class="pc-icon-input"
        data-input-icon
        :class="{
            'has-leading': hasLeading,
            'has-trailing': hasTrailing,
            'is-disabled': disabled,
            'pc-icon-input--search': search,
        }"
        :data-icon-start="leadingIcon || undefined"
        :data-icon-end="trailingIcon || (clearable ? 'close' : undefined)"
    >
        <span
            v-if="leadingIcon"
            class="pc-icon-input__affix pc-icon-input__affix--start"
            aria-hidden="true"
        >
            <UiIcon
                :name="leadingIcon"
                :size="20"
                class="pc-icon-input__icon pc-icon-input__icon--start"
            />
        </span>
        <input
            :id="inputId"
            class="pc-icon-input__control pcdr-input pc-input"
            :name="name || inputId"
            :type="resolvedType"
            :value="modelValue"
            :placeholder="placeholder"
            :aria-label="label || undefined"
            :aria-describedby="ariaDescribedby || undefined"
            :aria-invalid="error ? 'true' : undefined"
            :autocomplete="resolvedAutocomplete"
            :inputmode="resolvedInputmode"
            :enterkeyhint="resolvedEnterkeyhint"
            :dir="dir"
            :disabled="disabled"
            :required="required"
            :maxlength="maxlength"
            @input="onInput"
        />
        <span
            v-if="trailingIcon && !(clearable && hasValue)"
            class="pc-icon-input__affix pc-icon-input__affix--end"
            aria-hidden="true"
        >
            <UiIcon
                :name="trailingIcon"
                :size="20"
                class="pc-icon-input__icon pc-icon-input__icon--end"
            />
        </span>
        <span
            v-if="$slots.trailing || (clearable && hasValue)"
            class="pc-icon-input__affix pc-icon-input__affix--end pc-icon-input__affix--action"
        >
            <button
                v-if="clearable && hasValue"
                type="button"
                class="pc-icon-input__action"
                :aria-label="clearLabel"
                @click="clear"
            >
                <UiIcon name="close" :size="20" />
            </button>
            <slot v-else name="trailing" />
        </span>
    </div>
</template>
