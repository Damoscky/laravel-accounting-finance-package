<?php

namespace Damoscky\AccountingFinance\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FinanceOfficerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next)
    {
        if (auth()->user()->roles[0]->slug != "financeofficer") {
            return response()->json([
                "success" => false,
                "message" => "Access Denied :("
            ], 403);
        }
        return $next($request);
    }
}
