<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\TransitionContentStatus;
use App\Enums\ContentStatus;
use App\Models\Article;
use App\Models\AuditArchive;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessManagementService;
use App\Services\AuditLifecycleNotifier;
use App\Services\ComplaintService;
use App\Services\NotificationDispatcher;
use App\Services\Phase5\NotificationCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminNotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config()->set('inertia.testing.ensure_pages_exist', false);
        config()->set('queue.default', 'sync');
        config()->set('complaints.notifications.status_email_enabled', false);
    }

    public function test_inbox_is_private_and_json_read_endpoints_only_touch_own_rows(): void
    {
        $user = $this->userWith(['notifications.view']);
        $other = $this->userWith(['notifications.view']);
        $first = $this->insertNotification($user, $this->safeData('task'));
        $second = $this->insertNotification($user, $this->safeData('contact'));
        $foreign = $this->insertNotification($other, $this->safeData('complaint'));

        $notifications = app(NotificationCenterService::class);
        $this->assertSame(2, $notifications->unreadCount($user));
        $this->assertSame(2, $notifications->inbox($user)->total());
        $this->assertSame(1, $notifications->inbox($user, ['per_page' => 1, 'page' => 2])->count());

        $this->actingAs($user);

        $this->post('/ar/operations/phase5/notifications/'.$foreign.'/read-json')
            ->assertOk()
            ->assertJson(['ok' => false, 'unread_count' => 2]);
        $this->assertNull(DB::table('notifications')->where('id', $foreign)->value('read_at'));

        $this->post('/ar/operations/phase5/notifications/'.$first.'/read-json')
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 1]);
        $this->assertNotNull(DB::table('notifications')->where('id', $first)->value('read_at'));

        $this->post('/ar/operations/phase5/notifications/read-all-json')
            ->assertOk()
            ->assertJson(['marked' => 1, 'unread_count' => 0]);
    }

    public function test_summary_endpoint_returns_exact_shape_and_bounded_safe_rows(): void
    {
        $user = $this->userWith(['notifications.view']);

        for ($index = 0; $index < 8; $index++) {
            $data = $this->safeData('contact');
            $data['narrative'] = 'Private narrative '.$index;
            $this->insertNotification($user, $data);
        }

        $summary = app(NotificationCenterService::class)->summary($user);
        $this->assertSame(['unread_count', 'notifications'], array_keys($summary));
        $this->assertSame(8, $summary['unread_count']);
        $this->assertCount(6, $summary['notifications']);
        $this->assertSame([
            'id', 'category', 'priority', 'title_key', 'preview_key', 'resource_type',
            'resource_id', 'url', 'sensitive', 'read_at', 'created_at',
        ], array_keys($summary['notifications'][0]));

        $response = $this->actingAs($user)
            ->get('/ar/operations/phase5/notifications/summary')
            ->assertOk()
            ->assertJsonPath('unread_count', 8)
            ->assertJsonCount(6, 'notifications');

        $this->assertStringNotContainsString('Private narrative', (string) $response->getContent());
    }

    public function test_dispatcher_whitelists_payload_keys_and_dedupes_retries(): void
    {
        $recipient = $this->userWith(['inquiries.view_all']);
        $dispatcher = app(NotificationDispatcher::class);

        $this->assertSame(1, $dispatcher->contactReceived(4242));
        $this->assertSame(0, $dispatcher->contactReceived(4242));
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $recipient->id)->count());

        $row = DB::table('notifications')->where('notifiable_id', $recipient->id)->firstOrFail();
        $data = json_decode((string) $row->data, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([
            'category', 'priority', 'title_key', 'preview_key', 'resource_type',
            'resource_id', 'url', 'sensitive',
        ], array_keys($data));
        $this->assertSame('contact', $data['category']);
        $this->assertSame('normal', $data['priority']);
        $this->assertSame('notifications_center.contact_received_title', $data['title_key']);
        $this->assertSame('/ar/cms/inquiries?type=contact', $data['url']);
        $this->assertFalse($data['sensitive']);
        $this->assertStringStartsWith('phase5:', (string) $row->type);
    }

    public function test_contact_submission_notifies_inquiry_staff_without_leaking_message_data(): void
    {
        $staff = $this->userWith(['inquiries.view_all', 'inquiries.view']);

        $this->post('/en/contact', [
            'name' => 'Secret Reporter',
            'email' => 'secret.reporter@example.test',
            'subject' => 'Confidential subject line',
            'message' => 'A confidential narrative that must never be persisted in a notification.',
        ])->assertRedirect();

        $row = DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->title_key', 'notifications_center.contact_received_title')
            ->firstOrFail();

        $payload = (string) $row->data;
        $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('/en/cms/inquiries?type=contact', $data['url'] ?? null);
        $this->assertSame('contact', $data['category'] ?? null);
        $this->assertStringNotContainsString('Secret Reporter', $payload);
        $this->assertStringNotContainsString('secret.reporter@example.test', $payload);
        $this->assertStringNotContainsString('Confidential subject line', $payload);
        $this->assertStringNotContainsString('confidential narrative', $payload);
        $this->assertSame(1, DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->title_key', 'notifications_center.contact_received_title')
            ->count());
        $this->assertSame(0, DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->category', 'system')
            ->count());
    }

    public function test_complaint_intake_status_changes_and_attention_use_safe_in_app_payloads(): void
    {
        $staff = $this->userWith([
            'complaints.view_all', 'complaints.view_assigned', 'inquiries.view', 'notifications.view',
        ]);
        $actor = $this->userWith(['complaints.view_all', 'notifications.view']);

        $complaint = app(ComplaintService::class)->submit([
            'category' => 'service_delivery',
            'subject' => 'Private complaint subject',
            'body' => 'Private complaint narrative',
            'locale' => 'en',
            'name' => 'Private Complainant',
            'email' => 'private.complainant@example.test',
            'contact_method' => 'email',
        ], Request::create('/', 'POST'));

        $submitted = DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->title_key', 'notifications_center.complaint_submitted_title')
            ->firstOrFail();
        $submittedData = json_decode((string) $submitted->data, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('complaint', $submittedData['category']);
        $this->assertSame('normal', $submittedData['priority']);
        $this->assertSame('/ar/cms/inquiries?type=complaints', $submittedData['url']);
        $this->assertStringNotContainsString('Private complaint', (string) $submitted->data);
        $this->assertStringNotContainsString('private.complainant@example.test', (string) $submitted->data);
        $this->assertSame(1, DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->category', 'complaint')
            ->where('data->title_key', 'notifications_center.complaint_submitted_title')
            ->count());
        $this->assertSame(0, DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->category', 'system')
            ->count());

        $this->assertSame(2, app(NotificationDispatcher::class)->complaintSubmitted($complaint->id, true));
        $this->assertSame(1, DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->title_key', 'notifications_center.complaint_submitted_title')
            ->where('data->priority', 'high')
            ->count());

        $complaint->update(['assigned_to' => $staff->id]);
        app(ComplaintService::class)->changeStatus($complaint, 'under_review', $actor);

        $changed = DB::table('notifications')
            ->where('notifiable_id', $staff->id)
            ->where('data->title_key', 'notifications_center.complaint_status_title')
            ->firstOrFail();
        $changedData = json_decode((string) $changed->data, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('complaint', $changedData['category']);
        $this->assertSame('normal', $changedData['priority']);
        $this->assertSame('/ar/cms/inquiries?type=complaints', $changedData['url']);
        $this->assertSame(0, DB::table('notifications')
            ->where('notifiable_id', $actor->id)
            ->where('data->title_key', 'notifications_center.complaint_status_title')
            ->count());
    }

    public function test_content_transitions_notify_reviewers_and_managers_but_not_actor(): void
    {
        $reviewer = $this->userWith(['news.publish', 'notifications.view']);
        $manager = $this->userWith(['news.view', 'notifications.view']);
        $actor = $this->userWith(['news.publish', 'news.view', 'news.update', 'notifications.view']);

        $article = Article::query()->create(['status' => ContentStatus::Draft->value]);
        $article->translations()->create([
            'locale' => 'ar',
            'slug' => 'content-notification-test',
            'title' => 'محتوى للمراجعة',
        ]);

        $transitions = app(TransitionContentStatus::class);
        $transitions->handle($article, ContentStatus::PendingReview, $actor);
        $transitions->handle($article, ContentStatus::Approved, $actor);
        $transitions->handle($article, ContentStatus::Published, $actor);

        $reviewRow = DB::table('notifications')
            ->where('notifiable_id', $reviewer->id)
            ->where('data->title_key', 'notifications_center.content_review_title')
            ->firstOrFail();
        $reviewData = json_decode((string) $reviewRow->data, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('content', $reviewData['category']);
        $this->assertSame('normal', $reviewData['priority']);
        $this->assertSame('/ar/cms/news', $reviewData['url']);

        $publishedRow = DB::table('notifications')
            ->where('notifiable_id', $manager->id)
            ->where('data->title_key', 'notifications_center.content_published_title')
            ->firstOrFail();
        $publishedData = json_decode((string) $publishedRow->data, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('content', $publishedData['category']);
        $this->assertSame('low', $publishedData['priority']);

        $this->assertSame(0, DB::table('notifications')
            ->where('notifiable_id', $actor->id)
            ->where('data->category', 'content')
            ->count());
        $this->assertSame(0, DB::table('notifications')
            ->where('data->title_key', 'notifications_center.content_approved_title')
            ->count());
    }

    public function test_system_failure_notifications_are_owner_only_and_omit_error_text(): void
    {
        $owner = $this->userWith(['notifications.view'], true);
        $other = $this->userWith(['settings.view', 'notifications.view']);
        $notifier = app(AuditLifecycleNotifier::class);

        $notifier->archiveCreated(AuditArchive::factory()->create());
        $this->assertSame(0, DB::table('notifications')
            ->where('notifiable_id', $owner->id)
            ->where('data->title_key', 'notifications_center.system_failure_title')
            ->count());

        $archive = AuditArchive::factory()->failed()->create();
        $notifier->archiveFailed($archive, 'sensitive failure details');
        $notifier->archiveFailed($archive, 'retry failure details');

        $row = DB::table('notifications')
            ->where('notifiable_id', $owner->id)
            ->where('data->title_key', 'notifications_center.system_failure_title')
            ->firstOrFail();
        $data = json_decode((string) $row->data, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('system', $data['category']);
        $this->assertSame('high', $data['priority']);
        $this->assertSame('/ar/admin/settings', $data['url']);
        $this->assertStringNotContainsString('sensitive failure details', (string) $row->data);
        $this->assertSame(1, DB::table('notifications')
            ->where('notifiable_id', $owner->id)
            ->where('data->title_key', 'notifications_center.system_failure_title')
            ->count());
        $this->assertSame(0, DB::table('notifications')
            ->where('notifiable_id', $other->id)
            ->where('data->title_key', 'notifications_center.system_failure_title')
            ->count());
    }

    public function test_cleanup_preserves_unread_and_protected_categories(): void
    {
        $user = $this->userWith(['notifications.view']);
        $old = now()->subDays(120)->toDateTimeString();
        $recent = now()->subDay()->toDateTimeString();

        $expired = $this->insertNotification($user, $this->safeData('system'), $old, true);
        $contact = $this->insertNotification($user, $this->safeData('contact'), $old, true);
        $complaint = $this->insertNotification($user, $this->safeData('complaint'), $old, true);
        $content = $this->insertNotification($user, $this->safeData('content'), $old, true);
        $unread = $this->insertNotification($user, $this->safeData('system'), $old, false);
        $fresh = $this->insertNotification($user, $this->safeData('system'), $recent, true);

        Artisan::call('notifications:cleanup', ['--dry-run' => true, '--days' => 90]);
        $this->assertSame(6, DB::table('notifications')->count());

        Artisan::call('notifications:cleanup', ['--days' => 90]);

        $this->assertSame(0, DB::table('notifications')->where('id', $expired)->count());
        $this->assertSame(1, DB::table('notifications')->where('id', $contact)->count());
        $this->assertSame(1, DB::table('notifications')->where('id', $complaint)->count());
        $this->assertSame(1, DB::table('notifications')->where('id', $content)->count());
        $this->assertSame(1, DB::table('notifications')->where('id', $unread)->count());
        $this->assertSame(1, DB::table('notifications')->where('id', $fresh)->count());
    }

    public function test_destination_urls_are_hidden_when_permission_is_missing(): void
    {
        $allowed = $this->userWith(['notifications.view', 'inquiries.view']);
        $denied = $this->userWith(['notifications.view']);
        $data = $this->safeData('contact', 7);
        $data['resource_type'] = 'contact';
        $data['title_key'] = 'notifications_center.contact_received_title';
        $data['url'] = '/ar/cms/inquiries';

        $this->insertNotification($allowed, $data);
        $this->insertNotification($denied, $data);

        $notifications = app(NotificationCenterService::class);
        $this->assertSame($data['url'], $notifications->inbox($allowed)->first()['url']);
        $this->assertSame($data['url'], $notifications->summary($allowed)['notifications'][0]['url']);
        $this->assertNull($notifications->inbox($denied)->first()['url']);
        $this->assertNull($notifications->summary($denied)['notifications'][0]['url']);
    }

    public function test_volunteer_application_category_is_supported_without_legacy_volunteering_category(): void
    {
        $categories = array_values((array) config('phase5.notification.categories', []));
        $this->assertContains('contact', $categories);
        $this->assertContains('complaint', $categories);
        $this->assertContains('content', $categories);
        $this->assertContains('system', $categories);
        $this->assertContains('volunteer_application', $categories);
        $this->assertNotContains('volunteering', $categories);
        $this->assertNotContains('volunteer', $categories);

        $this->userWith(['volunteer_applications.view']);
        $this->assertSame(1, app(NotificationDispatcher::class)->volunteerApplicationReceived(99));
        $this->assertSame(1, DB::table('notifications')->where('data->category', 'volunteer_application')->count());
        $this->assertSame(0, app(NotificationDispatcher::class)->volunteerApplicationReceived(99));
        $this->assertSame(0, DB::table('notifications')->where('data->category', 'volunteering')->count());
    }

    /** @param list<string> $keys */
    private function userWith(array $keys, bool $platformOwner = false): User
    {
        $this->sequence++;
        $user = User::factory()->create();
        $role = Role::create(['key' => 'admin-notifications-'.$this->sequence, 'name' => 'Notification test role']);
        $catalog = config('permissions', []);

        foreach ($keys as $key) {
            $definition = is_array($catalog[$key] ?? null) ? $catalog[$key] : [];
            $permission = Permission::firstOrCreate([
                'key' => $key,
                'name' => $definition['label'] ?? $key,
                'module' => $definition['module'] ?? 'notifications',
                'is_protected' => false,
                'is_retired' => false,
            ]);
            $role->permissions()->attach($permission);
        }

        app(AccessManagementService::class)->syncRoles($user, [$role->id]);

        if ($platformOwner) {
            $user->forceFill(['is_platform_owner' => true])->save();
        }

        return $user->refresh();
    }

    /** @return array<string, mixed> */
    private function safeData(string $category, ?int $resourceId = null): array
    {
        return [
            'category' => $category,
            'priority' => 'normal',
            'title_key' => 'notifications_center.contact_received_title',
            'preview_key' => 'notifications_center.contact_received_preview',
            'resource_type' => null,
            'resource_id' => $resourceId,
            'url' => null,
            'sensitive' => false,
        ];
    }

    /** @param array<string, mixed> $data */
    private function insertNotification(
        User $user,
        array $data,
        ?string $createdAt = null,
        bool $read = false,
    ): string {
        $id = (string) Str::ulid();
        $timestamp = $createdAt ?? now()->toDateTimeString();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'phase5:test-'.$id,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode($data, JSON_THROW_ON_ERROR),
            'read_at' => $read ? $timestamp : null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        return $id;
    }
}
