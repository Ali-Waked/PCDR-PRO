<script setup>
import { computed, ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import ContentMediaField from '../../../Components/Cms/ContentMediaField.vue'
import MediaPickerModal from '../../../Components/Cms/MediaPickerModal.vue'
import MediaVisual from '../../../Components/Cms/Media/MediaVisual.vue'
import RichTextEditor from '../../../Components/Cms/RichTextEditor.vue'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    locale: { type: String, default: 'ar' },
    section: { type: Object, required: true },
    items: { type: Array, default: () => [] },
    media: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
    organization: { type: Object, default: null },
    goals: { type: Array, default: () => [] },
    albumStatuses: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { localPath } = useI18n()
const { confirm } = useAdminNotifications()
const locales = ['ar', 'en']
const editing = ref(null)
const pickerAlbumId = ref(null)

const canUpdate = computed(() => props.can?.update === true)
const albums = computed(() => props.items
    .filter((item) => ! item.parentItemId)
    .sort((first, second) => (Number(first.sortOrder || 0) - Number(second.sortOrder || 0))))
const pickerAlbum = computed(() => albums.value.find((album) => album.id === pickerAlbumId.value) || null)
const pickerUrl = computed(() => localPath('cms/media/picker'))
const editorialBase = computed(() => localPath('cms/editorial/albums'))
const statuses = computed(() => props.albumStatuses.length
    ? props.albumStatuses
    : ['upcoming', 'ongoing', 'completed', 'archived'])

function text(item, field, fallback = '') {
    const value = item?.translations?.[props.locale]?.[field]
    return value === null || value === undefined || value === '' ? fallback : String(value)
}

function imageVisual(image) {
    if (image.media && typeof image.media === 'object') {
        return image.media
    }

    const option = props.media.find((item) => Number(item.id) === Number(image.mediaId))
    if (option) {
        return { ...option, mime: 'image/jpeg' }
    }

    return {
        id: image.mediaId,
        name: text(image, 'title', `#${image.mediaId}`),
        mime: 'image/jpeg',
        accessUrl: image.mediaUrl,
    }
}

const copy = computed(() => props.locale === 'ar' ? {
    title: props.section.name,
    subtitle: 'أنشئ ألبومات واربط صورها من مكتبة الوسائط المشتركة دون نسخ الملفات أو حذفها.',
    hint: 'فصل صورة من ألبوم يزيل الارتباط فقط؛ تبقى الصورة في مكتبة الوسائط.',
    add: 'ألبوم جديد',
    edit: 'تعديل الألبوم',
    cancelEdit: 'إلغاء التعديل',
    save: 'حفظ الألبوم',
    titleField: 'عنوان الألبوم',
    keyField: 'معرّف الرابط',
    captionField: 'وصف الألبوم',
    shortField: 'وصف قصير',
    dateField: 'تاريخ الفعالية',
    statusField: 'حالة الألبوم',
    bodyField: 'نص الألبوم',
    statuses: {
        upcoming: 'قادم', ongoing: 'جارٍ', completed: 'مكتمل', archived: 'مؤرشف',
    },
    media: 'صورة الغلاف',
    sort: 'الترتيب',
    visibility: 'ظهور الألبوم',
    records: 'الألبومات',
    images: 'الصور',
    addImages: 'إضافة صور',
    detach: 'فصل الصورة',
    cover: 'تعيين كغلاف',
    currentCover: 'الغلاف الحالي',
    view: 'عرض الألبوم',
    empty: 'لا توجد ألبومات بعد.',
    emptyImages: 'لا توجد صور مرتبطة بهذا الألبوم.',
    hideTitle: 'إخفاء هذا الألبوم؟',
    hideMessage: 'سيختفي الألبوم من الموقع العام وتبقى صوره وبياناته محفوظة.',
    delete: 'حذف الألبوم',
    deleteTitle: 'حذف هذا الألبوم؟',
    deleteMessage: 'سيتم حذف الألبوم وارتباطات صوره فقط. تبقى الملفات في مكتبة الوسائط.',
    confirmDelete: 'حذف',
    detachTitle: 'فصل الصورة من الألبوم؟',
    detachMessage: 'سيتم فصل الصورة عن هذا الألبوم فقط. لن تُحذف من مكتبة الوسائط.',
    confirmHide: 'إخفاء',
    confirmDetach: 'فصل',
    cancel: 'إلغاء',
    moveUp: 'تحريك للأعلى',
    moveDown: 'تحريك للأسفل',
    imageCount: 'عدد الصور',
    mediaLabels: {
        select: 'اختيار غلاف', change: 'تغيير الغلاف', remove: 'إزالة',
        title: 'مكتبة الوسائط', insert: 'إدراج', empty: 'لا توجد صور', close: 'إغلاق',
    },
} : {
    title: props.section.name,
    subtitle: 'Create albums and link images from the shared media library without copying or deleting files.',
    hint: 'Detaching an image only removes the link; the media record stays in the library.',
    add: 'New album',
    edit: 'Edit album',
    cancelEdit: 'Cancel edit',
    save: 'Save album',
    titleField: 'Album title',
    keyField: 'URL key',
    captionField: 'Album caption',
    shortField: 'Short description',
    dateField: 'Event date',
    statusField: 'Album status',
    bodyField: 'Album text',
    statuses: {
        upcoming: 'Upcoming', ongoing: 'Ongoing', completed: 'Completed', archived: 'Archived',
    },
    media: 'Cover image',
    sort: 'Order',
    visibility: 'Album visibility',
    records: 'Albums',
    images: 'Images',
    addImages: 'Add images',
    detach: 'Detach image',
    cover: 'Set as cover',
    currentCover: 'Current cover',
    view: 'View album',
    empty: 'No albums yet.',
    emptyImages: 'No images linked to this album.',
    hideTitle: 'Hide this album?',
    hideMessage: 'The album disappears from the public site while its images and data stay intact.',
    delete: 'Delete album',
    deleteTitle: 'Delete this album?',
    deleteMessage: 'Only the album and its image links are deleted. Files stay in the media library.',
    confirmDelete: 'Delete',
    detachTitle: 'Detach this image?',
    detachMessage: 'The image will be removed from this album only. It will not be deleted from the media library.',
    confirmHide: 'Hide',
    confirmDetach: 'Detach',
    cancel: 'Cancel',
    moveUp: 'Move up',
    moveDown: 'Move down',
    imageCount: 'Images',
    mediaLabels: {
        select: 'Choose cover', change: 'Change cover', remove: 'Remove',
        title: 'Media library', insert: 'Insert', empty: 'No images', close: 'Close',
    },
})

function emptyTranslation() {
    return { title: '', caption: '', summary: '', date_label: '', body: '' }
}

function emptyForm() {
    return {
        item_key: '',
        item_type: 'inline',
        media_id: '',
        event_date: '',
        album_status: 'upcoming',
        is_published: true,
        sort_order: albums.value.length,
        translations: { ar: emptyTranslation(), en: emptyTranslation() },
    }
}

const form = useForm(emptyForm())

function formValues(album = null) {
    return {
        item_key: album?.itemKey ?? '',
        item_type: 'inline',
        media_id: album?.mediaId ?? '',
        event_date: album?.eventDate ?? '',
        album_status: album?.albumStatus ?? 'upcoming',
        is_published: album ? album.enabled !== false : true,
        sort_order: album?.sortOrder ?? albums.value.length,
        translations: {
            ar: { ...emptyTranslation(), ...(album?.translations?.ar ?? {}) },
            en: { ...emptyTranslation(), ...(album?.translations?.en ?? {}) },
        },
    }
}

function setFormValues(values) {
    form.assign(values)
    form.defaults(values)
    form.reset()
}

function editAlbum(album) {
    editing.value = album.id
    setFormValues(formValues(album))
}

function cancelEdit() {
    editing.value = null
    setFormValues(emptyForm())
}

function submitAlbum() {
    const base = editorialBase.value
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (! editing.value) {
                cancelEdit()
            }
        },
    }

    if (editing.value !== null) {
        form.put(`${base}/${editing.value}`, options)
    } else {
        form.post(base, options)
    }
}

function imagesFor(albumId) {
    return props.items
        .filter((item) => Number(item.parentItemId) === Number(albumId))
        .sort((first, second) => (Number(first.sortOrder || 0) - Number(second.sortOrder || 0)))
}

function selectedFor(album) {
    return imagesFor(album.id).map((image) => ({
        id: image.mediaId,
        name: image.media?.name || text(image, 'title')
            || text(image, 'caption') || `#${image.mediaId}`,
        url: image.mediaUrl || image.media?.url,
    })).filter((item) => item.id)
}

function attachImages(album) {
    if (! canUpdate.value || ! pickerAlbum.value) {
        return
    }

    const mediaIds = selectedFor(pickerAlbum.value).map((item) => Number(item.id))
    if (! mediaIds.length) {
        return
    }

    router.post(`${editorialBase.value}/${pickerAlbum.value.id}/images`, {
        media_ids: mediaIds,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            pickerAlbumId.value = null
        },
    })
}

function setCover(album, image) {
    if (! canUpdate.value || ! image.mediaId) {
        return
    }

    router.put(`${editorialBase.value}/${album.id}`, {
        ...formValues(album),
        media_id: image.mediaId,
    }, { preserveScroll: true })
}

async function detachImage(album, image) {
    if (! canUpdate.value || ! await confirm({
        title: copy.value.detachTitle,
        message: copy.value.detachMessage,
        confirmLabel: copy.value.confirmDetach,
        cancelLabel: copy.value.cancel,
        danger: true,
    })) {
        return
    }

    router.delete(`${editorialBase.value}/${album.id}/${image.id}`, { preserveScroll: true })
}

async function deleteAlbum(album) {
    if (! canUpdate.value || ! await confirm({
        title: copy.value.deleteTitle,
        message: copy.value.deleteMessage,
        confirmLabel: copy.value.confirmDelete,
        cancelLabel: copy.value.cancel,
        danger: true,
    })) {
        return
    }

    if (editing.value === album.id) {
        cancelEdit()
    }

    router.delete(`${editorialBase.value}/${album.id}`, { preserveScroll: true })
}

async function toggleAlbum(album, event) {
    const enabled = Boolean(event.target.checked)

    if (! enabled && ! await confirm({
        title: copy.value.hideTitle,
        message: copy.value.hideMessage,
        confirmLabel: copy.value.confirmHide,
        cancelLabel: copy.value.cancel,
        danger: true,
    })) {
        event.target.checked = ! enabled
        return
    }

    router.patch(`${editorialBase.value}/${album.id}/toggle`, { enabled }, { preserveScroll: true })
}

function toggleImage(album, image, event) {
    if (! canUpdate.value) {
        return
    }

    router.patch(`${editorialBase.value}/${album.id}/${image.id}/toggle`, {
        enabled: Boolean(event.target.checked),
    }, { preserveScroll: true })
}

function moveImage(album, index, direction) {
    const images = imagesFor(album.id)
    const target = index + direction
    if (target < 0 || target >= images.length || ! canUpdate.value) {
        return
    }

    const order = images.map((image, position) => ({
        id: image.id,
        sort_order: position === index
            ? images[target].sortOrder
            : position === target
                ? (image.sortOrder === images[target].sortOrder ? images[index].sortOrder : image.sortOrder)
                : image.sortOrder,
    }))

    router.post(`${editorialBase.value}/reorder`, { order }, { preserveScroll: true })
}

function albumHref(album) {
    return album.itemKey ? localPath(`media/albums/${album.itemKey}`) : ''
}

function statusLabel(status) {
    return copy.value.statuses[status] || status || ''
}
</script>

<template>
    <CmsDashboardLayout :title="copy.title" :subtitle="copy.subtitle" :hint="copy.hint">
        <div class="pc-stack">
            <section class="pc-card">
                <header class="pc-card__head">
                    <h2 class="pc-card__title">{{ editing === null ? copy.add : copy.edit }}</h2>
                    <span v-if="form.isDirty" class="pc-hint" role="status">—</span>
                    <button v-if="editing !== null" class="pc-btn pc-btn--ghost pc-btn--sm" type="button" @click="cancelEdit">
                        {{ copy.cancelEdit }}
                    </button>
                </header>
                <form class="pc-form-grid" @submit.prevent="submitAlbum">
                    <label class="pc-field">
                        <span>{{ copy.keyField }}</span>
                        <input v-model="form.item_key" type="text" maxlength="64">
                        <small v-if="form.errors.item_key" class="pc-error">{{ form.errors.item_key }}</small>
                    </label>
                    <label class="pc-field">
                        <span>{{ copy.dateField }}</span>
                        <input v-model="form.event_date" type="date">
                        <small v-if="form.errors.event_date" class="pc-error">{{ form.errors.event_date }}</small>
                    </label>
                    <label class="pc-field">
                        <span>{{ copy.statusField }}</span>
                        <select v-model="form.album_status">
                            <option v-for="status in statuses" :key="status" :value="status">
                                {{ statusLabel(status) }}
                            </option>
                        </select>
                        <small v-if="form.errors.album_status" class="pc-error">{{ form.errors.album_status }}</small>
                    </label>
                    <label class="pc-field">
                        <span>{{ copy.sort }}</span>
                        <input v-model.number="form.sort_order" type="number" min="0" max="999">
                    </label>
                    <label class="pc-check">
                        <input v-model="form.is_published" type="checkbox">
                        <span>{{ copy.visibility }}</span>
                    </label>
                    <div v-for="code in locales" :key="code" class="pc-fieldset">
                        <span class="pc-eyebrow">{{ code.toUpperCase() }}</span>
                        <label class="pc-field">
                            <span>{{ copy.titleField }}</span>
                            <input v-model="form.translations[code].title" type="text" maxlength="255">
                        </label>
                        <label class="pc-field">
                            <span>{{ copy.captionField }}</span>
                            <input v-model="form.translations[code].caption" type="text" maxlength="500">
                        </label>
                        <label class="pc-field">
                            <span>{{ copy.shortField }}</span>
                            <textarea v-model="form.translations[code].summary" rows="2" maxlength="2000" />
                        </label>
                        <label class="pc-field">
                            <span>{{ copy.dateField }}</span>
                            <input v-model="form.translations[code].date_label" type="text" maxlength="64">
                        </label>
                        <label class="pc-field">
                            <span>{{ copy.bodyField }}</span>
                            <RichTextEditor
                                v-model="form.translations[code].body"
                                :locale="code"
                                :media="media"
                                :placeholder="copy.bodyField"
                                :error="form.errors[`translations.${code}.body`] || ''"
                            />
                        </label>
                    </div>
                    <ContentMediaField
                        v-model="form.media_id"
                        :label="copy.media"
                        :options="media"
                        :labels="copy.mediaLabels"
                    />
                    <small v-if="form.errors.media_id" class="pc-error">{{ form.errors.media_id }}</small>
                    <div class="pc-form-actions">
                        <button class="pc-btn pc-btn--primary" type="submit" :disabled="!canUpdate || form.processing">
                            {{ copy.save }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="pc-card">
                <header class="pc-card__head"><h2 class="pc-card__title">{{ copy.records }} ({{ albums.length }})</h2></header>
                <p v-if="!albums.length" class="pc-empty">{{ copy.empty }}</p>
                <div v-else class="pc-stack">
                    <article v-for="album in albums" :key="album.id" class="pc-fieldset album-editor">
                        <header class="pc-card__head">
                            <div>
                                <h3 class="pc-card__title">{{ text(album, 'title') || text(album, 'caption') || `#${album.id}` }}</h3>
                                <p class="pc-hint">
                                    <code>{{ album.itemKey }}</code>
                                    <span v-if="album.eventDate">· {{ album.eventDate }}</span>
                                    <span v-if="text(album, 'date_label')">· {{ text(album, 'date_label') }}</span>
                                    <span v-if="album.albumStatus">· {{ statusLabel(album.albumStatus) }}</span>
                                    <span>· {{ copy.imageCount }} {{ imagesFor(album.id).length }}</span>
                                </p>
                            </div>
                            <div class="pc-row-actions">
                                <Link v-if="albumHref(album)" class="pc-btn pc-btn--ghost pc-btn--sm" :href="albumHref(album)">{{ copy.view }}</Link>
                                <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" :disabled="!canUpdate" @click="editAlbum(album)">{{ copy.edit }}</button>
                                <button type="button" class="pc-btn pc-btn--danger pc-btn--sm" :disabled="!canUpdate" @click="deleteAlbum(album)">{{ copy.delete }}</button>
                            </div>
                        </header>

                        <div class="album-editor__images">
                            <div v-for="(image, index) in imagesFor(album.id)" :key="image.id" class="album-editor__image">
                                <span class="pc-content-media__visual">
                                    <MediaVisual :item="imageVisual(image)" :src="image.mediaUrl" variant="list" />
                                </span>
                                <div>
                                    <strong>{{ text(image, 'title') || text(image, 'caption') || image.media?.name || `#${image.id}` }}</strong>
                                    <span v-if="Number(album.mediaId) === Number(image.mediaId)" class="pc-badge pc-badge--teal">{{ copy.currentCover }}</span>
                                </div>
                                <div class="pc-row-actions">
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--xs" :disabled="!canUpdate || index === 0" :aria-label="copy.moveUp" @click="moveImage(album, index, -1)">↑</button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--xs" :disabled="!canUpdate || index === imagesFor(album.id).length - 1" :aria-label="copy.moveDown" @click="moveImage(album, index, 1)">↓</button>
                                    <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" :disabled="!canUpdate" @click="setCover(album, image)">{{ copy.cover }}</button>
                                    <label class="pc-toggle">
                                        <input type="checkbox" :checked="image.enabled" :disabled="!canUpdate" @change="toggleImage(album, image, $event)">
                                        <span>{{ image.enabled ? copy.visibility : copy.cancel }}</span>
                                    </label>
                                    <button type="button" class="pc-btn pc-btn--danger pc-btn--sm" :disabled="!canUpdate" @click="detachImage(album, image)">{{ copy.detach }}</button>
                                </div>
                            </div>
                            <p v-if="!imagesFor(album.id).length" class="pc-empty">{{ copy.emptyImages }}</p>
                        </div>

                        <footer class="pc-row-actions">
                            <label class="pc-toggle">
                                <input type="checkbox" :checked="album.enabled" :disabled="!canUpdate" @change="toggleAlbum(album, $event)">
                                <span>{{ album.enabled ? copy.visibility : copy.cancel }}</span>
                            </label>
                            <button
                                type="button"
                                class="pc-btn pc-btn--primary pc-btn--sm"
                                :disabled="!canUpdate"
                                :aria-expanded="pickerAlbumId === album.id ? 'true' : 'false'"
                                @click="pickerAlbumId = album.id"
                            >{{ copy.addImages }}</button>
                        </footer>
                    </article>
                </div>
            </section>
        </div>

        <MediaPickerModal
            :open="!!pickerAlbum"
            :url="pickerUrl"
            :album-id="pickerAlbum?.id || null"
            multiple
            accept="image"
            :selected="pickerAlbum ? selectedFor(pickerAlbum) : []"
            @confirm="attachImages"
            @close="pickerAlbumId = null"
        />
    </CmsDashboardLayout>
</template>

<style scoped>
.album-editor__images {
    display: grid;
    gap: 8px;
}

.album-editor__image {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px;
    border: 1px solid rgba(62, 81, 114, 0.16);
    border-radius: 12px;
}

.album-editor__image > div:first-of-type {
    display: grid;
    gap: 4px;
    min-width: 0;
}
</style>
