<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $fillable = [
        "account_holder",
        "account_number",
        "balance",
        "status",
        "uuid",
        "version",
    ];

    protected $casts = [
        "balance" => "decimal:2",
        "version" => "integer",
    ];
}
