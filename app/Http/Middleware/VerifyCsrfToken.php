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
        // Endpoint tracking publik (sendBeacon dari halaman biolink/landing). Browser dalam aplikasi
        // yang memblokir cookie tidak punya session, sehingga token CSRF tidak mungkin cocok.
        'biolink/track',
    ];
}
