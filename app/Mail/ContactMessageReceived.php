<?php

// app/Mail/ContactMessageReceived.php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the TEOS admin that someone wrote from the contact page. Plain text: it is read on a phone.
 */
class ContactMessageReceived extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('site.contact.mail_subject', ['name' => $this->contactMessage->name]),
            replyTo: $this->contactMessage->email ? [$this->contactMessage->email] : [],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact-message');
    }
}
