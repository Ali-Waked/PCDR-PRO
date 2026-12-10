<script setup>
import { ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { LANGUAGE_OPTIONS } from '../../Support/languageSwitcher'
import { CTA_STYLES } from '../../Support/headerConstants'
import ThemeToggle from './ThemeToggle.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    primary: { type: Array, default: () => [] },
    ctaItems: { type: Array, default: () => [] },
    showCompactCtas: { type: Boolean, default: false },
    locale: { type: String, default: 'ar' },
    alternateUrl: { type: Function, required: true },
    copy: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const root = ref(null)
const openGroups = ref({})

function hasChildren(item) {
    return Array.isArray(item?.children) && item.children.length > 0
}

function isGroupOpen(key) {
    return openGroups.value[key] === true
}

// Opening the drawer reveals the section matching the current route; no child
// is highlighted unless the route actually matches it.
watch(() => props.primary, (items) => {
    const activeGroup = items.find((item) => hasChildren(item) && item.active)
    openGroups.value = activeGroup ? { [activeGroup.key]: true } : {}
}, { immediate: true })

function closeMenu() {
    emit('close')
}

function toggleGroup(key) {
    const next = {}
    if (!isGroupOpen(key)) {
        next[key] = true
    }
    openGroups.value = next
}

function compactStyle(item) {
    return CTA_STYLES.includes(item?.style) ? item.style : 'default'
}

defineExpose({
    contains(target) {
        return root.value?.contains(target) ?? false
    },
})
</script>

<template>
    <nav
        ref="root"
        class="menu"
        id="menu"
        :hidden="!open"
        :aria-label="copy.menu"
    >
        <div
            v-for="(item, index) in primary"
            :key="item.key || index"
            class="mi"
            :class="{ open: hasChildren(item) && isGroupOpen(item.key), active: item.active }"
            :data-nav-key="item.key"
        >
            <button
                v-if="hasChildren(item)"
                class="mi-h"
                type="button"
                :aria-expanded="isGroupOpen(item.key) ? 'true' : 'false'"
                :aria-controls="`mobile-sub-${item.key}`"
                :aria-current="item.exactActive ? 'page' : item.active ? 'true' : undefined"
                @click="toggleGroup(item.key)"
            >
                <span>{{ item.label }}</span>
                <svg class="ico" aria-hidden="true"><use href="#i-chev" /></svg>
            </button>
            <a
                v-else-if="item.external"
                class="mi-h"
                :href="item.url"
                target="_blank"
                rel="noopener noreferrer"
                @click="closeMenu"
            >{{ item.label }}</a>
            <Link
                v-else
                class="mi-h"
                :href="item.url"
                :class="{ on: item.active }"
                :aria-current="item.exactActive ? 'page' : undefined"
                @click="closeMenu"
            >{{ item.label }}</Link>

            <ul v-if="hasChildren(item)" class="sub" :id="`mobile-sub-${item.key}`">
                <li v-for="(child, childIndex) in item.children" :key="child.key || childIndex">
                    <a
                        v-if="child.external"
                        :href="child.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="closeMenu"
                    >{{ child.label }}</a>
                    <Link
                        v-else
                        :href="child.url"
                        :class="{ on: child.active }"
                        :aria-current="child.exactActive ? 'page' : undefined"
                        :data-nav-key="child.key"
                        @click="closeMenu"
                    >{{ child.label }}</Link>
                </li>
            </ul>
        </div>

        <div v-if="showCompactCtas && ctaItems.length > 0" class="menu-ctas" data-testid="compact-header-ctas">
            <component
                :is="item.external ? 'a' : Link"
                v-for="item in ctaItems"
                :key="item.key"
                class="mi-h menu-cta"
                :class="`menu-cta--${compactStyle(item)}`"
                :href="item.url"
                :target="item.external || item.openInNewTab ? '_blank' : undefined"
                :rel="item.external || item.openInNewTab ? 'noopener noreferrer' : undefined"
                :data-nav-key="item.key"
                :data-cta-style="compactStyle(item)"
                @click="closeMenu"
            >{{ item.label }}</component>
        </div>

        <div class="menu-foot">
            <div class="mi">
                <div class="mi-h menu-theme-row">
                    <ThemeToggle :locale="locale" class="theme-toggle--mobile" />
                </div>
            </div>
            <div class="mi">
                <div class="mi-h lang-row" role="group" aria-label="Language / اللغة">
                    <a
                        v-for="option in LANGUAGE_OPTIONS"
                        :key="option.code"
                        :href="alternateUrl(option.code)"
                        :lang="option.lang"
                        :hreflang="option.lang"
                        :aria-label="`${option.label} — ${option.ariaLabel}`"
                        :aria-current="locale === option.code ? 'page' : undefined"
                        @click="closeMenu"
                    >{{ option.code === 'ar' ? copy.arabic : copy.english }}</a>
                </div>
            </div>
        </div>
    </nav>
</template>
