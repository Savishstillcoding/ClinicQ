@extends('layouts.app', ['title' => 'Admin'])

@php
    $dayNames = collect($hours['open_days'])->map(fn ($d) => \Illuminate\Support\Carbon::now()->startOfWeek(\Carbon\CarbonInterface::SUNDAY)->addDays($d % 7)->format('l'));
    $openDays = $dayNames->count() > 2 && $hours['open_days'] === range($hours['open_days'][0], end($hours['open_days']))
        ? $dayNames->first().' to '.$dayNames->last()
        : $dayNames->join(', ', ' and ');
    $time = fn ($t) => \Illuminate\Support\Carbon::createFromFormat('H:i', $t)->format('g:i A');
    $slotsPerDay = collect($hours['sessions'])->sum(fn ($s) => intdiv(
        \Illuminate\Support\Carbon::createFromFormat('H:i', $s[0])->diffInMinutes(\Illuminate\Support\Carbon::createFromFormat('H:i', $s[1])),
        $hours['slot_minutes']));
@endphp

@section('content')
    <div class="wrap admin">
        <h1 class="page-title">Clinic setup</h1>
        <p class="lead">Who can run the line, and how the clinic takes bookings.</p>

        <p class="admin-links">
            <a class="button button-primary" href="{{ route('staff.dashboard') }}">Run today's line</a>
            <a class="button button-secondary" href="{{ route('board') }}" target="_blank" rel="noopener">Open the waiting-room screen</a>
        </p>

        <section aria-labelledby="team-heading">
            <h2 id="team-heading" class="section-heading">Staff accounts</h2>
            <ul class="team">
                @foreach ($team as $member)
                    <li>
                        <div>
                            <strong class="team-name">{{ $member->name }}</strong>@if ($member->is(auth()->user())) <span class="optional">(you)</span>@endif
                            <span class="team-email">{{ $member->email }}</span>
                            <span class="team-role">{{ $member->isAdmin() ? 'Admin: everything' : 'Staff: the line and bookings' }}</span>
                        </div>
                        <div class="team-actions">
                            <a class="button button-secondary" href="{{ route('admin.dashboard', ['reset' => $member->email]) }}#reset-heading">Reset password<span class="visually-hidden">: {{ $member->name }}</span></a>
                            @unless ($member->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.staff.remove', $member) }}"
                                      data-confirm="Remove {{ $member->name }}? They will no longer be able to open the staff screens.">
                                    @csrf
                                    <button type="submit" class="button button-secondary">Remove<span class="visually-hidden">: {{ $member->name }}</span></button>
                                </form>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="fine-print">Remove takes away staff access and logs them out. Their account stays, as a patient account, so nothing is lost.</p>
        </section>

        <section aria-labelledby="reset-heading">
            <h2 id="reset-heading" class="section-heading">Reset a password</h2>
            <p>For anyone who forgot their password: staff, admins or patients. Set a new one here and tell them in person.
               They are logged out on every device until they log in with the new password.</p>
            @php($resetErrors = $errors->getBag('reset'))
            @if ($resetErrors->any())
                <div class="notice notice-error" role="alert" tabindex="-1" id="form-errors">
                    <p><strong>The password was not changed.</strong> Please fix what is marked below.</p>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.password.reset') }}" class="form" novalidate>
                @csrf
                <div class="field">
                    <label for="reset-email">Email they log in with</label>
                    <input id="reset-email" name="account_email" type="email" value="{{ old('account_email', request('reset')) }}" maxlength="255" required autocomplete="off"
                           @if ($resetErrors->has('account_email')) aria-invalid="true" aria-describedby="reset-email-error" @endif>
                    @if ($resetErrors->has('account_email'))<p class="field-error" id="reset-email-error">{{ $resetErrors->first('account_email') }}</p>@endif
                </div>
                <div class="field">
                    <label for="reset-password">New password <span class="optional">(at least 8 characters)</span></label>
                    <input id="reset-password" name="new_password" type="text" required autocomplete="new-password" spellcheck="false"
                           @if ($resetErrors->has('new_password')) aria-invalid="true" aria-describedby="reset-password-error" @endif>
                    @if ($resetErrors->has('new_password'))<p class="field-error" id="reset-password-error">{{ $resetErrors->first('new_password') }}</p>@endif
                    <p class="fine-print">Shown as you type so you can read it out to them. Tell them in person, not in a group chat.</p>
                </div>
                <button type="submit" class="button button-primary button-full">Set new password</button>
            </form>
        </section>

        <section aria-labelledby="add-heading">
            <h2 id="add-heading" class="section-heading">Add a nurse or receptionist</h2>
            @include('partials.errors')
            <form method="POST" action="{{ route('admin.staff.store') }}" class="form add-staff" novalidate>
                @csrf
                <div class="field">
                    <label for="staff-name">Full name</label>
                    <input id="staff-name" name="name" type="text" value="{{ old('name') }}" maxlength="100" required autocomplete="off"
                           @error('name') aria-invalid="true" aria-describedby="staff-name-error" @enderror>
                    @error('name')<p class="field-error" id="staff-name-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="staff-email">Email</label>
                    <input id="staff-email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="off"
                           @error('email') aria-invalid="true" aria-describedby="staff-email-error" @enderror>
                    @error('email')<p class="field-error" id="staff-email-error">{{ $message }}</p>@enderror
                </div>
                <fieldset class="field role-choice">
                    <legend>What can they do?</legend>
                    <label><input type="radio" name="role" value="staff" @checked(old('role', 'staff') === 'staff')> Staff: run the line and see bookings</label>
                    <label><input type="radio" name="role" value="admin" @checked(old('role') === 'admin')> Admin: everything, including this page</label>
                </fieldset>
                <div class="field">
                    <label for="staff-password">First password <span class="optional">(at least 8 characters)</span></label>
                    <input id="staff-password" name="password" type="text" required autocomplete="new-password" spellcheck="false"
                           @error('password') aria-invalid="true" aria-describedby="staff-password-error" @enderror>
                    @error('password')<p class="field-error" id="staff-password-error">{{ $message }}</p>@enderror
                    <p class="fine-print">Shown as you type so you can read it out to them. Tell them in person, not in a group chat.</p>
                </div>
                <button type="submit" class="button button-primary button-full">Add to staff</button>
            </form>
        </section>

        <section aria-labelledby="hours-heading">
            <h2 id="hours-heading" class="section-heading">Clinic hours</h2>
            <dl class="hours">
                <div><dt>Open</dt><dd>{{ $openDays }}, except holidays</dd></div>
                <div><dt>Hours</dt><dd>@foreach ($hours['sessions'] as $s){{ $time($s[0]) }} to {{ $time($s[1]) }}@if (! $loop->last)<br>@endif @endforeach</dd></div>
                <div><dt>Each check-up</dt><dd>{{ $hours['slot_minutes'] }} minutes, one patient per time ({{ $slotsPerDay }} a day)</dd></div>
                <div><dt>Patients can book</dt><dd>{{ $hours['min_days_ahead'] === 1 ? 'From tomorrow' : 'From '.$hours['min_days_ahead'].' days ahead' }}, up to {{ $hours['max_days_ahead'] }} days ahead</dd></div>
            </dl>
            <p class="fine-print">To change these, edit config/clinic.php and deploy again.</p>
        </section>
    </div>
@endsection
