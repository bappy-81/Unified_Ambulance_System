@extends('layouts.app')

@section('title')
Edit ambulance | UEAS
@endsection

@section('content')
<main class="management-page">
        <a class="back-link" href="{{ route('admin.ambulances.show', $ambulance) }}">← Ambulance details</a>
        <h1>Edit ambulance</h1>
        @include('ambulances._form')
    </main>
@endsection
