@extends('layouts.app')

@section('title')
Add ambulance | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.ambulances.index') }}">← Ambulances</a>
        <h1>Add ambulance</h1>
        @include('ambulances._form')
    </main>
@endsection
