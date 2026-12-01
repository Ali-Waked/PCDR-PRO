<?php

declare(strict_types=1);

namespace App\Listeners\Phase5;

use App\Events\Phase5Event;
use App\Services\Phase5\AutomationEngineService;
use App\Services\Phase5\WebhookService;

/** Fans a safe Phase 5 event out to automations and webhooks. */
final class HandlePhase5Event
{
    public function __construct(
        private readonly AutomationEngineService $automations,
        private readonly WebhookService $webhooks,
    ) {}

    public function handle(Phase5Event $event): void
    {
        $this->automations->matchAndCreateExecutions($event);
        $this->webhooks->fanout($event);
    }
}
