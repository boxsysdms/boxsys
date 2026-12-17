<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models;

use App\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * Model used only to test the HasPublicUuid trait, apart from any real model.
 */
final class UuidModel extends Model
{
    use HasPublicUuid;

    protected $table = 'uuid_models';
}
