<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private AuditLogger $audit) {}

    public function register(array $data): User
    {
        $user = User::create(Arr::only($data, ['name', 'email', 'phone', 'password']))->refresh();

        $this->audit->log('user.register', $user, null, ['email' => $user->email], $user->id);
        Auth::login($user);

        return $user;
    }

    /** @throws ValidationException */
    public function attempt(string $email, string $password, bool $remember, string $ip): User
    {
        $key = Str::lower($email).'|'.$ip;
        $lockKey = 'login-lock:'.$key;
        $max = config('ecocity.login_max_attempts');
        $lockSeconds = config('ecocity.login_lockout_seconds');

        if ($until = Cache::get($lockKey)) {
            $this->throwThrottled(max(1, $until - now()->timestamp));
        }

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            $attempts = RateLimiter::hit($key, 900);
            $this->audit->log('login.failed', null, null, ['email' => $email]);

            if ($attempts >= $max) {
                Cache::put($lockKey, now()->addSeconds($lockSeconds)->timestamp, $lockSeconds);
                RateLimiter::clear($key);
                $this->throwThrottled($lockSeconds);
            }

            throw ValidationException::withMessages(['email' => __('ecocity.login_invalid')]);
        }

        if ($user->is_blocked) {
            throw ValidationException::withMessages(['email' => __('ecocity.blocked')]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        $this->audit->log('login', $user, null, null, $user->id);

        return $user;
    }

    private function throwThrottled(int $seconds): never
    {
        throw ValidationException::withMessages([
            'email' => __('ecocity.login_throttled', ['seconds' => $seconds]),
        ]);
    }
}