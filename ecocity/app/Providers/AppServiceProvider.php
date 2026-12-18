<?php

namespace App\Providers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\VolunteerApplication;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.default');

        RateLimiter::for('volunteer-form', fn (Request $request) => Limit::perHour(config('ecocity.volunteer_form_rate_limit'))->by($request->ip()));

        View::composer('layouts.app', function ($view) {
            $data = ['navUnread' => 0, 'navPending' => 0, 'navTeamId' => null];

            try {
                $user = Auth::user();
                if ($user) {
                    $data['navUnread'] = $user->unreadNotifications()->count();
                    if ($user->isAdmin()) {
                        $data['navPending'] = VolunteerApplication::where('status', VolunteerApplicationStatus::Pending->value)->count();
                    } else {
                        $data['navTeamId'] = $user->membership?->team_id;
                    }
                }
            } catch (Throwable) {
                // на страницах ошибок шапка должна отрисоваться даже при сбое БД
            }

            $view->with($data);
        });
    }
}