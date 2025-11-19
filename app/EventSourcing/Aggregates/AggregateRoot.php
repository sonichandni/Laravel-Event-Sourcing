<?php

declare(strict_types=1);

namespace App\EventSourcing\Aggregates;

use App\EventSourcing\Events\DomainEvent;
use Illuminate\Support\Str;

abstract class AggregateRoot
{
    protected string $uuid;
    protected int $version = 0;
    protected array $recordedEvents = [];

    public function __construct(?string $uuid = null)
    {
        $this->uuid = $uuid ?? (string) Str::uuid();
    }

    abstract public function getAggregateType(): string;

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getRecordedEvents(): array
    {
        return $this->recordedEvents;
    }

    public function clearRecordedEvents(): void
    {
        $this->recordedEvents = [];
    }

    protected function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
        $this->apply($event);
    }

    public function reconstituteFromEvents(array $events): void
    {
        foreach ($events as $event) {
            $this->apply($event);
            $this->version++;
        }
    }

    abstract protected function apply(DomainEvent $event): void;
}

