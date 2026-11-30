<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Support\ClinicSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // ?date=2026-12-02 shows that day's bookings; anything else shows today.
        $day = ClinicSchedule::parseDay($request->query('date')) ?? today();

        $bookings = Appointment::query()
            ->booked()
            ->whereBetween('starts_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->with('user:id,name,phone')
            ->orderBy('starts_at')
            ->get();

        return view('staff.dashboard', [
            'day' => $day,
            'bookings' => $bookings,
        ]);
    }
}
