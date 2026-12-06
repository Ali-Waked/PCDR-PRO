<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\ContentStatus;
use App\Models\HomepageSection;
use App\Models\Program;
use App\Models\StrategicPillar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class ProgramsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('programs') || ! Schema::hasTable('program_translations')) {
            return;
        }

        // Soft deletes are used. We never recreate/restore soft-deleted records.
        // If this table ever uses hard deletes, the --only-if-empty rule applies:
        // when any record exists, create nothing unless PCDR_PROGRAMS_RESEED=true.
        $usesSoftDeletes = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(Program::class), true);
        $forceReseed = filter_var(env('PCDR_PROGRAMS_RESEED', false), FILTER_VALIDATE_BOOL);
        $hasAnyRecord = Program::query()->withTrashed()->exists();

        $createMissing = $usesSoftDeletes ? true : (! $hasAnyRecord || $forceReseed);

        // If not creating missing, still fill empty fields on existing non-deleted rows.
        $this->upsertPrograms(createMissing: $createMissing);

        $this->seedSection();
    }

    private function upsertPrograms(bool $createMissing): void
    {
        foreach ($this->programs() as $index => $data) {
            $arTitle = $data['ar']['title'];
            $arSlug = $this->slug($arTitle, 'ar');

            $existing = Program::query()
                ->withTrashed()
                ->whereHas('translations', function ($q) use ($arTitle, $arSlug): void {
                    $q->where('locale', 'ar')
                        ->where(function ($qq) use ($arTitle, $arSlug): void {
                            $qq->where('title', $arTitle)->orWhere('slug', $arSlug);
                        });
                })
                ->first();

            if ($existing) {
                // Never recreate/restore intentionally soft-deleted records.
                if (method_exists($existing, 'trashed') && $existing->trashed()) {
                    continue;
                }

                $this->fillMissing($existing, $data, $index, false);
                continue;
            }

            // Also match by EN slug if Arabic title differs slightly.
            $enSlug = $this->slug($data['en']['title'], 'en');
            $existingByEn = Program::query()
                ->withTrashed()
                ->whereHas('translations', fn ($q) => $q->where('locale', 'en')->where('slug', $enSlug))
                ->first();

            if ($existingByEn) {
                if (method_exists($existingByEn, 'trashed') && $existingByEn->trashed()) {
                    continue;
                }
                $this->fillMissing($existingByEn, $data, $index, false);
                continue;
            }

            if (! $createMissing) {
                continue;
            }

            $program = new Program();
            $program->strategic_pillar_id = $this->resolvePillarId($data['pillar_ar']);
            $program->status = ContentStatus::Published;
            $program->published_at = now();
            $program->display_order = $index + 1;
            $program->save();

            foreach (['ar', 'en'] as $locale) {
                $program->translations()->create([
                    'locale' => $locale,
                    'slug' => $this->slug($data[$locale]['title'], $locale),
                    'title' => $data[$locale]['title'],
                    'summary' => $data[$locale]['summary'],
                ]);
            }
        }
    }

    private function fillMissing(Program $program, array $data, int $index, bool $isNew): void
    {
        $dirty = false;

        if ($isNew && (int) $program->display_order === 0) {
            $program->display_order = $index + 1;
            $dirty = true;
        }

        if ($program->status === null) {
            $program->status = ContentStatus::Published;
            $dirty = true;
        }

        if ($program->published_at === null && ContentStatus::valueOf($program->status) === ContentStatus::Published->value) {
            $program->published_at = now();
            $dirty = true;
        }

        $pillarId = $this->resolvePillarId($data['pillar_ar']);
        if ($program->strategic_pillar_id === null && $pillarId !== null) {
            $program->strategic_pillar_id = $pillarId;
            $dirty = true;
        }

        if ($dirty) {
            $program->save();
        }

        foreach (['ar', 'en'] as $locale) {
            $translation = $program->translations()->where('locale', $locale)->first();
            $values = [
                'locale' => $locale,
                'slug' => $this->slug($data[$locale]['title'], $locale),
                'title' => $data[$locale]['title'],
                'summary' => $data[$locale]['summary'],
            ];

            if (! $translation) {
                $program->translations()->create($values);
                continue;
            }

            $updates = [];
            foreach (['title', 'summary', 'slug'] as $field) {
                $current = trim((string) ($translation->{$field} ?? ''));
                if ($current === '' && trim((string) $values[$field]) !== '') {
                    $updates[$field] = $values[$field];
                }
            }
            if ($updates !== []) {
                $translation->fill($updates)->save();
            }
        }
    }

    private function resolvePillarId(?string $arabicTitle): ?int
    {
        if ($arabicTitle === null || $arabicTitle === '' || ! Schema::hasTable('strategic_pillars')) {
            return null;
        }

        $pillar = StrategicPillar::query()
            ->whereHas('translations', function ($q) use ($arabicTitle): void {
                $q->where('locale', 'ar')->where('title', $arabicTitle);
            })
            ->first();

        if ($pillar) {
            return (int) $pillar->getKey();
        }

        // Fallback: loose match without diacritics differences (simple contains on key words).
        $needle = trim(preg_replace('/\s+/u', ' ', $arabicTitle) ?? $arabicTitle);
        $pillar = StrategicPillar::query()
            ->whereHas('translations', function ($q) use ($needle): void {
                $q->where('locale', 'ar')->where('title', 'like', '%'.$needle.'%');
            })
            ->first();

        return $pillar ? (int) $pillar->getKey() : null;
    }

    private function seedSection(): void
    {
        if (! Schema::hasTable('homepage_sections')) {
            return;
        }

        $section = HomepageSection::query()->where('key', 'programs')->first();
        if (! $section) {
            $impactOrder = (int) (HomepageSection::query()->where('key', 'impact')->value('display_order') ?? 2);
            $section = HomepageSection::query()->create([
                'key' => 'programs',
                'page_key' => 'home',
                'type' => 'programs',
                'status' => ContentStatus::Published,
                'published_at' => now(),
                'is_enabled' => true,
                'display_order' => $impactOrder + 1,
                'display_limit' => 8,
            ]);
        } else {
            $updates = [];
            if ($section->status === null) {
                $updates['status'] = ContentStatus::Published;
            }
            if ($section->published_at === null) {
                $updates['published_at'] = now();
            }
            if ($section->display_limit === null) {
                $updates['display_limit'] = 8;
            }
            // fill-missing-only: don't force is_enabled/display_order if admin set them.
            if ($updates !== []) {
                $section->fill($updates)->save();
            }
        }

        if (! Schema::hasTable('homepage_section_translations')) {
            return;
        }

        foreach ([
            'ar' => ['eyebrow' => 'محاور عملنا', 'title' => 'برامجنا'],
            'en' => ['eyebrow' => 'Our Work Axes', 'title' => 'Our Programs'],
        ] as $locale => $values) {
            $translation = $section->translations()->where('locale', $locale)->first();
            if (! $translation) {
                $section->translations()->create([
                    'locale' => $locale,
                    'eyebrow' => $values['eyebrow'],
                    'title' => $values['title'],
                ]);
                continue;
            }

            $updates = [];
            foreach ($values as $field => $value) {
                $current = trim((string) ($translation->{$field} ?? ''));
                if ($current === '') {
                    $updates[$field] = $value;
                }
            }
            if ($updates !== []) {
                $translation->fill($updates)->save();
            }
        }
    }

    private function slug(string $title, string $locale): string
    {
        $slug = Str::slug($title);
        if ($slug !== '') {
            return $slug;
        }

        // Arabic titles may not produce an ASCII slug; use a stable deterministic key.
        return 'prog-'.substr(sha1($locale.'|'.$title), 0, 16);
    }

    /**
     * @return list<array{pillar_ar:?string, ar:array{title:string,summary:string}, en:array{title:string,summary:string}}>
     */
    private function programs(): array
    {
        return [
            // المحور الأول
            [
                'pillar_ar' => 'الاستجابة الإنسانية والإغاثية وإدارة الكوارث',
                'ar' => ['title' => 'برنامج التدخلات الإغاثية الطارئة', 'summary' => 'توزيع الطرود الغذائية والمواد التموينية وتوفير المساعدات النقدية والعينية.'],
                'en' => ['title' => 'Emergency Relief Interventions Program', 'summary' => 'Distributes food parcels and supplies and provides cash and in-kind assistance.'],
            ],
            [
                'pillar_ar' => 'الاستجابة الإنسانية والإغاثية وإدارة الكوارث',
                'ar' => ['title' => 'برنامج الاستجابة لمخاطر الشتاء والكوارث الطبيعية', 'summary' => 'توزيع الأغطية والملابس الشتوية ووسائل التدفئة الآمنة ومستلزمات الحماية من الأمطار.'],
                'en' => ['title' => 'Winter and Natural Disaster Response Program', 'summary' => 'Distributes blankets, winter clothing, safe heating means, and rain-protection supplies.'],
            ],
            [
                'pillar_ar' => 'الاستجابة الإنسانية والإغاثية وإدارة الكوارث',
                'ar' => ['title' => 'برنامج إدارة مراكز ومخيمات الإيواء', 'summary' => 'دعم مراكز الإيواء بالاحتياجات الأساسية وتنظيم الخدمات داخلها.'],
                'en' => ['title' => 'Shelter Centers and Camps Management Program', 'summary' => 'Supports shelter centers with essential needs and organizes services within them.'],
            ],
            [
                'pillar_ar' => 'الاستجابة الإنسانية والإغاثية وإدارة الكوارث',
                'ar' => ['title' => 'برنامج التنسيق والاستجابة المشتركة', 'summary' => 'بناء آلية تنسيق داخلية للاستجابة وتشكيل غرف عمليات طارئة.'],
                'en' => ['title' => 'Coordination and Joint Response Program', 'summary' => 'Builds an internal coordination mechanism for response and forms emergency operations rooms.'],
            ],
            // المحور الثاني
            [
                'pillar_ar' => 'الأمن الغذائي والتغذية',
                'ar' => ['title' => 'برنامج المساعدات الغذائية', 'summary' => 'توزيع الطرود الغذائية الشهرية والكوبونات والمساعدات الموسمية.'],
                'en' => ['title' => 'Food Assistance Program', 'summary' => 'Distributes monthly food parcels, vouchers, and seasonal assistance.'],
            ],
            [
                'pillar_ar' => 'الأمن الغذائي والتغذية',
                'ar' => ['title' => 'برنامج المطابخ المجتمعية والتغذية', 'summary' => 'تشغيل مطابخ مجتمعية وتوفير وجبات ساخنة للأسر المتضررة.'],
                'en' => ['title' => 'Community Kitchens and Nutrition Program', 'summary' => 'Operates community kitchens and provides hot meals for affected families.'],
            ],
            [
                'pillar_ar' => 'الأمن الغذائي والتغذية',
                'ar' => ['title' => 'برنامج الزراعة والأمن الغذائي المنزلي', 'summary' => 'توزيع المدخلات الزراعية ودعم الحدائق المنزلية والإنتاج الزراعي الأسري.'],
                'en' => ['title' => 'Agriculture and Household Food Security Program', 'summary' => 'Distributes agricultural inputs and supports home gardens and family agricultural production.'],
            ],
            [
                'pillar_ar' => 'الأمن الغذائي والتغذية',
                'ar' => ['title' => 'برنامج التغذية والحماية الغذائية', 'summary' => 'تنفيذ جلسات توعية غذائية ودعم الفئات الهشة غذائياً.'],
                'en' => ['title' => 'Nutrition and Food Protection Program', 'summary' => 'Conducts nutrition awareness sessions and supports food-vulnerable groups.'],
            ],
            // المحور الثالث
            [
                'pillar_ar' => 'التنمية الاقتصادية وتحسين سبل العيش ومكافحة الفقر',
                'ar' => ['title' => 'برنامج التمكين الاقتصادي للأسر', 'summary' => 'تقديم منح صغيرة للأسر الفقيرة ودعم مشاريع منزلية مدرة للدخل.'],
                'en' => ['title' => 'Household Economic Empowerment Program', 'summary' => 'Provides small grants for poor families and supports income-generating home projects.'],
            ],
            [
                'pillar_ar' => 'التنمية الاقتصادية وتحسين سبل العيش ومكافحة الفقر',
                'ar' => ['title' => 'برنامج التدريب المهني والتشغيل', 'summary' => 'تنفيذ دورات تدريب مهني للشباب والنساء وربط المتدربين بفرص عمل.'],
                'en' => ['title' => 'Vocational Training and Employment Program', 'summary' => 'Delivers vocational training for youth and women and links trainees to job opportunities.'],
            ],
            [
                'pillar_ar' => 'التنمية الاقتصادية وتحسين سبل العيش ومكافحة الفقر',
                'ar' => ['title' => 'برنامج المشروعات الصغيرة والتعاونيات', 'summary' => 'دعم إنشاء مشاريع صغيرة وتأسيس تعاونيات إنتاجية مجتمعية.'],
                'en' => ['title' => 'Small Enterprises and Cooperatives Program', 'summary' => 'Supports the creation of small projects and the establishment of community production cooperatives.'],
            ],
            [
                'pillar_ar' => 'التنمية الاقتصادية وتحسين سبل العيش ومكافحة الفقر',
                'ar' => ['title' => 'برنامج التعافي الاقتصادي للأسر المتضررة', 'summary' => 'مساعدة الأسر على استعادة مصادر دخلها ودعم الحرفيين وأصحاب المهن.'],
                'en' => ['title' => 'Economic Recovery for Affected Families Program', 'summary' => 'Helps families restore income sources and supports artisans and tradespeople.'],
            ],
            // المحور الرابع
            [
                'pillar_ar' => 'الحماية الاجتماعية والرعاية النفسية والاجتماعية',
                'ar' => ['title' => 'برنامج رعاية الأيتام', 'summary' => 'تقديم كفالات شهرية وموسمية للأيتام وتوفير الحقائب والزي المدرسي.'],
                'en' => ['title' => 'Orphan Care Program', 'summary' => 'Provides monthly and seasonal sponsorships for orphans and supplies school bags and uniforms.'],
            ],
            [
                'pillar_ar' => 'الحماية الاجتماعية والرعاية النفسية والاجتماعية',
                'ar' => ['title' => 'برنامج رعاية الأشخاص ذوي الإعاقة', 'summary' => 'توفير أجهزة مساعدة وأدوات تعويضية ودعم العلاج الطبيعي وإعادة التأهيل.'],
                'en' => ['title' => 'Persons with Disabilities Care Program', 'summary' => 'Provides assistive devices and aids and supports physical therapy and rehabilitation.'],
            ],
            [
                'pillar_ar' => 'الحماية الاجتماعية والرعاية النفسية والاجتماعية',
                'ar' => ['title' => 'برنامج الدعم النفسي والاجتماعي', 'summary' => 'تقديم جلسات دعم نفسي فردية وجماعية وتنفيذ أنشطة تفريغ نفسي للأطفال.'],
                'en' => ['title' => 'Psychosocial Support Program', 'summary' => 'Provides individual and group psychosocial support sessions and psychosocial activities for children.'],
            ],
            [
                'pillar_ar' => 'الحماية الاجتماعية والرعاية النفسية والاجتماعية',
                'ar' => ['title' => 'برنامج حماية النساء والأطفال وكبار السن', 'summary' => 'توفير مساحات آمنة للنساء والأطفال وتنظيم جلسات توعية أسرية.'],
                'en' => ['title' => 'Protection for Women, Children, and Older Adults Program', 'summary' => 'Provides safe spaces for women and children and organizes family awareness sessions.'],
            ],
            // المحور الخامس
            [
                'pillar_ar' => 'الصحة العامة والمياه والإصحاح البيئي',
                'ar' => ['title' => 'برنامج التوعية الصحية', 'summary' => 'تنفيذ حملات توعية بالصحة العامة والنظافة الشخصية والوقاية من الأمراض.'],
                'en' => ['title' => 'Health Awareness Program', 'summary' => 'Conducts awareness campaigns on public health, personal hygiene, and disease prevention.'],
            ],
            [
                'pillar_ar' => 'الصحة العامة والمياه والإصحاح البيئي',
                'ar' => ['title' => 'برنامج المياه والإصحاح البيئي', 'summary' => 'توفير مياه شرب آمنة وتحسين الوصول إلى خدمات المياه والصرف الصحي.'],
                'en' => ['title' => 'Water and Environmental Sanitation Program', 'summary' => 'Provides safe drinking water and improves access to water and sanitation services.'],
            ],
            [
                'pillar_ar' => 'الصحة العامة والمياه والإصحاح البيئي',
                'ar' => ['title' => 'برنامج المبادرات البيئية', 'summary' => 'تنفيذ حملات نظافة وتشجير وتوعية بيئية مجتمعية.'],
                'en' => ['title' => 'Environmental Initiatives Program', 'summary' => 'Carries out community cleaning, tree-planting, and environmental awareness campaigns.'],
            ],
            // المحور السادس
            [
                'pillar_ar' => 'التعليم وبناء القدرات وتنمية الطفولة والشباب',
                'ar' => ['title' => 'برنامج دعم التعليم', 'summary' => 'توفير مستلزمات تعليمية للطلاب ودعم المبادرات التعليمية التعويضية.'],
                'en' => ['title' => 'Education Support Program', 'summary' => 'Provides educational supplies for students and supports remedial education initiatives.'],
            ],
            [
                'pillar_ar' => 'التعليم وبناء القدرات وتنمية الطفولة والشباب',
                'ar' => ['title' => 'برنامج تنمية قدرات الشباب', 'summary' => 'تنفيذ برامج قيادة ومبادرات شبابية وتدريب على المهارات الحياتية.'],
                'en' => ['title' => 'Youth Capacity Development Program', 'summary' => 'Runs leadership and youth initiative programs and training in life skills.'],
            ],
            [
                'pillar_ar' => 'التعليم وبناء القدرات وتنمية الطفولة والشباب',
                'ar' => ['title' => 'برنامج الطفولة والأنشطة المجتمعية', 'summary' => 'تنفيذ أنشطة ترفيهية وتعليمية للأطفال وتنظيم فعاليات مجتمعية آمنة.'],
                'en' => ['title' => 'Childhood and Community Activities Program', 'summary' => 'Runs recreational and educational activities for children and organizes safe community events.'],
            ],
            // المحور السابع
            [
                'pillar_ar' => 'الإسكان والتعافي المبكر وإعادة الإعمار المجتمعي',
                'ar' => ['title' => 'برنامج تحسين ظروف السكن والإيواء', 'summary' => 'توفير مستلزمات الإيواء الأساسية والمساهمة في إصلاح المساكن المتضررة جزئياً.'],
                'en' => ['title' => 'Housing and Shelter Conditions Improvement Program', 'summary' => 'Provides essential shelter supplies and contributes to repairing partially damaged homes.'],
            ],
            [
                'pillar_ar' => 'الإسكان والتعافي المبكر وإعادة الإعمار المجتمعي',
                'ar' => ['title' => 'برنامج التعافي المجتمعي', 'summary' => 'دعم المبادرات المجتمعية لإعادة تأهيل المرافق وتنفيذ تدخلات مجتمعية سريعة.'],
                'en' => ['title' => 'Community Recovery Program', 'summary' => 'Supports community initiatives to rehabilitate facilities and implements rapid community interventions.'],
            ],
            [
                'pillar_ar' => 'الإسكان والتعافي المبكر وإعادة الإعمار المجتمعي',
                'ar' => ['title' => 'برنامج إعادة بناء رأس المال الاجتماعي', 'summary' => 'تنظيم فعاليات تعزز التضامن المجتمعي ودعم المبادرات التطوعية المجتمعية.'],
                'en' => ['title' => 'Social Capital Rebuilding Program', 'summary' => 'Organizes activities that strengthen community solidarity and supports community volunteer initiatives.'],
            ],
            // المحور الثامن
            [
                'pillar_ar' => 'المشاركة المجتمعية والتطوع والمسؤولية الاجتماعية',
                'ar' => ['title' => 'برنامج لجان العمل التشاركي', 'summary' => 'تشكيل لجان مجتمعية محلية وتمكينها من تحديد الاحتياجات والأولويات.'],
                'en' => ['title' => 'Participatory Action Committees Program', 'summary' => 'Forms local community committees and enables them to identify needs and priorities.'],
            ],
            [
                'pillar_ar' => 'المشاركة المجتمعية والتطوع والمسؤولية الاجتماعية',
                'ar' => ['title' => 'برنامج التطوع', 'summary' => 'بناء قاعدة بيانات للمتطوعين وتنظيم حملات تطوعية ميدانية.'],
                'en' => ['title' => 'Volunteering Program', 'summary' => 'Builds a volunteer database and organizes field volunteer campaigns.'],
            ],
            [
                'pillar_ar' => 'المشاركة المجتمعية والتطوع والمسؤولية الاجتماعية',
                'ar' => ['title' => 'برنامج المسؤولية الاجتماعية', 'summary' => 'إطلاق مبادرات مجتمعية مشتركة وتعزيز شراكات مع القطاع الخاص المحلي.'],
                'en' => ['title' => 'Social Responsibility Program', 'summary' => 'Launches joint community initiatives and strengthens partnerships with the local private sector.'],
            ],
            // المحور التاسع
            [
                'pillar_ar' => 'بناء الشراكات المحلية والدولية واستقطاب التمويل',
                'ar' => ['title' => 'برنامج الشراكات المحلية', 'summary' => 'بناء علاقات تعاون مع المؤسسات الأهلية والجهات المجتمعية.'],
                'en' => ['title' => 'Local Partnerships Program', 'summary' => 'Builds cooperation relationships with civil institutions and community actors.'],
            ],
            [
                'pillar_ar' => 'بناء الشراكات المحلية والدولية واستقطاب التمويل',
                'ar' => ['title' => 'برنامج الشراكات الدولية', 'summary' => 'إعداد ملفات تعريفية ومشاريع قابلة للتمويل للشركاء الدوليين.'],
                'en' => ['title' => 'International Partnerships Program', 'summary' => 'Prepares profile files and fundable projects for international partners.'],
            ],
            [
                'pillar_ar' => 'بناء الشراكات المحلية والدولية واستقطاب التمويل',
                'ar' => ['title' => 'برنامج تطوير المشاريع واستقطاب التمويل', 'summary' => 'إعداد مقترحات مشاريع احترافية وبناء قاعدة فرص تمويل.'],
                'en' => ['title' => 'Project Development and Funding Mobilization Program', 'summary' => 'Prepares professional project proposals and builds a funding opportunities database.'],
            ],
            [
                'pillar_ar' => 'بناء الشراكات المحلية والدولية واستقطاب التمويل',
                'ar' => ['title' => 'برنامج الاستدامة المالية', 'summary' => 'تنويع مصادر الدخل وتنظيم حملات دعم مجتمعية للمؤسسة.'],
                'en' => ['title' => 'Financial Sustainability Program', 'summary' => 'Diversifies income sources and organizes community support campaigns for the organization.'],
            ],
            // المحور العاشر
            [
                'pillar_ar' => 'الإعلام والاتصال والمناصرة المجتمعية',
                'ar' => ['title' => 'برنامج الإعلام المؤسسي', 'summary' => 'إعداد خطة إعلامية سنوية وتوثيق أنشطة الجمعية ميدانياً.'],
                'en' => ['title' => 'Institutional Media Program', 'summary' => 'Prepares an annual media plan and documents the association’s activities in the field.'],
            ],
            [
                'pillar_ar' => 'الإعلام والاتصال والمناصرة المجتمعية',
                'ar' => ['title' => 'برنامج الإعلام الإنساني والمناصرة', 'summary' => 'إنتاج مواد إعلامية إنسانية وحملات مناصرة رقمية.'],
                'en' => ['title' => 'Humanitarian Media and Advocacy Program', 'summary' => 'Produces humanitarian media materials and digital advocacy campaigns.'],
            ],
            [
                'pillar_ar' => 'الإعلام والاتصال والمناصرة المجتمعية',
                'ar' => ['title' => 'برنامج الهوية المؤسسية', 'summary' => 'تطوير الهوية البصرية والمواد التعريفية والرسائل المؤسسية.'],
                'en' => ['title' => 'Corporate Identity Program', 'summary' => 'Develops the visual identity, profile materials, and institutional messages.'],
            ],
        ];
    }
}
