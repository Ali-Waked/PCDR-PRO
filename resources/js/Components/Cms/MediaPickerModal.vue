<script setup>
import { computed, ref, watch } from 'vue'
import { useHttp } from '@inertiajs/vue3'
import UiIcon from '../Dashboard/UiIcon.vue'
import MediaVisual from './Media/MediaVisual.vue'
import ModalShell from '../Dashboard/ModalShell.vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    open: { type: Boolean, default: false },
    url: { type: String, required: true },
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: 'image' },
    selected: { type: Array, default: () => [] },
    max: { type: Number, default: 24 },
    albumId: { type: [Number, String], default: null },
    galleryAlbumId: { type: [Number, String], default: null },
    imageOnly: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'select', 'confirm'])

const { t } = useI18n()
const pickerHttp = useHttp({
    q: '',
    type: '',
    sort: 'newest',
    per_page: 12,
    page: 1,
    album_id: '',
    album_filter: 'all',
    gallery_album_id: '',
})
const records = ref([])
const meta = ref({ currentPage: 1, lastPage: 1, total: 0 })
const loading = ref(false)
const failed = ref(false)
const checkedItems = ref([])

const checked = computed(() => checkedItems.value.map((item) => Number(item.id)))

const labels = computed(() => ({
    title: t('ui.gallery_picker_title', 'Media library'),
    search: t('ui.gallery_picker_search', 'Search by file name or caption'),
    type: t('ui.gallery_picker_type', 'Type'),
    sort: t('ui.gallery_picker_sort', 'Sort'),
    images: t('ui.gallery_picker_images', 'Images'),
    documents: t('ui.gallery_picker_documents', 'Documents'),
    newest: t('ui.gallery_picker_newest', 'Newest'),
    oldest: t('ui.gallery_picker_oldest', 'Oldest'),
    name: t('ui.gallery_picker_name', 'Name'),
    empty: t('ui.gallery_picker_empty', 'No media matches your search.'),
    error: t('ui.gallery_picker_error', 'The media library could not be loaded. Please try again.'),
    previous: t('ui.gallery_picker_previous', 'Previous'),
    next: t('ui.gallery_picker_next', 'Next'),
    cancel: t('ui.gallery_picker_cancel', 'Cancel'),
    insert: t('ui.gallery_picker_insert', 'Insert selected'),
    selected: t('ui.gallery_picker_selected', 'selected'),
    loading: t('ui.gallery_picker_loading', 'Loading…'),
    gallery: t('ui.gallery_picker_album', 'Album'),
    allMedia: t('ui.gallery_picker_all', 'All media'),
    attached: t('ui.gallery_picker_attached', 'In this album'),
    available: t('ui.gallery_picker_available', 'Not in this album'),
}))

const type = computed(() => (props.accept === 'document' ? 'document' : pickerHttp.type || ''))

watch(() => props.open, (open) => {
    if (!open) {
        return
    }

    checkedItems.value = props.selected
        .map((item) => (typeof item === 'object' && item !== null
            ? item
            : { id: Number(item), name: `#${item}` }))
        .filter((item) => Number(item.id) > 0)
    pickerHttp.type = props.accept === 'document'
        ? 'document'
        : ((props.galleryAlbumId || props.imageOnly) ? 'image' : '')
    pickerHttp.album_id = props.galleryAlbumId ? '' : (props.albumId || '')
    pickerHttp.gallery_album_id = props.galleryAlbumId || ''
    pickerHttp.album_filter = 'all'
    load()
})

watch(() => pickerHttp.q, () => {
    pickerHttp.page = 1
    load()
})

watch(() => [pickerHttp.type, pickerHttp.sort, pickerHttp.page, pickerHttp.album_filter], () => load())

async function load() {
    if (!props.open) {
        return
    }

    loading.value = true
    failed.value = false

    try {
        const response = await pickerHttp.get(props.url)
        records.value = Array.isArray(response.data) ? response.data : []
        meta.value = response.meta || { currentPage: 1, lastPage: 1, total: 0 }
    } catch {
        records.value = []
        failed.value = true
    } finally {
        loading.value = false
    }
}

function isChecked(item) {
    return checked.value.includes(Number(item.id))
}

function toggle(item) {
    if (!props.multiple) {
        emit('select', item)
        emit('close')
        return
    }

    const id = Number(item.id)
    if (isChecked(item)) {
        checkedItems.value = checkedItems.value.filter((selected) => Number(selected.id) !== id)
        return
    }

    if (props.max > 0 && checkedItems.value.length >= props.max) {
        return
    }

    checkedItems.value = [...checkedItems.value, item]
}

function confirmSelection() {
    emit('confirm', checkedItems.value)
    emit('close')
}

function close() {
    emit('close')
}
</script>

<template>
    <ModalShell
        :open="open"
        :aria-label="labels.title"
        backdrop-class="pc-media-picker"
        panel-class="pc-media-picker__panel"
        initial-focus="input[type=search]"
        @close="close"
    >
        <header class="pc-media-picker__head">
            <div>
                <h2 class="pc-card__title">{{ labels.title }}</h2>
                <p class="pc-hint">{{ meta.total }} {{ labels.selected }}</p>
            </div>
            <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="labels.cancel" @click="close">
                <UiIcon name="close" :size="16" />
            </button>
        </header>

            <div class="pc-media-picker__filters">
                <input v-model="pickerHttp.q" type="search" :placeholder="labels.search" :aria-label="labels.search">
                <select v-if="accept !== 'document' && !galleryAlbumId && !imageOnly" v-model="pickerHttp.type" :aria-label="labels.type">
                    <option value="">{{ labels.images }}</option>
                    <option value="document">{{ labels.documents }}</option>
                </select>
                <select v-if="albumId || galleryAlbumId" v-model="pickerHttp.album_filter" :aria-label="labels.gallery">
                    <option value="all">{{ labels.allMedia }}</option>
                    <option value="attached">{{ labels.attached }}</option>
                    <option value="available">{{ labels.available }}</option>
                </select>
                <select v-model="pickerHttp.sort" :aria-label="labels.sort">
                    <option value="newest">{{ labels.newest }}</option>
                    <option value="oldest">{{ labels.oldest }}</option>
                    <option value="name">{{ labels.name }}</option>
                </select>
            </div>

            <div v-if="loading" class="pc-empty" role="status">{{ labels.loading }}</div>
            <p v-else-if="failed" class="pc-error" role="alert">{{ labels.error }}</p>
            <div v-else-if="records.length" class="pc-media-picker__grid">
                <button
                    v-for="item in records"
                    :key="item.id"
                    type="button"
                    class="pc-media-picker__item"
                    :class="{ 'is-selected': isChecked(item) }"
                    :aria-pressed="isChecked(item) ? 'true' : 'false'"
                    :disabled="multiple && max > 0 && !isChecked(item) && checkedItems.length >= max"
                    @click="toggle(item)"
                >
                    <span class="pc-media-cover">
                        <MediaVisual :item="item" :src="item.previewUrl || item.url" variant="list" />
                    </span>
                    <span class="pc-media-picker__name">{{ item.name }}</span>
                    <span v-if="isChecked(item)" class="pc-badge pc-badge--teal">{{ labels.selected }}</span>
                </button>
            </div>
            <p v-else class="pc-empty">{{ labels.empty }}</p>

            <footer class="pc-media-picker__foot">
                <div class="pc-media-picker__pages">
                    <button
                        type="button"
                        class="pc-btn pc-btn--ghost pc-btn--sm"
                        :disabled="meta.currentPage <= 1"
                        @click="pickerHttp.page = Math.max(1, meta.currentPage - 1)"
                    >{{ labels.previous }}</button>
                    <span>{{ meta.currentPage }} / {{ Math.max(1, meta.lastPage) }}</span>
                    <button
                        type="button"
                        class="pc-btn pc-btn--ghost pc-btn--sm"
                        :disabled="meta.currentPage >= meta.lastPage"
                        @click="pickerHttp.page = meta.currentPage + 1"
                    >{{ labels.next }}</button>
                </div>
                <div class="pc-media-picker__actions">
                    <button type="button" class="pc-btn pc-btn--ghost" @click="close">{{ labels.cancel }}</button>
                    <button
                        v-if="multiple"
                        type="button"
                        class="pc-btn pc-btn--primary"
                        :disabled="!checked.length"
                        @click="confirmSelection"
                    >{{ labels.insert }}</button>
                </div>
            </footer>
    </ModalShell>
</template>

<style scoped>
.pc-media-picker {
    position: fixed;
    inset: 0;
    z-index: 1400;
    display: grid;
    place-items: center;
    padding: max(12px, env(safe-area-inset-top, 0px)) max(12px, env(safe-area-inset-right, 0px))
        max(12px, env(safe-area-inset-bottom, 0px)) max(12px, env(safe-area-inset-left, 0px));
    background: var(--pcdr-id-surface-scrim);
}
.pc-media-picker__panel { position: relative; width: min(960px, 100%); max-height: min(86vh, 760px); overflow: auto; background: var(--pcdr-id-surface-modal); border-radius: 18px; box-shadow: var(--pcdr-id-shadow-lg); }
.pc-media-picker__head, .pc-media-picker__foot { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; }
.pc-media-picker__filters { display: flex; gap: .75rem; padding: 0 1.25rem 1rem; }
.pc-media-picker__filters input, .pc-media-picker__filters select { min-width: 0; padding: .55rem .7rem; border: 1px solid var(--pcdr-id-form-border); border-radius: 10px; }
.pc-media-picker__filters input { flex: 1; }
.pc-media-picker__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .75rem; padding: 0 1.25rem 1rem; }
.pc-media-picker__item { display: grid; gap: .4rem; padding: .5rem; border: 2px solid transparent; border-radius: 12px; background: var(--pcdr-id-form-surface-hover); cursor: pointer; text-align: start; }
.pc-media-picker__item.is-selected { border-color: var(--pcdr-id-form-selected); background: var(--pcdr-id-form-accent-soft); }
.pc-media-picker__item:disabled { opacity: .5; cursor: not-allowed; }
.pc-media-picker__name { font-size: .8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pc-media-picker__pages, .pc-media-picker__actions { display: flex; align-items: center; gap: .5rem; }
@media (max-width: 640px) {
    .pc-media-picker { padding: 0; }
    .pc-media-picker__panel { inline-size: 100%; block-size: 100dvh; max-block-size: 100dvh; border-radius: 0; }
    .pc-media-picker__filters { flex-wrap: wrap; }
    .pc-media-picker__foot { flex-wrap: wrap; align-items: stretch; }
    .pc-media-picker__head { padding-block-start: calc(1rem + env(safe-area-inset-top, 0px)); }
    .pc-media-picker__foot { padding-block-end: calc(1rem + env(safe-area-inset-bottom, 0px)); }
}
</style>
