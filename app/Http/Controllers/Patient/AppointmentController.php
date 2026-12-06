<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Support\ClinicSchedule;
use App\Support\Notify;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * Booking:
     *   GET  /my/book             pick a day
     *   GET  /my/book?date=...    pick a time on that day and describe how you feel
     *   POST /my/book/review      check it (nothing is saved, no slot is taken)
     *   GET  /my/book/confirm     the summary, with Confirm and "change something"
     *   POST /my/book             Confirm: only now is the booking saved
     *
     * The draft lives in the session between review and Confirm.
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
        $draft = session('booking_draft');

        return view('patient.book-time', [
            'day' => $day,
            // Coming back from the summary to change something: keep what they wrote.
            'draft' => ($draft['date'] ?? null) === $day->toDateString() ? $draft : null,
            'morning' => array_values(array_filter($free, fn ($t) => $t < '12:00')),
            'afternoon' => array_values(array_filter($free, fn ($t) => $t >= '12:00')),
        ]);
    }

    /** Step 3: check the answers and show the summary. Saves nothing. */
    public function review(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $startsAt = $this->startsAt($data);
        $back = redirect()->route('patient.book', ['date' => $data['date']])->withInput();

        if (! ClinicSchedule::isBookable($startsAt)) {
            return $back->withErrors(['time' => 'That time is not open for booking. Please pick one from the list.']);
        }
        if (! in_array($data['time'], ClinicSchedule::freeTimes($startsAt), true)) {
            return $back->withErrors(['time' => 'Someone just booked '.$startsAt->format('g:i A').'. Please pick another time.']);
        }

        $request->session()->put('booking_draft', [
            'date' => $data['date'],
            'time' => $data['time'],
            'reason' => $data['reason'] ?? null,
        ]);

        return redirect()->route('patient.book.confirm');
    }

    /** Step 4: the summary page. */
    public function confirm(Request $request): View|RedirectResponse
    {
        $draft = $request->session()->get('booking_draft');
        if (! $draft) {
            return redirect()->route('patient.book');
        }

        return view('patient.book-confirm', [
            'draft' => $draft,
            'startsAt' => $this->startsAt($draft),
            'user' => $request->user(),
        ]);
    }

    /** Confirm: save the booking. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $startsAt = $this->startsAt($data);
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

        $request->session()->forget('booking_draft');
        Notify::booked($appointment);

        return redirect()->route('patient.dashboard')
            ->with('status', 'Booked: '.$appointment->whenLabel().'. Please arrive 15 minutes early.');
    }

    /** @return array{date: string, time: string, reason?: ?string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'time.required' => 'Please pick a time.',
            'reason.max' => 'Please keep it under 255 characters.',
        ]);
    }

    private function startsAt(array $data): Carbon
    {
        // "!" sets the seconds to zero instead of copying them from the clock.
        return Carbon::createFromFormat('!Y-m-d H:i', $data['date'].' '.$data['time']);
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
