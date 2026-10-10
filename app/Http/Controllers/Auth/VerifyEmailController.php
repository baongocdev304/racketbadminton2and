<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    /**
     * Hiển thị trang thông báo yêu cầu xác thực email
     */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->hasVerifiedEmail()) {
            return redirect()->route('seller.products.create');
        }

        return view('auth.verify-email');
    }

    /**
     * Xử lý xác thực địa chỉ email qua liên kết đã gửi
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('seller.products.create')->with('info', 'Địa chỉ email của bạn đã được xác thực trước đó.');
        }

        $request->fulfill();

        return redirect()->route('seller.products.create')->with('success', 'Xác thực email thành công! Chào mừng bạn tham gia hệ thống ký gửi vợt cầu lông.');
    }

    /**
     * Gửi lại thư điện tử xác thực
     */
    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('seller.products.create');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
