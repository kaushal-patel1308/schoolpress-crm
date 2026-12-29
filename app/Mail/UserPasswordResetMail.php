<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserPasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $schoolName;
    public string $resetUrl;

    public function __construct(public User $user, string $token)
    {
        $this->schoolName = Setting::getValue('school_name', 'Intranet SAME-PARIS');
        $this->resetUrl   = url('/reset-password/' . $token . '?email=' . urlencode($user->email));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->schoolName}] Password Reset Link",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset',
        );
    }
}
