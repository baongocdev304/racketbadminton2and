<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerPayoutAccount extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'bank_name',
        'account_number',
        'account_holder',
    ];

    /**
     * Người dùng sở hữu tài khoản nhận tiền này.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
