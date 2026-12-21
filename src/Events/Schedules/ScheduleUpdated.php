<?php

namespace Cachet\Events\Schedules;

use Cachet\Concerns\SendsWebhook;
use Cachet\Enums\WebhookEventEnum;
use Cachet\Models\Schedule;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ScheduleUpdated
{
    use Dispatchable, SendsWebhook, SerializesModels;

    public function __construct(public Schedule $schedule) {}

    public function getWebhookPayload(): array
    {
        return $this->schedule->attributesToArray();
    }

    public function getWebhookEventName(): WebhookEventEnum
    {
        return WebhookEventEnum::schedule_updated;
    }
}
