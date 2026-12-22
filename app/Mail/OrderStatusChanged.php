<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Order $order,
        public OrderStatus $status,
        public ?string $note = null,
    ) {
        $this->afterCommit(); // wait for ChangeOrderStatus's transaction to be saved
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $id = $this->order->id;

        return new Envelope(
            subject: match ($this->status) {
                OrderStatus::Processing => "We're preparing your order #{$id}",
                OrderStatus::Shipped    => "Good news! Your order #{$id} has shipped",
                OrderStatus::Delivered  => "Your order #{$id} has been delivered",
                OrderStatus::Cancelled  => "Your order #{$id} has been cancelled",
                default                 => "Status update for your order #{$id}",
            },
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $this->order->loadMissing(['items', 'user']);
        $id = $this->order->id;

        return new Content(
            markdown: 'mail.order-status',
            with: [
                'order' => $this->order,
                'customerName' => $this->order->user?->name ?? $this->order->shipping_name,
                'note' => $this->note,
                'intro' => match ($this->status) {
                    OrderStatus::Processing => "Great news! Your order **#{$id}** is now being carefully prepared and packed by our warehouse team. We'll notify you again as soon as it is handed over to our delivery partner.",
                    OrderStatus::Shipped    => "Your order **#{$id}** has left our facility and is officially on its way to you! Please keep your phone nearby so our courier can reach you smoothly upon arrival.",
                    OrderStatus::Delivered  => "Your order **#{$id}** has been delivered! We truly hope you love everything you picked out. Whenever you have a moment, you can rate your items and share your thoughts right from your order page.",
                    OrderStatus::Cancelled  => "We're writing to confirm that your order **#{$id}** has been cancelled. If a coupon code was applied to this order, it has been automatically restored to your account for future use.",
                    default                 => "There has been a recent update to your order **#{$id}**.",
                },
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
