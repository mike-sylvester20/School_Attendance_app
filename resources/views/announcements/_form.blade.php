@csrf
<div class="mb-3">
    <label class="form-label" for="announcement-title">Title</label>
    <input id="announcement-title" name="title" type="text" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $announcement->title ?? '') }}" required>
    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="announcement-content">Content</label>
    <textarea id="announcement-content" name="content" rows="6" class="form-control @error('content') is-invalid @enderror" required>{{ old('content', $announcement->content ?? '') }}</textarea>
    @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="announcement-category">Category</label>
    <select id="announcement-category" name="category" class="form-select @error('category') is-invalid @enderror" required>
        <option value="">Select category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->value }}" @selected(old('category', $announcement->category?->value ?? '') === $category->value)>{{ $category->label() }}</option>
        @endforeach
    </select>
    @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label" for="announcement-subject">Subject</label>
        <select id="announcement-subject" name="subject_id" class="form-select @error('subject_id') is-invalid @enderror">
            <option value="">{{ auth()->user()->role->value === 'admin' ? 'General announcement' : 'Select subject' }}</option>
            @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((string) old('subject_id', $announcement->subject_id ?? '') === (string) $subject->id)>{{ $subject->name }} ({{ $subject->code }})</option>
            @endforeach
        </select>
        @error('subject_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label" for="announcement-session">Lecture session</label>
        <select id="announcement-session" name="lecture_session_id" class="form-select @error('lecture_session_id') is-invalid @enderror">
            <option value="">No specific session</option>
            @foreach ($sessions as $session)
                <option value="{{ $session->id }}" @selected((string) old('lecture_session_id', $announcement->lecture_session_id ?? '') === (string) $session->id)>{{ $session->subject?->name }} — {{ $session->scheduled_at?->format('Y-m-d H:i') }}</option>
            @endforeach
        </select>
        @error('lecture_session_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
<a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
