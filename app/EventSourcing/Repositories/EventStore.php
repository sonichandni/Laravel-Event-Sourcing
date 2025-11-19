<?php

declare(strict_types=1);

namespace App\EventSourcing\Repositories;

use App\EventSourcing\Aggregates\AggregateRoot;
use App\EventSourcing\Events\DomainEvent;
use App\Models\StoredEvent;
use Illuminate\Support\Collection;

class EventStore
{
    public function load(string $aggregateUuid, string $aggregateType): Collection
    {
        return StoredEvent::where("aggregate_uuid", $aggregateUuid)
            ->where("aggregate_type", $aggregateType)
            ->orderBy("aggregate_version")
            ->get();
    }

    public function save(AggregateRoot $aggregate): void
    {
        $events = $aggregate->getRecordedEvents();

        foreach ($events as $event) {
            /** @var DomainEvent $event */
            $this->persist($aggregate, $event);
        }

        $aggregate->clearRecordedEvents();
    }

    private function persist(AggregateRoot $aggregate, DomainEvent $event): void
    {
        $aggregate->version++;

        StoredEvent::create([
            "aggregate_type" => $aggregate->getAggregateType(),
            "aggregate_uuid" => $aggregate->getUuid(),
            "aggregate_version" => $aggregate->getVersion(),
            "event_data" => $event->toArray(),
            "event_type" => $event->getEventType(),
            "metadata" => [],
            "occurred_at" => $event->getOccurredAt(),
        ]);
    }
}

