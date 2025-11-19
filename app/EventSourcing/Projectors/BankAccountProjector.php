<?php

declare(strict_types=1);

namespace App\EventSourcing\Projectors;

use App\EventSourcing\Events\AccountClosed;
use App\EventSourcing\Events\AccountOpened;
use App\EventSourcing\Events\MoneyDeposited;
use App\EventSourcing\Events\MoneyWithdrawn;
use App\Models\BankAccount;
use App\Models\StoredEvent;

class BankAccountProjector
{
    public function project(StoredEvent $storedEvent): void
    {
        $eventType = data_get($storedEvent, "event_type");

        match ($eventType) {
            "account.opened" => $this->projectAccountOpened($storedEvent),
            "money.deposited" => $this->projectMoneyDeposited($storedEvent),
            "money.withdrawn" => $this->projectMoneyWithdrawn($storedEvent),
            "account.closed" => $this->projectAccountClosed($storedEvent),
            default => null,
        };
    }

    private function projectAccountClosed(StoredEvent $storedEvent): void
    {
        $account = BankAccount::where("uuid", data_get($storedEvent, "aggregate_uuid"))
            ->first();

        if ($account) {
            $account->update([
                "status" => "closed",
                "version" => data_get($storedEvent, "aggregate_version"),
            ]);
        }
    }

    private function projectAccountOpened(StoredEvent $storedEvent): void
    {
        $eventData = data_get($storedEvent, "event_data");

        BankAccount::create([
            "account_holder" => data_get($eventData, "account_holder"),
            "account_number" => data_get($eventData, "account_number"),
            "balance" => data_get($eventData, "initial_balance", 0),
            "status" => "active",
            "uuid" => data_get($storedEvent, "aggregate_uuid"),
            "version" => data_get($storedEvent, "aggregate_version"),
        ]);
    }

    private function projectMoneyDeposited(StoredEvent $storedEvent): void
    {
        $account = BankAccount::where("uuid", data_get($storedEvent, "aggregate_uuid"))
            ->first();

        if ($account) {
            $eventData = data_get($storedEvent, "event_data");
            $amount = data_get($eventData, "amount");

            $account->update([
                "balance" => $account->balance + $amount,
                "version" => data_get($storedEvent, "aggregate_version"),
            ]);
        }
    }

    private function projectMoneyWithdrawn(StoredEvent $storedEvent): void
    {
        $account = BankAccount::where("uuid", data_get($storedEvent, "aggregate_uuid"))
            ->first();

        if ($account) {
            $eventData = data_get($storedEvent, "event_data");
            $amount = data_get($eventData, "amount");

            $account->update([
                "balance" => $account->balance - $amount,
                "version" => data_get($storedEvent, "aggregate_version"),
            ]);
        }
    }
}

