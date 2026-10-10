<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_sku',
        'price',
        'seller_payout_status',
        'seller_paid_at',
        'commission_rate',
        'commission_amount',
        'seller_payout_amount',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'price'                => 'integer',
        'seller_paid_at'       => 'datetime',
        'commission_rate'      => 'decimal:2',
        'commission_amount'    => 'integer',
        'seller_payout_amount' => 'integer',
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'seller_info',
        'commission_info',
        'seller_payout_info',
    ];

    /**
     * Thuộc về đơn hàng.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Cây vợt liên kết (có thể đã sold).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Bản ghi thanh toán hoa hồng cho người bán.
     */
    public function payout(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SellerPayout::class);
    }

    /**
     * Người bán ký gửi cây vợt này (nếu là hàng ký gửi).
     */
    public function getSellerAttribute(): ?User
    {
        return $this->product?->seller;
    }

    /**
     * Kiểm tra có phải là hàng ký gửi từ người dùng không.
     */
    public function isConsignment(): bool
    {
        return !is_null($this->product?->seller_id);
    }

    /**
     * Tỷ lệ hoa hồng áp dụng (ưu tiên giá trị đã lưu, nếu chưa có thì lấy từ sản phẩm).
     */
    public function getEffectiveCommissionRateAttribute(): float
    {
        if ($this->commission_rate !== null) {
            return (float) $this->commission_rate;
        }

        return (float) ($this->product?->commission_rate ?? 10.0);
    }

    /**
     * Số tiền hoa hồng sàn thu (VND).
     */
    public function getEffectiveCommissionAmountAttribute(): int
    {
        if ($this->commission_amount !== null) {
            return (int) $this->commission_amount;
        }

        if (!$this->isConsignment()) {
            return 0;
        }

        return (int) round(($this->price * $this->effective_commission_rate) / 100);
    }

    /**
     * Số tiền thực tế phải trả người bán (VND).
     */
    public function getEffectiveSellerPayoutAmountAttribute(): int
    {
        if ($this->seller_payout_amount !== null) {
            return (int) $this->seller_payout_amount;
        }

        if (!$this->isConsignment()) {
            return 0;
        }

        return (int) ($this->price - $this->effective_commission_amount);
    }

    /**
     * Tên và thông tin người bán hiển thị trong admin đơn hàng.
     */
    public function getSellerInfoAttribute(): string
    {
        $seller = $this->seller;
        return $seller ? "{$seller->name} (" . ($seller->phone ?? $seller->email) . ")" : 'Hàng của Shop (Tự nhập)';
    }

    /**
     * Tóm tắt hoa hồng hiển thị trong admin đơn hàng.
     */
    public function getCommissionInfoAttribute(): string
    {
        return $this->isConsignment()
            ? number_format($this->effective_commission_amount, 0, ',', '.') . 'đ (' . $this->effective_commission_rate . '%)'
            : 'Không áp dụng (Shop)';
    }

    /**
     * Tóm tắt số tiền phải trả người bán hiển thị trong admin đơn hàng.
     */
    public function getSellerPayoutInfoAttribute(): string
    {
        return $this->isConsignment()
            ? number_format($this->effective_seller_payout_amount, 0, ',', '.') . 'đ'
            : 'Không áp dụng (Shop)';
    }

    /**
     * Đánh dấu đã thanh toán tiền cho người bán.
     */
    public function markAsPaid(): void
    {
        $this->update([
            'seller_payout_status' => 'paid',
            'seller_paid_at'       => now(),
        ]);
    }

    /**
     * Accessor: Định dạng giá thời điểm mua.
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 0, ',', '.') . 'đ';
    }
}
