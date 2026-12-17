<?php

use Illuminate\Support\Facades\Route;

it('applies the configured web middleware to the email verification route', function () {
    $route = Route::getRoutes()->getByName('verification.verify');

    expect($route)->not->toBeNull();

    // The verification link is opened in a browser and depends on the
    // authenticated session. Every other Cachet route is registered with
    // config('cachet.middleware'), whose default includes the "web" group
    // (StartSession, cookies). This route was registered with "auth" only,
    // outside that group, so the session never starts, the auth middleware
    // treats the request as a guest and redirects to a "login" route that is
    // not defined in the package context, producing a 500 on the link.
    expect($route->gatherMiddleware())->toContain('web');
});
