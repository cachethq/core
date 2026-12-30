<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('has no default preferred locale for new users', function () {
    // A column default of 'en' stopped new users from falling back to the
    // browser language or the instance locale ("System default" in the form).
    $id = DB::table('users')->insertGetId([
        'name' => 'No Locale',
        'email' => 'no-locale@example.com',
        'password' => bcrypt('password'),
    ]);

    expect(DB::table('users')->find($id)->preferred_locale)->toBeNull();
});
