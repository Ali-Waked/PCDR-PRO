<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useHttp } from '@inertiajs/vue3'
import { Editor, EditorContent, Node, mergeAttributes } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import TextAlign from '@tiptap/extension-text-align'
import Placeholder from '@tiptap/extension-placeholder'
import Highlight from '@tiptap/extension-highlight'
import Image from '@tiptap/extension-image'
import Superscript from '@tiptap/extension-superscript'
import Subscript from '@tiptap/extension-subscript'
import MediaPickerModal from './MediaPickerModal.vue'
import UiIcon from '../Dashboard/UiIcon.vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    modelValue: { type: String, default: '' },
    locale: { type: String, default: 'ar' },
    placeholder: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    readOnly: { type: Boolean, default: false },
    error: { type: String, default: '' },
    id: { type: String, default: '' },
    media: { type: Array, default: () => [] },
    features: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['update:modelValue'])

const { t, localPath } = useI18n()
const editor = ref(null)
const activeDialog = ref('')
const linkUrl = ref('')
const linkError = ref('')
const imageAlt = ref('')
const videoUrl = ref('')
const videoError = ref('')
const videoBusy = ref(false)
const mediaPickerOpen = ref(false)
const editingImage = ref(false)
const selectedImageFrom = ref(null)

const videoHttp = useHttp({ url: '' })
const pickerUrl = computed(() => localPath('cms/media/picker'))
const videoEndpoint = computed(() => localPath('cms/rich-text/video'))

const enabled = computed(() => ! props.disabled && ! props.readOnly)
const direction = computed(() => (props.locale === 'ar' ? 'rtl' : 'ltr'))
const showImages = computed(() => props.features.image !== false)
const showExtras = computed(() => props.features.highlight !== false || props.features.superscript !== false || props.features.subscript !== false)

const defaults = {
    highlight: true,
    superscript: true,
    subscript: true,
    image: true,
    divider: true,
    video: true,
}

function feature(name) {
    return defaults[name] !== false && props.features[name] !== false
}

function label(key, fallback) {
    return t(`ui.editor.${key}`, fallback)
}

/**
 * Only iframes whose source has the exact shape produced by the server-side
 * video resolver are accepted. The server sanitises every stored value again,
 * so this node is an editor convenience rather than a security boundary.
 */
function isGeneratedEmbedUrl(src) {
    if (typeof src !== 'string') {
        return false
    }

    let parsed
    try {
        parsed = new URL(src)
    } catch {
        return false
    }

    if (parsed.protocol !== 'https:' || parsed.username || parsed.password || parsed.port) {
        return false
    }

    if (parsed.hostname === 'www.youtube-nocookie.com') {
        return /^\/embed\/[A-Za-z0-9_-]{11}$/.test(parsed.pathname)
    }

    if (parsed.hostname !== 'www.facebook.com' || parsed.pathname !== '/plugins/video.php') {
        return false
    }

    const href = parsed.searchParams.get('href') || ''
    return /^https:\/\/www\.facebook\.com\/watch\/\?v=\d{8,20}$/.test(href)
        && parsed.searchParams.get('show_text') === 'false'
        && parsed.searchParams.get('width') === '560'
}

/**
 * Images keep the Media Library identifier so the server can resolve the
 * current signed URL at render time instead of trusting a stale stored URL.
 */
const CmsImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            'data-media-id': {
                default: null,
                parseHTML: (element) => element.getAttribute('data-media-id'),
                renderHTML: (attributes) => attributes['data-media-id']
                    ? { 'data-media-id': String(attributes['data-media-id']) }
                    : {},
            },
        }
    },

    renderHTML({ HTMLAttributes }) {
        return ['img', mergeAttributes(this.options.HTMLAttributes, HTMLAttributes)]
    },
})

const SafeVideo = Node.create({
    name: 'safeVideo',
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,

    addAttributes() {
        return {
            src: { default: null },
            title: { default: 'External video' },
            class: { default: 'pcdr-rich-video' },
            loading: { default: 'lazy' },
            allow: { default: null },
            allowfullscreen: { default: 'true' },
            referrerpolicy: { default: 'strict-origin-when-cross-origin' },
        }
    },

    parseHTML() {
        return [{
            tag: 'iframe',
            getAttrs: (element) => {
                const src = element.getAttribute('src')
                if (! isGeneratedEmbedUrl(src)) {
                    return false
                }

                return {
                    src,
                    title: element.getAttribute('title') || 'External video',
                    class: element.getAttribute('class') || 'pcdr-rich-video',
                    loading: element.getAttribute('loading') || 'lazy',
                    allow: element.getAttribute('allow'),
                    allowfullscreen: element.getAttribute('allowfullscreen') || 'true',
                    referrerpolicy: element.getAttribute('referrerpolicy') || 'strict-origin-when-cross-origin',
                }
            },
        }]
    },

    renderHTML({ HTMLAttributes }) {
        return ['iframe', mergeAttributes(HTMLAttributes, {
            class: 'pcdr-rich-video',
            loading: 'lazy',
            allowfullscreen: 'true',
            referrerpolicy: 'strict-origin-when-cross-origin',
        })]
    },
})

function buildExtensions(placeholder) {
    return [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: {
                openOnClick: false,
                autolink: true,
                HTMLAttributes: { rel: 'noopener noreferrer nofollow' },
            },
        }),
        TextAlign.configure({
            types: ['heading', 'paragraph'],
            alignments: ['right', 'center', 'left', 'justify'],
            defaultAlignment: props.locale === 'ar' ? 'right' : 'left',
        }),
        Placeholder.configure({ placeholder: placeholder || label('placeholder', 'Start writing…') }),
        Highlight,
        Superscript,
        Subscript,
        CmsImage.configure({ allowBase64: false, HTMLAttributes: { loading: 'lazy' } }),
        SafeVideo,
    ]
}

const editorInstance = new Editor({
    content: props.modelValue || '',
    editable: enabled.value,
    editorProps: {
        attributes: {
            class: 'pc-rte__content',
            dir: direction.value,
            lang: props.locale,
            'aria-label': label('toolbar', 'Rich text editor'),
        },
    },
    extensions: buildExtensions(props.placeholder),
    onUpdate: ({ editor: instance }) => {
        emit('update:modelValue', instance.getHTML())
    },
})

editor.value = editorInstance

function syncEditorOptions() {
    editorInstance.setOptions({
        editable: enabled.value,
        editorProps: {
            attributes: {
                class: 'pc-rte__content',
                dir: direction.value,
                lang: props.locale,
                'aria-label': label('toolbar', 'Rich text editor'),
            },
        },
    })
}

watch(() => [props.locale, props.disabled, props.readOnly], syncEditorOptions)

watch(() => props.modelValue, (value) => {
    const next = value || ''
    if (next !== editorInstance.getHTML()) {
        editorInstance.commands.setContent(next, { emitUpdate: false })
    }
})

watch(() => props.placeholder, (value) => {
    editorInstance.setOptions({ extensions: buildExtensions(value) })
})

onBeforeUnmount(() => editorInstance.destroy())

function run(command) {
    if (! enabled.value) {
        return
    }
    command(editorInstance.chain().focus()).run()
}

function toggleDialog(name) {
    activeDialog.value = activeDialog.value === name ? '' : name
    linkError.value = ''
    videoError.value = ''
}

function submitLink() {
    if (! enabled.value) {
        return
    }
    const href = String(linkUrl.value || '').trim()
    if (! /^(https?:\/\/|mailto:|\/|#)/i.test(href)) {
        linkError.value = label('invalid_url', 'Enter a valid link.')
        return
    }

    const { from, to } = editorInstance.state.selection
    if (from === to) {
        editorInstance.chain().focus().insertContent(href).run()
        editorInstance.chain().focus().setTextSelection({ from, to: from + href.length }).setLink({ href }).run()
    } else {
        editorInstance.chain().focus().extendMarkRange('link').setLink({ href }).run()
    }

    activeDialog.value = ''
    linkUrl.value = ''
    linkError.value = ''
}

function imageAttributes(item) {
    return {
        src: item.url,
        alt: imageAlt.value || item.alt || item.name || '',
        'data-media-id': item.id ? String(item.id) : null,
    }
}

function insertImage(item) {
    if (! enabled.value) {
        return
    }

    if (editingImage.value && selectedImageFrom.value !== null) {
        const position = selectedImageFrom.value
        editorInstance.chain().focus().command(({ tr }) => {
            const node = tr.doc.nodeAt(position)
            if (! node || node.type.name !== 'image') {
                return false
            }

            tr.setNodeMarkup(position, undefined, { ...node.attrs, ...imageAttributes(item) })

            return true
        }).run()
    } else {
        editorInstance.chain().focus().setImage(imageAttributes(item)).run()
    }

    imageAlt.value = ''
    editingImage.value = false
    selectedImageFrom.value = null
    mediaPickerOpen.value = false
    activeDialog.value = ''
}

function openImageDialog() {
    editingImage.value = false
    selectedImageFrom.value = null
    imageAlt.value = ''
    mediaPickerOpen.value = true
}

function editSelectedImage() {
    if (! enabled.value || ! isActive('image')) {
        return
    }

    const attributes = editorInstance.getAttributes('image')
    selectedImageFrom.value = editorInstance.state.selection.from
    imageAlt.value = attributes.alt || ''
    editingImage.value = true
    mediaPickerOpen.value = true
}

function removeSelectedImage() {
    if (! enabled.value || ! isActive('image')) {
        return
    }

    editorInstance.chain().focus().deleteSelection().run()
}

async function submitVideo() {
    if (! enabled.value || videoBusy.value) {
        return
    }

    const url = String(videoUrl.value || '').trim()
    if (! /^https:\/\//i.test(url)) {
        videoError.value = label('invalid_url', 'Enter a valid video URL.')
        return
    }

    videoBusy.value = true
    videoError.value = ''

    try {
        videoHttp.url = url
        const response = await videoHttp.post(videoEndpoint.value, {
            onError: (errors) => {
                videoError.value = errors.url || errors.message || label('video_error', 'Only YouTube and Facebook videos are supported.')
            },
        })

        const embedSource = typeof response?.html === 'string'
            ? response.html.match(/<iframe[^>]*\bsrc="([^"]+)"/i)?.[1]
            : null

        if (isGeneratedEmbedUrl(embedSource)) {
            editorInstance.chain().focus().insertContent(response.html).run()
            videoUrl.value = ''
            activeDialog.value = ''
        }
    } catch {
        videoError.value = label('video_error', 'Only YouTube and Facebook videos are supported.')
    } finally {
        videoBusy.value = false
    }
}

function clearFormatting() {
    if (! enabled.value) {
        return
    }
    editorInstance.chain().focus().unsetAllMarks().clearNodes().run()
}

function isActive(name, attributes) {
    return editorInstance?.isActive(name, attributes) || false
}
</script>

<template>
    <div class="pc-rte" :class="{ 'is-disabled': !enabled, 'has-error': !!error }">
        <div v-if="enabled" class="pc-rte__toolbar" role="toolbar" :aria-label="label('toolbar', 'Formatting tools')">
            <div class="pc-rte__group">
                <button type="button" class="pc-rte__button" :title="label('undo', 'Undo')" :aria-label="label('undo', 'Undo')" :disabled="!editorInstance.can().undo()" @click="run((chain) => chain.undo())">
                    ↶
                </button>
                <button type="button" class="pc-rte__button" :title="label('redo', 'Redo')" :aria-label="label('redo', 'Redo')" :disabled="!editorInstance.can().redo()" @click="run((chain) => chain.redo())">
                    ↷
                </button>
            </div>

            <div class="pc-rte__group">
                <button type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive('paragraph') }" :title="label('paragraph', 'Paragraph')" :aria-label="label('paragraph', 'Paragraph')" @click="run((chain) => chain.setParagraph())">¶</button>
                <button v-for="level in [2, 3, 4]" :key="level" type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive('heading', { level }) }" :title="label(`heading${level}`, `Heading ${level}`)" :aria-label="label(`heading${level}`, `Heading ${level}`)" @click="run((chain) => chain.toggleHeading({ level }))">H{{ level }}</button>
            </div>

            <div class="pc-rte__group">
                <button type="button" class="pc-rte__button pc-rte__button--text is-bold" :class="{ 'is-active': isActive('bold') }" :title="label('bold', 'Bold')" :aria-label="label('bold', 'Bold')" @click="run((chain) => chain.toggleBold())">B</button>
                <button type="button" class="pc-rte__button pc-rte__button--text is-italic" :class="{ 'is-active': isActive('italic') }" :title="label('italic', 'Italic')" :aria-label="label('italic', 'Italic')" @click="run((chain) => chain.toggleItalic())">I</button>
                <button type="button" class="pc-rte__button pc-rte__button--text is-underline" :class="{ 'is-active': isActive('underline') }" :title="label('underline', 'Underline')" :aria-label="label('underline', 'Underline')" @click="run((chain) => chain.toggleUnderline())">U</button>
                <button type="button" class="pc-rte__button pc-rte__button--text is-strike" :class="{ 'is-active': isActive('strike') }" :title="label('strike', 'Strikethrough')" :aria-label="label('strike', 'Strikethrough')" @click="run((chain) => chain.toggleStrike())">S</button>
            </div>

            <div class="pc-rte__group">
                <button type="button" class="pc-rte__button" :class="{ 'is-active': isActive('bulletList') }" :title="label('bullet_list', 'Bullet list')" :aria-label="label('bullet_list', 'Bullet list')" @click="run((chain) => chain.toggleBulletList())">
                    <UiIcon name="layers" :size="15" />
                </button>
                <button type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive('orderedList') }" :title="label('ordered_list', 'Numbered list')" :aria-label="label('ordered_list', 'Numbered list')" @click="run((chain) => chain.toggleOrderedList())">1.</button>
                <button type="button" class="pc-rte__button" :class="{ 'is-active': isActive('blockquote') }" :title="label('blockquote', 'Quote')" :aria-label="label('blockquote', 'Quote')" @click="run((chain) => chain.toggleBlockquote())">
                    <UiIcon name="file" :size="15" />
                </button>
                <button v-if="feature('divider')" type="button" class="pc-rte__button pc-rte__button--text" :title="label('divider', 'Divider')" :aria-label="label('divider', 'Divider')" @click="run((chain) => chain.setHorizontalRule())">—</button>
            </div>

            <div class="pc-rte__group">
                <button v-for="align in ['right', 'center', 'left', 'justify']" :key="align" type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive({ paragraph: true }, { textAlign: align }) }" :title="label(`align_${align}`, align)" :aria-label="label(`align_${align}`, align)" @click="run((chain) => chain.setTextAlign(align))">
                    {{ { right: '↤', center: '↔', left: '↦', justify: '☰' }[align] }}
                </button>
            </div>

            <div v-if="showExtras" class="pc-rte__group">
                <button v-if="feature('highlight')" type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive('highlight') }" :title="label('highlight', 'Highlight')" :aria-label="label('highlight', 'Highlight')" @click="run((chain) => chain.toggleHighlight())">✎</button>
                <button v-if="feature('superscript')" type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive('superscript') }" :title="label('superscript', 'Superscript')" :aria-label="label('superscript', 'Superscript')" @click="run((chain) => chain.toggleSuperscript())">x²</button>
                <button v-if="feature('subscript')" type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-active': isActive('subscript') }" :title="label('subscript', 'Subscript')" :aria-label="label('subscript', 'Subscript')" @click="run((chain) => chain.toggleSubscript())">x₂</button>
            </div>

            <div class="pc-rte__group">
                <button type="button" class="pc-rte__button" :class="{ 'is-active': isActive('link'), 'is-open': activeDialog === 'link' }" :title="label('link', 'Link')" :aria-label="label('link', 'Link')" @click="toggleDialog('link')">
                    <UiIcon name="link" :size="15" />
                </button>
                <button type="button" class="pc-rte__button" :title="label('unlink', 'Remove link')" :aria-label="label('unlink', 'Remove link')" :disabled="!isActive('link')" @click="run((chain) => chain.unsetLink())">
                    <UiIcon name="close" :size="15" />
                </button>
                <button v-if="showImages" type="button" class="pc-rte__button" :class="{ 'is-open': activeDialog === 'image' }" :title="label('image', 'Insert image')" :aria-label="label('image', 'Insert image')" @click="toggleDialog('image')">
                    <UiIcon name="image" :size="15" />
                </button>
                <button v-if="feature('video')" type="button" class="pc-rte__button pc-rte__button--text" :class="{ 'is-open': activeDialog === 'video' }" :title="label('video', 'Insert video')" :aria-label="label('video', 'Insert video')" @click="toggleDialog('video')">▶</button>
                <button type="button" class="pc-rte__button" :title="label('clear', 'Clear formatting')" :aria-label="label('clear', 'Clear formatting')" @click="clearFormatting">
                    <UiIcon name="refresh" :size="15" />
                </button>
            </div>

            <div v-if="activeDialog === 'link'" class="pc-rte__dialog" role="group" :aria-label="label('link_dialog_title', 'Insert link')">
                <label class="pc-rte__dialog-field">
                    <span class="sr-only">{{ label('link_url', 'Link address') }}</span>
                    <input v-model="linkUrl" type="url" inputmode="url" :placeholder="label('link_placeholder', 'https://example.org')" @keydown.enter.prevent="submitLink">
                </label>
                <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" @click="submitLink">{{ label('insert', 'Insert') }}</button>
                <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="toggleDialog('link')">{{ label('cancel', 'Cancel') }}</button>
                <span v-if="linkError" class="pc-error" role="alert">{{ linkError }}</span>
            </div>

            <div v-if="activeDialog === 'image'" class="pc-rte__dialog pc-rte__dialog--image" role="group" :aria-label="label('image_dialog_title', 'Insert image')">
                <label class="pc-rte__dialog-field">
                    <span class="sr-only">{{ label('image_alt', 'Alternative text') }}</span>
                    <input v-model="imageAlt" type="text" :placeholder="label('image_alt_hint', 'Describe the image')">
                </label>
                <button
                    type="button"
                    class="pc-btn pc-btn--secondary pc-btn--sm"
                    :aria-expanded="mediaPickerOpen ? 'true' : 'false'"
                    @click="openImageDialog"
                >{{ editingImage ? label('replace_media', 'Replace image') : label('choose_media', 'Choose from media library') }}</button>
                <button
                    v-if="isActive('image')"
                    type="button"
                    class="pc-btn pc-btn--ghost pc-btn--sm"
                    :disabled="editingImage"
                    @click="editSelectedImage"
                >{{ label('edit_image', 'Edit image') }}</button>
                <button
                    v-if="isActive('image')"
                    type="button"
                    class="pc-btn pc-btn--ghost pc-btn--sm"
                    @click="removeSelectedImage"
                >{{ label('remove_image', 'Remove image') }}</button>
                <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="toggleDialog('image')">{{ label('cancel', 'Cancel') }}</button>
            </div>

            <div v-if="activeDialog === 'video'" class="pc-rte__dialog" role="group" :aria-label="label('video_dialog_title', 'Insert video')">
                <label class="pc-rte__dialog-field">
                    <span class="sr-only">{{ label('video_url', 'Video URL') }}</span>
                    <input
                        v-model="videoUrl"
                        type="url"
                        inputmode="url"
                        :placeholder="label('video_placeholder', 'https://www.youtube.com/watch?v=…')"
                        @keydown.enter.prevent="submitVideo"
                    >
                </label>
                <button type="button" class="pc-btn pc-btn--secondary pc-btn--sm" :disabled="videoBusy" @click="submitVideo">
                    {{ videoBusy ? label('inserting', 'Inserting…') : label('insert', 'Insert') }}
                </button>
                <button type="button" class="pc-btn pc-btn--ghost pc-btn--sm" @click="toggleDialog('video')">{{ label('cancel', 'Cancel') }}</button>
                <span v-if="videoError" class="pc-error" role="alert">{{ videoError }}</span>
            </div>
        </div>

        <div :id="id || undefined" class="pc-rte__surface" :class="{ 'is-readonly': !enabled }">
            <EditorContent :editor="editorInstance" />
        </div>
        <p v-if="error" class="pc-error" role="alert">{{ error }}</p>

        <MediaPickerModal
            :open="mediaPickerOpen"
            :url="pickerUrl"
            accept="image"
            @select="insertImage"
            @close="mediaPickerOpen = false"
        />
    </div>
</template>
