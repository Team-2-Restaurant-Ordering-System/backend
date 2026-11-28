<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\DiningSession;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_and_notifications_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('payments', [
            'id',
            'order_id',
            'dining_session_id',
            'user_id',
            'amount',
            'payment_method',
            'status',
            'transaction_ref',
            'paid_at',
            'notes',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('notifications', [
            'id',
            'user_id',
            'order_id',
            'dining_session_id',
            'type',
            'title',
            'message',
            'data',
            'is_read',
            'read_at',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_payment_creation_casts_and_relationships(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->forceCreate([]);
        $session = DiningSession::query()->forceCreate([]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'dining_session_id' => $session->id,
            'user_id' => $user->id,
            'amount' => 42.5,
            'payment_method' => PaymentMethod::Qr,
            'notes' => 'Table KHQR scan',
        ]);

        $payment->refresh();

        $this->assertSame('42.50', $payment->amount);
        $this->assertSame(PaymentMethod::Qr, $payment->payment_method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertTrue($payment->isPending());
        $this->assertFalse($payment->isPaid());
        $this->assertTrue($payment->order->is($order));
        $this->assertTrue($payment->diningSession->is($session));
        $this->assertTrue($payment->user->is($user));
    }

    public function test_payment_status_transitions_and_scopes(): void
    {
        $cashPending = Payment::factory()->method(PaymentMethod::Cash)->create();
        $qrPaid = Payment::factory()->method(PaymentMethod::Qr)->paid('KHQR-001')->create();
        $cardFailed = Payment::factory()->method(PaymentMethod::Card)->failed('Declined')->create();

        $this->assertCount(1, Payment::pending()->get());
        $this->assertCount(1, Payment::paid()->get());
        $this->assertCount(1, Payment::status(PaymentStatus::Failed)->get());
        $this->assertCount(1, Payment::status('paid')->get());
        $this->assertCount(1, Payment::byMethod(PaymentMethod::Qr)->get());
        $this->assertCount(1, Payment::byMethod('cash')->get());

        $this->assertTrue($cashPending->markAsPaid('CASH-RECEIPT-1'));
        $cashPending->refresh();
        $this->assertTrue($cashPending->isPaid());
        $this->assertInstanceOf(Carbon::class, $cashPending->paid_at);
        $this->assertSame('CASH-RECEIPT-1', $cashPending->transaction_ref);

        $this->assertTrue($qrPaid->markAsRefunded('Customer overcharged'));
        $qrPaid->refresh();
        $this->assertSame(PaymentStatus::Refunded, $qrPaid->status);
        $this->assertSame('Customer overcharged', $qrPaid->notes);

        $this->assertTrue($cardFailed->markAsCancelled('Voided by cashier'));
        $cardFailed->refresh();
        $this->assertSame(PaymentStatus::Cancelled, $cardFailed->status);
    }

    public function test_payment_transaction_ref_allows_multiple_nulls_but_rejects_duplicates(): void
    {
        Payment::factory()->create(['transaction_ref' => null]);
        Payment::factory()->create(['transaction_ref' => null]);
        Payment::factory()->paid('DUP-REF-100')->create();

        $this->expectException(QueryException::class);
        Payment::factory()->paid('DUP-REF-100')->create();
    }

    public function test_payment_foreign_key_deletion_behaviors(): void
    {
        $user = User::factory()->create();
        $session = DiningSession::query()->forceCreate([]);
        $order = Order::query()->forceCreate([]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'dining_session_id' => $session->id,
            'user_id' => $user->id,
        ]);

        $user->delete();
        $session->delete();
        $payment->refresh();

        $this->assertNull($payment->user_id);
        $this->assertNull($payment->dining_session_id);

        $order->delete();
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }

    public function test_notification_creation_casts_relationships_and_flexible_types(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->forceCreate([]);
        $session = DiningSession::query()->forceCreate([]);

        $notification = Notification::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'dining_session_id' => $session->id,
            'type' => NotificationType::PaymentReceived,
            'title' => 'Payment Confirmed',
            'message' => 'Order payment has been confirmed.',
            'data' => ['amount' => '25.00', 'method' => 'qr'],
        ]);

        $customNotification = Notification::create([
            'user_id' => null,
            'type' => 'kitchen_custom_alert',
            'title' => 'Kitchen Alert',
            'message' => 'Grill station busy.',
        ]);

        $notification->refresh();
        $customNotification->refresh();

        $this->assertSame(NotificationType::PaymentReceived->value, $notification->type);
        $this->assertSame(['amount' => '25.00', 'method' => 'qr'], $notification->data);
        $this->assertFalse($notification->is_read);
        $this->assertNull($notification->read_at);
        $this->assertTrue($notification->user->is($user));
        $this->assertTrue($notification->order->is($order));
        $this->assertTrue($notification->diningSession->is($session));

        $this->assertSame('kitchen_custom_alert', $customNotification->type);
        $this->assertNull($customNotification->user_id);
    }

    public function test_notification_read_unread_transitions_and_scopes(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $unread = Notification::factory()
            ->unread()
            ->ofType(NotificationType::OrderPlaced)
            ->create(['user_id' => $user->id]);

        $alreadyRead = Notification::factory()
            ->read()
            ->ofType(NotificationType::BillRequested)
            ->create(['user_id' => $otherUser->id]);

        $this->assertCount(1, Notification::unread()->get());
        $this->assertCount(1, Notification::read()->get());
        $this->assertCount(1, Notification::forUser($user->id)->get());
        $this->assertCount(1, Notification::ofType(NotificationType::OrderPlaced)->get());
        $this->assertCount(1, Notification::ofType('bill_requested')->get());

        $this->assertTrue($unread->markAsRead());
        $unread->refresh();
        $this->assertTrue($unread->is_read);
        $this->assertInstanceOf(Carbon::class, $unread->read_at);

        $this->assertTrue($alreadyRead->markAsUnread());
        $alreadyRead->refresh();
        $this->assertFalse($alreadyRead->is_read);
        $this->assertNull($alreadyRead->read_at);
    }

    public function test_notification_foreign_key_deletion_behaviors(): void
    {
        $user = User::factory()->create();
        $order = Order::query()->forceCreate([]);
        $session = DiningSession::query()->forceCreate([]);

        $userNotification = Notification::factory()->create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'dining_session_id' => $session->id,
        ]);

        $broadcastNotification = Notification::factory()->broadcast()->create([
            'order_id' => $order->id,
            'dining_session_id' => $session->id,
        ]);

        $order->delete();
        $session->delete();
        $broadcastNotification->refresh();

        $this->assertNull($broadcastNotification->order_id);
        $this->assertNull($broadcastNotification->dining_session_id);

        $user->delete();
        $this->assertDatabaseMissing('notifications', ['id' => $userNotification->id]);
        $this->assertDatabaseHas('notifications', ['id' => $broadcastNotification->id]);
    }
}
