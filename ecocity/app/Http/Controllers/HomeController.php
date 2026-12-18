<?php

namespace App\Http\Controllers;

use App\Services\HomePageService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request, HomePageService $home)
    {
        return view('home', [
            'cta' => $home->heroCta($request->user()),
            'events' => $home->upcomingEvents(),
        ]);
    }
}