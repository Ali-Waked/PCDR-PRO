<script setup>
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Button from '../Ui/Button.vue'
import Alert from '../Ui/Alert.vue'
import FormSection from './FormSection.vue'
import UiIcon from './UiIcon.vue'
import ImageCropUpload from '../Forms/ImageCropUpload.vue'
import { useLocale } from '../../Composables/useLocale.js'
import { useAdminNotifications } from '../../composables/useAdminNotifications'

const props = defineProps({
    avatarUrl: { type: String, default: '' },
    name: { type: String, default: '' },
})

const { t, localePath } = useLocale()
const { confirmDelete, finishConfirmation } = useAdminNotifications()

const selectedFile = ref(null)
const localError = ref('')
const notice = ref('')

const upload = useForm({ avatar: null })
const remove = useForm({})

const errorText = computed(() => localError.value || upload.errors.avatar || remove.errors.avatar || '')

function onCropped(file) {
    selectedFile.value = file
    upload.avatar = file
    localError.value = ''
    notice.value = ''
}

function onCleared() {
    selectedFile.value = null
    upload.avatar = null
}

function submitUpload() {
    if (! selectedFile.value) {
        return
    }

    notice.value = ''
    upload.post(localePath('/dashboard/profile/avatar'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            notice.value = String(t('account_profile.avatar_uploaded') || '')
            upload.reset('avatar')
            selectedFile.value = null
        },
    })
}

async function removeAvatar() {
    const label = String(t('account_profile.remove_photo') || '')
    const accepted = await confirmDelete(label, {
        title: label,
        message: String(t('account_profile.confirm_remove_avatar') || ''),
    })
    if (! accepted) {
        return
    }

    notice.value = ''
    remove.delete(localePath('/dashboard/profile/avatar'), {
        preserveScroll: true,
        onSuccess: () => {
            notice.value = String(t('account_profile.avatar_removed') || '')
            selectedFile.value = null
        },
        onFinish: finishConfirmation,
    })
}
</script>

<template>
    <div class="pc-stack">
        <Alert v-if="errorText" type="error" :message="errorText" />
        <Alert v-else-if="notice" type="success" :message="notice" />

        <FormSection :title="t('account_profile.profile_photo')">
            <div class="pc-stack" style="gap: 14px">
                <ImageCropUpload
                    :label="t('account_profile.profile_photo')"
                    :preview-url="props.avatarUrl"
                    :model-value="selectedFile"
                    circle
                    :aspect-ratio="1"
                    :output-width="512"
                    :output-height="512"
                    :max-size-mb="2"
                    :disabled="upload.processing"
                    @cropped="onCropped"
                    @cleared="onCleared"
                    @error="localError = $event"
                />

                <div class="pc-table__actions" style="padding: 0; border: 0">
                    <Button
                        variant="accent"
                        :disabled="!selectedFile"
                        :processing="upload.processing"
                        @click="submitUpload"
                    >
                        <UiIcon name="upload" :size="15" />
                        {{ t('account_profile.upload_photo') }}
                    </Button>
                    <Button
                        v-if="props.avatarUrl"
                        variant="destructive"
                        :processing="remove.processing"
                        @click="removeAvatar"
                    >
                        <UiIcon name="trash" :size="15" />
                        {{ t('account_profile.remove_photo') }}
                    </Button>
                </div>
            </div>
        </FormSection>
    </div>
</template>
