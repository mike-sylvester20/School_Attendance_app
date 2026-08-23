@extends('layouts.app')

@section('title', 'Notification Inbox')

@section('content')
<div class="container">
    <div class="row align-items-center mb-4">
        <div class="col">
            <p class="text-uppercase text-muted small mb-1">Notifications</p>
            <h1 class="mb-1">Notification Inbox</h1>
            <p class="text-muted mb-0">Your latest account and attendance notifications.</p>
        </div>
        <div class="col-auto">
            <span class="badge bg-primary">{{ $unreadCount }} unread</span>
        </div>
    </div>

    @if ($notifications->isEmpty())
        <div class="card">
            <div class="card-body">
                <p class="text-muted mb-0">No notifications available.</p>
            </div>
        </div>
    @else
        <div class="d-grid gap-3">
            @foreach ($notifications as $notification)
                <article class="card {{ $notification->is_read ? '' : 'border-primary' }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <h2 class="h5 mb-1">{{ $notification->title }}</h2>
                                <p class="mb-2">{{ $notification->message }}</p>
                            </div>
                            <span class="badge {{ $notification->is_read ? 'bg-secondary' : 'bg-primary' }} align-self-start">
                                {{ $notification->is_read ? 'Read' : 'Unread' }}
                            </span>
                        </div>

                        <div class="text-muted small mb-3">
                            {{ $notification->type->label() }} · {{ $notification->created_at?->format('Y-m-d H:i') }}
                        </div>

                        <div class="d-flex gap-2">
                            @if (! $notification->is_read)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Mark as read</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('notifications.destroy', $notification) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
