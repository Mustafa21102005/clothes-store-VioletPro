<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class AbandonedCartReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public User $user,
        public array $lines,
        public float $subtotal,
    ) {}

    // A link that only works if its signature is valid. Without the signature, changing the user id in the URL fails with a 403, so nobody can unsubscribe someone else. signedRoute has no expiry, which is right for an unsubscribe link that must keep working in an old email.
    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('cart-reminders.unsubscribe', ['user' => $this->user->id]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->user->name}, you left a few favorites in your cart!",
        );
    }

    // Invisible email header. Gmail and Apple Mail show an "Unsubscribe" link next to the sender because of it.
    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<' . $this->unsubscribeUrl() . '>']);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.abandoned-cart',
            with: [
                'name' => $this->user->name,
                'lines' => $this->lines,
                'subtotal' => $this->subtotal,
                'cartUrl' => route('cart.index'),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
                'supportEmail' => config('mail.from.address', 'info@nordstrom.com'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
