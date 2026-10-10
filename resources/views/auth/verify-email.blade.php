@extends('layouts.app')

@section('title', 'Xác Thực Địa Chỉ Email - Vợt Cầu Lông 2Hand')

@section('content')
<div class="max-w-md mx-auto px-4 py-12 sm:py-16">
    <div class="bg-white rounded-3xl border border-slate-200 p-8 shadow-sm text-center">
        
        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>

        <h1 class="text-2xl font-extrabold text-slate-900 mb-2">Xác Thực Email Của Bạn</h1>
        
        <p class="text-xs text-slate-600 leading-relaxed mb-6">
            Cảm ơn bạn đã tham gia cộng đồng ký gửi vợt cầu lông! Để đảm bảo an toàn giao dịch và phòng chống gian lận, vui lòng bấm vào liên kết xác thực chúng tôi đã gửi tới hộp thư:
            <strong class="text-slate-900 block mt-1 font-semibold text-sm">{{ auth()->user()->email }}</strong>
        </p>

        @if (session('status') == 'verification-link-sent')
            <div class="mb-5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                ✓ Thư xác thực mới đã được gửi tới email của bạn! Vui lòng kiểm tra cả mục Hộp thư rác/Spam.
            </div>
        @endif

        <div class="space-y-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" 
                        class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs uppercase tracking-wider shadow-md shadow-brand-600/20 transition-all">
                    Gửi Lại Email Xác Thực
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs font-medium text-slate-500 hover:text-slate-800 underline">
                    Đăng xuất tài khoản
                </button>
            </form>
        </div>

    </div>
</div>
@endsection
