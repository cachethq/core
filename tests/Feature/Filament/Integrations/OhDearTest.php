<?php

namespace Tests\Feature\Filament\Integrations;

use Cachet\Filament\Pages\Integrations\OhDear;
use Cachet\Models\Component;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Workbench\App\User;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('cachet'));

    actingAs(User::factory()->create(['is_admin' => true]));
});

it('renders headings for each import section', function () {
    livewire(OhDear::class)
        ->assertSee(__('cachet::integrations.oh_dear.status_page_section_title'))
        ->assertSee(__('cachet::integrations.oh_dear.import_options_section_title'));
});

it('rejects private import URLs before sending a request', function () {
    Http::preventStrayRequests();

    livewire(OhDear::class)
        ->fillForm(['url' => 'http://169.254.169.254'])
        ->call('importFeed')
        ->assertHasFormErrors(['url']);

    Http::assertNothingSent();
});

it('only imports a valid feed from a successful response', function (int $status) {
    Http::preventStrayRequests();
    Http::fake([
        'https://93.184.216.34/json' => Http::response([
            'sites' => ['ungrouped' => [['label' => 'Website', 'url' => 'https://example.com', 'status' => 'up']]],
            'summarizedStatus' => ['status' => 'up'],
            'updatesPerDay' => [],
        ], $status, $status === 302 ? ['Location' => 'https://example.com/json'] : []),
    ]);

    $page = livewire(OhDear::class)
        ->fillForm(['url' => 'https://93.184.216.34'])
        ->call('importFeed');

    Http::assertSentCount(1);

    if ($status === 200) {
        $page->assertHasNoFormErrors();
        $this->assertDatabaseHas(Component::class, ['link' => 'https://example.com']);

        return;
    }

    $page->assertHasFormErrors(['url']);
    $this->assertDatabaseMissing(Component::class, ['link' => 'https://example.com']);
})->with([200, 302, 404, 500]);
