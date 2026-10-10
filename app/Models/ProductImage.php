<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'image_path',
        'alt_text',
        'is_primary',
        'sort_order',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Khi người bán thêm, sửa, xóa ảnh của tin đã duyệt -> Tự động chuyển sản phẩm về 'pending'
     */
    protected static function booted(): void
    {
        $handleImageChange = function (ProductImage $image) {
            $user = auth()->user();
            $product = $image->product;

            if ($product && $product->isConsignment() && $product->approval_status === Product::APPROVAL_APPROVED) {
                // Chỉ áp dụng khi người thao tác là người bán chính thức của cây vợt
                if ($user && !$user->isAdmin() && $user->id === $product->seller_id) {
                    $product->updateQuietly([
                        'approval_status' => Product::APPROVAL_PENDING,
                        'submitted_at'    => now(),
                        'reviewed_by'     => null,
                        'reviewed_at'     => null,
                    ]);
                }
            }
        };

        static::created($handleImageChange);
        static::updated($handleImageChange);
        static::deleted($handleImageChange);
    }

    /**
     * Sản phẩm sở hữu bức ảnh này.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
