<?php

return [
    // Размер команды
    'min_team_size' => 2,
    'max_team_size' => 10,

    // Приглашения
    'invite_ttl_hours' => 72,
    'invite_max_uses' => 5,

    // Заявки в команду
    'reapply_cooldown_hours' => 24,

    // Ограничения частоты
    'volunteer_form_rate_limit' => 3, // заявок в час с одного IP
    'login_max_attempts' => 5,
    'login_lockout_seconds' => 60,

    // Кэш статистики главной страницы
    'stats_cache_minutes' => 10,

    // Отображение дат (в БД всё хранится в UTC)
    'display_timezone' => 'Asia/Almaty',
    'datetime_format' => 'd.m.Y H:i',

    // Окно редактирования отметок присутствия после окончания мероприятия
    'attendance_edit_days' => 7,
];
