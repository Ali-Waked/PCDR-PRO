<script setup>
import { computed, ref, watch } from 'vue'
import { useHttp } from '@inertiajs/vue3'
import UiIcon from '../Dashboard/UiIcon.vue'
import MediaVisual from './Media/MediaVisual.vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    open: { type: Boolean, default: false },
    url: { type: String, required: true },
    multiple: { type: Boolean, default: false },
    accept: { type: String, default: 'image' },
    selected: { type: Array, default: () => [] },
    max: { type: Number, default: 24 },
    albumId: { type: [Number, String], default: null },
})

const emit = defineEmits(['close', 'select', 'confirm'])

const { t, isRtl } = useI18n()
const pickerHttp = useHttp({
    q: '',
    type: '',
    sort: 'newest',
    per_page: 12,
    page: 1,
    album_id: '',
    album_filter: 'all',
})
const records = ref([])
const meta = ref({ currentPage: 1, lastPage: 1, total: 0 })
const loading = ref(false)
const failed = ref(false)
const checkedItems = ref([])

const checked = computed(() => checkedItems.value.map((item) => Number(item.id)))

const labels = computed(() => (isRtl.value ? {
    title: 'مكتبة الوسائط',
    search: 'ابحث باسم الملف أو الوصف',
    type: 'النوع',
    sort: 'الترتيب',
    images: 'الصور',
    documents: 'المستندات',
    newest: 'الأحدث',
    oldest: 'الأقدم',
    name: 'الاسم',
    empty: 'لا توجد وسائط مطابقة.',
    error: 'تعذّر تحميل مكتبة الوسائط. حاول مرة أخرى.',
    previous: 'السابق',
    next: 'التالي',
    cancel: 'إلغاء',
    insert: 'إدراج المحدد',
    selected: 'محدد',
    loading: 'جارٍ التحميل…',
    gallery: 'الألبوم',
    allMedia: 'كل الوسائط',
    attached: 'المرفقة بالألبوم',
    available: 'غير مرفقة',
} : {
    title: 'Media library',
    search: 'Search by file name or caption',
    type: 'Type',
    sort: 'Sort',
    images: 'Images',
    documents: 'Documents',
    newest: 'Newest',
    oldest: 'Oldest',
    name: 'Name',
    empty: 'No media matches your search.',
    error: 'The media library could not be loaded. Please try again.',
    previous: 'Previous',
    next: 'Next',
    cancel: 'Cancel',
    insert: 'Insert selected',
    selected: 'Selected',
    loading: 'Loading…',
    gallery: 'Gallery',
    allMedia: 'All media',
    attached: 'Attached to album',
    available: 'Not attached',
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
    pickerHttp.type = props.accept === 'document' ? 'document' : ''
    pickerHttp.album_id = props.albumId || ''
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
    <div v-if="open" class="pc-media-picker" role="dialog" aria-modal="true" :aria-label="labels.title" data-cms-media-picker>
        <div class="pc-media-picker__backdrop" @click="close"></div>
        <div class="pc-media-picker__panel">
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
                <select v-if="accept !== 'document'" v-model="pickerHttp.type" :aria-label="labels.type">
                    <option value="">{{ labels.images }}</option>
                    <option value="document">{{ labels.documents }}</option>
                </select>
                <select v-if="albumId" v-model="pickerHttp.album_filter" :aria-label="labels.gallery">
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
        </div>
    </div>
</template>

<style scoped>
.pc-media-picker { position: fixed; inset: 0; z-index: 90; display: grid; place-items: center; padding: 1rem; }
.pc-media-picker__backdrop { position: absolute; inset: 0; background: rgba(8, 16, 30, 0.68); }
.pc-media-picker__panel { position: relative; width: min(960px, 100%); max-height: min(86vh, 760px); overflow: auto; background: #fff; border-radius: 18px; box-shadow: 0 28px 80px rgba(8, 16, 30, 0.32); }
.pc-media-picker__head, .pc-media-picker__foot { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; }
.pc-media-picker__filters { display: flex; gap: .75rem; padding: 0 1.25rem 1rem; }
.pc-media-picker__filters input, .pc-media-picker__filters select { min-width: 0; padding: .55rem .7rem; border: 1px solid rgba(62, 81, 114, .24); border-radius: 10px; }
.pc-media-picker__filters input { flex: 1; }
.pc-media-picker__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: .75rem; padding: 0 1.25rem 1rem; }
.pc-media-picker__item { display: grid; gap: .4rem; padding: .5rem; border: 2px solid transparent; border-radius: 12px; background: #f7f8fb; cursor: pointer; text-align: start; }
.pc-media-picker__item.is-selected { border-color: #71BCB7; background: #eef9f7; }
.pc-media-picker__item:disabled { opacity: .5; cursor: not-allowed; }
.pc-media-picker__name { font-size: .8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pc-media-picker__pages, .pc-media-picker__actions { display: flex; align-items: center; gap: .5rem; }
</style>
