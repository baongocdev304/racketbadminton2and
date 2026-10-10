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
        Schema::create('seller_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete()->comment('Chủ sở hữu vợt ký gửi');
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete()->comment('Mặt hàng được mua');
            
            $table->decimal('gross_amount', 14, 2)->comment('Giá bán niêm yết của cây vợt (VND)');
            $table->decimal('commission_amount', 14, 2)->comment('Số tiền hoa hồng shop thu (VND)');
            $table->decimal('payout_amount', 14, 2)->comment('Số tiền thực tế chi trả cho người bán (VND)');
            
            $table->string('status', 30)->default('pending')->comment('pending, payable, paid, cancelled');
            $table->timestamp('payable_at')->nullable()->comment('Thời điểm đủ điều kiện thanh toán (hết hạn đổi trả)');
            $table->timestamp('paid_at')->nullable()->comment('Thời điểm admin đã thực hiện chuyển khoản cho người bán');
            $table->text('note')->nullable()->comment('Ghi chú giao dịch, mã tham chiếu ngân hàng hoặc lý do hủy');
            
            $table->timestamps();

            $table->index('seller_id');
            $table->index('status');
            $table->index('order_item_id');
            $table->index(['seller_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_payouts');
    }
};
