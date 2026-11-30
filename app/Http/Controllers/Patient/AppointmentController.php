<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Support\ClinicSchedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * Booking, in two steps on one URL:
     *   /my/book             pick a day
     *   /my/book?date=...    pick a time on that day, add a note, confirm
     */
    public function create(Request $request): View|RedirectResponse
    {
        if ($upcoming = $request->user()->appointments()->upcoming()->first()) {
            return redirect()->route('patient.dashboard')
                ->with('error', 'You already have a check-up on '.$upcoming->whenLabel().'. Cancel it first if you need a different time.');
        }

        if (! $request->filled('date')) {
            return view('patient.book-day', [
                'days' => ClinicSchedule::bookableDays(),
                'freeCounts' => ClinicSchedule::freeCounts(),
            ]);
        }

        $day = ClinicSchedule::parseDay($request->query('date'));
        if (! $day || ! ClinicSchedule::isBookableDay($day)) {
            return redirect()->route('patient.book')
                ->with('error', 'That day is not open for booking. Please pick one from the list.');
        }

        $free = ClinicSchedule::freeTimes($day);

        return view('patient.book-time', [
            'day' => $day,
            'morning' => array_values(array_filter($free, fn ($t) => $t < '12:00')),
            'afternoon' => array_values(array_filter($free, fn ($t) => $t >= '12:00')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'time.required' => 'Please pick a time.',
            'reason.max' => 'Please keep the note under 255 characters.',
        ]);

        // "!" sets the seconds to zero instead of copying them from the clock.
        $startsAt = Carbon::createFromFormat('!Y-m-d H:i', $data['date'].' '.$data['time']);
        $back = redirect()->route('patient.book', ['date' => $data['date']])->withInput();

        // The pages only offer valid times, but a form can be edited in the browser,
        // so the server checks the rules again.
        if (! ClinicSchedule::isBookable($startsAt)) {
            return $back->withErrors(['time' => 'That time is not open for booking. Please pick one from the list.']);
        }

        try {
            $appointment = DB::transaction(function () use ($request, $startsAt, $data) {
                // Lock this patient's row so two quick clicks cannot create two bookings.
                $user = User::whereKey($request->user()->id)->lockForUpdate()->first();

                if ($user->appointments()->upcoming()->exists()) {
                    return null;
                }

                return $user->appointments()->create([
                    'starts_at' => $startsAt,
                    'reason' => $data['reason'] ?? null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Someone else got this time a moment earlier: the unique index said no.
            return $back->withErrors(['time' => 'Someone just booked '.$startsAt->format('g:i A').'. Please pick another time.']);
        }

        if (! $appointment) {
            return redirect()->route('patient.dashboard')
                ->with('error', 'You already have a check-up booked. Cancel it first if you need a different time.');
        }

        return redirect()->route('patient.dashboard')
            ->with('status', 'Booked: '.$appointment->whenLabel().'. Please arrive 15 minutes early.');
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        // 404, not 403: other patients should not even learn that this booking exists.
        abort_unless($appointment->user_id === $request->user()->id, 404);

        if (! $appointment->isCancellable()) {
            return redirect()->route('patient.dashboard')
                ->with('error', 'That check-up can no longer be cancelled.');
        }

        $appointment->cancel();

        return redirect()->route('patient.dashboard')
            ->with('status', 'Cancelled your check-up on '.$appointment->whenLabel().'. You can book a new time now.');
    }
}
