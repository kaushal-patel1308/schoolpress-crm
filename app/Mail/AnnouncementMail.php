<?php

namespace App\Mail;

use App\Models\SchoolNotification;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AnnouncementMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $schoolName;

    public function __construct(public SchoolNotification $announcement, public string $senderName = 'Administration')
    {
        $this->schoolName = Setting::getValue('school_name', 'Intranet SAME-PARIS');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->schoolName}] {$this->announcement->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.announcement',
        );
    }
}
