<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureCompanyAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !$user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بالوصول',
            ], 403);
        }

        return $next($request);
    }
}
