<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'attendance_log_id',
        'corrected_by_user_id',
        'previous_status',
        'new_status',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'previous_status' => AttendanceStatus::class,
            'new_status' => AttendanceStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function attendanceLog(): BelongsTo
    {
        return $this->belongsTo(AttendanceLog::class);
    }

    public function correctedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by_user_id');
    }
}
