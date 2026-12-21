<?php

namespace App\Mail;

use App\Models\ProjectIdea;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProjectIdeaReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProjectIdea $idea) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nouvelle idée de projet : '.$this->idea->name,
            replyTo: [new Address($this->idea->email, $this->idea->name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.project-idea');
    }
}
