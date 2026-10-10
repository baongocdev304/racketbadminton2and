<?php

namespace App\Models;

use App\Notifications\ProductApprovedNotification;
use App\Notifications\ProductNeedsChangesNotification;
use App\Notifications\ProductRejectedNotification;
use App\Notifications\ProductSoldNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory;

    // Các hằng số trạng thái kiểm duyệt tin đăng ký gửi
    public const APPROVAL_DRAFT = 'draft';
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_NEEDS_CHANGES = 'needs_changes';
    public const APPROVAL_REJECTED = 'rejected';

    public const APPROVAL_STATUSES = [
        self::APPROVAL_DRAFT => 'Bản nháp',
        self::APPROVAL_PENDING => 'Chờ duyệt',
        self::APPROVAL_APPROVED => 'Đã duyệt',
        self::APPROVAL_NEEDS_CHANGES => 'Cần sửa đổi',
        self::APPROVAL_REJECTED => 'Từ chối',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'seller_id',
        'brand_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'condition_grade',
        'condition_percent',
        'condition_note',
        'weight_class',
        'grip_size',
        'balance',
        'flex',
        'max_tension_lbs',
        'year',
        'price',
        'original_price',
        'is_clearance',
        'status',
        'approval_status',
        'rejection_reason',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'seller_price',
        'commission_rate',
        'description',
        'specifications',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'condition_percent' => 'integer',
        'max_tension_lbs'   => 'integer',
        'year'              => 'integer',
        'price'             => 'integer',
        'original_price'    => 'integer',
        'is_clearance'      => 'boolean',
        'specifications'    => 'array',
        'submitted_at'      => 'datetime',
        'reviewed_at'       => 'datetime',
        'seller_price'      => 'decimal:2',
        'commission_rate'   => 'decimal:2',
    ];

    /**
     * Thiết lập các event kiểm soát phân quyền và chuyển trạng thái tự động
     */
    protected static function booted(): void
    {
        // 1. Kiểm soát khi lưu dữ liệu (saving)
        static::saving(function (Product $product) {
            $user = auth()->user();

            // Nếu người bán đang cập nhật (exists = true) và cố tình gán approval_status = approved -> Chặn và giữ nguyên hoặc về pending
            if ($product->exists && $product->isDirty('approval_status') && $product->approval_status === self::APPROVAL_APPROVED) {
                if ($user && !$user->isAdmin()) {
                    $originalStatus = $product->getOriginal('approval_status');
                    $product->approval_status = $originalStatus ?? self::APPROVAL_PENDING;
                }
            }

            // Từ chối hoặc yêu cầu sửa bắt buộc phải có lý do
            if ($product->isDirty('approval_status') && in_array($product->approval_status, [self::APPROVAL_REJECTED, self::APPROVAL_NEEDS_CHANGES])) {
                if (empty(trim((string) $product->rejection_reason))) {
                    throw new \InvalidArgumentException('Lý do là bắt buộc khi từ chối hoặc yêu cầu chỉnh sửa tin đăng.');
                }
            }
        });

        // 2. Tự động chuyển về 'pending' khi người bán sửa các trường quan trọng của tin đã 'approved'
        static::updating(function (Product $product) {
            $user = auth()->user();

            // Chỉ áp dụng khi:
            // - Tin đăng là của người bán ký gửi (seller_id != null)
            // - Trạng thái trước đó là đã duyệt (approved)
            // - Người thực hiện cập nhật là người bán (không phải admin)
            $isSellerEditing = $product->isConsignment() && $user && !$user->isAdmin() && $user->id === $product->seller_id;

            if ($isSellerEditing && $product->getOriginal('approval_status') === self::APPROVAL_APPROVED) {
                // Các trường quan trọng: giá, ảnh/tình trạng, thông số kỹ thuật cốt lõi
                $importantFields = [
                    'name',
                    'price',
                    'seller_price',
                    'condition_grade',
                    'condition_percent',
                    'condition_note',
                    'weight_class',
                    'grip_size',
                    'balance',
                    'flex',
                    'max_tension_lbs',
                    'brand_id',
                    'category_id',
                    'description',
                    'specifications',
                ];

                if ($product->isDirty($importantFields)) {
                    $product->approval_status = self::APPROVAL_PENDING;
                    $product->submitted_at = now();
                    $product->reviewed_by = null;
                    $product->reviewed_at = null;
                }
            }
        });

        // 3. Tự động gửi Notification (Mail + Database qua Queue) cho người bán khi thay đổi trạng thái
        static::updated(function (Product $product) {
            if ($product->seller) {
                // Kiểm tra thay đổi trạng thái duyệt tin
                if ($product->wasChanged('approval_status')) {
                    if ($product->approval_status === self::APPROVAL_APPROVED) {
                        $product->seller->notify(new ProductApprovedNotification($product));
                    } elseif ($product->approval_status === self::APPROVAL_NEEDS_CHANGES) {
                        $product->seller->notify(new ProductNeedsChangesNotification($product));
                    } elseif ($product->approval_status === self::APPROVAL_REJECTED) {
                        $product->seller->notify(new ProductRejectedNotification($product));
                    }
                }

                // Kiểm tra khi cây vợt ký gửi đã được bán
                if ($product->wasChanged('status') && $product->status === 'sold') {
                    $product->seller->notify(new ProductSoldNotification($product));
                }
            }
        });
    }

    /**
     * Người bán ký gửi cây vợt (null nếu là hàng do chính shop tự nhập bán).
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Quản trị viên duyệt tin đăng này.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Thương hiệu của cây vợt.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Danh mục sản phẩm.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Danh sách tất cả ảnh thực tế của cây vợt.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order', 'asc');
    }

    /**
     * Ảnh đại diện chính của sản phẩm.
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    /**
     * Bản ghi chi tiết đơn hàng (nếu sản phẩm này đã được bán).
     */
    public function orderItem(): HasOne
    {
        return $this->hasOne(OrderItem::class);
    }

    /**
     * Scope lọc các cây vợt đã được duyệt và công khai hiển thị cho khách hàng (bắt buộc cho toàn bộ trang khách).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('approval_status', self::APPROVAL_APPROVED);
    }

    /**
     * Scope lọc các cây vợt đang có sẵn sàng để bán.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    /**
     * Scope lọc các cây vợt đang được xả kho giảm giá sốc.
     */
    public function scopeClearance(Builder $query): Builder
    {
        return $query->where('is_clearance', true);
    }

    /**
     * Kiểm tra tin đăng đã được duyệt hay chưa.
     */
    public function isApproved(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }

    /**
     * Kiểm tra tin đăng có đang chờ duyệt không.
     */
    public function isPending(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING;
    }

    /**
     * Kiểm tra có phải là hàng ký gửi từ người dùng không.
     */
    public function isConsignment(): bool
    {
        return !is_null($this->seller_id);
    }

    /**
     * Accessor: Tên hiển thị trạng thái phê duyệt tiếng Việt.
     */
    public function getApprovalStatusLabelAttribute(): string
    {
        return self::APPROVAL_STATUSES[$this->approval_status] ?? $this->approval_status;
    }

    /**
     * Tài khoản ngân hàng nhận tiền của người bán ký gửi.
     */
    public function getSellerPayoutAccountAttribute(): ?SellerPayoutAccount
    {
        return $this->seller?->payoutAccount;
    }

    /**
     * Accessor: Thông tin hiển thị tóm tắt tài khoản nhận tiền người bán.
     */
    public function getSellerPayoutAccountInfoAttribute(): string
    {
        if (!$this->seller_id) {
            return 'Hàng của shop (Không có người bán ký gửi)';
        }

        $account = $this->seller?->payoutAccount;
        if (!$account) {
            return 'Người bán chưa cập nhật thông tin tài khoản ngân hàng';
        }

        return "{$account->bank_name} - STK: {$account->account_number} (Chủ TK: {$account->account_holder})";
    }

    /**
     * Accessor: Số tiền người bán thực nhận sau khi trừ hoa hồng sàn (VND).
     */
    public function getSellerPayoutAmountAttribute(): ?float
    {
        if ($this->seller_price === null) {
            return null;
        }

        $rate = $this->commission_rate ?? 10.0;
        $commission = ($this->seller_price * $rate) / 100;

        return round($this->seller_price - $commission);
    }

    /**
     * Accessor: Định dạng giá bán chuẩn VND (VD: 1.250.000đ).
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 0, ',', '.') . 'đ';
    }

    /**
     * Accessor: Định dạng giá gốc tham chiếu (VD: 2.500.000đ).
     */
    public function getFormattedOriginalPriceAttribute(): ?string
    {
        return $this->original_price ? number_format($this->original_price, 0, ',', '.') . 'đ' : null;
    }

    /**
     * Accessor: Tính toán tỷ lệ tiết kiệm so với giá gốc.
     */
    public function getDiscountPercentAttribute(): int
    {
        if ($this->original_price && $this->original_price > $this->price) {
            return (int) round((($this->original_price - $this->price) / $this->original_price) * 100);
        }

        return 0;
    }

    /**
     * Accessor: Nhãn tiếng Việt cho trạng thái sản phẩm 2hand.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'available' => 'Còn hàng',
            'reserved'  => 'Đang giữ hàng',
            'sold'      => 'Đã bán',
            default     => 'Không xác định',
        };
    }

    /**
     * Accessor: Tên mô tả phân hạng vợt.
     */
    public function getConditionGradeLabelAttribute(): string
    {
        return match ($this->condition_grade) {
            'A'     => 'Hạng A (Siêu lướt 95-99%)',
            'B'     => 'Hạng B (Đẹp 88-94%)',
            'C'     => 'Hạng C (Khá 80-87%)',
            default => 'Hạng ' . $this->condition_grade,
        };
    }
}
