<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'order_code',
        'customer_name',
        'customer_phone',
        'customer_email',
        'shipping_address',
        'shipping_city',
        'shipping_district',
        'shipping_ward',
        'total_amount',
        'shipping_fee',
        'payment_method',
        'payment_status',
        'status',
        'note',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'total_amount' => 'integer',
        'shipping_fee' => 'integer',
    ];

    public const STATUS_PENDING          = 'pending';
    public const STATUS_CONFIRMED        = 'confirmed';
    public const STATUS_SELLER_SHIPPING  = 'seller_shipping';
    public const STATUS_RECEIVED_AT_SHOP = 'received_at_shop';
    public const STATUS_INSPECTED        = 'inspected';
    public const STATUS_SHIPPING         = 'shipping';
    public const STATUS_COMPLETED        = 'completed';
    public const STATUS_CANCELLED        = 'cancelled';
    public const STATUS_RETURNED         = 'returned';

    /**
     * Boot model events:
     * - Tự động tạo bản ghi seller_payout (pending) khi đơn completed.
     * - Hoàn trả vợt về available và hủy payout khi đơn cancelled.
     * - Hoàn trả vợt về available và hủy payout khi đơn returned.
     */
    protected static function booted(): void
    {
        static::updating(function (Order $order) {
            if ($order->isDirty('status')) {
                // 1. Khi đơn chuyển sang completed
                if ($order->status === self::STATUS_COMPLETED) {
                    foreach ($order->items as $item) {
                        $sellerId = $item->product?->seller_id;
                        if ($sellerId) {
                            SellerPayout::firstOrCreate(
                                ['order_item_id' => $item->id],
                                [
                                    'seller_id'         => $sellerId,
                                    'gross_amount'      => $item->price,
                                    'commission_amount' => $item->effective_commission_amount,
                                    'payout_amount'     => $item->effective_seller_payout_amount,
                                    'status'            => SellerPayout::STATUS_PENDING,
                                ]
                            );
                        }
                    }
                }

                // 2. Khi đơn chuyển sang cancelled
                if ($order->status === self::STATUS_CANCELLED) {
                    foreach ($order->items as $item) {
                        Product::where('id', $item->product_id)->update(['status' => 'available']);
                    }

                    SellerPayout::whereIn('order_item_id', $order->items->pluck('id'))
                        ->whereIn('status', [SellerPayout::STATUS_PENDING, SellerPayout::STATUS_PAYABLE])
                        ->update([
                            'status' => SellerPayout::STATUS_CANCELLED,
                            'note'   => 'Đơn hàng bị hủy (' . $order->order_code . ')',
                        ]);
                }

                // 3. Khi đơn chuyển sang returned (đổi trả)
                if ($order->status === self::STATUS_RETURNED) {
                    foreach ($order->items as $item) {
                        Product::where('id', $item->product_id)->update(['status' => 'available']);
                    }

                    SellerPayout::whereIn('order_item_id', $order->items->pluck('id'))
                        ->whereIn('status', [SellerPayout::STATUS_PENDING, SellerPayout::STATUS_PAYABLE])
                        ->update([
                            'status' => SellerPayout::STATUS_CANCELLED,
                            'note'   => 'Đơn hàng đổi trả (' . $order->order_code . ')',
                        ]);
                }
            }
        });
    }

    /**
     * Hủy đơn khi kiểm hàng không đạt chuẩn (hàng giả hoặc sai mô tả):
     * Admin hủy đơn, vợt gỡ khỏi web (approval_status = rejected, ghi lý do) và người mua được hoàn tiền.
     */
    public function failInspection(string $rejectionReason): void
    {
        $this->update([
            'status'         => self::STATUS_CANCELLED,
            'payment_status' => 'refunded',
            'note'           => trim(($this->note ? $this->note . "\n" : '') . "[Kiểm hàng không đạt]: {$rejectionReason}"),
        ]);

        foreach ($this->items as $item) {
            if ($item->product) {
                $item->product->update([
                    'approval_status'  => Product::APPROVAL_REJECTED,
                    'rejection_reason' => $rejectionReason,
                    'status'           => 'available',
                ]);
            }
        }
    }

    /**
     * Kiểm tra đơn hàng có món nào là hàng ký gửi không.
     */
    public function hasConsignmentItems(): bool
    {
        return $this->items->contains(fn (OrderItem $item) => $item->isConsignment());
    }

    /**
     * Alias kiểm tra có phải đơn chứa hàng ký gửi không.
     */
    public function isConsignment(): bool
    {
        return $this->hasConsignmentItems();
    }

    /**
     * Kiểm tra toàn bộ đơn hàng chỉ là hàng của shop (không có hàng ký gửi).
     */
    public function isShopOnly(): bool
    {
        return !$this->hasConsignmentItems();
    }

    /**
     * Đánh dấu toàn bộ các món ký gửi trong đơn này là đã trả tiền cho người bán.
     */
    public function markAllConsignmentItemsPaid(): void
    {
        foreach ($this->items as $item) {
            if ($item->isConsignment()) {
                $item->markAsPaid();
                if ($item->payout) {
                    $item->payout->markAsPaid('Thanh toán qua OrderResource');
                }
            }
        }
    }

    /**
     * Tài khoản người dùng đã đặt đơn (nếu có đăng nhập).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Danh sách sản phẩm trong đơn hàng.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Accessor: Định dạng tổng tiền (VND).
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->total_amount, 0, ',', '.') . 'đ';
    }

    /**
     * Accessor: Nhãn trạng thái đơn hàng tiếng Việt.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING          => 'Chờ xử lý',
            self::STATUS_CONFIRMED        => 'Đã xác nhận',
            self::STATUS_SELLER_SHIPPING  => 'Chờ người bán gửi về shop',
            self::STATUS_RECEIVED_AT_SHOP => 'Shop đã nhận hàng',
            self::STATUS_INSPECTED        => 'Đã kiểm hàng',
            self::STATUS_SHIPPING         => 'Đang giao hàng',
            self::STATUS_COMPLETED        => 'Hoàn tất',
            self::STATUS_CANCELLED        => 'Đã hủy',
            self::STATUS_RETURNED         => 'Đã trả hàng',
            default                       => $this->status,
        };
    }
}
