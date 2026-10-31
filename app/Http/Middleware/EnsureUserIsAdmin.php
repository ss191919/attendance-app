<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * 管理者のみアクセスを許可する
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 一般ユーザーの場合は403を返す
        abort_unless($request->user()?->admin_status === true, 403);

        return $next($request);
    }
}
