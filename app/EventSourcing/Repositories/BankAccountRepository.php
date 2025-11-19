<?php

declare(strict_types=1);

namespace App\EventSourcing\Repositories;

use App\EventSourcing\Aggregates\BankAccountAggregate;
use App\EventSourcing\Events\AccountClosed;
use App\EventSourcing\Events\AccountOpened;
use App\EventSourcing\Events\MoneyDeposited;
use App\EventSourcing\Events\MoneyWithdrawn;

class BankAccountRepository
{
    public function __construct(
        private EventStore $eventStore,
    ) {
    }

    public function load(string $uuid): BankAccountAggregate
    {
        $aggregate = new BankAccountAggregate($uuid);
        $storedEvents = $this->eventStore->load($uuid, $aggregate->getAggregateType());

        $domainEvents = $storedEvents->map(function ($storedEvent) {
            return $this->reconstituteDomainEvent($storedEvent);
        })
            ->toArray();

        $aggregate->reconstituteFromEvents($domainEvents);

        return $aggregate;
    }

    public function save(BankAccountAggregate $aggregate): void
    {
        $this->eventStore->save($aggregate);
    }

    private function reconstituteDomainEvent($storedEvent): mixed
    {
        $eventType = data_get($storedEvent, "event_type");
        $eventData = data_get($storedEvent, "event_data");

        $event = match ($eventType) {
            "account.opened" => AccountOpened::fromArray($eventData),
            "money.deposited" => MoneyDeposited::fromArray($eventData),
            "money.withdrawn" => MoneyWithdrawn::fromArray($eventData),
            "account.closed" => AccountClosed::fromArray($eventData),
            default => null,
        };

        if ($event) {
            $event->setOccurredAt(data_get($storedEvent, "occurred_at"));
        }

        return $event;
    }
}

