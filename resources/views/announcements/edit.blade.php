@extends('layouts.app')

@section('title', 'Edit Announcement')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Announcements</p>
            <h1 class="mb-1">Edit Announcement</h1>
        </div>
    </div>

    <section class="card"><div class="card-body">
        <form method="POST" action="{{ route('announcements.update', $announcement) }}">
            @method('PUT')
            @include('announcements._form', ['submitLabel' => 'Save Changes'])
        </form>
    </div></section>
</div>
@endsection
