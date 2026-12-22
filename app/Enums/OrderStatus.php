<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Shipped    = 'shipped';
    case Delivered  = 'delivered';
    case Cancelled  = 'cancelled';

    // The text shown to customers. match returns the line whose case is $this.
    public function label(): string
    {
        return match ($this) {
            self::Pending    => 'Pending',
            self::Processing => 'Processing',
            self::Shipped    => 'Shipped',
            self::Delivered  => 'Delivered',
            self::Cancelled  => 'Cancelled',
        };
    }

    // The wording used on the timeline, which reads better as a story than the plain labels.
    public function timelineLabel(): string
    {
        return match ($this) {
            self::Pending => 'Order placed',
            self::Processing => 'Being prepared',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    // The statuses this one may move to. An empty list means "final": nothing can change anymore.
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    // The text of the admin button that MOVES an order into this status.
    public function actionLabel(): string
    {
        return match ($this) {
            self::Pending => 'Reopen', // never offered (nothing can move back to pending), kept so match covers every case
            self::Processing => 'Start processing',
            self::Shipped => 'Mark as shipped',
            self::Delivered => 'Mark as delivered',
            self::Cancelled => 'Cancel order',
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    // The customer may cancel only before we start preparing the order.
    public function canBeCancelledByCustomer(): bool
    {
        return $this === self::Pending;
    }
}
