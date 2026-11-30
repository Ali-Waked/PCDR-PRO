<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\ContentStatus;
use App\Support\DemoSeedManifest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Illustrative bilingual success stories for the preview dataset.
 *
 * IMPORTANT: these are demonstration narratives, not verified beneficiary
 * testimonials. No real person, quote, statistic or completed intervention is
 * described. Internal reviewers must review and replace all eight records with
 * consented, verified stories before any production publication.
 *
 * Covers are reused from the single locally committed demo image library that
 * DemoMediaSeeder registers in the existing Media Library. No new storage
 * system or database structure is introduced here.
 */
final class DemoSuccessStoriesSeeder extends Seeder
{
    /** @var list<string> */
    private const LOCALES = ['ar', 'en'];

    public function run(DemoSeedManifest $manifest): void
    {
        $storyIds = [];

        foreach ($this->definitions() as $definition) {
            $code = $definition['code'];
            $mediaId = $this->mediaId($manifest, $definition['media']);

            $storyId = (int) $manifest->ensureRow(
                'success_stories',
                'success_story',
                $code,
                [
                    'status' => ContentStatus::Published->value,
                    'published_at' => $definition['published_at'],
                    'cover_media_id' => $mediaId,
                    'is_featured' => $definition['featured'],
                    'display_order' => $definition['order'],
                    ...DemoSeedManifest::stamps(),
                ],
                ['cover_media_id' => $mediaId, 'is_featured' => $definition['featured']],
            );

            $storyIds[$code] = $storyId;

            foreach (self::LOCALES as $locale) {
                $copy = $definition[$locale];

                $manifest->ensureRow(
                    'success_story_translations',
                    'success_story_translation',
                    $code.':'.$locale,
                    [
                        'success_story_id' => $storyId,
                        'locale' => $locale,
                        'slug' => $definition['slug'],
                        'title' => $copy['title'],
                        'short_description' => $copy['short_description'],
                        'content' => $copy['content'],
                        ...DemoSeedManifest::stamps(),
                    ],
                    ['success_story_id' => $storyId, 'locale' => $locale],
                );
            }
        }

        $this->seedFeaturedHomepageItems($manifest, $storyIds);
    }

    /**
     * Curate featured stories in the existing homepage section without changing
     * any public query. Authoritative published records remain available too.
     *
     * @param  array<string, int>  $storyIds
     */
    private function seedFeaturedHomepageItems(DemoSeedManifest $manifest, array $storyIds): void
    {
        $sectionId = DB::table('homepage_sections')->where('key', 'stories')->value('id');

        if ($sectionId === null) {
            return;
        }

        $featured = ['STORY-001', 'STORY-002', 'STORY-007'];

        foreach ($featured as $index => $code) {
            if (! isset($storyIds[$code])) {
                continue;
            }

            $itemKey = 'demo-featured-'.strtolower($code);

            $manifest->ensureRow(
                'homepage_section_items',
                'homepage_section_item',
                $itemKey,
                [
                    'homepage_section_id' => (int) $sectionId,
                    'item_type' => 'success_story',
                    'item_id' => $storyIds[$code],
                    'media_id' => null,
                    'item_key' => $itemKey,
                    'tab' => null,
                    'is_featured' => true,
                    'motif_key' => null,
                    'is_published' => true,
                    'sort_order' => 10 + ($index * 10),
                    ...DemoSeedManifest::stamps(),
                ],
                ['homepage_section_id' => (int) $sectionId, 'item_key' => $itemKey],
            );
        }
    }

    private function mediaId(DemoSeedManifest $manifest, string $slug): int
    {
        $value = $manifest->settingValue(DemoSeedManifest::GROUP, 'key:media:'.$slug);

        if ($value === null || ! ctype_digit($value)) {
            throw new RuntimeException("Demo media [{$slug}] must be seeded before demo success stories.");
        }

        return (int) $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function definitions(): array
    {
        return [
            [
                'code' => 'STORY-001',
                'slug' => 'household-food-security-pathway',
                'media' => 'food-handover',
                'published_at' => '2026-08-04 09:30:00',
                'featured' => true,
                'order' => 10,
                'ar' => [
                    'title' => 'مسار أسري نحو أمن غذائي أكثر استقرارًا',
                    'short_description' => 'سيناريو توضيحي يبين كيف يمكن لتخطيط بسيط وتنسيق مجتمعي أن يدعما وصول الأسرة إلى غذاء مناسب.',
                    'content' => '<h3>بداية الفكرة</h3><p>يُقدّم هذا المثال التوضيحي أسرة تخطط لاحتياجاتها الغذائية الأسبوعية دون التزام بمبالغ أو نتائج محققة. يبدأ المسار بجرد ما هو متاح في المنزل، ثم مقارنته بالاحتياجات الأساسية، وتسجيل الفروق في ورقة بسيطة يمكن لكل فرد مراجعتها.</p><h3>خطوات متتابعة</h3><ul><li><strong>تحديد الأولويات:</strong> ترتيب الاحتياجات حسب الاستخدام اليومي والقيمة الغذائية.</li><li><strong>تنسيق التوريد:</strong> البحث عن مصادر محلية موثوقة وتجنّب الشراء العشوائي.</li><li><strong>مراجعة دورية:</strong> تحديث القائمة كل أسبوع لتقليل الهدر وتحسين التخطيط.</li></ul><p>يهدف العرض إلى توضيح طريقة تفكير قابلة للتطبيق، لا إلى توثيق حالة بعينها أو ادعاء نتيجة تحققت بالفعل.</p>',
                ],
                'en' => [
                    'title' => 'A household pathway to steadier food security',
                    'short_description' => 'An illustrative scenario showing how simple planning and community coordination can support a household’s access to suitable food.',
                    'content' => '<h3>How the idea begins</h3><p>This illustrative example follows a household planning its weekly food needs, without claiming any verified amounts or outcomes. The pathway starts by listing what is already available, comparing it with essential needs, and recording the difference on a simple sheet that every family member can review.</p><h3>Sequential steps</h3><ul><li><strong>Set priorities:</strong> order needs by daily use and nutritional value.</li><li><strong>Coordinate supply:</strong> look for trusted local sources and avoid unplanned purchases.</li><li><strong>Review regularly:</strong> refresh the list weekly to reduce waste and improve planning.</li></ul><p>The purpose is to show a reusable way of thinking, not to document a particular case or claim a result that has already been achieved.</p>',
                ],
            ],
            [
                'code' => 'STORY-002',
                'slug' => 'small-livelihood-restart-illustration',
                'media' => 'community-garden',
                'published_at' => '2026-08-11 10:15:00',
                'featured' => true,
                'order' => 20,
                'ar' => [
                    'title' => 'إعادة تشغيل نشاط كسب عيش صغير',
                    'short_description' => 'عرض توضيحي لامرأة تخطط لإعادة تنظيم نشاط منزلي صغير بخطوات قابلة للقياس والتطوير.',
                    'content' => '<h3>من الفكرة إلى الخطة</h3><p>في هذا السيناريو التوضيحي، تفكر امرأة في استئناف نشاط منزلي بسيط يعتمد على مهارات موجودة وإمكانات محدودة. لا يُقدّم المثال اسمًا أو رقماً حقيقيًا، بل يوضح كيف تُكتب خطة قصيرة تشمل المنتج، والتكلفة، وأماكن العرض المقترحة.</p><h3>ما تتضمنه الخطة</h3><ul><li><strong>تحديد المنتج:</strong> اختيار صنف واحد يمكن تحضيره بجودة ثابتة.</li><li><strong>حساب التكلفة:</strong> تدوين المواد والوقت قبل تحديد السعر.</li><li><strong>تجربة العرض:</strong> عرض عيّنة على نطاق محدود لتلقّي ملاحظات محلية.</li></ul><p>الهدف من النص هو إظهار مسار تعلمي يمكن مناقشته داخل فريق مشاريع، وليس الإعلان عن مشروع حقيقي أو عن دخل مُحقّق.</p>',
                ],
                'en' => [
                    'title' => 'Restarting a small livelihood activity',
                    'short_description' => 'An illustrative example of a woman planning to reorganise a small home-based activity in measurable, improvable steps.',
                    'content' => '<h3>From idea to plan</h3><p>In this illustrative scenario, a woman considers restarting a small home-based activity using existing skills and limited resources. The example gives no real name or figure; it shows how to write a short plan covering the product, the cost and possible places to offer it.</p><h3>What the plan includes</h3><ul><li><strong>Choose the product:</strong> select one item that can be prepared consistently.</li><li><strong>Calculate the cost:</strong> record materials and time before setting a price.</li><li><strong>Test the offer:</strong> share a small sample to gather local feedback.</li></ul><p>The text is meant to show a learning pathway that a project team can discuss, not to announce a real business or claim earned income.</p>',
                ],
            ],
            [
                'code' => 'STORY-003',
                'slug' => 'youth-practical-skills-journey',
                'media' => 'adult-education',
                'published_at' => '2026-08-19 11:00:00',
                'featured' => false,
                'order' => 30,
                'ar' => [
                    'title' => 'رحلة شاب نحو مهارة عملية',
                    'short_description' => 'سيناريو تعليمي يوضح كيف ينتقل شاب من الملاحظة إلى التطبيق عبر جلسات قصيرة ومنتظمة.',
                    'content' => '<h3>مرحلة الملاحظة</h3><p>يُقدّم هذا المثال التوضيحي شابًا يبدأ بمشاهدة مهمة يومية داخل ورشة مجتمعية، ويسجّل الخطوات التي يفهمها والأسئلة التي تحتاج إجابة. تُستخدم الدفترية كأداة تعلّم، لا كسجل لتقييم شخص حقيقي.</p><h3>مرحلة التطبيق</h3><p>بعد عدة جلسات قصيرة، يُطلب منه تجربة جزء بسيط من المهمة تحت إشراف، ثم مقارنة نتيجة العمل بالخطوات المدوّنة. تساعد هذه المقارنة على تحديد ما يحتاج إلى مراجعة بدل التركيز على الأخطاء فقط.</p><h3>ما يوضحه المثال</h3><ul><li>تقسيم المهارة إلى خطوات صغيرة قابلة للتكرار.</li><li>استخدام الملاحظة قبل التطبيق لتقليل التخمين.</li><li>تسجيل الأسئلة وتحويلها إلى موضوعات للجلسة التالية.</li></ul><p>لا يروي النص قصة شاب بعينه، بل يقدم نموذجًا يمكن للفريق التربوي مناقشته وتكييفه.</p>',
                ],
                'en' => [
                    'title' => 'A young person’s journey towards a practical skill',
                    'short_description' => 'An educational scenario showing how a young person can move from observation to practice through short, regular sessions.',
                    'content' => '<h3>The observation stage</h3><p>This illustrative example follows a young person who begins by watching an everyday task in a community workshop, noting the steps they understand and the questions that need answers. The notebook is a learning tool, not a record that assesses a real individual.</p><h3>The practice stage</h3><p>After several short sessions, they try a small part of the task with guidance, then compare the result with the steps they wrote down. That comparison highlights what needs another look rather than focusing only on mistakes.</p><h3>What the example shows</h3><ul><li>Break a skill into small, repeatable steps.</li><li>Observe before practising to reduce guesswork.</li><li>Record questions and turn them into the next session’s topics.</li></ul><p>The text does not tell the story of a particular young person; it offers a model an education team can discuss and adapt.</p>',
                ],
            ],
            [
                'code' => 'STORY-004',
                'slug' => 'children-learning-support-scenario',
                'media' => 'classroom',
                'published_at' => '2026-08-25 09:45:00',
                'featured' => true,
                'order' => 40,
                'ar' => [
                    'title' => 'دعم تعليمي للأطفال في بيئة مرنة',
                    'short_description' => 'نموذج توضيحي لتنظيم جلسات قراءة قصيرة وتفاعلية للأطفال في مساحة تعليمية مرنة.',
                    'content' => '<h3>تهيئة المساحة</h3><p>يفترض هذا المثال التوضيحي مساحة تعليمية صغيرة تُقسّم إلى زوايا للقراءة والرسم والأسئلة. الهدف هو تقليل الانتظار وتقديم أكثر من طريقة للمشاركة، دون ادعاء أن جلسات حقيقية أقيمت أو أن أطفالًا محددين استفادوا.</p><h3>نموذج الجلسة</h3><ul><li><strong>بداية قصيرة:</strong> سؤال مفتوح يربط الموضوع بما يعرفه الأطفال.</li><li><strong>نشاط تفاعلي:</strong> قراءة جماعية أو رسم تخطيطي بسيط.</li><li><strong>ختام هادئ:</strong> تلخيص ما تعلّمه المشاركون بكلماتهم.</li></ul><p>يُستخدم النص لاختبار عرض قصص النجاح وتنسيقها، لا بوصفه شهادة منصفة عن حالة فعلية.</p>',
                ],
                'en' => [
                    'title' => 'Supporting children’s learning in a flexible setting',
                    'short_description' => 'An illustrative model for organising short, interactive reading sessions for children in a flexible learning space.',
                    'content' => '<h3>Preparing the space</h3><p>This illustrative example imagines a small learning area divided into corners for reading, drawing and questions. The aim is to reduce waiting time and offer more than one way to participate, without claiming that real sessions took place or that particular children benefited.</p><h3>A session model</h3><ul><li><strong>A short opening:</strong> an open question linking the topic to what children already know.</li><li><strong>An interactive activity:</strong> shared reading or a simple drawing.</li><li><strong>A calm close:</strong> participants summarise what they learned in their own words.</li></ul><p>The text is provided to test how success stories are presented and formatted, not as a documented account of an actual case.</p>',
                ],
            ],
            [
                'code' => 'STORY-005',
                'slug' => 'community-wash-improvement-scenario',
                'media' => 'handwashing',
                'published_at' => '2026-09-02 12:00:00',
                'featured' => false,
                'order' => 50,
                'ar' => [
                    'title' => 'تحسين ممارسات الماء والصرف على مستوى الحي',
                    'short_description' => 'سيناريو توضيحي يبين كيف تتحول الملاحظة اليومية إلى خطة صيانة وتنظيف يتشارك فيها السكان.',
                    'content' => '<h3>ملاحظة واحتياج</h3><p>يبدأ المثال التوضيحي بجولة قصيرة يسجّل فيها السكان ملاحظاتهم حول نقاط الماء ومسارات الصرف، مع تدوين ما يمكن تحسينه وتجنّب أي أرقام أو نسب غير موثقة. تُعرض الملاحظات على لوحة مشتركة ليطلع عليها الجميع.</p><h3>خطة مشتركة</h3><ul><li><strong>تحديد أولويات الصيانة:</strong> اختيار الأعمال البسيطة التي لا تتطلب مواد معقدة.</li><li><strong>توزيع الأدوار:</strong> تنظيم أوقات التنظيف والمتابعة بشكل متناوب.</li><li><strong>التذكير اليومي:</strong> استخدام لافتات قصيرة لتوضيح ممارسات النظافة.</li></ul><p>الغرض من العرض هو توضيح أسلوب تنظيمي يمكن مراجعته مع فريق WASH، وليس الادعاء بتنفيذ حملة فعلية أو تحقيق نتائج صحية محددة.</p>',
                ],
                'en' => [
                    'title' => 'Improving water and sanitation practices at neighbourhood level',
                    'short_description' => 'An illustrative scenario showing how everyday observations can become a shared maintenance and cleaning plan.',
                    'content' => '<h3>Observation and need</h3><p>The illustrative example begins with a short walk during which residents note observations about water points and drainage routes, recording what could be improved without adding unverified numbers or percentages. The notes are placed on a shared board so everyone can review them.</p><h3>A shared plan</h3><ul><li><strong>Prioritise maintenance:</strong> choose simple tasks that do not require complex materials.</li><li><strong>Share roles:</strong> organise cleaning and follow-up times in rotation.</li><li><strong>Daily reminders:</strong> use short signs to explain hygiene practices.</li></ul><p>The example illustrates an organisational approach that a WASH team can review; it does not claim that a campaign was implemented or that specific health results were achieved.</p>',
                ],
            ],
            [
                'code' => 'STORY-006',
                'slug' => 'essential-support-for-a-vulnerable-household',
                'media' => 'food-donations',
                'published_at' => '2026-09-08 10:00:00',
                'featured' => false,
                'order' => 60,
                'ar' => [
                    'title' => 'دعم أساسي لأسرة في ظروف صعبة',
                    'short_description' => 'نموذج توضيحي يركز على ترتيب الاحتياجات وتنسيق الدعم الأسري دون كشف هوية أو ظروف خاصة.',
                    'content' => '<h3>ترتيب الاحتياجات</h3><p>يعرض هذا المثال التوضيحي كيف يمكن لعامل مجتمعي أن يرتب الاحتياجات الأساسية لأسرة افتراضية حسب الأولوية، ويكتب ملاحظات عامة تخلو من الأسماء والتفاصيل التي قد تكشف الهوية. لا يُستخدم النص لتوثيق حالة حقيقية.</p><h3>تنسيق الدعم</h3><ul><li><strong>الاستماع أولًا:</strong> طرح أسئلة مفتوحة حول ما يهم الأسرة في الأيام القريبة.</li><li><strong>التحقق من الملاءمة:</strong> التأكد من أن الدعم المقترح مناسب للظروف المعلنة.</li><li><strong>المتابعة الخفيفة:</strong> الاتفاق على موعد بسيط لمراجعة الترتيبات.</li></ul><p>الهدف هو توضيح ممارسة مهنية تحترم الخصوصية وتصلح لمناقشتها داخل فريق الحماية، لا تقديم رواية عن مستفيد محدد.</p>',
                ],
                'en' => [
                    'title' => 'Essential support for a vulnerable household',
                    'short_description' => 'An illustrative model focused on prioritising needs and coordinating household support without revealing identity or private circumstances.',
                    'content' => '<h3>Prioritising needs</h3><p>This illustrative example shows how a community worker might prioritise the essential needs of a hypothetical household and write general notes free of names or details that could reveal identity. The text is not used to document a real case.</p><h3>Coordinating support</h3><ul><li><strong>Listen first:</strong> ask open questions about what matters to the household in the near term.</li><li><strong>Check suitability:</strong> make sure the proposed support fits the circumstances described.</li><li><strong>Light follow-up:</strong> agree on a simple time to review the arrangements.</li></ul><p>The aim is to illustrate a professional practice that a protection team can discuss, not to present a narrative about a specific beneficiary.</p>',
                ],
            ],
            [
                'code' => 'STORY-007',
                'slug' => 'community-cooperation-and-local-resilience',
                'media' => 'tree-planting',
                'published_at' => '2026-09-15 11:30:00',
                'featured' => true,
                'order' => 70,
                'ar' => [
                    'title' => 'تعاون مجتمعي يعزز الصمود المحلي',
                    'short_description' => 'سيناريو توضيحي يصور كيف ينسق الجيران أعمالًا صغيرة ذات أثر ملموس داخل نطاق حي واحد.',
                    'content' => '<h3>فكرة صغيرة يتشاركها الجيران</h3><p>في هذا المثال التوضيحي، يقترح الجيران تنسيق جدول بسيط للأعمال التطوعية داخل الحي: مراجعة مسار مشترك، والاهتمام بمساحة خضراء، وتبديد ملاحظات مفيدة. لا تُنسَب الأعمال إلى أشخاص حقيقيين، ولا تُقدَّم أرقام عن المشاركين.</p><h3>عناصر التعاون</h3><ul><li><strong>جدول معلن:</strong> تحديد الأيام والمهام في مكان يراه الجميع.</li><li><strong>أدوات مشتركة:</strong> تجميع الأدوات البسيطة وتنظيم إعارتها.</li><li><strong>مراجعة قصيرة:</strong> لقاء أسبوعي لتعديل الجدول حسب الملاحظات.</li></ul><p>يُقدّم النص كنموذج لعرض قصص النجاح في الواجهة، وليس كتقرير عن مبادرة حقيقية أو عن نتائج محققة.</p>',
                ],
                'en' => [
                    'title' => 'Community cooperation and local resilience',
                    'short_description' => 'An illustrative scenario depicting how neighbours can coordinate small, tangible tasks within a single neighbourhood.',
                    'content' => '<h3>A small idea neighbours can share</h3><p>In this illustrative example, neighbours propose a simple schedule for voluntary work in their area: reviewing a shared route, caring for a green space and exchanging useful observations. The work is not attributed to real people, and no participant numbers are given.</p><h3>Elements of cooperation</h3><ul><li><strong>A visible schedule:</strong> put days and tasks where everyone can see them.</li><li><strong>Shared tools:</strong> pool simple tools and organise how they are lent.</li><li><strong>A short review:</strong> meet weekly to adjust the schedule based on feedback.</li></ul><p>The text is offered as a model for presenting success stories in the interface, not as a report on a real initiative or achieved results.</p>',
                ],
            ],
            [
                'code' => 'STORY-008',
                'slug' => 'recovery-of-a-small-income-activity',
                'media' => 'vegetable-harvest',
                'published_at' => '2026-09-22 09:20:00',
                'featured' => false,
                'order' => 80,
                'ar' => [
                    'title' => 'استعادة نشاط مدّرّ للدخل على نطاق صغير',
                    'short_description' => 'عرض توضيحي لخطة مرحلية تعيد تنظيم نشاط زراعي صغير بعد فترة توقف، من غير ادعاء نتائج مالية.',
                    'content' => '<h3>لماذا خطة مرحلية</h3><p>يُقدّم هذا المثال التوضيحي خطة من ثلاث مراحل لاستعادة نشاط زراعي صغير متوقف. التركيز على الترتيب والتحقق من الجدوى، لا على أرقام مبيعات أو ادعاءات عن دخل تحقق.</p><h3>المراحل</h3><ul><li><strong>التحضير:</strong> مراجعة الأدوات والبذور المتاحة وتحديد ما يحتاج إلى استبدال بسيط.</li><li><strong>التجربة:</strong> زراعة دفعة محدودة لتجربة التوقيت والري.</li><li><strong>التقييم:</strong> تدوين الملاحظات وتعديل الخطة قبل أي توسّع.</li></ul><p>يمكن استخدام هذا النص لاختبار صفحة تفاصيل قصص النجاح وربطها بالصورة والعنوان، مع إبقاء كامل المحتوى داخل نطاق التوضيح المهني.</p>',
                ],
                'en' => [
                    'title' => 'Recovery of a small income-generating activity',
                    'short_description' => 'An illustrative phased plan for reorganising a small farming activity after a pause, with no financial claims.',
                    'content' => '<h3>Why a phased plan</h3><p>This illustrative example sets out a three-stage plan for reviving a paused small farming activity. It focuses on sequencing and feasibility checks, not on sales figures or claims about income earned.</p><h3>The stages</h3><ul><li><strong>Prepare:</strong> review available tools and seeds and identify what needs a simple replacement.</li><li><strong>Pilot:</strong> plant a limited batch to test timing and irrigation.</li><li><strong>Review:</strong> record observations and adjust the plan before any expansion.</li></ul><p>The text can be used to test the success-story detail page and its image and title linkage, while keeping all content firmly within a professional illustration.</p>',
                ],
            ],
        ];
    }
}
