<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'dining_session_id',
        'user_id',
        'amount',
        'payment_method',
        'status',
        'transaction_ref',
        'paid_at',
        'notes',
    ];

    protected $attributes = [
        'status' => PaymentStatus::Pending->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function diningSession(): BelongsTo
    {
        return $this->belongsTo(DiningSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeStatus(Builder $query, PaymentStatus|string $status): Builder
    {
        $value = $status instanceof PaymentStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Paid->value);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Pending->value);
    }

    public function scopeByMethod(Builder $query, PaymentMethod|string $method): Builder
    {
        $value = $method instanceof PaymentMethod ? $method->value : $method;

        return $query->where('payment_method', $value);
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function markAsPaid(?string $transactionRef = null): bool
    {
        $attributes = [
            'status' => PaymentStatus::Paid,
            'paid_at' => $this->paid_at ?? now(),
        ];

        if ($transactionRef !== null) {
            $attributes['transaction_ref'] = $transactionRef;
        }

        return $this->update($attributes);
    }

    public function markAsFailed(?string $notes = null): bool
    {
        return $this->transitionStatus(PaymentStatus::Failed, $notes);
    }

    public function markAsRefunded(?string $notes = null): bool
    {
        return $this->transitionStatus(PaymentStatus::Refunded, $notes);
    }

    public function markAsCancelled(?string $notes = null): bool
    {
        return $this->transitionStatus(PaymentStatus::Cancelled, $notes);
    }

    protected function transitionStatus(PaymentStatus $status, ?string $notes = null): bool
    {
        $attributes = ['status' => $status];

        if ($notes !== null) {
            $attributes['notes'] = $notes;
        }

        return $this->update($attributes);
    }
}
