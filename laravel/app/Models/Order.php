<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One thing sold to one customer. Nothing is mass assignable: only App\Services\Orders changes an order. */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'pending', 'is_test' => false];

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'amount_paise' => 'integer',
            'status' => OrderStatus::class,
            'driver' => PaymentDriver::class,
            'is_test' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** A digital title or an access plan. */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->orderBy('id');
    }

    public function grant(): HasOne
    {
        return $this->hasOne(AccessGrant::class);
    }

    public function code(): string
    {
        return sprintf('VBC-O%04d', $this->id);
    }

    public function period(): string
    {
        return $this->months.' '.str('month')->plural($this->months);
    }
}
