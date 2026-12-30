<?php

namespace Tests\Feature\Filament\Resources;

use Cachet\Filament\Resources\Metrics\Pages\CreateMetric;
use Filament\Facades\Filament;
use Workbench\App\User;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

it('translates the metric suffix placeholder', function () {
    Filament::setCurrentPanel(Filament::getPanel('cachet'));
    actingAs(User::factory()->create(['is_admin' => true]));
    app()->setLocale('de');

    livewire(CreateMetric::class)->assertSee('z. B. ms, %, usw.');
});
