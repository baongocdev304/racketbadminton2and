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
        // 1. Đảm bảo bảng users có cột phone
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('password');
            }
        });

        // 2. Tạo bảng thông tin tài khoản ngân hàng nhận tiền thanh lý của người bán ký gửi
        Schema::create('seller_payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('bank_name')->comment('Tên ngân hàng (VD: Vietcombank, MB Bank, Techcombank)');
            $table->string('account_number')->comment('Số tài khoản ngân hàng');
            $table->string('account_holder')->comment('Họ và tên chủ tài khoản (in hoa không dấu)');
            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_payout_accounts');

        // Không drop users.phone nếu đã được tạo từ migration users ban đầu
    }
};
