<?php

namespace App\Mail;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CouponIssued extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Coupon $coupon)
    {
        // Wait until the database transaction that created the coupon has been saved before the queue worker picks this up. Otherwise the worker could look for the coupon before it exists and fail.
        $this->afterCommit();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->coupon->source === 'auto'
                ? "Thank you for your order! Enjoy {$this->coupon->percent}% off your next purchase"
                : "A special gift for you: {$this->coupon->percent}% off at " . config('app.name'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $this->coupon->loadMissing('user');

        // Include 3 active in-stock picks so even promotional emails showcase products
        $featuredProducts = Product::query()
            ->with('category:id,name')
            ->where('is_active', true)
            ->latest('id')
            ->limit(3)
            ->get();

        return new Content(
            markdown: 'mail.coupon-issued',
            with: [
                'name' => $this->coupon->user->name,
                'intro' => $this->coupon->source === 'auto'
                    ? 'Thank you for shopping with us! As a token of our appreciation for your recent order, we have unlocked an exclusive reward coupon just for you.'
                    : 'We wanted to brighten your day with a special gift! Enjoy an exclusive discount on your next order across our store.',
                'featuredProducts' => $featuredProducts,
                'supportEmail' => config('mail.from.address', 'info@example.com'),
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
