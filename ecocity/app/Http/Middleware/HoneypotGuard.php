<?php

namespace App\Http\Middleware;

use App\Models\VolunteerApplication;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Если бот заполнил скрытое поле — делаем вид, что заявка принята, но ничего не сохраняем. */
class HoneypotGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (filled($request->input('website'))) {
            return redirect()->route('volunteer.thanks')
                ->with('application_id', (int) VolunteerApplication::max('id') + 1);
        }

        return $next($request);
    }
}