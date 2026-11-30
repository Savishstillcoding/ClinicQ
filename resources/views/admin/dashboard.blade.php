@extends('layouts.app', ['title' => 'Admin'])

@section('content')
    <div class="wrap admin">
        <h1 class="page-title">Clinic setup</h1>
        <p class="lead">Staff accounts, clinic hours, and what patients can book.</p>

        <ul class="setup-list">
            <li>
                <a href="{{ route('staff.dashboard') }}">
                    <span class="setup-name">Staff dashboard</span>
                    <span class="setup-desc">Run today's line</span>
                </a>
            </li>
            <li class="is-unavailable">
                <span class="setup-name">Staff accounts</span>
                <span class="setup-desc">Add and remove nurses and receptionists</span>
                <span class="setup-when">Not available yet</span>
            </li>
            <li class="is-unavailable">
                <span class="setup-name">Clinic hours</span>
                <span class="setup-desc">Open days, hours, and slot length</span>
                <span class="setup-when">Not available yet</span>
            </li>
            <li class="is-unavailable">
                <span class="setup-name">Doctors and services</span>
                <span class="setup-desc">What patients can book</span>
                <span class="setup-when">Not available yet</span>
            </li>
        </ul>
    </div>
@endsection
