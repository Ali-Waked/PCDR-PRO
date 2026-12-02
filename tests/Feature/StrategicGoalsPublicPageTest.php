<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\StrategicPillar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class StrategicGoalsPublicPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Cache::flush();
    }

    public function test_objectives_page_exposes_one_sorted_goals_block_with_only_public_fields(): void
    {
        $last = $this->createGoal(9, 'آخر هدف', 'Last goal', 'وصف أخير', 'Last description');
        $first = $this->createGoal(2, 'أول هدف', 'First goal', 'وصف أول', 'First description');
        $this->createGoal(5, 'مخفي', 'Hidden goal', 'وصف مخفي', 'Hidden description', ContentStatus::Draft);
        $second = $this->createGoal(5, 'ثانٍ', 'Second goal', 'وصف ثانٍ', 'Second description');

        $response = $this->get('/ar/about/objectives')->assertOk();
        $props = $this->inertiaProps($response);

        $this->assertSame('Public/About/Objectives', $props['component'] ?? null);
        $this->assertSame(['goals'], array_keys((array) ($props['content'] ?? [])));

        $goals = (array) ($props['content']['goals'] ?? []);
        $this->assertSame([$first->getKey(), $second->getKey(), $last->getKey()], array_column($goals, 'id'));
        $this->assertSame([2, 5, 9], array_column($goals, 'order'));
        $this->assertSame(['أول هدف', 'ثانٍ', 'آخر هدف'], array_column($goals, 'title'));
        $this->assertSame(['وصف أول', 'وصف ثانٍ', 'وصف أخير'], array_column($goals, 'description'));

        foreach ($goals as $goal) {
            $this->assertSame(['id', 'order', 'title', 'description'], array_keys((array) $goal));
        }

        $serialized = json_encode($props, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Hidden goal', $serialized);
        $this->assertStringNotContainsString('محاور العمل', $serialized);

        $this->assertSame('الأهداف الاستراتيجية', $props['meta']['title'] ?? null);
        $this->assertSame(
            'أحد عشر هدفاً استراتيجياً توجّه عمل جمعية العمل التشاركي وبرامجها خلال الأعوام 2027–2029.',
            $props['meta']['description'] ?? null,
        );
    }

    public function test_objectives_component_maps_one_goals_section_without_detail_links(): void
    {
        $mapping = (string) file_get_contents(resource_path('js/Support/standaloneChildPage.js'));
        $start = strpos($mapping, 'export function aboutObjectivesPage');
        $end = strpos($mapping, 'export function aboutAchievementsPage');
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $pageMapping = substr($mapping, $start, $end - $start);
        $this->assertSame(1, substr_count($pageMapping, "id: '"));
        $this->assertStringContainsString("id: 'strategic-goals'", $pageMapping);
        $this->assertStringContainsString('kicker: copy.objectives', $pageMapping);
        $this->assertStringContainsString("type: 'goals'", $pageMapping);
        $this->assertStringContainsString('items: array(content?.goals)', $pageMapping);

        $component = (string) file_get_contents(resource_path('js/Components/RedesignHome/ProStandalonePage.vue'));
        $this->assertStringContainsString('<PageHero', $component);
        $this->assertStringNotContainsString('<b>01</b>', $component);
        $this->assertStringContainsString("import { padSectionNumber, sectionNumber } from '../../Support/sectionNumbering'", $component);
        $this->assertStringContainsString('function blockNumber(index)', $component);
        $this->assertStringContainsString('function goals(block)', $component);
        $this->assertStringContainsString('Number(left?.order ?? 0) - Number(right?.order ?? 0)', $component);
        $this->assertStringContainsString('goals(block)', $component);
        $this->assertStringContainsString(':id="`goal-${item.id}`"', $component);
        $this->assertStringContainsString('{{ padSectionNumber(itemIndex + 1) }}', $component);
        $this->assertStringContainsString('<h3>{{ item.title }}</h3>', $component);
        $this->assertStringContainsString('<p v-if="item.description">{{ item.description }}</p>', $component);
        $this->assertStringContainsString('.standalone-goal p{white-space:pre-line}', $component);

        $goalsPosition = strpos($component, "block.type === 'goals'");
        $emptyPosition = strpos($component, 'v-else class="panel standalone-empty"');
        $this->assertNotFalse($goalsPosition);
        $this->assertNotFalse($emptyPosition);

        $goalsTemplate = substr($component, $goalsPosition, $emptyPosition - $goalsPosition);
        $this->assertStringNotContainsString('<a ', $goalsTemplate);
        $this->assertStringNotContainsString('href=', $goalsTemplate);
    }

    private function createGoal(
        int $order,
        string $arabicTitle,
        string $englishTitle,
        string $arabicDescription,
        string $englishDescription,
        ContentStatus $status = ContentStatus::Published,
    ): StrategicPillar {
        $goal = StrategicPillar::query()->create([
            'status' => $status->value,
            'published_at' => $status === ContentStatus::Published ? now()->subDay() : null,
            'display_order' => $order,
        ]);

        foreach (['ar' => [$arabicTitle, $arabicDescription], 'en' => [$englishTitle, $englishDescription]] as $locale => [$title, $description]) {
            $goal->translations()->create([
                'locale' => $locale,
                'title' => $title,
                'description' => $description,
            ]);
        }

        return $goal;
    }

    /** @return array<string, mixed> */
    private function inertiaProps(TestResponse $response): array
    {
        $html = str_replace('\\/', '/', (string) $response->getContent());

        $this->assertSame(
            1,
            preg_match('/<script data-page="app" type="application\/json">(.*?)<\/script>/s', $html, $matches),
            'Inertia page payload was not found in the HTML response.',
        );

        $page = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($page);

        return array_merge(
            (array) ($page['props'] ?? []),
            ['component' => (string) ($page['component'] ?? '')],
        );
    }
}
