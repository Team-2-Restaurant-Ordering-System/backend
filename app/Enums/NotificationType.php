<?php

namespace App\Enums;

enum NotificationType: string
{
    case OrderPlaced = 'order_placed';
    case OrderConfirmed = 'order_confirmed';
    case OrderPreparing = 'order_preparing';
    case OrderReady = 'order_ready';
    case OrderServed = 'order_served';
    case OrderCancelled = 'order_cancelled';
    case PaymentReceived = 'payment_received';
    case PaymentFailed = 'payment_failed';
    case PaymentRefunded = 'payment_refunded';
    case WaiterCalled = 'waiter_called';
    case BillRequested = 'bill_requested';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::OrderPlaced => 'Order Placed',
            self::OrderConfirmed => 'Order Confirmed',
            self::OrderPreparing => 'Order Preparing',
            self::OrderReady => 'Order Ready',
            self::OrderServed => 'Order Served',
            self::OrderCancelled => 'Order Cancelled',
            self::PaymentReceived => 'Payment Received',
            self::PaymentFailed => 'Payment Failed',
            self::PaymentRefunded => 'Payment Refunded',
            self::WaiterCalled => 'Waiter Called',
            self::BillRequested => 'Bill Requested',
            self::System => 'System',
        };
    }
}
