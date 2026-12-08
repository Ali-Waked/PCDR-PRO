<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\User;
use App\Services\Phase5\NotificationCenterService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * Dispatches generic in-app notifications through the shared Phase 5 center.
 *
 * Only translation keys, identifiers and internal paths leave this class;
 * content, personal data and error text are never placed in a payload.
 */
final class NotificationDispatcher
{
    private const MAX_RECIPIENTS = 50;

    /** @var list<string> */
    private const SAFE_KEYS = [
        'category', 'priority', 'title_key', 'preview_key', 'resource_type', 'resource_id', 'url',
    ];

    public function __construct(
        private readonly NotificationCenterService $notifications,
        private readonly RbacService $rbac,
    ) {}

    public function contactReceived(int $messageId): int
    {
        return $this->send(
            $this->activeUsers(['inquiries.view_all']),
            [
                'category' => 'contact',
                'priority' => 'normal',
                'title_key' => 'notifications_center.contact_received_title',
                'preview_key' => 'notifications_center.contact_received_preview',
                'resource_type' => 'contact',
                'resource_id' => $messageId,
                'url' => $this->destinationUrl('contact'),
            ],
            $this->dedupeKey('contact', 'received', (string) $messageId),
        );
    }

    public function complaintSubmitted(int $complaintId, bool $requiresAttention = false): int
    {
        return $this->send(
            $this->activeUsers(['complaints.view_all']),
            [
                'category' => 'complaint',
                'priority' => $requiresAttention ? 'high' : 'normal',
                'title_key' => 'notifications_center.complaint_submitted_title',
                'preview_key' => 'notifications_center.complaint_submitted_preview',
                'resource_type' => 'complaint',
                'resource_id' => $complaintId,
                'url' => $this->destinationUrl('complaint'),
            ],
            $this->dedupeKey('complaint', $requiresAttention ? 'attention' : 'submitted', (string) $complaintId),
        );
    }

    public function complaintStatusChanged(
        int $complaintId,
        ?int $assignedUserId,
        ?int $actorId = null,
        ?string $transitionKey = null,
    ): int {
        $recipient = $this->assignedComplaintRecipient($assignedUserId, $actorId);
        $recipients = $recipient !== null
            ? collect([$recipient])
            : $this->activeUsers(['complaints.view_all'], $actorId);

        return $this->send(
            $recipients,
            [
                'category' => 'complaint',
                'priority' => 'normal',
                'title_key' => 'notifications_center.complaint_status_title',
                'preview_key' => 'notifications_center.complaint_status_preview',
                'resource_type' => 'complaint',
                'resource_id' => $complaintId,
                'url' => $this->destinationUrl('complaint'),
            ],
            $this->dedupeKey('complaint', 'status', (string) $complaintId, (string) $transitionKey),
        );
    }

    public function volunteerApplicationReceived(int $applicationId): int
    {
        return $this->send(
            $this->activeUsers(['volunteer_applications.view']),
            [
                'category' => 'volunteer_application',
                'priority' => 'normal',
                'title_key' => 'notifications_center.volunteer_application_received_title',
                'preview_key' => 'notifications_center.volunteer_application_received_preview',
                'resource_type' => 'volunteer_application',
                'resource_id' => $applicationId,
                'url' => $this->destinationUrl('volunteer_application', $applicationId),
            ],
            $this->dedupeKey('volunteer_application', 'received', (string) $applicationId),
        );
    }

    public function contentStatusChanged(Model $model, ContentStatus $target, ?int $actorId = null): int
    {
        $contentType = $this->contentType($model);
        $resourceId = $model->getKey();

        if ($contentType === null || ! is_numeric($resourceId)) {
            return 0;
        }

        if ($target === ContentStatus::PendingReview) {
            $permission = $this->contentPermission($contentType, 'publish');

            if ($permission === null) {
                return 0;
            }

            return $this->send(
                $this->activeUsers([$permission], $actorId),
                [
                    'category' => 'content',
                    'priority' => 'normal',
                    'title_key' => 'notifications_center.content_review_title',
                    'preview_key' => 'notifications_center.content_review_preview',
                    'resource_type' => $contentType,
                    'resource_id' => (int) $resourceId,
                    'url' => $this->destinationUrl($contentType),
                ],
                $this->dedupeKey('content', 'review', $contentType, (string) $resourceId),
            );
        }

        if ($target === ContentStatus::Published) {
            $permissions = array_values(array_filter([
                $this->contentPermission($contentType, 'view'),
                $this->contentPermission($contentType, 'update'),
            ], static fn (?string $permission): bool => $permission !== null));

            if ($permissions === []) {
                return 0;
            }

            return $this->send(
                $this->activeUsers($permissions, $actorId, false),
                [
                    'category' => 'content',
                    'priority' => 'low',
                    'title_key' => 'notifications_center.content_published_title',
                    'preview_key' => 'notifications_center.content_published_preview',
                    'resource_type' => $contentType,
                    'resource_id' => (int) $resourceId,
                    'url' => $this->destinationUrl($contentType),
                ],
                $this->dedupeKey('content', 'published', $contentType, (string) $resourceId),
            );
        }

        return 0;
    }

    public function systemFailure(string $eventKey): int
    {
        return $this->send(
            $this->activePlatformOwners(),
            [
                'category' => 'system',
                'priority' => 'high',
                'title_key' => 'notifications_center.system_failure_title',
                'preview_key' => 'notifications_center.system_failure_preview',
                'resource_type' => 'system',
                'resource_id' => null,
                'url' => $this->destinationUrl('system'),
            ],
            $this->dedupeKey('system', 'failure', $eventKey),
        );
    }

    /**
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $payload
     */
    private function send(Collection $recipients, array $payload, string $dedupeKey): int
    {
        $userIds = $recipients->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->take(self::MAX_RECIPIENTS)
            ->values()
            ->all();

        if ($userIds === []) {
            return 0;
        }

        $safePayload = [];
        foreach (self::SAFE_KEYS as $key) {
            if (array_key_exists($key, $payload)) {
                $safePayload[$key] = $payload[$key];
            }
        }
        $safePayload['sensitive'] = false;

        return $this->notifications->notifyUsers($userIds, $safePayload, $dedupeKey);
    }

    /** @param list<string> $permissions */
    private function activeUsers(array $permissions, ?int $excludeUserId = null, bool $requireAll = true): Collection
    {
        return User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->when($excludeUserId !== null, static fn ($query) => $query->where('id', '!=', $excludeUserId))
            ->orderBy('id')
            ->get()
            ->filter(function (User $user) use ($permissions, $requireAll): bool {
                $matches = array_filter(
                    $permissions,
                    fn (string $permission): bool => $this->rbac->has($user, $permission),
                );

                return $requireAll
                    ? count($matches) === count($permissions)
                    : $matches !== [];
            })
            ->take(self::MAX_RECIPIENTS)
            ->values();
    }

    private function activePlatformOwners(): Collection
    {
        return User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->where('is_platform_owner', true)
            ->orderBy('id')
            ->limit(self::MAX_RECIPIENTS)
            ->get();
    }

    private function assignedComplaintRecipient(?int $assignedUserId, ?int $actorId): ?User
    {
        if ($assignedUserId === null || $assignedUserId === $actorId) {
            return null;
        }

        $user = User::query()
            ->whereKey($assignedUserId)
            ->where('status', User::STATUS_ACTIVE)
            ->first();

        if (! $user instanceof User) {
            return null;
        }

        return $this->rbac->has($user, 'complaints.view_assigned')
            || $this->rbac->has($user, 'complaints.view_all')
                ? $user
                : null;
    }

    private function contentType(Model $model): ?string
    {
        $key = Str::lower(class_basename($model));
        $type = config("phase5.notification.content_model_types.{$key}");

        return is_string($type) && $type !== '' ? $type : null;
    }

    private function contentPermission(string $contentType, string $ability): ?string
    {
        $permission = config("phase5.notification.content_permissions.{$contentType}.{$ability}");

        return is_string($permission) && $permission !== '' ? $permission : null;
    }

    private function destinationUrl(?string $resourceType, ?int $resourceId = null): ?string
    {
        if ($resourceType === null) {
            return null;
        }

        $routeName = config("phase5.notification.destinations.{$resourceType}.route");

        if (! is_string($routeName) || $routeName === '' || ! Route::has($routeName)) {
            return null;
        }

        $parameters = ['locale' => app()->getLocale()];
        $parameterName = config("phase5.notification.destinations.{$resourceType}.parameter");

        if (is_string($parameterName) && $parameterName !== '' && $resourceId !== null) {
            $parameters[$parameterName] = $resourceId;
        }

        try {
            $url = route($routeName, $parameters, false);
        } catch (Throwable) {
            return null;
        }

        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        $query = config("phase5.notification.destinations.{$resourceType}.query");
        if (is_array($query) && $query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $url;
    }

    private function dedupeKey(string ...$parts): string
    {
        return hash('sha256', implode(':', $parts));
    }
}
