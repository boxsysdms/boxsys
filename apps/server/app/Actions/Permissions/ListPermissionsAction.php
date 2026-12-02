<?php

declare(strict_types=1);

namespace App\Actions\Permissions;

use App\Data\Permissions\ListPermissionsData;
use App\Models\Permission;

/**
 * Action to list permissions based on the specified scope and pagination parameters.
 *
 * @param  ListPermissionsData  $data  The data containing the scope and pagination parameters.
 * @return \Illuminate\Pagination\LengthAwarePaginator<int, Permission> The paginated list of permissions.
 */
final class ListPermissionsAction
{
    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator<int, Permission>
     */
    public function handle(ListPermissionsData $data)
    {
        return Permission::query()
            ->where('scope', $data->scope)
            ->orderBy('name', 'asc')
            ->paginate(page: $data->page, perPage: $data->perPage);
    }
}
