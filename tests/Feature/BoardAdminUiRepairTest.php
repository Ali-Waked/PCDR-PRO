<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BoardStatus;
use App\Models\BoardTerm;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class BoardAdminUiRepairTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const PERMISSIONS = [
        'board.view', 'board.create', 'board.update', 'board.delete', 'board.publish', 'board.reorder', 'board.restore',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('pcdr:permissions:sync');
    }

    public function test_board_members_index_renders_for_authorized_user(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $term = BoardTerm::factory()->current()->create([
            'status' => BoardStatus::published->value,
        ]);

        $this->actingAs($user)
            ->get(route('admin.board.members.index', ['locale' => 'ar', 'term' => $term->getKey()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Board/Members/Index')
                ->has('members')
                ->has('terms')
                ->has('summary')
                ->has('filters')
                ->where('can.create', true)
                ->where('can.update', true)
                ->where('can.delete', true)
                ->where('can.publish', true)
                ->where('can.reorder', true));
    }

    public function test_board_terms_index_renders_for_authorized_user(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        BoardTerm::factory()->current()->create([
            'status' => BoardStatus::published->value,
        ]);

        $this->actingAs($user)
            ->get(route('admin.board.terms.index', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Board/Terms/Index')
                ->has('terms')
                ->has('currentMembers')
                ->has('summary')
                ->has('statuses')
                ->where('can.create', true)
                ->where('can.update', true)
                ->where('can.delete', true)
                ->where('can.restore', true));
    }

    public function test_board_pages_require_view_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.board.members.index', ['locale' => 'ar']))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.board.terms.index', ['locale' => 'ar']))
            ->assertForbidden();
    }

    public function test_board_page_translation_keys_are_present_in_arabic_and_english(): void
    {
        $ar = require lang_path('ar/ui.php');
        $en = require lang_path('en/ui.php');

        $this->assertIsArray($ar['board_page'] ?? null);
        $this->assertIsArray($en['board_page'] ?? null);

        $required = [
            'terms_title', 'terms_subtitle', 'members_title', 'members_subtitle',
            'new_term', 'edit_term', 'new_member', 'edit_member',
            'back_to_terms', 'back_to_members', 'view_members',
            'start_next', 'save_order', 'publish', 'archive', 'restore',
            'make_current', 'move_up', 'move_down',
            'search', 'search_placeholder', 'all_terms', 'all_statuses', 'all_positions',
            'no_terms', 'no_terms_hint', 'no_members', 'no_members_hint',
            'consent_ok', 'consent_missing', 'publish_requires_consent',
            'current_badge', 'sample_notice',
        ];

        foreach ($required as $key) {
            $this->assertArrayHasKey($key, $ar['board_page'], "Missing ar board_page.$key");
            $this->assertArrayHasKey($key, $en['board_page'], "Missing en board_page.$key");
            $this->assertNotSame('', trim((string) $ar['board_page'][$key]), "Empty ar board_page.$key");
            $this->assertNotSame('', trim((string) $en['board_page'][$key]), "Empty en board_page.$key");
        }

        $this->assertSame(
            array_keys($ar['board_page']),
            array_keys($en['board_page']),
            'Board page translation keys must stay in parity between Arabic and English.'
        );
    }

    public function test_board_member_and_term_forms_render(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $term = BoardTerm::factory()->create(['status' => BoardStatus::draft->value]);

        $this->actingAs($user)
            ->get(route('admin.board.terms.create', ['locale' => 'ar']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Board/Terms/Form'));

        $this->actingAs($user)
            ->get(route('admin.board.members.create', ['locale' => 'ar', 'term' => $term->getKey()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Board/Members/Form'));
    }

    /** @param list<string> $keys */
    private function userWithPermissions(array $keys): User
    {
        $key = 'board-ui-test-'.uniqid();
        $role = Role::query()->create([
            'key' => $key,
            'name' => 'Board UI Test '.$key,
            'is_system' => false,
        ]);

        $ids = [];
        foreach ($keys as $key) {
            $definition = (array) config('permissions.'.$key, []);
            $permission = Permission::query()->firstOrCreate(['key' => $key], [
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'website',
                'is_protected' => false,
            ]);
            $ids[] = $permission->getKey();
        }

        $role->permissions()->sync($ids);
        $user = User::factory()->create();
        app(AccessManagementService::class)->syncRoles($user, [$role->getKey()]);

        return $user;
    }
}
