<?php

declare(strict_types=1);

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
