<?php

declare(strict_types=1);

namespace App\EventSourcing\Events;

class MoneyDeposited extends DomainEvent
{
    public function __construct(
        public readonly float $amount,
        public readonly string $description,
    ) {
        parent::__construct();
    }

    public function getEventType(): string
    {
        return "money.deposited";
    }

    public function toArray(): array
    {
        return [
            "amount" => $this->amount,
            "description" => $this->description,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            amount: data_get($data, "amount"),
            description: data_get($data, "description"),
        );
    }
}

