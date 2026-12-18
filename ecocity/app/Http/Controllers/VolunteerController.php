<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerRequest;
use App\Models\ActivityDirection;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;

class VolunteerController extends Controller
{
    public function show()
    {
        return view('volunteer', [
            'directions' => ActivityDirection::orderBy('id')->get(),
            'times' => VolunteerApplication::TIMES,
        ]);
    }

    public function store(VolunteerRequest $request, VolunteerApplicationService $service): RedirectResponse
    {
        $application = $service->submit($request->validated(), $request->ip());

        return redirect()->route('volunteer.thanks')->with('application_id', $application->id);
    }

    public function thanks()
    {
        if (! session()->has('application_id')) {
            return redirect()->route('volunteer');
        }

        return view('volunteer-thanks', ['id' => session('application_id')]);
    }
}