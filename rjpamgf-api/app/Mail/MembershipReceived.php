<?php

namespace App\Mail;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MembershipReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Membership $membership) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nouvelle candidature ('.mb_strtolower($this->membership->typeLabel()).') : '.$this->membership->name,
            replyTo: [new Address($this->membership->email, $this->membership->name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.membership');
    }
}
