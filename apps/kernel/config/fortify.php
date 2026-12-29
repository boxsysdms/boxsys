<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Guard and Middleware
    |--------------------------------------------------------------------------
    |
    | Fortify handles the email and password login of the web applications. It
    | uses the session guard, so its routes need the session, the cookies and
    | the CSRF protection of the "web" middleware group.
    |
    */

    'guard' => 'web',

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Lowercase Usernames
    |--------------------------------------------------------------------------
    |
    | The User model stores the email in lowercase, so the login has to look
    | it up in lowercase too.
    |
    */

    'lowercase_usernames' => true,

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | The "login" limiter is defined in the AppServiceProvider. The token login
    | uses it too, so both count towards the same limit.
    |
    */

    'limiters' => [
        'login' => 'login',
    ],

    /*
    |--------------------------------------------------------------------------
    | Views
    |--------------------------------------------------------------------------
    |
    | The kernel is an API: the web applications render the login screens.
    |
    */

    'views' => false,

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Login and logout are always on. Everything else Fortify offers is off
    | until it is added here.
    |
    */

    'features' => [],

];
