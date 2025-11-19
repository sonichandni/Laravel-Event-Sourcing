<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\EventSourcing\Aggregates\BankAccountAggregate;
use App\EventSourcing\Projectors\BankAccountProjector;
use App\EventSourcing\Repositories\BankAccountRepository;
use App\EventSourcing\Repositories\EventStore;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\StoredEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class BankAccountController extends Controller
{
    public function __construct(
        private BankAccountRepository $repository,
        private BankAccountProjector $projector,
    ) {
    }

    public function close(string $uuid): JsonResponse
    {
        try {
            $aggregate = $this->repository->load($uuid);
            $aggregate->closeAccount("Closed by user request");

            DB::transaction(function () use ($aggregate): void {
                $this->repository->save($aggregate);
                $this->projectNewEvents($aggregate);
            });

            return response()->json([
                "message" => "Account closed successfully",
                "uuid" => $uuid,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                "error" => $e->getMessage(),
            ], 400);
        }
    }

    public function deposit(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            "amount" => "required|numeric|min:0.01",
            "description" => "sometimes|string|max:255",
        ]);

        try {
            $aggregate = $this->repository->load($uuid);
            $aggregate->deposit(
                amount: (float) data_get($request, "amount"),
                description: data_get($request, "description", ""),
            );

            DB::transaction(function () use ($aggregate): void {
                $this->repository->save($aggregate);
                $this->projectNewEvents($aggregate);
            });

            return response()->json([
                "message" => "Money deposited successfully",
                "uuid" => $uuid,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                "error" => $e->getMessage(),
            ], 400);
        }
    }

    public function eventHistory(string $uuid): JsonResponse
    {
        $events = StoredEvent::where("aggregate_uuid", $uuid)
            ->orderBy("aggregate_version")
            ->get();

        return response()->json([
            "events" => $events,
            "total" => $events->count(),
        ]);
    }

    public function index(): JsonResponse
    {
        $accounts = BankAccount::orderBy("created_at", "desc")
            ->get();

        return response()->json([
            "accounts" => $accounts,
        ]);
    }

    public function open(Request $request): JsonResponse
    {
        $request->validate([
            "account_holder" => "required|string|max:255",
            "account_number" => "required|string|unique:bank_accounts,account_number",
            "initial_balance" => "sometimes|numeric|min:0",
        ]);

        try {
            $aggregate = new BankAccountAggregate();
            $aggregate->openAccount(
                accountNumber: data_get($request, "account_number"),
                accountHolder: data_get($request, "account_holder"),
                initialBalance: (float) data_get($request, "initial_balance", 0),
            );

            DB::transaction(function () use ($aggregate): void {
                $this->repository->save($aggregate);
                $this->projectNewEvents($aggregate);
            });

            return response()->json([
                "message" => "Account opened successfully",
                "uuid" => $aggregate->getUuid(),
            ], 201);
        } catch (Throwable $e) {
            return response()->json([
                "error" => $e->getMessage(),
            ], 400);
        }
    }

    public function rebuild(): JsonResponse
    {
        BankAccount::truncate();

        $events = StoredEvent::orderBy("id")
            ->get();

        $events->each(function ($event): void {
            $this->projector->project($event);
        });

        return response()->json([
            "message" => "Projections rebuilt successfully",
            "events_processed" => $events->count(),
        ]);
    }

    public function show(string $uuid): JsonResponse
    {
        $account = BankAccount::where("uuid", $uuid)
            ->first();

        if (!$account) {
            return response()->json([
                "error" => "Account not found",
            ], 404);
        }

        return response()->json([
            "account" => $account,
        ]);
    }

    public function withdraw(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            "amount" => "required|numeric|min:0.01",
            "description" => "sometimes|string|max:255",
        ]);

        try {
            $aggregate = $this->repository->load($uuid);
            $aggregate->withdraw(
                amount: (float) data_get($request, "amount"),
                description: data_get($request, "description", ""),
            );

            DB::transaction(function () use ($aggregate): void {
                $this->repository->save($aggregate);
                $this->projectNewEvents($aggregate);
            });

            return response()->json([
                "message" => "Money withdrawn successfully",
                "uuid" => $uuid,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                "error" => $e->getMessage(),
            ], 400);
        }
    }

    private function projectNewEvents(BankAccountAggregate $aggregate): void
    {
        $newEvents = StoredEvent::where("aggregate_uuid", $aggregate->getUuid())
            ->orderBy("aggregate_version", "desc")
            ->limit(count($aggregate->getRecordedEvents()))
            ->get()
            ->reverse();

        $newEvents->each(function ($event): void {
            $this->projector->project($event);
        });
    }
}

