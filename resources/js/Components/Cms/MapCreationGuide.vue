<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import UiIcon from '../Dashboard/UiIcon.vue'
import { useI18n } from '../../composables/useI18n'

const props = defineProps({
    path: { type: String, default: 'cms/maps' },
    defaultOpen: { type: Boolean, default: false },
})

const { locale, localPath } = useI18n()
const isAr = computed(() => locale.value === 'ar')
const tr = (ar, en) => (isAr.value ? ar : en)

const open = ref(props.defaultOpen)
const active = ref(0)

const steps = computed(() => [
    {
        title: tr('اختر نوع الخريطة وطريقة العرض', 'Choose the map type and publication mode'),
        text: tr(
            'حدد نوع الخريطة (تدخلات، مناطق متضررة، خدمات، مشروعات...) ثم اختر طريقة العرض: تفاعلية عبر GeoJSON، أو ثابتة بصورة/PDF، أو تفاعلية مع مرفقات.',
            'Pick a map type (intervention, affected areas, services, projects…) then choose how it is published: interactive GeoJSON, static image/PDF, or interactive with attachments.',
        ),
        tip: tr('طريقة العرض تحدد الحقول المطلوبة قبل النشر.', 'The publication mode decides which fields are required before publishing.'),
    },
    {
        title: tr('أضف العنوان والوصف بالعربية والإنجليزية', 'Add the Arabic and English title and description'),
        text: tr(
            'العنوان العربي إلزامي، والعنوان الإنجليزي موصى به. يُستخدم العنوان في القائمة العامة وفي نتائج البحث، لذا اجعله واضحاً ومحدداً.',
            'The Arabic title is required and the English title is recommended. The title is used in the public list and search results, so keep it clear and specific.',
        ),
    },
    {
        title: tr('اربط الطبقات أو الملف الثابت', 'Attach the layers or the static file'),
        text: tr(
            'للخرائط التفاعلية: تُعرض الطبقات المعتمدة المرفقة بالخريطة بعد مراجعة السلامة والخصوصية. للخرائط الثابتة: ارفع الصورة أو ملف PDF من المكتبة الإعلامية ثم اختره في حقل الخريطة الثابتة.',
            'For interactive maps: the approved layers attached to the map are shown after the safety and privacy review. For static maps: upload the image or PDF in the Media Library, then pick it in the static map field.',
        ),
        tip: tr('طبقة غير منشورة أو بلا GeoJSON لن تظهر في المعاينة التفاعلية.', 'A layer that is unpublished or has no GeoJSON will not appear in the interactive preview.'),
    },
    {
        title: tr('أضف المرفقات الداعمة (اختياري)', 'Add supporting attachments (optional)'),
        text: tr(
            'يمكنك إرفاق صور أو ملفات PDF أو مستندات داعمة. تُرتَّب المرفقات كما تظهر في الصفحة العامة، ويمكن سحبها أو إعادة ترتيبها قبل الحفظ.',
            'You can attach images, PDFs or supporting documents. Attachments are ordered the way they appear on the public page and can be reordered before saving.',
        ),
    },
    {
        title: tr('أكمل المصدر وتاريخ البيانات وحالة التحقق', 'Complete the source, data date, and verification status'),
        text: tr(
            'أضف اسم المصدر وتاريخ جمع البيانات. اختر حالة التحقق بدقة، وفعّل خيار «بيانات تجريبية» فقط عندما تكون البيانات توضيحية وليست ميدانية.',
            'Add the source name and data collection date. Pick the verification status accurately, and enable the “demo data” flag only when the data is illustrative and not field data.',
        ),
    },
    {
        title: tr('راجع السلامة والخصوصية ثم انشر', 'Review safety and privacy, then publish'),
        text: tr(
            'قبل النشر العام يجب تفعيل «تمت مراجعة السلامة والخصوصية» و«خريطة عامة معتمدة». لا تظهر الخريطة للعامة إلا إذا كانت منشورة وعامة وآمنة. استخدم «معاينة الخريطة» للتأكد من الشكل النهائي دون فتح التعديل.',
            'Before public publishing, enable “Safety & privacy reviewed” and “Approved public map”. A map is only public when it is published, public, and safety-reviewed. Use “Preview map” to check the final result without opening the editor.',
        ),
        tip: tr('يقفل النشرُ العام أيَّ خريطة لا تستوفي شروط السلامة أو المصدر.', 'Public publishing is blocked for any map missing the safety or source requirements.'),
    },
])
</script>

<template>
    <section class="pc-guide" :class="{ 'is-open': open }">
        <button
            type="button"
            class="pc-guide__toggle"
            :aria-expanded="open ? 'true' : 'false'"
            @click="open = !open"
        >
            <span class="pc-guide__icon" aria-hidden="true">
                <UiIcon name="spark" :size="18" />
            </span>
            <span class="pc-guide__heading">
                <span class="pc-guide__title">
                    {{ tr('دليل إنشاء الخريطة خطوة بخطوة', 'Step-by-step map creation guide') }}
                </span>
                <span class="pc-guide__subtitle">
                    {{ tr('ست خطوات قصيرة تغطي الطبقات والملفات الثابتة والمرفقات والنشر الآمن.', 'Six short steps covering layers, static files, attachments, and safe publishing.') }}
                </span>
            </span>
            <UiIcon class="pc-guide__chevron" name="chevronDown" :size="18" />
        </button>

        <div v-if="open" class="pc-guide__body">
            <ol class="pc-guide__steps">
                <li
                    v-for="(step, index) in steps"
                    :key="index"
                    class="pc-guide__step"
                    :class="{ 'is-active': active === index }"
                >
                    <span class="pc-guide__num" aria-hidden="true">{{ index + 1 }}</span>
                    <div class="pc-guide__step-body">
                        <div class="pc-guide__step-head">
                            <h3 class="pc-guide__step-title">{{ step.title }}</h3>
                            <span v-if="index === 0" class="pc-badge pc-badge--teal">
                                {{ tr('ابدأ هنا', 'Start here') }}
                            </span>
                        </div>
                        <p class="pc-guide__step-text">{{ step.text }}</p>
                        <p v-if="step.tip" class="pc-guide__tip">{{ step.tip }}</p>
                        <div v-if="index === 2" class="pc-form-actions">
                            <Link :href="localPath('cms/maps')" class="pc-btn pc-btn--secondary pc-btn--sm">
                                <UiIcon name="layers" :size="15" />
                                {{ tr('العودة إلى قائمة الخرائط', 'Back to maps') }}
                            </Link>
                            <Link :href="localPath('cms/media')" class="pc-btn pc-btn--ghost pc-btn--sm">
                                <UiIcon name="image" :size="15" />
                                {{ tr('فتح المكتبة الإعلامية', 'Open the media library') }}
                            </Link>
                        </div>
                    </div>
                </li>
            </ol>

            <div class="pc-guide__controls">
                <div class="pc-guide__progress">
                    <span>{{ tr('الخطوة', 'Step') }} {{ active + 1 }} / {{ steps.length }}</span>
                    <span class="pc-guide__bar" aria-hidden="true">
                        <span :style="{ inlineSize: `${((active + 1) / steps.length) * 100}%` }" />
                    </span>
                </div>
                <div class="pc-form-actions">
                    <button
                        type="button"
                        class="pc-btn pc-btn--ghost pc-btn--sm"
                        :disabled="active === 0"
                        @click="active = Math.max(0, active - 1)"
                    >
                        <UiIcon name="arrowBack" :size="15" />
                        {{ tr('السابق', 'Previous') }}
                    </button>
                    <button
                        type="button"
                        class="pc-btn pc-btn--primary pc-btn--sm"
                        @click="active = active === steps.length - 1 ? 0 : active + 1"
                    >
                        {{ active === steps.length - 1 ? tr('إعادة البدء', 'Restart') : tr('التالي', 'Next') }}
                        <UiIcon name="arrowForward" :size="15" />
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>

