<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AnnouncementCategory;
use App\Models\BroadcastAnnouncement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        if ($announcement instanceof BroadcastAnnouncement) {
            return $this->user()?->can('update', $announcement) === true;
        }

        return $this->user()?->can('create', BroadcastAnnouncement::class) === true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category' => ['required', Rule::enum(AnnouncementCategory::class)],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'lecture_session_id' => ['nullable', 'integer', 'exists:lecture_sessions,id'],
        ];
    }
}
