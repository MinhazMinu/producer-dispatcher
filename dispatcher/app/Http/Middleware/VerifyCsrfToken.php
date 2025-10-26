<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/*',
        'testing-dashboard/run-all',
        'testing-dashboard/run-test',
        'testing-dashboard/get-arguments',
        'testing-dashboard/view-log',
        'testing-dashboard/clear-log',
        'testing-dashboard/*',

    ];
}
