<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class AccountSetupMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $token,
    ) {}

    public function build(): static
    {
        return $this->subject('Set up your AttendanceHub account')
            ->to($this->user->email)
            ->view('emails.account-setup', [
                'user' => $this->user,
                'url' => route('password.reset', [
                    'token' => $this->token,
                    'email' => $this->user->email,
                ]),
            ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::warning('account_setup.email_failed', [
            'user_id' => $this->user->getKey(),
            'exception' => $exception,
        ]);
    }
}