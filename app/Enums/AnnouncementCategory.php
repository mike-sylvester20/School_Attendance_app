<?php

declare(strict_types=1);

namespace App\Enums;

enum AnnouncementCategory: string
{
    case SessionUpdate = 'session_update';
    case Quiz = 'quiz';
    case Exam = 'exam';
    case GeneralNotice = 'general_notice';

    public function label(): string
    {
        return match ($this) {
            self::SessionUpdate => 'Session Update',
            self::Quiz => 'Quiz',
            self::Exam => 'Exam',
            self::GeneralNotice => 'General Notice',
        };
    }
}
