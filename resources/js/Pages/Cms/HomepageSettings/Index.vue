<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import CmsDashboardLayout from '../../../Layouts/CmsDashboardLayout.vue'
import { useAdminNotifications } from '../../../composables/useAdminNotifications'
import { useI18n } from '../../../composables/useI18n'

const props = defineProps({
    locale: { type: String, default: 'ar' },
    sections: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
})

const { localPath } = useI18n()
const { confirm } = useAdminNotifications()

const canUpdate = computed(() => props.can?.update === true)
const visibleCount = computed(() => props.sections.filter((section) => section.enabled).length)

const copy = computed(() => props.locale === 'ar' ? {
    title: 'إعدادات الصفحة الرئيسية',
    subtitle: 'تحكّم مستقل في ظهور أقسام الصفحة الرئيسية من مكان واحد.',
    hint: 'إخفاء أي قسم يحفظ كل سجلاته ومحتواه؛ إظهاره يعيد العرض فوراً دون فقدان البيانات.',
    visibility: 'الظهور',
    visible: 'ظاهر',
    hidden: 'مخفي',
    content: 'المحتوى',
    records: 'سجلات',
    eligible: 'قابلة للعرض',
    shown: 'معروضة الآن',
    manage: 'إدارة المحتوى',
    status: 'الحالة',
    published: 'منشور',
    draft: 'مسودة',
    hideTitle: 'إخفاء هذا القسم؟',
    hideMessage: 'سيختفي القسم من الصفحة الرئيسية وتبقى كل سجلاته ومحتواه محفوظاً.',
    confirmHide: 'إخفاء',
    cancel: 'إلغاء',
    empty: 'لا توجد أقسام جاهزة للإدارة.',
    summary: 'من أصل',
} : {
    title: 'Homepage settings',
    subtitle: 'Control each homepage section independently from a single place.',
    hint: 'Hiding a section preserves every content record. Re-enabling it restores presentation without data loss.',
    visibility: 'Visibility',
    visible: 'Visible',
    hidden: 'Hidden',
    content: 'Content',
    records: 'Records',
    eligible: 'Eligible',
    shown: 'Shown now',
    manage: 'Manage content',
    status: 'Status',
    published: 'Published',
    draft: 'Draft',
    hideTitle: 'Hide this section?',
    hideMessage: 'The section disappears from the homepage while all of its records and content remain intact.',
    confirmHide: 'Hide',
    cancel: 'Cancel',
    empty: 'No homepage sections are ready to manage.',
    summary: 'of',
})

async function toggleSection(section, event) {
    if (! canUpdate.value) {
        return
    }

    const enabled = Boolean(event.target.checked)
    if (! enabled && ! await confirm({
        title: copy.value.hideTitle,
        message: copy.value.hideMessage,
        confirmLabel: copy.value.confirmHide,
        cancelLabel: copy.value.cancel,
        danger: true,
    })) {
        event.target.checked = true
        return
    }

    router.patch(
        localPath(`cms/content-management/sections/${section.key}/toggle`),
        { enabled },
        { preserveScroll: true },
    )
}
</script>

<template>
    <CmsDashboardLayout :title="copy.title" :subtitle="copy.subtitle" :hint="copy.hint">
        <div class="pc-stack">
            <section class="pc-card">
                <header class="pc-card__head">
                    <h2 class="pc-card__title">{{ copy.title }}</h2>
                    <span class="pc-badge pc-badge--teal">{{ visibleCount }} {{ copy.summary }} {{ sections.length }}</span>
                </header>

                <p v-if="!sections.length" class="pc-empty">{{ copy.empty }}</p>
                <div v-else class="homepage-settings">
                    <article v-for="section in sections" :key="section.key" class="homepage-settings__card">
                        <header class="homepage-settings__head">
                            <div>
                                <h3 class="pc-card__title">{{ section.name }}</h3>
                                <p class="pc-hint">
                                    <code>{{ section.key }}</code>
                                    <span>· {{ section.contentSource }}</span>
                                </p>
                            </div>
                            <label class="pc-toggle">
                                <input
                                    type="checkbox"
                                    :checked="section.enabled"
                                    :disabled="!canUpdate"
                                    :aria-label="`${copy.visibility}: ${section.name}`"
                                    @change="toggleSection(section, $event)"
                                >
                                <span>{{ section.enabled ? copy.visible : copy.hidden }}</span>
                            </label>
                        </header>

                        <dl class="homepage-settings__stats">
                            <div>
                                <dt>{{ copy.status }}</dt>
                                <dd>{{ section.status === 'published' ? copy.published : copy.draft }}</dd>
                            </div>
                            <div>
                                <dt>{{ copy.records }}</dt>
                                <dd>{{ section.recordCount ?? 0 }}</dd>
                            </div>
                            <div>
                                <dt>{{ copy.eligible }}</dt>
                                <dd>{{ section.eligibleCount ?? 0 }}</dd>
                            </div>
                            <div>
                                <dt>{{ copy.shown }}</dt>
                                <dd>{{ section.visibleCount ?? 0 }}</dd>
                            </div>
                        </dl>

                        <footer class="homepage-settings__foot">
                            <Link v-if="section.manageUrl" class="pc-btn pc-btn--secondary pc-btn--sm" :href="section.manageUrl">
                                {{ copy.manage }}
                            </Link>
                        </footer>
                    </article>
                </div>
            </section>
        </div>
    </CmsDashboardLayout>
</template>

<style scoped>
.homepage-settings {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr));
    gap: 14px;
    padding: 0 1.25rem 1.25rem;
}

.homepage-settings__card {
    display: grid;
    gap: 12px;
    padding: 14px;
    border: 1px solid var(--pcdr-id-form-border);
    border-radius: 14px;
    background: var(--pcdr-id-form-surface);
}

.homepage-settings__head,
.homepage-settings__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.homepage-settings__stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px 14px;
    margin: 0;
}

.homepage-settings__stats div {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    padding-block: 4px;
    border-block-end: 1px solid var(--pcdr-id-border-subtle);
}

.homepage-settings__stats dt,
.homepage-settings__stats dd {
    margin: 0;
    font-size: .84rem;
}

.homepage-settings__stats dt {
    color: var(--pcdr-id-form-placeholder);
}
</style>
