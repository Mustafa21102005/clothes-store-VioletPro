<?php

use App\Enums\OrderStatus;

it('lets an order move forward one step at a time', function () {
    expect(OrderStatus::Pending->canTransitionTo(OrderStatus::Processing))->toBeTrue()
        ->and(OrderStatus::Processing->canTransitionTo(OrderStatus::Shipped))->toBeTrue()
        ->and(OrderStatus::Shipped->canTransitionTo(OrderStatus::Delivered))->toBeTrue();
});

it('lets pending and processing orders be cancelled, but not shipped ones', function () {
    expect(OrderStatus::Pending->canTransitionTo(OrderStatus::Cancelled))->toBeTrue()
        ->and(OrderStatus::Processing->canTransitionTo(OrderStatus::Cancelled))->toBeTrue()
        ->and(OrderStatus::Shipped->canTransitionTo(OrderStatus::Cancelled))->toBeFalse();
});

it('does not let an order skip a step or go back', function (OrderStatus $from, OrderStatus $to) {
    expect($from->canTransitionTo($to))->toBeFalse();
})->with([
    'pending to shipped' => [OrderStatus::Pending, OrderStatus::Shipped],
    'pending to delivered' => [OrderStatus::Pending, OrderStatus::Delivered],
    'processing to pending' => [OrderStatus::Processing, OrderStatus::Pending],
    'shipped to processing' => [OrderStatus::Shipped, OrderStatus::Processing],
    'delivered to shipped' => [OrderStatus::Delivered, OrderStatus::Shipped],
]);

it('treats delivered and cancelled as final', function () {
    expect(OrderStatus::Delivered->isFinal())->toBeTrue()
        ->and(OrderStatus::Cancelled->isFinal())->toBeTrue()
        ->and(OrderStatus::Pending->isFinal())->toBeFalse()
        ->and(OrderStatus::Shipped->isFinal())->toBeFalse();
});

it('lets a customer cancel only an order that is still pending', function () {
    expect(OrderStatus::Pending->canBeCancelledByCustomer())->toBeTrue()
        ->and(OrderStatus::Processing->canBeCancelledByCustomer())->toBeFalse()
        ->and(OrderStatus::Shipped->canBeCancelledByCustomer())->toBeFalse();
});

it('has a label, a timeline label and an action label for every status', function () {
    foreach (OrderStatus::cases() as $status) {
        expect($status->label())->not->toBeEmpty()
            ->and($status->timelineLabel())->not->toBeEmpty()
            ->and($status->actionLabel())->not->toBeEmpty();
    }
});
