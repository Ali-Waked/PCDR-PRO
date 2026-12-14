<script setup>
import { computed } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AuthLayout from '../../Layouts/AuthLayout.vue'
import AuthAlert from '../../Components/Auth/AuthAlert.vue'
import AuthHeader from '../../Components/Auth/AuthHeader.vue'
import Button from '../../Components/Ui/Button.vue'
import PasswordInput from '../../Components/Auth/PasswordInput.vue'
import TextField from '../../Components/Ui/TextField.vue'
import { useI18n } from '../../composables/useI18n'
import { useLocale } from '../../Composables/useLocale'

defineOptions({ layout: AuthLayout })

defineProps({
    bootstrapHint: { type: Boolean, default: false },
})

const { t, localPath } = useI18n()
const { t: tAuth } = useLocale()
const page = usePage()
const flash = computed(() => page.props.flash ?? {})

const form = useForm({
    email: '',
    password: '',
})

function submit() {
    form.post(localPath('cms/login'), {
        preserveScroll: true,
        onError: () => form.reset('password'),
    })
}

function handleFocusIn(event) {
    const target = event.target
    if (!(target instanceof HTMLElement)) return
    if (!target.matches('input, textarea, select')) return

    window.setTimeout(() => {
        target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' })
    }, 250)
}
</script>

<template>
    <div>
        <Head :title="t('cms_login')" />
        <AuthHeader :title="t('cms_login')" :subtitle="t('cms_auth_note')" />
        <AuthAlert :message="flash.error" tone="error" />

        <form class="pc-stack" novalidate @submit.prevent="submit" @focusin="handleFocusIn">
            <TextField
                v-model="form.email"
                name="email"
                :label="t('ui.email')"
                type="email"
                autocomplete="username"
                inputmode="email"
                dir="ltr"
                required
                :error="form.errors.email"
            />
            <PasswordInput
                v-model="form.password"
                name="password"
                :label="t('cms_password')"
                :show-label="tAuth('auth.show_password')"
                :hide-label="tAuth('auth.hide_password')"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />

            <p v-if="bootstrapHint" class="pc-hint pc-auth__hint">{{ t('cms_login_hint') }}</p>

            <div class="pc-auth__actions">
                <Button type="submit" variant="accent" class="pc-auth__submit" :processing="form.processing">
                    {{ t('cms_login') }}
                </Button>

                <Link :href="localPath()" class="pc-auth__back-link">
                    <svg class="pc-auth__back-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M12.5 4.5 7 10l5.5 5.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M7.5 10H16" stroke-linecap="round" />
                    </svg>
                    <span>{{ t('back_home') }}</span>
                </Link>
            </div>
        </form>
    </div>
</template>
