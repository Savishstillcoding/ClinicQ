@extends('errors.layout')
@section('code', '419')
@section('title', 'This page was open too long')
@section('message', 'For your safety, forms stop working after a while. Go back, reload the page, and try again. Nothing was saved.')
@section('action')
    <a class="button button-primary button-large" href="javascript:history.back()">Go back</a>
@endsection
