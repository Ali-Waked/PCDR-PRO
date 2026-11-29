<script setup>
import ProStandalonePage from '../../../Components/RedesignHome/ProStandalonePage.vue'

defineProps({
    page: { type: Object, required: true },
    meta: { type: Object, default: null },
})
</script>

<template>
    <ProStandalonePage :page="page" :meta="meta" compact />
</template>
