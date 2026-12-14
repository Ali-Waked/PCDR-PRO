<script setup>
import { computed, useId } from 'vue'
import ModalShell from './ModalShell.vue'
import UiIcon from './UiIcon.vue'
import { useAdminNotifications } from '../../composables/useAdminNotifications'

const { confirmation, closeConfirmation, acceptConfirmation, labels } = useAdminNotifications()
const visible = computed(() => confirmation.open)
const generatedId = useId()
const titleId = `pc-admin-confirm-title-${generatedId}`
const messageId = `pc-admin-confirm-message-${generatedId}`
</script>

<template>
    <ModalShell
        :open="visible"
        :busy="confirmation.busy"
        role="alertdialog"
        :labelledby="titleId"
        :describedby="confirmation.message ? messageId : ''"
        :panel-class="['pc-modal pc-modal--confirm', { 'pc-modal--danger': confirmation.danger }]"
        initial-focus=".pc-modal__foot .pc-btn"
        :close-on-backdrop="!confirmation.busy"
        @close="closeConfirmation(false)"
    >
        <div class="pc-modal__head">
            <div class="pc-confirm__heading">
                <span class="pc-confirm__icon" aria-hidden="true">
                    <UiIcon :name="confirmation.danger ? 'trash' : 'alert'" :size="18" />
                </span>
                <h2 :id="titleId" class="pc-modal__title">{{ confirmation.title }}</h2>
            </div>
            <button
                type="button"
                class="pc-icon-button"
                :aria-label="confirmation.cancelLabel"
                :disabled="confirmation.busy"
                @click="closeConfirmation(false)"
            >
                <UiIcon name="close" :size="16" />
            </button>
        </div>
        <div class="pc-modal__body">
            <p v-if="confirmation.message" :id="messageId" class="pc-page-subtitle">{{ confirmation.message }}</p>
        </div>
        <div class="pc-modal__foot">
            <button type="button" class="pc-btn pc-btn--secondary" :disabled="confirmation.busy" @click="closeConfirmation(false)">
                {{ confirmation.cancelLabel }}
            </button>
            <button
                type="button"
                class="pc-btn"
                :class="confirmation.danger ? 'pc-btn--danger' : 'pc-btn--primary'"
                :disabled="confirmation.busy"
                :aria-busy="confirmation.busy ? 'true' : 'false'"
                @click="acceptConfirmation"
            >
                <span v-if="confirmation.busy" class="pc-toast__spinner" aria-hidden="true" />
                {{ confirmation.busy ? labels.confirmLoading : confirmation.confirmLabel }}
            </button>
        </div>
    </ModalShell>
</template>
