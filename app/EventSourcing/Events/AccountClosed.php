<?php

declare(strict_types=1);

namespace App\EventSourcing\Events;

class AccountClosed extends DomainEvent
{
    public function __construct(
        public readonly string $reason,
    ) {
        parent::__construct();
    }

    public function getEventType(): string
    {
        return "account.closed";
    }

    public function toArray(): array
    {
        return [
            "reason" => $this->reason,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            reason: data_get($data, "reason"),
        );
    }
}

