<?php

namespace App\Support;

class Phone
{
    /** Приводит телефон к +7XXXXXXXXXX; если не получилось — возвращает исходную строку (валидация отклонит). */
    public static function normalize(?string $raw): string
    {
        $raw = (string) $raw;
        $d = preg_replace('/\D+/', '', $raw);

        if (strlen($d) === 11 && in_array($d[0], ['7', '8'], true)) {
            return '+7'.substr($d, 1);
        }
        if (strlen($d) === 10) {
            return '+7'.$d;
        }

        return trim($raw);
    }

    /** +77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $phone): string
    {
        return preg_replace('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', '+7 ($1) $2-$3-$4', (string) $phone);
    }
}