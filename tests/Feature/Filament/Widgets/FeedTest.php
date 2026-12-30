<?php

namespace Tests\Feature\Filament\Widgets;

use Cachet\Filament\Pages\Dashboard;
use Cachet\Filament\Widgets\Feed;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

use function Pest\Livewire\livewire;

it('feed smoke test', function () {
    Http::fake();

    $component = livewire(Feed::class);

    $component->assertSuccessful();
});

it('loads with the dashboard instead of using Livewire lazy hydration', function () {
    expect(Feed::isLazy())->toBeFalse();
});

it('renders posts from the feed', function () {
    Http::fake([
        '*' => Http::response(<<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0">
                <channel>
                    <title>Cachet Blog</title>
                    <item>
                        <title>Cachet 3.x released</title>
                        <link>https://blog.cachethq.io/cachet-3-x-released</link>
                        <description>The next major version of Cachet.</description>
                        <pubDate>Mon, 01 Jun 2026 09:00:00 +0000</pubDate>
                    </item>
                </channel>
            </rss>
            XML),
    ]);

    $component = livewire(Feed::class);

    $component->assertSuccessful();

    $component->assertSee('Cachet 3.x released');
});

it('renders the empty state when the feed cannot be fetched', function () {
    Http::fake([
        '*' => Http::response('not xml', 500),
    ]);

    $component = livewire(Feed::class);

    $component->assertSuccessful();

    $component->assertSee('No blog posts were found.');
});

it('logs connection failures at debug level without reporting them', function () {
    Exceptions::fake();
    Http::fake(['*' => Http::failedConnection()]);
    Log::spy();

    livewire(Feed::class)->assertSuccessful()->assertSee('No blog posts were found.');

    Exceptions::assertNothingReported();
    Log::shouldHaveReceived('debug')
        ->withArgs(fn (string $message): bool => str_contains($message, 'Cachet blog feed'))
        ->once();
    Log::shouldNotHaveReceived('error');
});

it('reports unexpected feed failures and renders the empty state', function () {
    Exceptions::fake();
    $failure = new RuntimeException('Unexpected feed failure');
    Http::fake(fn () => throw $failure);

    livewire(Feed::class)->assertSuccessful()->assertSee('No blog posts were found.');

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception === $failure);
});

it('can be disabled from the dashboard', function () {
    config(['cachet.feed.enabled' => false]);

    expect((new Dashboard)->getWidgets())
        ->not->toContain(Feed::class);

    config(['cachet.feed.enabled' => true]);

    expect((new Dashboard)->getWidgets())
        ->toContain(Feed::class);
});
