@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Announcements</p>
            <h1 class="mb-1">Announcements</h1>
            <p class="text-muted mb-0">Updates available to you.</p>
        </div>
        @can('create', App\Models\BroadcastAnnouncement::class)
            <div class="col-auto"><a href="{{ route('announcements.create') }}" class="btn btn-primary">Create Announcement</a></div>
        @endcan
    </div>

    @if ($announcements->isEmpty())
        <div class="card"><div class="card-body"><p class="text-muted mb-0">No announcements available.</p></div></div>
    @else
        <div class="d-grid gap-3">
            @foreach ($announcements as $announcement)
                <article class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <h2 class="h5 mb-1">{{ $announcement->title }}</h2>
                                <p class="mb-2">{{ \Illuminate\Support\Str::limit($announcement->content, 180) }}</p>
                            </div>
                            <span class="badge bg-secondary align-self-start">{{ $announcement->category->label() }}</span>
                        </div>
                        <p class="text-muted small mb-3">{{ $announcement->created_at?->format('Y-m-d H:i') }}</p>
                        <a href="{{ route('announcements.show', $announcement) }}" class="btn btn-sm btn-outline-primary">View announcement</a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $announcements->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
