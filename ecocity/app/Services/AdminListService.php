<?php

namespace App\Services;

use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Database\Eloquent\Builder;

class AdminListService
{
    /** Пользователи с фильтрами (q, status = active|blocked). Сортировку задаёт вызывающий код. */
    public function users(array $f): Builder
    {
        $search = trim((string) ($f['q'] ?? ''));

        return User::query()->with('membership.team:id,name')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $digits = preg_replace('/\D+/', '', $search);

                $q->where(function ($w) use ($like, $digits) {
                    $w->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    if (strlen($digits) >= 3) {
                        $w->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                });
            })
            ->when(($f['status'] ?? '') === 'blocked', fn ($q) => $q->where('is_blocked', true))
            ->when(($f['status'] ?? '') === 'active', fn ($q) => $q->where('is_blocked', false));
    }

    /** Заявки волонтёров с фильтрами (q, status, format). */
    public function applications(array $f): Builder
    {
        $search = trim((string) ($f['q'] ?? ''));

        return VolunteerApplication::query()->with('direction')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['format'] ?? null, fn ($q, $v) => $q->where('participation_format', $v));
    }
}