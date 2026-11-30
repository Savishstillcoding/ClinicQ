<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        // A patient can hold one upcoming booking at a time (see AppointmentController::store).
        $upcoming = $user->appointments()->upcoming()->orderBy('starts_at')->first();

        // Everything else, newest first: past visits, check-ins and cancelled bookings.
        $history = $user->appointments()
            ->when($upcoming, fn ($q) => $q->whereKeyNot($upcoming->id))
            ->latest('starts_at')
            ->limit(10)
            ->get();

        // Today's line: the number being served and this patient's own number, if checked in.
        $queue = QueueController::state($user);

        return view('patient.dashboard', compact('upcoming', 'history', 'queue'));
    }
}
