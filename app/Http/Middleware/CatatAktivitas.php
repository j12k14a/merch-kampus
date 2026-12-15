<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CatatAktivitas
{
    /**
     * Mencatat email pengguna dan path setiap request ke grup admin.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->user()?->email ?? 'tamu';
        $path = '/'.ltrim($request->path(), '/');

        Log::info("Aktivitas admin: {$email} mengakses {$path}");

        return $next($request);
    }
}
