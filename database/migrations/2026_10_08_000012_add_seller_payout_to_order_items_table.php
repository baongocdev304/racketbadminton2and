<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('seller_payout_status')->default('unpaid')->after('price')
                ->comment('Trạng thái trả tiền cho người bán: unpaid, paid, not_applicable');
            $table->timestamp('seller_paid_at')->nullable()->after('seller_payout_status')
                ->comment('Thời điểm admin đánh dấu đã thanh toán tiền cho người bán');
            $table->decimal('commission_rate', 5, 2)->nullable()->after('seller_paid_at')
                ->comment('Tỷ lệ hoa hồng áp dụng (%)');
            $table->unsignedBigInteger('commission_amount')->nullable()->after('commission_rate')
                ->comment('Số tiền hoa hồng sàn thu (VND)');
            $table->unsignedBigInteger('seller_payout_amount')->nullable()->after('commission_amount')
                ->comment('Số tiền thực tế phải trả cho người bán (VND)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'seller_payout_status',
                'seller_paid_at',
                'commission_rate',
                'commission_amount',
                'seller_payout_amount',
            ]);
        });
    }
};
