<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlaced extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Order $order)
    {
        // PlaceOrder runs inside a database transaction. Without this, the worker could look for the order before the transaction is saved and not find it. This waits for the commit.
        $this->afterCommit();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Order Confirmation — Thank you for your order #{$this->order->id}!",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // The worker has a fresh Order without its items, so load them here (loadMissing skips it if already loaded).
        $this->order->loadMissing(['items', 'user']);

        return new Content(
            markdown: 'mail.order-placed',
            with: [
                'order' => $this->order,
                'customerName' => $this->order->user?->name ?? $this->order->shipping_name,
                'orderUrl' => route('orders.show', $this->order),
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
