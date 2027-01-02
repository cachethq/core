<?php

declare(strict_types=1);
use Illuminate\Support\Arr;

it('lists every shipped translation as a supported locale', function () {
    // A locale with a resources/lang directory that is not in
    // supported_locales cannot be selected in the dashboard or per user,
    // which is how French was shipped but unusable.
    $shipped = collect(glob(__DIR__.'/../../../resources/lang/*', GLOB_ONLYDIR))
        ->map(fn (string $path): string => basename($path))
        ->values()
        ->all();

    expect($shipped)->not->toBeEmpty()
        ->and(array_keys(config('cachet.supported_locales')))->toEqualCanonicalizing($shipped);
});

it('ships every plugin message in each supported locale without fallback', function () {
    foreach (['plugins', 'plugin-auth', 'plugin-controls', 'plugin-dashboard'] as $group) {
        $messages = Arr::dot(__('cachet::'.$group, [], 'en'));
        foreach (array_keys(config('cachet.supported_locales')) as $locale) {
            foreach (array_keys($messages) as $key) {
                $name = "cachet::{$group}.{$key}";
                expect(Lang::hasForLocale($name, $locale))->toBeTrue("{$locale}: {$name}");
            }
        }
    }
});
