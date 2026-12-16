<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Gives the model a public UUID, stored in the `uuid` column, that identifies
 * it in the API and in route model binding.
 *
 * The primary key stays an auto-incrementing integer: the framework only
 * turns the key into a UUID when the key column is listed in uniqueIds().
 */
trait HasPublicUuid
{
    use HasUuids;

    /**
     * Get the columns that should receive a unique identifier.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
