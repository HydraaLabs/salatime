<?php

namespace App\Mail\Contact;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message posted on the public contact page, delivered to the SalaTime team. Sent right away (no queue). */
class ContactMessageMail extends Mailable
{
    /** @param array{name: string, email: string, subject: string, message: string, locale: string, page: string} $contact */
    public function __construct(public array $contact)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contact['email'], $this->contact['name'])],
            subject: '[SalaTime contact] '.$this->contact['subject'],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.contact.message-text');
    }
}
