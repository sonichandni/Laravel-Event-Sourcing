<?php

declare(strict_types=1);

namespace App\EventSourcing\Events;

use Illuminate\Support\Carbon;

abstract class DomainEvent
{
    protected Carbon $occurredAt;

    public function __construct()
    {
        $this->occurredAt = Carbon::now();
    }

    abstract public function getEventType(): string;

    abstract public function toArray(): array;

    public function getOccurredAt(): Carbon
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(Carbon $occurredAt): void
    {
        $this->occurredAt = $occurredAt;
    }
}

