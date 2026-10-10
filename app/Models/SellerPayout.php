<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerPayout extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_PAYABLE   = 'payable';
    public const STATUS_PAID      = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'seller_id',
        'order_item_id',
        'gross_amount',
        'commission_amount',
        'payout_amount',
        'status',
        'payable_at',
        'paid_at',
        'note',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'gross_amount'      => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'payout_amount'     => 'decimal:2',
        'payable_at'        => 'datetime',
        'paid_at'           => 'datetime',
    ];

    /**
     * Chủ tài khoản bán hàng ký gửi.
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Mặt hàng trong đơn tương ứng.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * Đơn hàng liên kết thông qua order_item.
     */
    public function getOrderAttribute(): ?Order
    {
        return $this->orderItem?->order;
    }

    /**
     * Scope: Lọc theo trạng thái.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopePayable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PAYABLE);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Helpers kiểm tra trạng thái.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPayable(): bool
    {
        return $this->status === self::STATUS_PAYABLE;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Đánh dấu đã thanh toán thành công cho người bán.
     */
    public function markAsPaid(?string $note = null): void
    {
        $this->update([
            'status'  => self::STATUS_PAID,
            'paid_at' => now(),
            'note'    => $note ? (trim(($this->note ? $this->note . "\n" : '') . $note)) : $this->note,
        ]);

        // Đồng bộ trạng thái trên order_item tương ứng
        if ($this->orderItem) {
            $this->orderItem->update([
                'seller_payout_status' => 'paid',
                'seller_paid_at'       => now(),
            ]);
        }
    }

    /**
     * Hủy yêu cầu chi trả (do khách trả hàng hoặc hủy đơn).
     */
    public function cancel(?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'note'   => $reason ? (trim(($this->note ? $this->note . "\n" : '') . $reason)) : $this->note,
        ]);
    }

    /**
     * Accessor: Định dạng số tiền hiển thị.
     */
    public function getFormattedGrossAmountAttribute(): string
    {
        return number_format((float) $this->gross_amount, 0, ',', '.') . 'đ';
    }

    public function getFormattedCommissionAmountAttribute(): string
    {
        return number_format((float) $this->commission_amount, 0, ',', '.') . 'đ';
    }

    public function getFormattedPayoutAmountAttribute(): string
    {
        return number_format((float) $this->payout_amount, 0, ',', '.') . 'đ';
    }

    /**
     * Nhãn tiếng Việt trạng thái trả tiền.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING   => 'Chờ hết hạn đổi trả',
            self::STATUS_PAYABLE   => 'Chờ chuyển khoản',
            self::STATUS_PAID      => 'Đã thanh toán',
            self::STATUS_CANCELLED => 'Đã hủy',
            default                => $this->status,
        };
    }

    /**
     * Màu sắc badge Tailwind / Filament.
     */
    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING   => 'amber',
            self::STATUS_PAYABLE   => 'sky',
            self::STATUS_PAID      => 'emerald',
            self::STATUS_CANCELLED => 'rose',
            default                => 'gray',
        };
    }
}
