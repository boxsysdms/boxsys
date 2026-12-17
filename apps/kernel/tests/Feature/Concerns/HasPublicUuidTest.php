<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Fixtures\Models\UuidModel;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    Schema::create('uuid_models', function (Blueprint $table) {
        $table->id();
        $table->uuid()->unique();
        $table->timestamps();
    });

    Route::middleware('api')
        ->get('/uuid-models/{uuidModel}', fn (UuidModel $uuidModel) => $uuidModel);
});

it('keeps an auto-incrementing integer primary key', function () {
    $model = UuidModel::query()->create();

    expect($model->getKey())->toBeInt()
        ->and($model->getKeyType())->toBe('int')
        ->and($model->getIncrementing())->toBeTrue();
});

it('generates a uuid when created', function () {
    $model = UuidModel::query()->create();

    expect(Str::isUuid($model->uuid))->toBeTrue();
    assertDatabaseHas('uuid_models', ['id' => $model->id, 'uuid' => $model->uuid]);
});

it('generates a different uuid for each model', function () {
    $first = UuidModel::query()->create();
    $second = UuidModel::query()->create();

    expect($first->uuid)->not->toBe($second->uuid);
});

it('uses the uuid as route key', function () {
    $model = UuidModel::query()->create();

    expect($model->getRouteKeyName())->toBe('uuid')
        ->and($model->getRouteKey())->toBe($model->uuid);
});

it('resolves the model from its uuid in routes', function () {
    $model = UuidModel::query()->create();

    getJson("/uuid-models/{$model->uuid}")
        ->assertOk()
        ->assertJsonPath('uuid', $model->uuid);
});

it('does not resolve the model from its integer id in routes', function () {
    $model = UuidModel::query()->create();

    getJson("/uuid-models/{$model->id}")->assertNotFound();
});
