<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyValidate
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $expected = (string) config('services.properties_api.key');
        $given = (string) $request->header('api-key');

        if ($expected !== '' && hash_equals($expected, $given)) {
            return $next($request);
        }

        return response()->json(['error' => 'unauthorized'], 401);

    }
}
