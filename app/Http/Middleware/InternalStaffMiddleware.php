<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Доступ к внутреннему операторскому интерфейсу (/dashboard …): только администратор и оператор. */
class InternalStaffMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || (! $user->isAdmin() && ! $user->isOperator())) {
            abort(Response::HTTP_FORBIDDEN, 'Доступ разрешён только администраторам или операторам.');
        }

        return $next($request);
    }
}
