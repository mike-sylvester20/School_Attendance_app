<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\LectureSession;
use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;

class StoreLectureSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $subject = $this->route('subject');

        if (! $subject instanceof Subject) {
            return false;
        }

        return $this->user()?->can('create', [LectureSession::class, $subject]) ?? false;
    }

    public function rules(): array
    {
        return [
            'venue' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date', 'after_or_equal:now'],
            'confirmation_mode' => ['required', 'string', 'in:immediate,deferred'],
        ];
    }
}
