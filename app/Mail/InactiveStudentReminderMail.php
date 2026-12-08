<?php

namespace App\Mail;

use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InactiveStudentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Student $student,
        public ?int $inactiveDays,
        public string $recipientName,
        public ?string $senderName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Peringatan Mesra Sign Cilik: Jom berlatih bersama {$this->student->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inactive-student-reminder',
        );
    }
}
