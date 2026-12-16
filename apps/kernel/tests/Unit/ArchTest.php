<?php

declare(strict_types=1);

describe('architecture tests', function () {

    uses()->group('unit', 'arch');

    arch()->preset()->php();
    arch()->preset()->laravel();
    arch()->preset()->security();

    arch('avoid inheritance')
        ->expect('App')
        ->classes()
        ->toExtendNothing()
        ->ignoring([
            'App\Data',
            'App\Exceptions',
            'App\Http',
            'App\Jobs',
            'App\Models',
            'App\Providers',
            'App\Services',
        ]);

    arch('factories')
        ->expect('Database\Factories')
        ->toExtend(Illuminate\Database\Eloquent\Factories\Factory::class)
        ->toHaveMethod('definition')
        ->toOnlyBeUsedIn([
            'App\Models',
        ]);

    arch('actions')
        ->expect('App\Actions')
        ->toHaveMethod('handle');

    arch('models')
        ->expect('App\Models')
        ->toHaveMethod('casts')
        ->toOnlyBeUsedIn([
            'App\Actions',
            'App\Http',
            'App\Jobs',
            'App\Models',
            'App\Policies',
            'App\Providers',
            'App\Services',
            'Database\Factories',
            'Database\Seeders',
        ]);

    arch('models expose a public uuid')
        ->expect('App\Models')
        ->toUseTrait(App\Concerns\HasPublicUuid::class)
        ->ignoring([
            // Models without a public uuid. Say why each one is here, e.g.:
            // App\Models\Permission::class, // internal only, never exposed in the API
        ]);

    arch('models are soft deletable')
        ->expect('App\Models')
        ->toUseTrait(Illuminate\Database\Eloquent\SoftDeletes::class)
        ->ignoring([
            // Models that are deleted for good. Say why each one is here.
        ]);
});
