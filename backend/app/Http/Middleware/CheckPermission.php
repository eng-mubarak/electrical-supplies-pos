<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * التحقق من أن المستخدم يملك الصلاحية المطلوبة قبل تنفيذ العملية.
     * الاستخدام في routes/api.php:
     * ->middleware('permission:sales.delete')
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return response()->json(['message' => 'غير مصرح لك بالدخول'], 401);
        }

        if (! $user->hasPermission($permission)) {
            return response()->json([
                'message' => 'ليس لديك صلاحية لتنفيذ هذه العملية',
            ], 403);
        }

        return $next($request);
    }
}
