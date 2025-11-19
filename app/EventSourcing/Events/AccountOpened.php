<?php

declare(strict_types=1);

namespace App\EventSourcing\Events;

class AccountOpened extends DomainEvent
{
    public function __construct(
        public readonly string $accountNumber,
        public readonly string $accountHolder,
        public readonly float $initialBalance,
    ) {
        parent::__construct();
    }

    public function getEventType(): string
    {
        return "account.opened";
    }

    public function toArray(): array
    {
        return [
            "account_holder" => $this->accountHolder,
            "account_number" => $this->accountNumber,
            "initial_balance" => $this->initialBalance,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            accountNumber: data_get($data, "account_number"),
            accountHolder: data_get($data, "account_holder"),
            initialBalance: data_get($data, "initial_balance"),
        );
    }
}

