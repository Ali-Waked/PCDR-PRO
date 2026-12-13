<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import CmsPagination from '../../../Components/Dashboard/CmsPagination.vue'
import CmsStatusBadge from '../../../Components/Dashboard/CmsStatusBadge.vue'
import MediaPickerModal from '../../../Components/Cms/MediaPickerModal.vue'
import ImagePlaceholder from '../../../Components/Media/ImagePlaceholder.vue'
import SelectionControl from '../../../Components/Selection/SelectionControl.vue'
import UiIcon from '../../../Components/Dashboard/UiIcon.vue'
import IconInput from '../../../Components/Ui/IconInput.vue'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    locale: { type: String, default: 'ar' },
    albums: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ search: '' }) },
    statuses: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    formats: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({ view: true, create: false, update: false, delete: false, publish: false }) },
})

const { t, localPath, formatDate } = useI18n()
const { confirmDelete, finishConfirmation } = useAdminNotifications()

const basePath = computed(() => localPath('cms/gallery'))
const pickerUrl = computed(() => localPath('cms/media/picker'))
const searchTerm = ref(props.filters?.search ?? '')
const navigating = ref(false)
const editorOpen = ref(false)
const editingId = ref(null)
const pickerOpen = ref(false)
let searchTimer = null
let stopStart = null
let stopFinish = null

const form = useForm({
    translations: {
        ar: { title: '', short_description: '' },
        en: { title: '', short_description: '' },
    },
    event_date: '',
    status: 'draft',
    category: 'community_support',
    media_format: 'photo',
    display_order: 0,
    images: [],
    cover_media_id: null,
})

form.transform((data) => ({
    ...data,
    images: data.images.map((image) => Number(image.mediaId ?? image.id)),
    cover_media_id: Number(data.cover_media_id ?? 0),
}))

const hasFilters = computed(() => searchTerm.value.trim() !== '')
const filtered = computed(() => String(props.filters?.search ?? '').trim() !== '')
const editorTitle = computed(() => editingId.value ? t('ui.gallery_edit_album') : t('ui.gallery_new_album'))
const canEdit = computed(() => props.can?.update !== false)
const canCreate = computed(() => props.can?.create !== false)
const canDelete = computed(() => props.can?.delete !== false)
const canPublish = computed(() => props.can?.publish !== false)
const imageItems = computed(() => (Array.isArray(form.images) ? form.images : []))
const statusOptions = computed(() => [
    { value: 'draft', label: t('ui.gallery_draft') },
    { value: 'published', label: t('ui.gallery_published') },
])
const categoryOptions = computed(() => (Array.isArray(props.categories) ? props.categories : []))
const formatOptions = computed(() => (Array.isArray(props.formats) ? props.formats : []))

function translationFor(album, field) {
    return album?.translations?.[props.locale]?.[field]
        || album?.translations?.en?.[field]
        || album?.translations?.ar?.[field]
        || ''
}

function countLabel(album) {
    return String(t('ui.gallery_image_count', ':count photos')).replaceAll(':count', String(album.imageCount ?? 0))
}

function statusLabel(status) {
    return t(status === 'published' ? 'ui.gallery_published' : 'ui.gallery_draft', status)
}

function clearForm() {
    form.translations = {
        ar: { title: '', short_description: '' },
        en: { title: '', short_description: '' },
    }
    form.event_date = ''
    form.status = 'draft'
    form.category = 'community_support'
    form.media_format = 'photo'
    form.display_order = 0
    form.images = []
    form.cover_media_id = null
    form.clearErrors()
}

function openCreate() {
    if (!canCreate.value) {
        return
    }

    clearForm()
    editingId.value = null
    editorOpen.value = true
}

function openEditor(album) {
    if (!canEdit.value) {
        return
    }

    clearForm()
    editingId.value = album.id
    form.translations = {
        ar: { ...(album.translations?.ar ?? {}) },
        en: { ...(album.translations?.en ?? {}) },
    }
    form.event_date = album.eventDate || ''
    form.status = album.status === 'published' ? 'published' : 'draft'
    form.category = album.category || 'community_support'
    form.media_format = album.mediaFormat || 'photo'
    form.display_order = Number(album.displayOrder || 0)

    const images = Array.isArray(album.images) ? album.images : []
    form.images = images.map((image) => ({
        id: Number(image.mediaId),
        mediaId: Number(image.mediaId),
        name: image.name || `#${image.mediaId}`,
        url: image.url || '',
    }))
    form.cover_media_id = Number(album.coverMediaId || form.images[0]?.mediaId || 0)
    editorOpen.value = true
}

function hasUnsavedChanges() {
    return form.isDirty
}

function closeEditor(force = false) {
    if (!force && hasUnsavedChanges() && !window.confirm(t('ui.gallery_unsaved_confirm', 'You have unsaved changes. Close without saving?'))) {
        return
    }

    editorOpen.value = false
    editingId.value = null
    pickerOpen.value = false
    clearForm()
}

function onEditorKeydown(event) {
    if (event.key === 'Escape' && editorOpen.value && !pickerOpen.value) {
        event.preventDefault()
        closeEditor()
    }
}

function submit() {
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => closeEditor(),
    }

    if (editingId.value !== null) {
        form.put(`${basePath.value}/${editingId.value}`, options)
        return
    }

    form.post(basePath.value, options)
}

function applyFilters(resetPage = true) {
    window.clearTimeout(searchTimer)

    const query = {}
    const search = searchTerm.value.trim()
    if (search !== '') {
        query.q = search
    }
    if (!resetPage && Number(props.pagination?.currentPage ?? 1) > 1) {
        query.page = Number(props.pagination.currentPage)
    }

    router.get(basePath.value, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function queueSearch() {
    window.clearTimeout(searchTimer)
    searchTimer = window.setTimeout(() => applyFilters(true), 350)
}

function clearFilters() {
    searchTerm.value = ''
    applyFilters(true)
}

function moveImage(index, direction) {
    const target = index + direction
    if (target < 0 || target >= form.images.length) {
        return
    }

    const reordered = [...form.images]
    ;[reordered[index], reordered[target]] = [reordered[target], reordered[index]]
    form.images = reordered
}

function removeImage(index) {
    const removed = form.images[index]
    form.images = form.images.filter((_, itemIndex) => itemIndex !== index)

    if (Number(form.cover_media_id) === Number(removed?.mediaId)) {
        form.cover_media_id = Number(form.images[0]?.mediaId || 0)
    }
}

function addSelectedMedia(items) {
    const existing = new Set(form.images.map((image) => Number(image.mediaId)))

    items.forEach((item) => {
        const mediaId = Number(item.id)
        if (!mediaId || existing.has(mediaId)) {
            return
        }

        existing.add(mediaId)
        form.images.push({
            id: mediaId,
            mediaId,
            name: item.name || item.fileName || `#${mediaId}`,
            url: item.previewUrl || item.url || '',
        })
    })

    if (! form.cover_media_id && form.images.length > 0) {
        form.cover_media_id = Number(form.images[0].mediaId)
    }
}

async function toggleStatus(album) {
    if (!canPublish.value) {
        return
    }

    router.patch(`${basePath.value}/${album.id}/status`, {
        status: album.status === 'published' ? 'draft' : 'published',
    }, {
        preserveScroll: true,
        preserveState: true,
    })
}

async function remove(album) {
    if (!canDelete.value || ! (await confirmDelete(translationFor(album, 'title'), {
        message: t('ui.gallery_delete_confirm'),
    }))) {
        return
    }

    router.delete(`${basePath.value}/${album.id}`, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => finishConfirmation(),
    })
}

watch(() => props.filters?.search, (value) => {
    searchTerm.value = value ?? ''
})

function focusEditor() {
    window.requestAnimationFrame(() => {
        document.querySelector('[data-gallery-dialog] input, [data-gallery-dialog] textarea, [data-gallery-dialog] button')?.focus?.()
    })
}

watch(editorOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : ''
    if (open) {
        focusEditor()
    }
})

onMounted(() => {
    stopStart = router.on('start', () => { navigating.value = true })
    stopFinish = router.on('finish', () => { navigating.value = false })
    window.addEventListener('keydown', onEditorKeydown)
})

onBeforeUnmount(() => {
    window.clearTimeout(searchTimer)
    stopStart?.()
    stopFinish?.()
    window.removeEventListener('keydown', onEditorKeydown)
    document.body.style.overflow = ''
})
</script>

<template>
    <CmsDashboardLayout
        :title="t('ui.gallery_title')"
        :subtitle="t('ui.gallery_subtitle')"
        :eyebrow="t('ui.gallery')"
    >
        <div class="pc-stack pcdr-enter">
            <section class="pc-card" aria-labelledby="gallery-list-title">
                <div class="pc-card__head">
                    <div>
                        <h2 id="gallery-list-title" class="pc-card__title">{{ t('ui.gallery') }}</h2>
                        <p class="pc-card__subtitle">{{ pagination.total ?? albums.length }} {{ t('ui.gallery_album_information') }}</p>
                    </div>
                    <button
                        v-if="canCreate"
                        type="button"
                        class="pc-btn pc-btn--primary"
                        :disabled="navigating"
                        @click="openCreate"
                    >
                        <UiIcon name="plus" :size="16" />
                        {{ t('ui.gallery_new_album') }}
                    </button>
                </div>

                <div class="pc-card__body pc-stack">
                    <div class="pc-media-filters">
                        <IconInput
                            class="pc-field"
                            v-model="searchTerm"
                            leading-icon="search"
                            search
                            clearable
                            :label="t('ui.gallery_search')"
                            :placeholder="t('ui.gallery_search_placeholder')"
                            :disabled="navigating"
                            @input="queueSearch"
                        />
                        <button
                            type="button"
                            class="pc-btn pc-btn--ghost pc-btn--sm"
                            :disabled="!hasFilters || navigating"
                            @click="clearFilters"
                        >{{ t('ui.gallery_clear_search') }}</button>
                    </div>

                    <p v-if="navigating && !albums.length" class="pc-empty" role="status">{{ t('ui.gallery_loading') }}</p>
                    <div v-else-if="!albums.length" class="pc-empty" role="status">
                        <h3>{{ filtered ? t('ui.gallery_no_results_title') : t('ui.gallery_empty_title') }}</h3>
                        <p>{{ filtered ? t('ui.gallery_no_results_message') : t('ui.gallery_empty_message') }}</p>
                    </div>

                    <div v-else class="gallery-list">
                        <article v-for="album in albums" :key="album.id" class="gallery-list__item">
                            <img
                                v-if="album.coverUrl"
                                class="gallery-list__cover"
                                :src="album.coverUrl"
                                :alt="translationFor(album, 'title')"
                                loading="lazy"
                            >
                            <ImagePlaceholder
                                v-else
                                class="gallery-list__cover gallery-list__cover--empty"
                                compact
                                :watermark="false"
                            />

                            <div class="gallery-list__body">
                                <div class="gallery-list__heading">
                                    <h3>{{ translationFor(album, 'title') || album.slug }}</h3>
                                    <CmsStatusBadge :status="album.status" :label="statusLabel(album.status)" />
                                </div>
                                <p class="pc-hint">{{ translationFor(album, 'short_description') }}</p>
                                <p class="gallery-list__meta">
                                    <span v-if="album.eventDate">{{ formatDate(album.eventDate) }}</span>
                                    <span>{{ countLabel(album) }}</span>
                                    <span v-if="album.categoryLabel">{{ album.categoryLabel }}</span>
                                    <span v-if="album.formatLabel">{{ album.formatLabel }}</span>
                                    <span v-if="album.coverMediaId">{{ t('ui.gallery_cover_badge') }} #{{ album.coverMediaId }}</span>
                                </p>
                            </div>

                            <div class="gallery-list__actions">
                                <button
                                    v-if="canEdit"
                                    type="button"
                                    class="pc-btn pc-btn--secondary pc-btn--sm"
                                    @click="openEditor(album)"
                                >{{ t('ui.gallery_edit') }}</button>
                                <button
                                    v-if="canPublish"
                                    type="button"
                                    class="pc-btn pc-btn--ghost pc-btn--sm"
                                    :disabled="navigating"
                                    @click="toggleStatus(album)"
                                >{{ album.status === 'published' ? t('ui.gallery_unpublish') : t('ui.gallery_publish') }}</button>
                                <button
                                    v-if="canDelete"
                                    type="button"
                                    class="pc-btn pc-btn--ghost pc-btn--sm"
                                    @click="remove(album)"
                                >{{ t('ui.gallery_delete') }}</button>
                            </div>
                        </article>
                    </div>

                    <CmsPagination :pagination="pagination" />
                </div>
            </section>

            <div v-if="editorOpen" class="pc-dialog" role="dialog" aria-modal="true" aria-labelledby="gallery-editor-title" data-gallery-dialog>
                <div class="pc-dialog__backdrop" @click="closeEditor()" />
                <section class="pc-card gallery-editor pc-dialog__panel">
                    <div class="pc-card__head">
                        <div>
                            <h2 id="gallery-editor-title" class="pc-card__title">{{ editorTitle }}</h2>
                            <p class="pc-card__subtitle">{{ t('ui.gallery_public_images_hint') }}</p>
                        </div>
                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="closeEditor()">
                            <UiIcon name="close" :size="16" />
                            <span class="sr-only">{{ t('ui.gallery_cancel') }}</span>
                        </button>
                    </div>

                    <form class="pc-card__body pc-stack" @submit.prevent="submit">
                        <p v-if="Object.keys(form.errors).length" class="pc-error" role="alert">
                            {{ t('ui.gallery_validation_error') }}
                        </p>

                        <div class="pc-form-grid pc-form-grid--2">
                            <label class="pc-field">
                                <span>{{ t('ui.gallery_arabic_title') }}</span>
                                <input v-model="form.translations.ar.title" type="text" maxlength="255" required>
                                <small v-if="form.errors['translations.ar.title']" class="pc-error">{{ form.errors['translations.ar.title'] }}</small>
                            </label>
                            <label class="pc-field">
                                <span>{{ t('ui.gallery_english_title') }}</span>
                                <input v-model="form.translations.en.title" type="text" maxlength="255" required>
                                <small v-if="form.errors['translations.en.title']" class="pc-error">{{ form.errors['translations.en.title'] }}</small>
                            </label>
                            <label class="pc-field pc-field--full">
                                <span>{{ t('ui.gallery_arabic_description') }}</span>
                                <textarea v-model="form.translations.ar.short_description" rows="3" maxlength="500" required />
                                <small class="pc-field__hint">{{ t('ui.gallery_image_order_hint') }}</small>
                                <small v-if="form.errors['translations.ar.short_description']" class="pc-error">{{ form.errors['translations.ar.short_description'] }}</small>
                            </label>
                            <label class="pc-field pc-field--full">
                                <span>{{ t('ui.gallery_english_description') }}</span>
                                <textarea v-model="form.translations.en.short_description" rows="3" maxlength="500" required />
                                <small v-if="form.errors['translations.en.short_description']" class="pc-error">{{ form.errors['translations.en.short_description'] }}</small>
                            </label>
                            <label class="pc-field">
                                <span>{{ t('ui.gallery_event_date') }}</span>
                                <input v-model="form.event_date" type="date" required>
                                <small class="pc-field__hint">{{ t('ui.gallery_event_date_hint') }}</small>
                                <small v-if="form.errors.event_date" class="pc-error">{{ form.errors.event_date }}</small>
                            </label>
                            <div class="pc-field">
                                <SelectionControl
                                    v-model="form.status"
                                    :label="t('ui.gallery_publication')"
                                    :options="statusOptions"
                                    :error="form.errors.status || ''"
                                    :searchable="false"
                                />
                            </div>
                            <div class="pc-field">
                                <SelectionControl
                                    v-model="form.category"
                                    :label="t('ui.gallery_category')"
                                    :options="categoryOptions"
                                    :error="form.errors.category || ''"
                                    :searchable="categoryOptions.length > 6"
                                />
                            </div>
                            <div class="pc-field">
                                <SelectionControl
                                    v-model="form.media_format"
                                    :label="t('ui.gallery_media_format')"
                                    :options="formatOptions"
                                    :error="form.errors.media_format || ''"
                                    :searchable="false"
                                />
                            </div>
                            <label class="pc-field">
                                <span>{{ t('ui.gallery_display_order') }}</span>
                                <input v-model.number="form.display_order" type="number" min="0" step="1">
                                <small v-if="form.errors.display_order" class="pc-error">{{ form.errors.display_order }}</small>
                            </label>
                        </div>

                        <div class="gallery-editor__images">
                            <div class="gallery-editor__head">
                                <h3>{{ t('ui.gallery_album_images') }}</h3>
                                <button
                                    v-if="canEdit || canCreate"
                                    type="button"
                                    class="pc-btn pc-btn--secondary pc-btn--sm"
                                    @click="pickerOpen = true"
                                >{{ t('ui.gallery_select_images') }}</button>
                            </div>

                            <p v-if="!imageItems.length" class="pc-empty">{{ t('ui.gallery_no_images') }}</p>
                            <ul v-else class="gallery-editor__image-list">
                                <li v-for="(image, index) in imageItems" :key="image.mediaId" class="gallery-editor__image">
                                    <img v-if="image.url" :src="image.url" :alt="image.name" loading="lazy">
                                    <span class="gallery-editor__order">{{ index + 1 }}</span>
                                    <span class="gallery-editor__name">{{ image.name }}</span>
                                    <span v-if="Number(form.cover_media_id) === Number(image.mediaId)" class="pc-badge pc-badge--teal">
                                        {{ t('ui.gallery_cover_badge') }}
                                    </span>
                                    <div class="gallery-editor__image-actions">
                                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.gallery_move_up')" :disabled="index === 0" @click="moveImage(index, -1)">↑</button>
                                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.gallery_move_down')" :disabled="index === imageItems.length - 1" @click="moveImage(index, 1)">↓</button>
                                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :disabled="Number(form.cover_media_id) === Number(image.mediaId)" @click="form.cover_media_id = Number(image.mediaId)">{{ t('ui.gallery_make_cover') }}</button>
                                        <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :aria-label="t('ui.gallery_remove_image')" @click="removeImage(index)">×</button>
                                    </div>
                                </li>
                            </ul>
                            <p class="pc-field__hint">{{ t('ui.gallery_cover_hint') }}</p>
                            <small v-if="form.errors.images" class="pc-error">{{ form.errors.images }}</small>
                            <small v-if="form.errors.cover_media_id" class="pc-error">{{ form.errors.cover_media_id }}</small>
                        </div>

                        <div class="gallery-editor__actions">
                            <button type="button" class="pc-btn pc-btn--ghost" @click="closeEditor()">{{ t('ui.gallery_cancel') }}</button>
                            <button type="submit" class="pc-btn pc-btn--primary" :disabled="form.processing">
                                {{ form.processing ? (editingId ? t('ui.gallery_updating') : t('ui.gallery_creating')) : t('ui.gallery_save') }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>

        <MediaPickerModal
            :open="pickerOpen"
            :url="pickerUrl"
            multiple
            accept="image"
            image-only
            :max="50"
            :selected="imageItems"
            :gallery-album-id="editingId"
            @close="pickerOpen = false"
            @confirm="addSelectedMedia"
        />
    </CmsDashboardLayout>
</template>

<style scoped>
.gallery-list { display: grid; gap: 12px; }
.gallery-list__item { display: grid; grid-template-columns: 96px minmax(0, 1fr) auto; gap: 16px; align-items: center; padding: 12px; border: 1px solid var(--line); border-radius: 14px; background: var(--surface, var(--pcdr-id-form-surface)); }
.gallery-list__cover { width: 96px; height: 72px; border-radius: 10px; object-fit: cover; background: var(--stage, #16233e); }
.gallery-list__cover--empty { display: block; }
.gallery-list__body { min-width: 0; }
.gallery-list__heading { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.gallery-list__heading h3 { margin: 0; font-size: 1rem; }
.gallery-list__meta { display: flex; flex-wrap: wrap; gap: 10px; margin: 6px 0 0; color: var(--muted, var(--pcdr-id-form-placeholder)); font-size: .82rem; }
.gallery-list__actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 6px; }
.gallery-editor__images { padding: 16px; border: 1px solid var(--line); border-radius: 14px; }
.gallery-editor__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-block-end: 12px; }
.gallery-editor__head h3 { margin: 0; }
.gallery-editor__image-list { display: grid; gap: 8px; margin: 0 0 8px; padding: 0; list-style: none; }
.gallery-editor__image { display: flex; align-items: center; gap: 10px; padding: 8px; border-radius: 10px; background: var(--surface-soft, var(--pcdr-id-form-surface-hover)); }
.gallery-editor__image img { width: 64px; height: 48px; border-radius: 8px; object-fit: cover; }
.gallery-editor__order { display: grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; background: var(--sand, var(--pcdr-id-form-sand-soft)); font-weight: 700; }
.gallery-editor__name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.gallery-editor__image-actions { display: flex; flex-wrap: wrap; gap: 4px; }
.gallery-editor__actions { display: flex; justify-content: flex-end; gap: 8px; }
.pc-dialog { position: fixed; inset: 0; z-index: 1200; display: grid; place-items: center; padding: 16px; }
.pc-dialog__backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.45); }
.pc-dialog__panel { position: relative; width: min(100%, 960px); max-height: calc(100dvh - 32px); overflow: auto; margin: 0; }

@media (max-width: 760px) {
    .gallery-list__item { grid-template-columns: 64px minmax(0, 1fr); }
    .gallery-list__cover { width: 64px; height: 56px; }
    .gallery-list__actions { grid-column: 1 / -1; justify-content: flex-start; }
    .pc-dialog { padding: 8px; }
    .pc-dialog__panel { max-height: calc(100dvh - 16px); }
}
</style>
