@extends('errors.layout')
@section('code', '429')
@section('title', 'Too many tries')
@section('message', 'Please wait one minute, then try again.')
@section('action')
    <a class="button button-primary button-large" href="javascript:history.back()">Go back</a>
@endsection
