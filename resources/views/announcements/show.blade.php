@extends('layouts.app')

@section('title', $announcement->title)

@section('content')
<div class="container">
    <article class="card">
        <div class="card-body">
            <p class="text-uppercase text-muted small mb-1">Announcement</p>
            <h1 class="mb-2">{{ $announcement->title }}</h1>
            <div class="mb-4">
                <span class="badge bg-secondary">{{ $announcement->category->label() }}</span>
                <span class="text-muted small ms-2">{{ $announcement->created_at?->format('Y-m-d H:i') }}</span>
            </div>

            <p class="mb-4">{{ $announcement->content }}</p>

            @if ($announcement->subject)
                <dl class="row border-top pt-3 mb-0">
                    <dt class="col-sm-3">Subject</dt>
                    <dd class="col-sm-9">{{ $announcement->subject->name }} ({{ $announcement->subject->code }})</dd>
                    <dt class="col-sm-3">Course</dt>
                    <dd class="col-sm-9">{{ $announcement->subject->course?->name ?? '—' }}</dd>
                </dl>
            @elseif ($announcement->lectureSession)
                <dl class="row border-top pt-3 mb-0">
                    <dt class="col-sm-3">Session subject</dt>
                    <dd class="col-sm-9">{{ $announcement->lectureSession->subject?->name ?? '—' }}</dd>
                </dl>
            @else
                <p class="text-muted border-top pt-3 mb-0">General announcement</p>
            @endif

            @can('update', $announcement)
                <div class="mt-4 d-flex gap-2 border-top pt-3">
                    <a href="{{ route('announcements.edit', $announcement) }}" class="btn btn-outline-primary">Edit</a>
                    <form method="POST" action="{{ route('announcements.destroy', $announcement) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">Delete</button>
                    </form>
                </div>
            @endcan
        </div>
    </article>

    <div class="mt-4"><a href="{{ route('announcements.index') }}" class="btn btn-secondary">Back to Announcements</a></div>
</div>
@endsection
