@extends('layouts.app')

@section('title', 'Create Announcement')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Announcements</p>
            <h1 class="mb-1">Create Announcement</h1>
            <p class="text-muted mb-0">Publish an announcement for the selected scope.</p>
        </div>
    </div>

    <section class="card"><div class="card-body">
        <form method="POST" action="{{ route('announcements.store') }}">
            @include('announcements._form', ['submitLabel' => 'Create Announcement'])
        </form>
    </div></section>
</div>
@endsection
