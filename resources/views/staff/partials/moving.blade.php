<div class="booking moving">
    <p class="booking-label">Moving</p>
    <p class="moving-who"><strong>{{ $appointment->user->name }}</strong>@if ($appointment->user->phone) · <a href="tel:{{ $appointment->user->phone }}">{{ $appointment->user->phone }}</a>@endif</p>
    <p class="moving-from">Now booked for {{ $appointment->whenLabel() }}</p>
    @if ($appointment->reason)<p class="booking-reason">{{ $appointment->reason }}</p>@endif
</div>
