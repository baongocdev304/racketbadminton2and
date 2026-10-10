<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSellerPayoutRequest;
use App\Models\SellerPayoutAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerPayoutController extends Controller
{
    /**
     * Danh sách các ngân hàng thương mại phổ biến tại Việt Nam
     */
    protected array $popularBanks = [
        'Vietcombank'      => 'Vietcombank (Ngân hàng TMCP Ngoại thương Việt Nam)',
        'MB Bank'          => 'MB Bank (Ngân hàng TMCP Quân đội)',
        'Techcombank'      => 'Techcombank (Ngân hàng TMCP Kỹ thương Việt Nam)',
        'ACB'              => 'ACB (Ngân hàng TMCP Á Châu)',
        'VPBank'           => 'VPBank (Ngân hàng TMCP Việt Nam Thịnh Vượng)',
        'VietinBank'       => 'VietinBank (Ngân hàng TMCP Công thương Việt Nam)',
        'BIDV'             => 'BIDV (Ngân hàng TMCP Đầu tư và Phát triển Việt Nam)',
        'TPBank'           => 'TPBank (Ngân hàng TMCP Tiên Phong)',
        'Sacombank'        => 'Sacombank (Ngân hàng TMCP Sài Gòn Thương Tín)',
        'HDBank'           => 'HDBank (Ngân hàng TMCP Phát triển TP.HCM)',
        'VIB'              => 'VIB (Ngân hàng TMCP Quốc tế Việt Nam)',
        'SHB'              => 'SHB (Ngân hàng TMCP Sài Gòn - Hà Nội)',
    ];

    /**
     * Hiển thị giao diện cài đặt thông tin nhận tiền và số điện thoại
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $payoutAccount = $user->payoutAccount;
        $banks = $this->popularBanks;

        return view('seller.payout.edit', compact('user', 'payoutAccount', 'banks'));
    }

    /**
     * Cập nhật thông tin tài khoản ngân hàng và số điện thoại
     */
    public function update(UpdateSellerPayoutRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Cập nhật số điện thoại người bán trong bảng users
        $user->phone = $request->validated('phone');
        $user->save();

        // 2. Chuẩn hóa tên chủ tài khoản thành CHỮ IN HOA KHÔNG DẤU
        $cleanHolderName = strtoupper(trim((string) $request->validated('account_holder')));

        // 3. Cập nhật hoặc tạo mới tài khoản nhận tiền
        SellerPayoutAccount::updateOrCreate(
            ['user_id' => $user->id],
            [
                'bank_name'      => $request->validated('bank_name'),
                'account_number' => $request->validated('account_number'),
                'account_holder' => $cleanHolderName,
            ]
        );

        return back()->with('success', 'Đã lưu thông tin tài khoản ngân hàng nhận tiền và số điện thoại liên hệ thành công! Thông tin này được bảo mật an toàn tuyệt đối.');
    }
}
