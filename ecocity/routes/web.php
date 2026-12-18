<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ApplicationAdminController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\EventStatusController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\VolunteerController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HoneypotGuard;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);

Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer');
Route::post('/volunteer', [VolunteerController::class, 'store'])
    ->middleware(['guest', HoneypotGuard::class, 'throttle:volunteer-form'])
    ->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');

// Мероприятия (список и страница доступны всем)
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

// Приглашение: страница открыта всем (гость видит кнопки входа)
Route::get('/invite/{token}', [TeamInviteController::class, 'show'])->name('invite.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Команды (/teams/new объявлен раньше /teams/{team})
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->whereNumber('team')->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->whereNumber('team')->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->whereNumber('team')->name('teams.update');

    // Заявки на вступление
    Route::post('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'store'])->whereNumber('team')->name('join-requests.store');
    Route::delete('/join-requests/{joinRequest}', [TeamJoinRequestController::class, 'destroy'])->whereNumber('joinRequest')->name('join-requests.destroy');
    Route::post('/join-requests/{joinRequest}/approve', [TeamJoinRequestController::class, 'approve'])->whereNumber('joinRequest')->name('join-requests.approve');
    Route::post('/join-requests/{joinRequest}/reject', [TeamJoinRequestController::class, 'reject'])->whereNumber('joinRequest')->name('join-requests.reject');

    // Состав
    Route::delete('/teams/{team}/members/{user}', [TeamMemberController::class, 'kick'])->whereNumber(['team', 'user'])->name('teams.kick');
    Route::post('/teams/{team}/leave', [TeamMemberController::class, 'leave'])->whereNumber('team')->name('teams.leave');
    Route::post('/teams/{team}/captain', [TeamMemberController::class, 'transfer'])->whereNumber('team')->name('teams.transfer');

    // Приглашения
    Route::post('/teams/{team}/invites', [TeamInviteController::class, 'store'])->whereNumber('team')->name('invites.store');
    Route::delete('/invites/{invite}', [TeamInviteController::class, 'destroy'])->whereNumber('invite')->name('invites.destroy');
    Route::post('/invite/{token}/join', [TeamInviteController::class, 'join'])->name('invite.join');

    // Мероприятия (управление — только администратор)
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    Route::post('/events/{event}/status', [EventStatusController::class, 'store'])->whereNumber('event')->name('events.status');

    // Регистрация команд на мероприятия
    Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->whereNumber('event')->name('registrations.store');
    Route::delete('/registrations/{registration}', [EventRegistrationController::class, 'destroy'])->whereNumber('registration')->name('registrations.destroy');
    Route::post('/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->whereNumber('registration')->name('registrations.exclude');
    Route::put('/events/{event}/attendance', [EventRegistrationController::class, 'attendance'])->whereNumber('event')->name('events.attendance');
    // Администрирование: заявки волонтёров и пользователи (/export объявлен раньше /{id})
    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('/applications', [ApplicationAdminController::class, 'index'])->name('applications.index');
        Route::get('/applications/export', [ApplicationAdminController::class, 'export'])->name('applications.export');
        Route::get('/applications/{application}', [ApplicationAdminController::class, 'show'])->whereNumber('application')->name('applications.show');
        Route::post('/applications/{application}/approve', [ApplicationAdminController::class, 'approve'])->whereNumber('application')->name('applications.approve');
        Route::post('/applications/{application}/reject', [ApplicationAdminController::class, 'reject'])->whereNumber('application')->name('applications.reject');

        Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
        Route::get('/users/export', [UserAdminController::class, 'export'])->name('users.export');
        Route::post('/users/{user}/block', [UserAdminController::class, 'block'])->whereNumber('user')->name('users.block');
        Route::post('/users/{user}/unblock', [UserAdminController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
    });
    Route::view('/notifications', 'stub', ['pageTitle' => 'Уведомления']);
});