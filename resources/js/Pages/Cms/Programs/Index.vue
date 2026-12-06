<script setup>
import { computed, reactive } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    pageTitle: { type: String, default: '' },
    pageDescription: { type: String, default: '' },
    items: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ search: '', status: 'all' }) },
    can: { type: Object, default: () => ({}) },
    createUrl: { type: String, default: '' },
    section: { type: Object, default: null },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const t = (ar, en) => (isAr.value ? ar : en)

const filterForm = reactive({
    search: props.filters?.search || '',
    status: props.filters?.status || 'all',
})

const sectionForm = useForm({
    display_limit: props.section?.display_limit ?? 8,
    translations: {
        ar: {
            eyebrow: props.section?.translations?.ar?.eyebrow || '',
            title: props.section?.translations?.ar?.title || '',
        },
        en: {
            eyebrow: props.section?.translations?.en?.eyebrow || '',
            title: props.section?.translations?.en?.title || '',
        },
    },
})

function applyFilters() {
    router.get(localPath('cms/programs'), { ...filterForm }, { preserveState: true, preserveScroll: true, replace: true })
}

function destroyItem(item) {
    if (!confirm(t('حذف هذا البرنامج؟', 'Delete this program?'))) return
    router.delete(localPath(`cms/programs/${item.id}`), { preserveScroll: true })
}

function toggleStatus(item) {
    const next = item.status === 'published' ? 'draft' : 'published'
    router.post(localPath(`cms/programs/${item.id}/status`), { status: next }, { preserveScroll: true })
}

function move(item, direction) {
    const list = [...props.items]
    const idx = list.findIndex((x) => x.id === item.id)
    const swap = idx + direction
    if (idx < 0 || swap < 0 || swap >= list.length) return
    const a = list[idx]; const b = list[swap]
    const order = list.map((x, i) => {
        if (i === idx) return { id: b.id, display_order: a.order ?? i }
        if (i === swap) return { id: a.id, display_order: b.order ?? swap }
        return { id: x.id, display_order: x.order ?? i }
    })
    // normalize
    const normalized = list.map((x, i) => {
        const target = (i === idx ? b : (i === swap ? a : x))
        return { id: target.id, display_order: i + 1 }
    })
    router.post(localPath('cms/programs/reorder'), { order: normalized }, { preserveScroll: true })
}

function saveSection() {
    sectionForm.put(localPath('cms/content/programs/presentation'), { preserveScroll: true })
}
</script>

<template>
    <CmsDashboardLayout :title="pageTitle || t('البرامج','Programs')" :subtitle="pageDescription">
        <div class="pc-stack">
            <section class="pc-card">
                <header class="pc-card__head">
                    <div>
                        <h2 class="pc-card__title">{{ t('إعدادات قسم البرامج في الصفحة الرئيسية', 'Homepage programs section settings') }}</h2>
                        <p class="pc-hint">{{ t('العنوان والوسم والحد الأقصى لعدد البرامج المعروضة.', 'Eyebrow, title, and max number of programs shown.') }}</p>
                    </div>
                </header>
                <form class="pc-form" style="padding:1rem 1.25rem;display:grid;gap:12px" @submit.prevent="saveSection">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
                        <label class="pc-field"><span>{{ t('الوسم (عربي)', 'Eyebrow (AR)') }}</span><input v-model="sectionForm.translations.ar.eyebrow" class="pc-input" type="text"></label>
                        <label class="pc-field"><span>{{ t('العنوان (عربي)', 'Title (AR)') }}</span><input v-model="sectionForm.translations.ar.title" class="pc-input" type="text"></label>
                        <label class="pc-field"><span>{{ t('الوسم (إنجليزي)', 'Eyebrow (EN)') }}</span><input v-model="sectionForm.translations.en.eyebrow" class="pc-input" type="text"></label>
                        <label class="pc-field"><span>{{ t('العنوان (إنجليزي)', 'Title (EN)') }}</span><input v-model="sectionForm.translations.en.title" class="pc-input" type="text"></label>
                        <label class="pc-field"><span>{{ t('عدد البرامج المعروضة', 'Programs limit') }}</span><input v-model.number="sectionForm.display_limit" class="pc-input" type="number" min="1" max="100"></label>
                    </div>
                    <div>
                        <button class="pc-btn pc-btn--primary" type="submit" :disabled="sectionForm.processing">{{ t('حفظ الإعدادات', 'Save settings') }}</button>
                        <span v-if="sectionForm.recentlySuccessful" class="pc-hint" style="margin-inline-start:10px">{{ t('تم الحفظ', 'Saved') }}</span>
                    </div>
                </form>
            </section>

            <section class="pc-card">
                <header class="pc-card__head" style="gap:12px;flex-wrap:wrap">
                    <h2 class="pc-card__title">{{ t('البرامج', 'Programs') }}</h2>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                        <input v-model="filterForm.search" class="pc-input" type="search" :placeholder="t('بحث...', 'Search...')" @keyup.enter="applyFilters">
                        <select v-model="filterForm.status" class="pc-input" @change="applyFilters">
                            <option value="all">{{ t('الكل', 'All') }}</option>
                            <option value="published">{{ t('منشور', 'Published') }}</option>
                            <option value="draft">{{ t('مسودة', 'Draft') }}</option>
                        </select>
                        <button class="pc-btn pc-btn--secondary" type="button" @click="applyFilters">{{ t('تصفية', 'Filter') }}</button>
                        <Link v-if="can.create" class="pc-btn pc-btn--primary" :href="createUrl">{{ t('إضافة برنامج', 'Add program') }}</Link>
                    </div>
                </header>

                <div class="pc-table-wrap" style="overflow:auto">
                    <table class="pc-table" style="width:100%;border-collapse:collapse">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ t('العنوان', 'Title') }}</th>
                                <th>{{ t('المحور', 'Axis') }}</th>
                                <th>{{ t('الحالة', 'Status') }}</th>
                                <th>{{ t('اللغات', 'Locales') }}</th>
                                <th>{{ t('إجراءات', 'Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, idx) in items" :key="item.id">
                                <td>{{ item.order ?? idx + 1 }}</td>
                                <td>
                                    <strong>{{ item.title || '—' }}</strong>
                                    <div class="pc-hint" style="max-width:420px">{{ item.description || '' }}</div>
                                </td>
                                <td>{{ item.strategicPillar || '—' }}</td>
                                <td>
                                    <span class="pc-badge" :class="item.status === 'published' ? 'pc-badge--teal' : ''">{{ item.status === 'published' ? t('منشور','Published') : t('مسودة','Draft') }}</span>
                                </td>
                                <td>{{ (item.locales || []).join(', ') }}</td>
                                <td style="white-space:nowrap">
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <button v-if="can.reorder" class="pc-btn pc-btn--secondary pc-btn--sm" type="button" @click="move(item, -1)">↑</button>
                                        <button v-if="can.reorder" class="pc-btn pc-btn--secondary pc-btn--sm" type="button" @click="move(item, 1)">↓</button>
                                        <button v-if="can.publish" class="pc-btn pc-btn--secondary pc-btn--sm" type="button" @click="toggleStatus(item)">{{ item.status === 'published' ? t('إلغاء النشر','Unpublish') : t('نشر','Publish') }}</button>
                                        <Link v-if="can.update" class="pc-btn pc-btn--secondary pc-btn--sm" :href="localPath(`cms/programs/${item.id}/edit`)">{{ t('تعديل','Edit') }}</Link>
                                        <button v-if="can.delete" class="pc-btn pc-btn--secondary pc-btn--sm" type="button" @click="destroyItem(item)">{{ t('حذف','Delete') }}</button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!items.length">
                                <td colspan="6" class="pc-empty">{{ t('لا توجد برامج بعد.', 'No programs yet.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </CmsDashboardLayout>
</template>
