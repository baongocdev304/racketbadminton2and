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
        Schema::table('products', function (Blueprint $table) {
            // 1. Khóa ngoại người bán ký gửi (null = hàng tự doanh của shop)
            $table->foreignId('seller_id')
                ->nullable()
                ->after('category_id')
                ->constrained('users')
                ->nullOnDelete();

            // 2. Trạng thái kiểm duyệt tin đăng (độc lập với cột status: available/reserved/sold)
            // Mặc định 'approved' cho hàng do admin tạo hoặc sản phẩm hiện có của shop
            $table->string('approval_status')
                ->default('approved')
                ->after('status')
                ->comment('Trạng thái kiểm duyệt: draft, pending, approved, needs_changes, rejected');

            // 3. Lý do từ chối hoặc yêu cầu chỉnh sửa từ Admin
            $table->text('rejection_reason')->nullable()->after('approval_status');

            // 4. Thời điểm người bán nộp tin chờ duyệt
            $table->timestamp('submitted_at')->nullable()->after('rejection_reason');

            // 5. Admin duyệt tin & Thời điểm phê duyệt
            $table->foreignId('reviewed_by')
                ->nullable()
                ->after('submitted_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');

            // 6. Tài chính ký gửi: Giá người bán mong muốn & Tỷ lệ hoa hồng sàn (%)
            $table->decimal('seller_price', 12, 2)->nullable()->after('reviewed_at')->comment('Giá người bán mong muốn thu về');
            $table->decimal('commission_rate', 5, 2)->default(10.00)->after('seller_price')->comment('Tỷ lệ hoa hồng shop thu (%)');

            // 7. Indexes tối ưu tốc độ truy vấn
            $table->index('approval_status');
            $table->index('seller_id');
            $table->index(['approval_status', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['approval_status', 'status']);
            $table->dropIndex(['seller_id']);
            $table->dropIndex(['approval_status']);

            $table->dropForeign(['seller_id']);
            $table->dropForeign(['reviewed_by']);

            $table->dropColumn([
                'seller_id',
                'approval_status',
                'rejection_reason',
                'submitted_at',
                'reviewed_by',
                'reviewed_at',
                'seller_price',
                'commission_rate',
            ]);
        });
    }
};
