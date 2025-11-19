<?php

declare(strict_types=1);

use App\Http\Controllers\Api\BankAccountController;
use Illuminate\Support\Facades\Route;

Route::prefix("bank-accounts")
    ->group(function (): void {
        Route::get("/", [BankAccountController::class, "index"]);
        Route::post("/", [BankAccountController::class, "open"]);
        Route::get("/{uuid}", [BankAccountController::class, "show"]);
        Route::post("/{uuid}/deposit", [BankAccountController::class, "deposit"]);
        Route::post("/{uuid}/withdraw", [BankAccountController::class, "withdraw"]);
        Route::post("/{uuid}/close", [BankAccountController::class, "close"]);
        Route::get("/{uuid}/events", [BankAccountController::class, "eventHistory"]);
    });

Route::post("/projections/rebuild", [BankAccountController::class, "rebuild"]);

