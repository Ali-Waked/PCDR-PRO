<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Board\PublishBoardMember;
use App\Actions\Board\ReorderBoardMembers;
use App\Actions\Board\SetCurrentBoardTerm;
use App\Enums\BoardPosition;
use App\Enums\BoardStatus;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\AuditLog;
use App\Models\BoardMember;
use App\Models\BoardTerm;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use Database\Seeders\BoardSeeder;
use Database\Seeders\CmsRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class BoardModuleTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALE = 'ar';

    /** @var list<string> */
    private const ALL_BOARD_PERMISSIONS = [
        'board.view', 'board.create', 'board.update', 'board.delete', 'board.publish', 'board.reorder', 'board.restore',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('pcdr:permissions:sync');
    }

    public function test_schema_enums_and_route_names_support_the_board_module(): void
    {
        $this->assertTrue(Schema::hasTable('board_terms'));
        $this->assertTrue(Schema::hasTable('board_term_translations'));
        $this->assertTrue(Schema::hasTable('board_members'));
        $this->assertTrue(Schema::hasTable('board_member_translations'));

        $this->assertTrue(Schema::hasColumns('board_terms', [
            'start_year', 'end_year', 'is_current', 'status', 'sort_order',
        ]));
        $this->assertTrue(Schema::hasColumns('board_members', [
            'board_term_id', 'slug', 'position', 'photo_media_id', 'member_since',
            'social_links', 'show_contact', 'consent_obtained', 'consent_date', 'status',
        ]));

        $this->assertSame([
            'chairman', 'vice_chairman', 'secretary', 'deputy_secretary',
            'treasurer', 'deputy_treasurer', 'member',
        ], BoardPosition::values());
        $this->assertSame(['draft', 'published', 'archived'], BoardStatus::values());
        $this->assertSame('رئيس مجلس الإدارة', BoardPosition::chairman->label('ar'));

        foreach (['board.index', 'public.about.board'] as $name) {
            $this->assertTrue(Route::has($name));
        }

        foreach ([
            'terms.index', 'terms.create', 'terms.store', 'terms.edit', 'terms.update',
            'terms.destroy', 'terms.restore', 'terms.make-current', 'terms.start-next',
            'members.index', 'members.create', 'members.store', 'members.edit',
            'members.update', 'members.destroy', 'members.restore', 'members.reorder',
            'members.publish', 'members.archive',
        ] as $action) {
            $this->assertTrue(Route::has('admin.board.'.$action), $action);
        }

        $this->assertContains('board.reorder', array_keys(config('permissions', [])));
    }

    public function test_term_crud_renders_inertia_pages_and_writes_audit_logs(): void
    {
        $editor = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);

        $this->actingAs($editor)->get($this->adminRoute('terms.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Board/Terms/Index')
                ->has('terms')
                ->has('summary')
                ->where('can.create', true));

        $this->actingAs($editor)->get($this->adminRoute('terms.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Board/Terms/Form')->where('term', null));

        $this->actingAs($editor)->post($this->adminRoute('terms.store'), [
            'start_year' => 2030,
            'end_year' => 2033,
            'is_current' => true,
            'status' => BoardStatus::published->value,
            'translations' => [
                'ar' => ['title' => 'الدورة الأولى', 'description' => 'وصف عربي'],
                'en' => ['title' => 'First term', 'description' => 'English description'],
            ],
        ])->assertRedirect($this->adminRoute('terms.index'));

        $first = BoardTerm::query()->where('start_year', 2030)->firstOrFail();
        $this->assertTrue($first->is_current);
        $this->assertSame(1, BoardTerm::query()->where('is_current', true)->count());

        $this->actingAs($editor)->post($this->adminRoute('terms.store'), [
            'start_year' => 2034,
            'end_year' => 2037,
            'is_current' => true,
            'translations' => [
                'ar' => ['title' => 'الدورة الثانية'],
                'en' => ['title' => 'Second term'],
            ],
        ])->assertRedirect($this->adminRoute('terms.index'));

        $second = BoardTerm::query()->where('start_year', 2034)->firstOrFail();
        $this->assertSame(1, BoardTerm::query()->where('is_current', true)->count());
        $this->assertSame($second->getKey(), BoardTerm::query()->where('is_current', true)->value('id'));

        $this->actingAs($editor)->get($this->adminRoute('terms.edit', $first->getKey()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Board/Terms/Form')
                ->where('term.id', $first->getKey())
                ->where('term.title', 'الدورة الأولى'));

        $this->actingAs($editor)->put($this->adminRoute('terms.update', $first->getKey()), [
            'sort_order' => 9,
            'translations' => [
                'ar' => ['title' => 'الدورة الأولى المعدلة'],
            ],
        ])->assertRedirect($this->adminRoute('terms.index'));
        $this->assertSame(9, $first->fresh()->sort_order);

        $this->actingAs($editor)->post($this->adminRoute('terms.make-current', $first->getKey()))
            ->assertRedirect($this->adminRoute('terms.index'));
        $this->assertSame([$first->getKey()], BoardTerm::query()->where('is_current', true)->pluck('id')->all());

        $this->actingAs($editor)->delete($this->adminRoute('terms.destroy', $first->getKey()))
            ->assertRedirect($this->adminRoute('terms.index'));
        $this->assertSoftDeleted('board_terms', ['id' => $first->getKey()]);

        $this->actingAs($editor)->post($this->adminRoute('terms.restore', $first->getKey()))
            ->assertRedirect($this->adminRoute('terms.index'));
        $this->assertDatabaseHas('board_terms', ['id' => $first->getKey(), 'deleted_at' => null]);

        $this->assertTrue(AuditLog::query()->where('action', 'board_term.created')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'board_term.current_changed')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'board_term.deleted')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'board_term.restored')->exists());
    }

    public function test_set_current_action_guarantees_exactly_one_current_term(): void
    {
        $first = BoardTerm::factory()->current()->create();
        $second = BoardTerm::factory()->current()->create();

        $result = app(SetCurrentBoardTerm::class)->handle($second);

        $this->assertTrue($result->is_current);
        $this->assertSame([$second->getKey()], BoardTerm::query()->where('is_current', true)->pluck('id')->all());
        $this->assertFalse($first->fresh()->is_current);
    }

    public function test_start_next_term_copies_selected_members_as_drafts_without_private_data(): void
    {
        $editor = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);
        $source = BoardTerm::factory()->current()->create();

        $member = BoardMember::factory()->for($source, 'term')->published()->create([
            'email' => 'private@example.test',
            'phone' => '+970500000000',
            'show_contact' => true,
            'position' => BoardPosition::chairman->value,
            'consent_note' => 'موافقة خاصة',
        ]);
        $member->translations()->create([
            'locale' => 'ar',
            'name' => 'عضو سابق',
        ]);

        $this->actingAs($editor)->post($this->adminRoute('terms.start-next', $source->getKey()), [
            'start_year' => (int) $source->end_year + 1,
            'end_year' => (int) $source->end_year + 4,
            'member_ids' => [$member->getKey()],
            'translations' => [
                'ar' => ['title' => 'الدورة الجديدة'],
                'en' => ['title' => 'New term'],
            ],
        ])->assertRedirect($this->adminRoute('terms.index'));

        $newTerm = BoardTerm::query()->where('start_year', (int) $source->end_year + 1)->firstOrFail();
        $copied = BoardMember::query()->forTerm($newTerm->getKey())->firstOrFail();

        $this->assertSame(BoardStatus::draft->value, $copied->status);
        $this->assertSame(BoardPosition::chairman->value, $copied->position->value);
        $this->assertNull($copied->email);
        $this->assertNull($copied->phone);
        $this->assertNull($copied->photo_media_id);
        $this->assertNull($copied->consent_note);
        $this->assertFalse($copied->consent_obtained);
        $this->assertFalse($copied->show_contact);
        $this->assertSame('عضو سابق', $copied->translate('ar')->name);
        $this->assertTrue(AuditLog::query()->where('action', 'board_term.started_from_previous')->exists());
    }

    public function test_member_save_generates_unique_slug_sanitizes_html_and_normalizes_social_links(): void
    {
        $editor = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);
        $term = BoardTerm::factory()->create();

        $payload = [
            'term_id' => $term->getKey(),
            'position' => BoardPosition::chairman->value,
            'social_links' => [
                'linkedin' => 'https://www.linkedin.com/company/example',
                'x' => 'https://x.com/example',
            ],
            'translations' => [
                'ar' => [
                    'name' => 'أحمد العتيبي',
                    'role' => 'رئيس المجلس',
                    'body' => '<p>سيرة آمنة</p><script>alert(1)</script>',
                ],
                'en' => ['name' => 'Ahmed Al-Otaibi', 'role' => 'Chairman'],
            ],
        ];

        $this->actingAs($editor)->post($this->adminRoute('members.store'), $payload)
            ->assertRedirect($this->adminRoute('members.index'));

        $first = BoardMember::query()->forTerm($term->getKey())
            ->where('position', BoardPosition::chairman)
            ->firstOrFail();
        $this->assertNotSame('', $first->slug);
        $this->assertStringNotContainsString('script', (string) $first->translate('ar')->bio);
        $this->assertSame([
            'linkedin' => 'https://www.linkedin.com/company/example',
            'x' => 'https://x.com/example',
        ], $first->social_links);

        $this->actingAs($editor)->post($this->adminRoute('members.store'), $payload)
            ->assertSessionHasErrors('message');
        $this->assertSame(1, BoardMember::query()->forTerm($term->getKey())->where('position', BoardPosition::chairman)->count());

        $this->actingAs($editor)->post($this->adminRoute('members.store'), [
            ...$payload,
            'position' => BoardPosition::member->value,
        ])->assertRedirect($this->adminRoute('members.index'));

        $this->assertSame(2, BoardMember::query()->forTerm($term->getKey())->count());
        $this->assertNotSame($first->slug, BoardMember::query()->forTerm($term->getKey())->whereKeyNot($first->getKey())->value('slug'));
    }

    public function test_member_photo_endpoint_stores_public_media_and_returns_its_id(): void
    {
        Storage::fake('public');
        $editor = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);

        $response = $this->actingAs($editor)->postJson($this->adminRoute('members.photo'), [
            'photo' => $this->memberPhotoUpload(),
            'alt_text' => 'صورة عضو',
        ]);

        $response->assertOk()->assertJsonStructure(['id', 'url', 'alt']);

        $media = Media::query()->findOrFail($response->json('id'));
        $this->assertFalse((bool) $media->is_restricted);
        $this->assertSame(config('website.uploads.public_disk'), $media->disk);
        Storage::disk($media->disk)->assertExists($media->path);
        $this->assertSame('صورة عضو', $media->t('alt_text', 'ar'));
    }

    public function test_publish_requires_documented_consent(): void
    {
        $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);
        $member = BoardMember::factory()->create([
            'consent_obtained' => false,
            'consent_date' => null,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('لا يمكن نشر العضو قبل توثيق موافقته على النشر.');

        app(PublishBoardMember::class)->handle($member);
    }

    public function test_publish_succeeds_when_consent_is_documented(): void
    {
        $publisher = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);
        $member = BoardMember::factory()->create([
            'status' => BoardStatus::draft->value,
            'consent_obtained' => true,
            'consent_date' => now()->toDateString(),
        ]);

        $this->actingAs($publisher)->post($this->adminRoute('members.publish', $member->getKey()), [])
            ->assertRedirect($this->adminRoute('members.index'));

        $this->assertSame(BoardStatus::published->value, $member->fresh()->status);
        $this->assertNotNull($member->fresh()->published_at);
        $this->assertTrue(AuditLog::query()->where('action', 'board_member.published')->exists());
    }

    public function test_admin_index_renders_inertia_filters_and_members_count(): void
    {
        $editor = $this->makeUserWithRole('content-editor', [
            'board.view', 'board.create', 'board.update', 'board.delete', 'board.reorder', 'board.restore',
        ]);
        $term = BoardTerm::factory()->current()->create();

        $chairman = BoardMember::factory()->for($term, 'term')->published()->create([
            'position' => BoardPosition::chairman->value,
            'email' => 'chair@example.test',
        ]);
        $chairman->translations()->create(['locale' => 'ar', 'name' => 'رئيس المجلس']);

        $draft = BoardMember::factory()->for($term, 'term')->create([
            'position' => BoardPosition::member->value,
            'email' => 'draft@example.test',
        ]);
        $draft->translations()->create(['locale' => 'ar', 'name' => 'عضو مسودة']);

        $this->actingAs($editor)->get($this->adminRoute('members.index', [
            'term' => $term->getKey(),
            'status' => BoardStatus::published->value,
            'search' => 'رئيس',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Board/Members/Index')
                ->has('members', 1)
                ->where('members.0.id', $chairman->getKey())
                ->where('members.0.email', 'chair@example.test')
                ->where('filters.term', $term->getKey())
                ->where('summary.published', 1)
                ->where('summary.draft', 1)
                ->where('can.publish', false)
                ->where('can.reorder', true));

        $this->actingAs($editor)->get($this->adminRoute('terms.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('terms.0.members_count', 2));

        $this->actingAs($editor)->get($this->adminRoute('members.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Board/Members/Form')->where('member', null));

        $this->actingAs($editor)->get($this->adminRoute('members.edit', $chairman->getKey()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Board/Members/Form')
                ->where('member.id', $chairman->getKey()));
    }

    public function test_public_page_excludes_private_data_and_only_lists_visible_members(): void
    {
        $term = BoardTerm::factory()->current()->create();
        $term->translations()->create(['locale' => 'ar', 'title' => 'الدورة الحالية']);

        $visible = BoardMember::factory()->for($term, 'term')->published()->create([
            'email' => 'visible@example.test',
            'phone' => '+970500000001',
            'show_contact' => true,
            'member_since' => 2026,
            'sort_order' => 0,
            'social_links' => ['linkedin' => 'https://www.linkedin.com/company/example'],
        ]);
        $visible->translations()->create(['locale' => 'ar', 'name' => 'العضو المنشور']);

        $hiddenContact = BoardMember::factory()->for($term, 'term')->published()->create([
            'show_contact' => false,
            'sort_order' => 1,
        ]);
        $hiddenContact->translations()->create(['locale' => 'ar', 'name' => 'عضو بلا تواصل']);

        $draft = BoardMember::factory()->for($term, 'term')->create();
        $draft->translations()->create(['locale' => 'ar', 'name' => 'عضو مسودة']);

        $noConsent = BoardMember::factory()->for($term, 'term')->create([
            'status' => BoardStatus::published->value,
            'consent_obtained' => false,
            'consent_date' => null,
        ]);
        $noConsent->translations()->create(['locale' => 'ar', 'name' => 'عضو بلا موافقة']);

        $deleted = BoardMember::factory()->for($term, 'term')->published()->create();
        $deleted->translations()->create(['locale' => 'ar', 'name' => 'عضو محذوف']);
        $deleted->delete();

        $this->get(route('board.index', ['locale' => self::LOCALE]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About/Board')
                ->has('members', 2)
                ->where('members.0.id', $visible->getKey())
                ->where('members.0.name', 'العضو المنشور')
                ->where('members.0.contact.email', 'visible@example.test')
                ->where('members.0.social_links.linkedin', 'https://www.linkedin.com/company/example')
                ->missing('members.0.email')
                ->missing('members.0.phone')
                ->missing('members.0.consent_obtained')
                ->missing('members.0.consent_date')
                ->missing('members.0.consent_note')
                ->missing('members.0.show_contact')
                ->missing('members.1.contact')
                ->where('meta.json_ld.@type', 'Organization')
                ->where('meta.json_ld.member.0.@type', 'Person'));

        $publicMembers = $this->publicBoardMembers();
        $publicIds = array_column($publicMembers, 'id');
        $this->assertContains($visible->getKey(), $publicIds);
        $this->assertNotContains($draft->getKey(), $publicIds);
        $this->assertNotContains($noConsent->getKey(), $publicIds);
        $this->assertNotContains($deleted->getKey(), $publicIds);

        $this->get(route('public.about.board', ['locale' => self::LOCALE]))->assertOk();
    }

    public function test_public_board_final_section_uses_the_shared_white_surface(): void
    {
        $board = (string) file_get_contents(resource_path('js/Pages/Public/About/Board.vue'));
        $objectives = (string) file_get_contents(resource_path('js/Components/RedesignHome/ProStandalonePage.vue'));
        $tokens = (string) file_get_contents(resource_path('css/pcdr-prototype.css'));

        preg_match('/\.board-stage\s*\{(.*?)\n\}/s', $board, $matches);
        $stageBlock = $matches[1] ?? '';

        $this->assertStringContainsString('<PageHero :title="title" next="surface" title-id="board-page-title" />', $board);
        $this->assertStringContainsString('background: var(--surface)', $stageBlock);
        $this->assertStringContainsString('color: var(--ink)', $stageBlock);
        $this->assertStringNotContainsString('background: var(--stage)', $stageBlock);
        $this->assertStringContainsString('--surface:#FFFFFF', $tokens);
        $this->assertStringContainsString('.standalone-section:nth-child(even){background:var(--surface)}', $objectives);
    }

    public function test_reorder_persists_order_and_rejects_members_from_another_term(): void
    {
        $editor = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);
        $term = BoardTerm::factory()->create();
        $otherTerm = BoardTerm::factory()->create();

        $first = BoardMember::factory()->for($term, 'term')->create(['sort_order' => 0]);
        $second = BoardMember::factory()->for($term, 'term')->create(['sort_order' => 1]);
        $foreign = BoardMember::factory()->for($otherTerm, 'term')->create();

        $this->actingAs($editor)->post($this->adminRoute('members.reorder', $term->getKey()), [
            'orders' => [
                ['id' => $second->getKey(), 'sort_order' => 0],
                ['id' => $first->getKey(), 'sort_order' => 1],
            ],
        ])->assertRedirect($this->adminRoute('members.index'));

        $this->assertSame(0, $second->fresh()->sort_order);
        $this->assertSame(1, $first->fresh()->sort_order);

        $this->expectException(\InvalidArgumentException::class);
        app(ReorderBoardMembers::class)->handle($term, [
            $foreign->getKey() => 0,
        ]);
    }

    public function test_public_cache_is_invalidated_after_publish_and_reorder(): void
    {
        $publisher = $this->userWithPermissions(self::ALL_BOARD_PERMISSIONS);
        $term = BoardTerm::factory()->current()->create([
            'status' => BoardStatus::published->value,
        ]);

        $first = BoardMember::factory()->for($term, 'term')->create([
            'status' => BoardStatus::draft->value,
            'consent_obtained' => true,
            'consent_date' => now()->toDateString(),
            'sort_order' => 0,
        ]);
        $first->translations()->create(['locale' => 'ar', 'name' => 'العضو المنتظر']);
        $second = BoardMember::factory()->for($term, 'term')->published()->create(['sort_order' => 1]);
        $second->translations()->create(['locale' => 'ar', 'name' => 'عضو منشور']);

        $this->assertCount(1, $this->publicBoardMembers());

        $this->actingAs($publisher)->post($this->adminRoute('members.publish', $first->getKey()), [])
            ->assertRedirect($this->adminRoute('members.index'));

        $this->assertCount(2, $this->publicBoardMembers());

        $this->actingAs($publisher)->post($this->adminRoute('members.reorder', $term->getKey()), [
            'orders' => [
                ['id' => $second->getKey(), 'sort_order' => 0],
                ['id' => $first->getKey(), 'sort_order' => 1],
            ],
        ])->assertRedirect($this->adminRoute('members.index'));

        $members = $this->publicBoardMembers();
        $this->assertSame($second->getKey(), $members[0]['id']);
        $this->assertSame($first->getKey(), $members[1]['id']);
    }

    public function test_sitemap_contains_localized_board_urls_with_alternates(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $response->assertSee(url('/ar/about/board'), false)
            ->assertSee(url('/en/about/board'), false)
            ->assertSee('hreflang="ar"', false)
            ->assertSee('hreflang="en"', false);
    }

    public function test_permission_matrix_and_policy_gates(): void
    {
        $all = $this->makeUserWithRole('super-admin', self::ALL_BOARD_PERMISSIONS);
        $admin = $this->makeUserWithRole('admin', self::ALL_BOARD_PERMISSIONS);
        $editor = $this->makeUserWithRole('editor-without-publish', [
            'board.view', 'board.create', 'board.update', 'board.delete', 'board.reorder', 'board.restore',
        ]);
        $viewer = $this->makeUserWithRole('viewer', ['board.view']);

        $term = BoardTerm::factory()->create();
        $member = BoardMember::factory()->for($term, 'term')->create();

        $this->assertTrue(Gate::forUser($all)->allows('viewAny', BoardTerm::class));
        $this->assertTrue(Gate::forUser($admin)->allows('publish', $member));
        $this->assertFalse(Gate::forUser($editor)->allows('publish', $member));
        $this->assertTrue(Gate::forUser($editor)->allows('update', $member));
        $this->assertTrue(Gate::forUser($editor)->allows('reorder', $member));
        $this->assertFalse(Gate::forUser($viewer)->allows('create', BoardMember::class));

        $this->actingAs($viewer)->get($this->adminRoute('terms.index'))->assertOk();
        $this->actingAs($viewer)->post($this->adminRoute('terms.store'), [])->assertForbidden();
        $this->actingAs($editor)->post($this->adminRoute('members.publish', $member->getKey()), [])
            ->assertForbidden();
        $this->actingAs($admin)->postJson($this->adminRoute('members.publish', $member->getKey()), [])
            ->assertStatus(422);
    }

    public function test_cms_role_seeder_assigns_board_permissions_without_granting_publish_to_editors(): void
    {
        $this->seed(CmsRolesSeeder::class);

        $admin = Role::query()->where('key', 'website_administrator')->firstOrFail();
        $editor = Role::query()->where('key', 'content_editor')->firstOrFail();
        $reviewer = Role::query()->where('key', 'publisher_reviewer')->firstOrFail();

        $adminPermissions = $admin->permissions()->pluck('key')->all();
        $editorPermissions = $editor->permissions()->pluck('key')->all();
        $reviewerPermissions = $reviewer->permissions()->pluck('key')->all();

        foreach (self::ALL_BOARD_PERMISSIONS as $permission) {
            $this->assertContains($permission, $adminPermissions);
        }

        $this->assertContains('board.reorder', $editorPermissions);
        $this->assertNotContains('board.publish', $editorPermissions);
        $this->assertSame(['board.view'], array_values(array_intersect(self::ALL_BOARD_PERMISSIONS, $reviewerPermissions)));
    }

    public function test_seeder_uses_clearly_marked_sample_members_only(): void
    {
        $this->seed(BoardSeeder::class);

        $current = BoardTerm::query()->where('is_current', true)->firstOrFail();
        $this->assertSame(2026, (int) $current->start_year);
        $this->assertSame(2029, (int) $current->end_year);
        $this->assertSame(1, BoardTerm::query()->where('is_current', true)->count());
        $this->assertSame(8, BoardMember::query()->forTerm($current->getKey())->count());
        $this->assertSame(1, BoardMember::query()->forTerm($current->getKey())
            ->where('position', BoardPosition::chairman)->count());

        $previous = BoardTerm::query()->where('start_year', 2023)->firstOrFail();
        $this->assertSame(BoardStatus::archived->value, $previous->status);
        $this->assertSame(1, BoardMember::query()->forTerm($previous->getKey())->count());
        $this->assertSame(
            BoardPosition::chairman,
            BoardMember::query()->forTerm($previous->getKey())->firstOrFail()->position,
        );

        $names = BoardMember::query()->with('translations')->get()
            ->flatMap(fn (BoardMember $member): array => $member->translations->pluck('name')->all())
            ->all();

        $this->assertNotSame([], $names);
        foreach ($names as $name) {
            $this->assertTrue(
                str_contains((string) $name, 'تجريبي') || str_contains((string) $name, 'Sample'),
                'Seeded board names must be clearly marked as sample data.',
            );
        }
    }

    /** @param list<string> $permissions */
    private function userWithPermissions(array $permissions): User
    {
        return $this->makeUserWithRole('board-tester-'.uniqid(), $permissions);
    }

    /** @param list<string> $permissions */
    private function makeUserWithRole(string $key, array $permissions): User
    {
        $role = Role::query()->create([
            'key' => $key,
            'name' => $key,
        ]);

        $ids = [];
        foreach ($permissions as $permissionKey) {
            $definition = (array) config('permissions.'.$permissionKey, []);
            $permission = Permission::query()->firstOrCreate(['key' => $permissionKey], [
                'name' => $definition['label'] ?? $permissionKey,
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

    /** @param array<string, mixed>|int|string $parameters */
    private function adminRoute(string $name, array|int|string $parameters = []): string
    {
        if (! is_array($parameters)) {
            $key = str_contains($name, 'terms.') || $name === 'members.reorder' ? 'term' : 'member';
            $parameters = [$key => $parameters];
        }

        return route('admin.board.'.$name, ['locale' => self::LOCALE, ...$parameters]);
    }

    private function memberPhotoUpload(string $name = 'member.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAMgAAADICAIAAAAiOjnJAAABeElEQVR42u3SMQ0AAAgEsXeENByhFRMMDE2q4HKpHjgXCTAWxsJYYCyMhbHAWBgLY4GxMBbGAmNhLIwFxsJYGAuMhbEwFhgLY2EsMBbGwlhgLIyFscBYGAtjgbEwFsYCY2EsjAXGwlgYC4yFsTAWGAtjYSwwFsbCWGAsjIWxwFgYC2OBsTAWxgJjYSyMBcbCWBgLjIWxMBYYC2NhLDAWxsJYYCyMhbHAWBgLY4GxMBbGAmNhLIyFsVTAWBgLY4GxMBbGAmNhLIwFxsJYGAuMhbEwFhgLY2EsMBbGwlhgLIyFscBYGAtjgbEwFsYCY2EsjAXGwlgYC4yFsTAWGAtjYSwwFsbCWGAsjIWxwFgYC2OBsTAWxgJjYSyMBcbCWBgLjIWxMBYYC2NhLDAWxsJYYCyMhbHAWBgLY4GxMBbGAmNhLIwFxsJYGAtjqYCxMBbGAmNhLIwFxsJYGAuMhbEwFhgLY2EsMBbGwlhgLIyFscBYGAtjgbH4ZgGB7OpBnQKsjQAAAABJRU5ErkJggg==',
            true,
        );
        self::assertNotFalse($png);

        /** @var UploadedFile $file */
        $file = UploadedFile::fake()->createWithContent($name, $png)->mimeType('image/png');

        return $file;
    }

    /** @return list<array<string, mixed>> */
    private function publicBoardMembers(): array
    {
        $version = app(HandleInertiaRequests::class)->version(request());
        $members = $this->get(
            route('board.index', ['locale' => self::LOCALE]),
            ['X-Inertia' => 'true', 'X-Inertia-Version' => $version],
        )->json('props.members');

        return is_array($members) ? $members : [];
    }
}
