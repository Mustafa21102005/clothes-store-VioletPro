<?php

namespace App\Console\Commands;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('orders:status {order : The order id} {status : pending, processing, shipped, delivered or cancelled} {--note= : An optional note for the history}')]
#[Description('Change the status of an order (a temporary admin tool)')]
class SetOrderStatus extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ChangeOrderStatus $changeStatus): int
    {
        $order = Order::find($this->argument('order'));

        if (! $order) {
            $this->error('There is no order with that id.');
            return self::FAILURE;
        }

        // tryFrom returns null instead of crashing when the text isn't one of our statuses.
        $status = OrderStatus::tryFrom(strtolower($this->argument('status')));

        if (! $status) {
            $this->error('Unknown status. Use: ' . collect(OrderStatus::cases())->pluck('value')->join(', '));
            return self::FAILURE;
        }

        try {
            $order = $changeStatus->handle($order, $status, $this->option('note'));
        } catch (ValidationException $e) {
            $this->error($e->validator->errors()->first()); // the first message the action complained about
            return self::FAILURE;
        }

        $this->info("{$order->number} is now {$order->status->label()}.");

        return self::SUCCESS;
    }
}
