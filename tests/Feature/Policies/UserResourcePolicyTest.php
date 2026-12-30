<?php

namespace Tests\Feature\Policies;

use Cachet\Filament\Resources\Users\UserResource;
use Illuminate\Support\Facades\Gate;
use Workbench\App\User;

it('allows only administrators to manage users', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create(['is_admin' => false]);
    $record = User::factory()->create();

    $this->actingAs($admin);

    expect(UserResource::canViewAny())->toBeTrue()
        ->and(UserResource::canView($record))->toBeTrue()
        ->and(UserResource::canCreate())->toBeTrue()
        ->and(UserResource::canEdit($record))->toBeTrue()
        ->and(UserResource::canDelete($record))->toBeTrue();

    $this->actingAs($user);

    expect(UserResource::canViewAny())->toBeFalse()
        ->and(UserResource::canCreate())->toBeFalse()
        ->and(UserResource::canEdit($record))->toBeFalse()
        ->and(UserResource::canDelete($record))->toBeFalse();
});

it('allows non-administrators to view only themselves', function () {
    $user = User::factory()->create(['is_admin' => false]);
    $otherUser = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user);

    expect(UserResource::canView($user))->toBeTrue()
        ->and(UserResource::canView($otherUser))->toBeFalse();
});

it('prevents administrators from deleting themselves', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin);

    expect(UserResource::canDelete($admin))->toBeFalse();
});

it('prevents user updates in demo mode', function () {
    config()->set('cachet.demo_mode', true);

    $admin = User::factory()->create(['is_admin' => true]);
    $record = User::factory()->create();

    $this->actingAs($admin);

    expect(UserResource::canEdit($record))->toBeFalse();
});

it('allows only administrators to issue full access tokens', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create(['is_admin' => false]);

    expect(Gate::forUser($admin)->allows('issueFullAccessApiToken', UserResource::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('issueFullAccessApiToken', UserResource::class))->toBeFalse();
});
