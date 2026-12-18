<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class Violation
{
    /** Бизнес-ошибка с текстом из lang/ru/ecocity.php; показывается как flash-сообщение. */
    public static function of(string $key, array $params = [], string $field = 'action'): ValidationException
    {
        return ValidationException::withMessages([$field => __('ecocity.'.$key, $params)]);
    }
}