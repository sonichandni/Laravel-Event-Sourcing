<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoredEvent extends Model
{
    protected $fillable = [
        "aggregate_type",
        "aggregate_uuid",
        "aggregate_version",
        "event_data",
        "event_type",
        "metadata",
        "occurred_at",
    ];

    protected $casts = [
        "aggregate_version" => "integer",
        "event_data" => "array",
        "metadata" => "array",
        "occurred_at" => "datetime",
    ];
}
