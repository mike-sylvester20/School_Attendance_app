<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TeacherAccountMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $password,
        public string $pdfOutput,
    ) {}

    public function build(): static
    {
        return $this->subject('Welcome to QR Attend')
            ->to($this->user->email)
            ->view('emails.account-credentials', [
                'user' => $this->user,
                'accountType' => 'teacher',
            ])
            ->attachData($this->pdfOutput, 'credentials.pdf', ['mime' => 'application/pdf']);
    }
}
