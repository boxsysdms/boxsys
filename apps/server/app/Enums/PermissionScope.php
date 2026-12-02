<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The scope of a permission, indicating whether it applies to collections or
 * the system.
 */
enum PermissionScope: string
{
    case COLLECTION = 'collection';
    case SYSTEM = 'system';
}
