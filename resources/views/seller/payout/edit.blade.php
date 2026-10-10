@extends('layouts.app')

@section('title', 'Thông Tin Nhận Tiền & Số Điện Thoại - Kênh Người Bán')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-brand-600">Trang chủ</a>
        <span>/</span>
        <a href="{{ route('seller.products.index') }}" class="hover:text-brand-600">Kênh người bán</a>
        <span>/</span>
        <span class="text-slate-800 font-semibold">Tài khoản nhận tiền</span>
    </nav>

    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        
        <div class="flex items-start gap-4 mb-6 pb-6 border-b border-slate-100">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Tài Khoản Nhận Tiền Ký Gửi</h1>
                <p class="text-xs text-slate-500 mt-1">Thông tin ngân hàng để shop giải ngân tiền bán vợt và số điện thoại liên hệ khi có khách chốt hàng.</p>
            </div>
        </div>

        <!-- Cam kết bảo mật riêng tư -->
        <div class="mb-6 p-4 rounded-2xl bg-slate-900 text-slate-300 text-xs flex items-start gap-3">
            <span class="text-base text-amber-400">🔒</span>
            <div class="leading-relaxed">
                <strong class="text-white font-bold block mb-0.5">Cam kết bảo mật thông tin tuyệt đối:</strong>
                Số điện thoại và thông tin tài khoản ngân hàng của bạn chỉ được lưu nội bộ trên hệ thống thanh toán. 
                <strong class="text-amber-400">Số điện thoại của bạn TUYỆT ĐỐI KHÔNG HIỂN THỊ ở bất kỳ trang công khai nào</strong> trên website.
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('seller.payout.update') }}" method="POST" class="space-y-6">
            @csrf

            <!-- 1. Số điện thoại liên hệ -->
            <div>
                <label for="phone" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Số Điện Thoại Liên Hệ <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" 
                           id="phone" 
                           name="phone" 
                           value="{{ old('phone', $user->phone) }}" 
                           required 
                           placeholder="VD: 0912345678" 
                           class="w-full text-xs p-3.5 pl-10 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <div class="absolute left-3.5 top-3.5 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Shop sẽ gọi điện hoặc nhắn tin Zalo cho bạn khi có khách chốt mua cây vợt của bạn.</p>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs uppercase tracking-wider font-extrabold text-slate-400 mb-4">Tài Khoản Ngân Hàng Nhận Tiền</h3>

                <div class="space-y-4">
                    <!-- Ngân hàng -->
                    <div>
                        <label for="bank_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Ngân Hàng <span class="text-red-500">*</span>
                        </label>
                        <select id="bank_name" name="bank_name" required class="w-full text-xs p-3.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                            <option value="">-- Chọn ngân hàng thụ hưởng --</option>
                            @foreach($banks as $key => $bankFullName)
                                <option value="{{ $key }}" {{ old('bank_name', $payoutAccount->bank_name ?? '') === $key ? 'selected' : '' }}>
                                    {{ $bankFullName }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Số tài khoản -->
                    <div>
                        <label for="account_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Số Tài Khoản Ngân Hàng <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="account_number" 
                               name="account_number" 
                               value="{{ old('account_number', $payoutAccount->account_number ?? '') }}" 
                               required 
                               placeholder="VD: 0071001234567" 
                               class="w-full text-xs font-mono font-bold p-3.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <!-- Tên chủ tài khoản -->
                    <div>
                        <label for="account_holder" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Họ Và Tên Chủ Tài Khoản (In hoa không dấu) <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="account_holder" 
                               name="account_holder" 
                               value="{{ old('account_holder', $payoutAccount->account_holder ?? '') }}" 
                               required 
                               placeholder="VD: NGUYEN VAN A" 
                               class="w-full text-xs uppercase font-bold p-3.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">Vui lòng nhập đúng họ tên đăng ký trên tài khoản ngân hàng để giao dịch chuyển khoản diễn ra tự động 24/7.</p>
                    </div>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-between">
                <a href="{{ route('seller.products.index') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; Về danh sách tin đăng
                </a>

                <button type="submit" class="px-8 py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-brand-600/20 transition-all">
                    Lưu Thông Tin Nhận Tiền
                </button>
            </div>

        </form>

    </div>
</div>
@endsection
