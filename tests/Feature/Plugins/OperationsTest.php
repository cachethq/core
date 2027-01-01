<?php

declare(strict_types=1);

use Cachet\Plugin\Capability;
use Cachet\Plugin\PluginStateUnavailable;
use Cachet\Plugins\Operations\EnsureOperationsEnabled;
use Cachet\Plugins\Operations\OperationsScheduleEnabled;
use Cachet\Plugins\Operations\SkipStaleActivation;
use Cachet\Plugins\PluginManager;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Queue\CallQueuedHandler;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    config(['cachet.plugins' => ['acme' => ['operations' => true]]]);
});

it('returns 404 before webhook work when operations are disabled', function (): void {
    Event::fake(['acme.received']);
    Route::post('/acme/webhook', function () {
        event('acme.received');

        return response()->noContent();
    })->middleware(EnsureOperationsEnabled::class.':acme');

    $this->postJson('/acme/webhook')->assertNotFound();
    Event::assertNotDispatched('acme.received');

    app(PluginManager::class)->enable('acme', 'cli');
    $this->postJson('/acme/webhook')->assertNoContent();
    Event::assertDispatched('acme.received');
});

it('checks live operations and the global schedule switch on each tick', function (): void {
    $event = app(Schedule::class)->command('acme:sync')->when(new OperationsScheduleEnabled('acme'));

    config(['cachet.register_schedules' => true]);
    expect($event->filtersPass(app()))->toBeFalse();
    app(PluginManager::class)->enable('acme', 'cli');
    expect($event->filtersPass(app()))->toBeTrue();

    config(['cachet.register_schedules' => false]);
    expect($event->filtersPass(app()))->toBeFalse();
});

it('returns a retryable webhook response and skips schedules during a storage outage', function () {
    Route::post('/acme/webhook', fn () => response()->noContent())->middleware(EnsureOperationsEnabled::class.':acme');
    $event = app(Schedule::class)->command('acme:sync')->when(new OperationsScheduleEnabled('acme'));
    Schema::drop('cachet_plugins');

    $this->postJson('/acme/webhook')->assertServiceUnavailable();
    expect($event->filtersPass(app()))->toBeFalse();
});

it('leaves jobs for Laravel to retry when activation storage is unavailable', function () {
    $manager = app(PluginManager::class);
    $manager->enable('acme', 'cli');
    $activation = $manager->activationId('acme', Capability::Operations);
    $command = CallQueuedClosure::create(static fn () => event('acme.processed'))
        ->through([new SkipStaleActivation('acme', $activation)]);
    $job = new FakeJob;
    Schema::drop('cachet_plugins');

    expect(fn () => app(CallQueuedHandler::class)->call($job, ['command' => serialize($command)]))
        ->toThrow(PluginStateUnavailable::class);
    expect($job->isDeleted())->toBeFalse();
});

it('finishes queued jobs without retrying and only runs the captured activation', function (string $change): void {
    Event::fake(['acme.processed']);
    $manager = app(PluginManager::class);
    $manager->enable('acme', 'cli');
    $activation = $manager->activationId('acme', Capability::Operations);
    $command = CallQueuedClosure::create(static function (): void {
        event('acme.processed');
    })->through([new SkipStaleActivation('acme', $activation)]);
    $payload = ['command' => serialize($command)];

    if ($change !== 'unchanged') {
        $manager->disable('acme', 'cli');
    }
    if ($change === 'reactivated') {
        $manager->enable('acme', 'cli');
    }

    $job = new FakeJob;
    app(CallQueuedHandler::class)->call($job, $payload);

    Event::assertDispatchedTimes('acme.processed', $change === 'unchanged' ? 1 : 0);
    expect($job->isDeleted())->toBeTrue()
        ->and($job->isReleased())->toBeFalse()
        ->and($job->hasFailed())->toBeFalse();
})->with(['unchanged', 'disabled', 'reactivated']);
