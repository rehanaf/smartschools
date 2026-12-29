@extends('portal.app')

@section('title', 'Masuk')

@section('body')
    @include('portal._login-card', [
        'heading' => 'Masuk Portal',
        'showTabs' => true,
        'action' => route('portal.login.attempt'),
    ])
@endsection
