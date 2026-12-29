@extends('portal.app')

@section('title', 'Masuk '.$roleLabel)

@section('body')
    @include('portal._login-card', [
        'heading' => 'Masuk '.$roleLabel,
        'showTabs' => false,
        'action' => route('login.portal.attempt', ['role' => $role]),
    ])
@endsection
