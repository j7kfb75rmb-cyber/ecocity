<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\Violation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VolunteerApplicationService
{
    public function __construct(private AuditLogger $audit) {}

    /** @throws ValidationException */
    public function submit(array $data, string $ip): VolunteerApplication
    {
        if (User::where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => __('ecocity.volunteer_email_exists')]);
        }

        if (VolunteerApplication::where('email', $data['email'])
            ->where('status', VolunteerApplicationStatus::Pending->value)->exists()) {
            throw ValidationException::withMessages(['email' => __('ecocity.volunteer_pending_exists')]);
        }

        $isTeam = $data['participation_format'] === ParticipationFormat::Team->value;

        return DB::transaction(function () use ($data, $ip, $isTeam) {
            $app = new VolunteerApplication(Arr::only($data, [
                'name', 'email', 'phone', 'participation_format', 'direction_id', 'convenient_times', 'comment',
            ]));
            // при индивидуальном формате название команды не сохраняется
            $app->team_name = $isTeam ? $data['team_name'] : null;
            $app->convenient_times = array_values($data['convenient_times']);
            $app->ip_address = $ip;
            $app->save();
            $app->refresh();

            $this->audit->log('volunteer_application.created', $app, null, ['email' => $app->email]);

            // TODO этап 8: уведомление «Новая заявка волонтёра» всем администраторам

            return $app;
        });
    }

    /**
     * Одобрение: создаёт пользователя с временным паролем.
     *
     * @return array{0: VolunteerApplication, 1: User, 2: string} заявка, пользователь, временный пароль
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        return DB::transaction(function () use ($application, $admin) {
            $app = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($app->status !== VolunteerApplicationStatus::Pending) {
                throw Violation::of('application_reviewed', ['id' => $app->id]);
            }

            $email = Str::lower($app->email);
            if (User::where('email', $email)->exists()) {
                throw Violation::of('volunteer_email_exists');
            }
            if (User::where('phone', $app->phone)->exists()) {
                throw Violation::of('phone_taken');
            }

            $password = $this->tempPassword();

            $user = new User(['name' => $app->name, 'email' => $email, 'phone' => $app->phone, 'password' => $password]);
            $user->must_change_password = true;
            $user->save();

            $app->status = VolunteerApplicationStatus::Approved;
            $app->reviewed_by = $admin->id;
            $app->reviewed_at = now();
            $app->user_id = $user->id;
            $app->save();

            // пароль в журнал не пишем
            $this->audit->log('volunteer_application.approved', $app, ['status' => 'pending'], ['status' => 'approved', 'user_id' => $user->id], $admin->id);
            // TODO этап 8: письмо с данными для входа

            return [$app, $user, $password];
        });
    }

    public function reject(VolunteerApplication $application, User $admin, ?string $reason): VolunteerApplication
    {
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 10) {
            throw Violation::of('reject_reason_required');
        }

        return DB::transaction(function () use ($application, $admin, $reason) {
            $app = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($app->status !== VolunteerApplicationStatus::Pending) {
                throw Violation::of('application_reviewed', ['id' => $app->id]);
            }

            $app->status = VolunteerApplicationStatus::Rejected;
            $app->reject_reason = $reason;
            $app->reviewed_by = $admin->id;
            $app->reviewed_at = now();
            $app->save();

            $this->audit->log('volunteer_application.rejected', $app, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason], $admin->id);
            // TODO этап 8: письмо заявителю с причиной

            return $app;
        });
    }

    /** 12 символов: буквы и цифры без похожих (0/O, 1/l/I). */
    private function tempPassword(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $chars = [];

        for ($i = 0; $i < 9; $i++) {
            $chars[] = $letters[random_int(0, strlen($letters) - 1)];
        }
        for ($i = 0; $i < 3; $i++) {
            $chars[] = $digits[random_int(0, strlen($digits) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}