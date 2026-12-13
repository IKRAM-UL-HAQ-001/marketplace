<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSeller()) {
            return redirect()->route('account.edit')->with('notice', 'become_seller');
        }

        return $next($request);
    }
}
