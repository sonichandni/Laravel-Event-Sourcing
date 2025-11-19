<?php

declare(strict_types=1);

namespace App\EventSourcing\Aggregates;

use App\EventSourcing\Events\AccountClosed;
use App\EventSourcing\Events\AccountOpened;
use App\EventSourcing\Events\DomainEvent;
use App\EventSourcing\Events\MoneyDeposited;
use App\EventSourcing\Events\MoneyWithdrawn;
use InvalidArgumentException;

class BankAccountAggregate extends AggregateRoot
{
    private ?string $accountNumber = null;
    private ?string $accountHolder = null;
    private float $balance = 0;
    private string $status = "pending";

    public function getAggregateType(): string
    {
        return "bank_account";
    }

    public function openAccount(string $accountNumber, string $accountHolder, float $initialBalance = 0): void
    {
        if ($this->status !== "pending") {
            throw new InvalidArgumentException("Account already opened");
        }

        if ($initialBalance < 0) {
            throw new InvalidArgumentException("Initial balance cannot be negative");
        }

        $this->recordThat(new AccountOpened(
            accountNumber: $accountNumber,
            accountHolder: $accountHolder,
            initialBalance: $initialBalance,
        ));
    }

    public function deposit(float $amount, string $description = ""): void
    {
        if ($this->status !== "active") {
            throw new InvalidArgumentException("Cannot deposit to inactive account");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException("Deposit amount must be positive");
        }

        $this->recordThat(new MoneyDeposited(
            amount: $amount,
            description: $description,
        ));
    }

    public function withdraw(float $amount, string $description = ""): void
    {
        if ($this->status !== "active") {
            throw new InvalidArgumentException("Cannot withdraw from inactive account");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException("Withdrawal amount must be positive");
        }

        if ($amount > $this->balance) {
            throw new InvalidArgumentException("Insufficient balance");
        }

        $this->recordThat(new MoneyWithdrawn(
            amount: $amount,
            description: $description,
        ));
    }

    public function closeAccount(string $reason = ""): void
    {
        if ($this->status !== "active") {
            throw new InvalidArgumentException("Account is not active");
        }

        if ($this->balance > 0) {
            throw new InvalidArgumentException("Cannot close account with positive balance");
        }

        $this->recordThat(new AccountClosed(
            reason: $reason,
        ));
    }

    protected function apply(DomainEvent $event): void
    {
        match (true) {
            $event instanceof AccountOpened => $this->applyAccountOpened($event),
            $event instanceof MoneyDeposited => $this->applyMoneyDeposited($event),
            $event instanceof MoneyWithdrawn => $this->applyMoneyWithdrawn($event),
            $event instanceof AccountClosed => $this->applyAccountClosed($event),
            default => throw new InvalidArgumentException("Unknown event type: " . get_class($event)),
        };
    }

    private function applyAccountClosed(AccountClosed $event): void
    {
        $this->status = "closed";
    }

    private function applyAccountOpened(AccountOpened $event): void
    {
        $this->accountHolder = $event->accountHolder;
        $this->accountNumber = $event->accountNumber;
        $this->balance = $event->initialBalance;
        $this->status = "active";
    }

    private function applyMoneyDeposited(MoneyDeposited $event): void
    {
        $this->balance += $event->amount;
    }

    private function applyMoneyWithdrawn(MoneyWithdrawn $event): void
    {
        $this->balance -= $event->amount;
    }

    public function getAccountHolder(): ?string
    {
        return $this->accountHolder;
    }

    public function getAccountNumber(): ?string
    {
        return $this->accountNumber;
    }

    public function getBalance(): float
    {
        return $this->balance;
    }

    public function getStatus(): string
    {
        return $this->status;
    }
}

