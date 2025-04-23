<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\User;

class Authenticate extends Middleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string[]  ...$guards
     * @return mixed
     *
     * @throws \Illuminate\Auth\AuthenticationException
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                "message"=>"Unauthorized"
            ], status: 401);
        }

        $user = User::where('token', $token)->first();

        // Если пользователь не найден или токен просрочен
        if (!$user || $this->tokenExpired($user->updated_at)) {
            if ($user) {
                // Очищаем токен у просроченного пользователя
                $user->update(['token' => null]);
            }
            return response()->json([
                "message"=>"Unauthorized"
            ], status: 401);
        }

        // Обновляем время последнего доступа
        $user->touch();
        return $next($request);
    }

    /**
     * Проверяет, истек ли срок действия токена (15 дней)
     */
    protected function tokenExpired($updatedAt)
    {
        return Carbon::parse($updatedAt)->diffInDays(Carbon::now()) > 15;
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo($request)
    {
        if (!$request->expectsJson()) {
            return route('login');
        }
    }
}
