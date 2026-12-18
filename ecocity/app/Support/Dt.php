<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class Dt
{
    /** UTC из БД → строка ДД.ММ.ГГГГ ЧЧ:ММ в Asia/Almaty */
    public static function show(?CarbonInterface $date, ?string $format = null): string
    {
        if (! $date) {
            return '—';
        }

        return $date->copy()
            ->setTimezone(config('ecocity.display_timezone'))
            ->format($format ?? config('ecocity.datetime_format'));
    }

    /** Значение из <input type="datetime-local"> (Asia/Almaty) → Carbon в UTC */
    public static function fromInput(string $local): Carbon
    {
        return Carbon::createFromFormat('Y-m-d\TH:i', $local, config('ecocity.display_timezone'))->utc();
    }

    /** UTC → значение для <input type="datetime-local"> */
    public static function toInput(?CarbonInterface $date): string
    {
        return $date ? $date->copy()->setTimezone(config('ecocity.display_timezone'))->format('Y-m-d\TH:i') : '';
    }
}