<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Enums\QueueStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Support\ClinicQueue;
use App\Support\ClinicSchedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // ?date=2026-12-02 shows that day's bookings; anything else shows today.
        // The line itself (serving, waiting, counts) is always today's.
        $day = ClinicSchedule::parseDay($request->query('date')) ?? today();

        $bookings = Appointment::query()
            ->whereIn('status', [AppointmentStatus::Booked, AppointmentStatus::CheckedIn])
            ->whereBetween('starts_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->with(['user:id,name,phone', 'queueEntry:id,appointment_id,number'])
            ->orderBy('starts_at')
            ->get();

        return view('staff.dashboard', [
            'day' => $day,
            'bookings' => $bookings,
            'serving' => ClinicQueue::serving(),
            'line' => ClinicQueue::line()->load('appointment:id,starts_at'),
            'skipped' => QueueEntry::today()->where('status', QueueStatus::Skipped)->orderBy('number')->get(),
            'counts' => ClinicQueue::counts(),
        ]);
    }
}
