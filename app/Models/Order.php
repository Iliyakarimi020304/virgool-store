<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $order_number
 * @property int|null $user_id
 * @property string $status
 * @property string $payment_status
 * @property int $subtotal_toman
 * @property int $shipping_toman
 * @property int $discount_toman
 * @property int $total_toman
 * @property Carbon|null $expires_at
 */
#[Fillable([
    'order_number',
    'user_id',
    'status',
    'payment_status',
    'recipient_name',
    'recipient_phone',
    'province',
    'city',
    'shipping_address',
    'postal_code',
    'subtotal_toman',
    'shipping_toman',
    'discount_toman',
    'total_toman',
    'paid_at',
    'expires_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    protected function casts(): array
    {
        return [
            'subtotal_toman' => 'integer',
            'shipping_toman' => 'integer',
            'discount_toman' => 'integer',
            'total_toman' => 'integer',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
