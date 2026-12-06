<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Support\ClinicSchedule;
use App\Support\Notify;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Staff move a booking to a new date and time:
 *   GET  /staff/appointments/{id}/move             pick a day
 *   GET  /staff/appointments/{id}/move?date=...    pick a time
 *   POST /staff/appointments/{id}/move             move it
 *
 * Only a booking that is still "booked" can move: not one already checked in
 * (it has a number) and not a cancelled one.
 */
class RescheduleController extends Controller
{
    public function edit(Request $request, Appointment $appointment): View|RedirectResponse
    {
        if ($appointment->status !== AppointmentStatus::Booked) {
            return $this->refuse($appointment);
        }

        $appointment->load('user:id,name,phone');

        if (! $request->filled('date')) {
            $days = ClinicSchedule::staffDays();

            return view('staff.move-day', [
                'appointment' => $appointment,
                'days' => $days,
                'freeCounts' => $days->mapWithKeys(fn ($d) => [$d->toDateString() => count(ClinicSchedule::staffFreeTimes($d))]),
            ]);
        }

        $day = ClinicSchedule::parseDay($request->query('date'));
        if (! $day || ! ClinicSchedule::staffDays()->contains(fn ($d) => $d->isSameDay($day))) {
            return redirect()->route('staff.appointments.move', $appointment)
                ->with('error', 'That day is not open. Please pick one from the list.');
        }

        $free = ClinicSchedule::staffFreeTimes($day);

        return view('staff.move-time', [
            'appointment' => $appointment,
            'day' => $day,
            'morning' => array_values(array_filter($free, fn ($t) => $t < '12:00')),
            'afternoon' => array_values(array_filter($free, fn ($t) => $t >= '12:00')),
        ]);
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ], [
            'time.required' => 'Please pick the new time.',
        ]);

        $startsAt = Carbon::createFromFormat('!Y-m-d H:i', $data['date'].' '.$data['time']);
        $back = redirect()->route('staff.appointments.move', [$appointment, 'date' => $data['date']]);

        if (! ClinicSchedule::isStaffBookable($startsAt)) {
            return $back->withErrors(['time' => 'That time is not open. Please pick one from the list.']);
        }

        try {
            $moved = DB::transaction(function () use ($appointment, $startsAt) {
                // Lock the booking so a check-in or cancel at the same moment waits for us.
                $fresh = Appointment::whereKey($appointment->id)->lockForUpdate()->first();
                if ($fresh->status !== AppointmentStatus::Booked) {
                    return null;
                }

                // The unique index on (starts_at, holds_slot) refuses a time someone holds.
                $fresh->forceFill(['starts_at' => $startsAt])->save();

                return $fresh;
            });
        } catch (UniqueConstraintViolationException) {
            return $back->withErrors(['time' => 'Someone just booked '.$startsAt->format('g:i A').'. Please pick another time.']);
        }

        if (! $moved) {
            return $this->refuse($appointment);
        }

        $moved->load('user');
        Notify::rescheduled($moved);

        return redirect()->route('staff.dashboard', ['date' => $startsAt->toDateString()])
            ->with('status', "Moved {$moved->user->name} to {$moved->whenLabel()}.");
    }

    private function refuse(Appointment $appointment): RedirectResponse
    {
        return redirect()->route('staff.dashboard')
            ->with('error', 'That booking cannot be moved. It may be cancelled, or already checked in.');
    }
}
