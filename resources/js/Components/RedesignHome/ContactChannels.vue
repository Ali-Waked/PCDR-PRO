<script setup>
import { computed, onBeforeUnmount, ref, useId } from 'vue'
import SocialPlatformIcon from './SocialPlatformIcon.vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    channels: { type: Array, default: () => [] },
    address: { type: String, default: '' },
    hours: { type: String, default: '' },
})

const { t } = useI18n()
const tooltipId = `contact-channel-tooltip-${useId()}`
const activeIndex = ref(-1)
const tooltipStyle = ref({})
let activeElement = null

const groupLabel = computed(() => t('ui.contact_channels.group', 'Contact channels'))
const activeChannel = computed(() => props.channels[activeIndex.value] ?? null)
const hasContent = computed(() => props.channels.length > 0 || Boolean(props.address) || Boolean(props.hours))

function positionTooltip() {
    if (!activeElement) {
        return
    }

    const rect = activeElement.getBoundingClientRect()
    const width = Math.min(260, Math.max(180, window.innerWidth - 24))
    const left = Math.min(Math.max(rect.left + rect.width / 2 - width / 2, 12), window.innerWidth - width - 12)
    const top = Math.max(rect.top - 8, 52)

    tooltipStyle.value = {
        left: `${left}px`,
        top: `${top}px`,
        width: `${width}px`,
    }
}

function showTooltip(channel, index, event) {
    activeIndex.value = index
    activeElement = event.currentTarget
    positionTooltip()
    window.addEventListener('scroll', positionTooltip, true)
    window.addEventListener('resize', positionTooltip)
}

function hideTooltip() {
    activeIndex.value = -1
    activeElement = null
    window.removeEventListener('scroll', positionTooltip, true)
    window.removeEventListener('resize', positionTooltip)
}

onBeforeUnmount(hideTooltip)
</script>

<template>
    <div v-if="hasContent" class="contact-channels" data-contact-channels>
        <p v-if="address" class="contact-meta" data-contact-address>
            <svg aria-hidden="true" focusable="false"><use href="#i-pin" /></svg>
            <span>{{ address }}</span>
        </p>
        <p v-if="hours" class="contact-meta" data-contact-hours>
            <svg aria-hidden="true" focusable="false"><use href="#i-clock" /></svg>
            <span>{{ hours }}</span>
        </p>

        <div v-if="channels.length" class="social" role="group" :aria-label="groupLabel">
            <a
                v-for="(channel, index) in channels"
                :key="`${channel.key}-${index}`"
                :href="channel.url"
                :aria-label="channel.label"
                :title="channel.label"
                :aria-describedby="activeIndex === index ? tooltipId : undefined"
                :target="channel.external ? '_blank' : undefined"
                :rel="channel.external ? 'noopener noreferrer' : undefined"
                class="contact-channel"
                :data-channel-key="channel.key"
                @mouseenter="showTooltip(channel, index, $event)"
                @focus="showTooltip(channel, index, $event)"
                @mouseleave="hideTooltip"
                @blur="hideTooltip"
            >
                <SocialPlatformIcon :platform="channel.icon" />
            </a>
        </div>

        <div
            v-if="activeChannel"
            :id="tooltipId"
            class="channel-tooltip"
            role="tooltip"
            :style="tooltipStyle"
            data-channel-tooltip
        >{{ activeChannel.label }}</div>
    </div>
</template>

<style scoped>
.contact-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 12px 0 0;
    color: var(--on-dark-muted);
    font-size: 14px;
    line-height: 1.5;
}

.contact-meta svg {
    width: 16px;
    height: 16px;
    flex: none;
    color: var(--on-dark-accent);
}

.channel-tooltip {
    position: fixed;
    z-index: 120;
    transform: translateY(-100%);
    pointer-events: none;
    padding: 8px 10px;
    border: 1px solid var(--sand);
    border-radius: 8px;
    background: var(--deeper);
    color: var(--on-dark);
    box-shadow: 0 8px 20px rgba(0, 0, 0, .35);
    font-size: 14px;
    line-height: 1.4;
    overflow-wrap: anywhere;
    white-space: normal;
}
</style>
