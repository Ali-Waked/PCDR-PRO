<script setup>
/**
 * Compatibility wrapper: dozens of public pages still import this component.
 * The real implementation lives in Components/Public/SiteHeader.vue so the
 * desktop and mobile header share one menu payload and one state machine.
 */
import SiteHeader from '../Public/SiteHeader.vue'

defineProps({
    brandUrl: { type: String, default: '' },
    anchorBase: { type: String, default: '' },
    partnersUrl: { type: String, default: '' },
})
</script>

<template>
    <SiteHeader
        :brand-url="brandUrl"
        :anchor-base="anchorBase"
        :partners-url="partnersUrl"
    />
</template>
