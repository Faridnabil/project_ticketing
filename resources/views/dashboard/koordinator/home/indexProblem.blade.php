@extends('layouts.dashboard.app')

@section('title')
    Dashboard | SIAK Dukcapil
@endsection

@section('content')
    @include('dashboard.partials.indexProblemContent', ['routePrefix' => 'koordinator'])
@endsection
