<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\ActivityDirection;

class AboutController extends Controller
{
    public function __invoke()
    {
        $directions = ActivityDirection::withCount([
            'events' => fn ($q) => $q->where('status', '!=', EventStatus::Draft->value),
        ])->orderBy('id')->get();

        return view('about', compact('directions'));
    }
}