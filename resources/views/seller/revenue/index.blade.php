@extends('layouts.app')

@section('title', 'Doanh Thu Của Tôi - Quản Lý Ký Gửi Vợt Cầu Lông')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    
    <!-- 1. Header & Navigation -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-2">
                <a href="{{ route('home') }}" class="hover:text-brand-600">Trang chủ</a>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Kênh người bán</span>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Doanh thu</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Doanh Thu Của Tôi</h1>
            <p class="text-xs text-slate-500 mt-1">Theo dõi các cây vợt đã chốt đơn, đối soát phí hoa hồng sàn và tiến độ nhận tiền chuyển khoản.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('seller.products.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                Tin Đăng Của Tôi
            </a>

            <a href="{{ route('seller.payout.edit') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                Tài Khoản Nhận Tiền
            </a>

            <a href="{{ route('seller.products.create') }}" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-md shadow-brand-600/20 flex items-center gap-1.5 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Đăng Bán Thêm Vợt
            </a>
        </div>
    </div>

    <!-- 2. Thẻ Thống Kê Tổng Quan Tài Chính -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <!-- Đã thực nhận -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Đã Thanh Toán</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-slate-900 tracking-tight">
                {{ number_format($stats['total_paid'], 0, ',', '.') }}đ
            </div>
            <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>
                Tiền đã chuyển vào STK của bạn
            </p>
        </div>

        <!-- Chờ chuyển khoản (Payable) -->
        <div class="bg-white rounded-2xl p-5 border border-sky-200 shadow-sm relative overflow-hidden bg-gradient-to-br from-white to-sky-50/30">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-sky-700 uppercase tracking-wider">Chờ Chuyển Tiền</span>
                <span class="p-2 rounded-xl bg-sky-100 text-sky-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-sky-900 tracking-tight">
                {{ number_format($stats['total_payable'], 0, ',', '.') }}đ
            </div>
            <p class="text-[11px] text-sky-700 mt-1 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-500 inline-block animate-pulse"></span>
                Đã hết hạn đổi trả, chờ shop chuyển
            </p>
        </div>

        <!-- Chờ đổi trả (Pending) -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Chờ Hạn Đổi Trả</span>
                <span class="p-2 rounded-xl bg-amber-50 text-amber-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-slate-900 tracking-tight">
                {{ number_format($stats['total_pending'], 0, ',', '.') }}đ
            </div>
            <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 inline-block"></span>
                Trong thời hạn bao test 7 ngày
            </p>
        </div>

        <!-- Hoa hồng sàn thu -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Phí Ký Gửi Đã Trừ</span>
                <span class="p-2 rounded-xl bg-slate-100 text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </span>
            </div>
            <div class="text-2xl font-black text-slate-700 tracking-tight">
                {{ number_format($stats['total_commission'], 0, ',', '.') }}đ
            </div>
            <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 inline-block"></span>
                Hoa hồng sàn kiểm định & đóng gói
            </p>
        </div>
    </div>

    <!-- 3. Tabs Lọc Trạng Thái -->
    <div class="flex items-center gap-2 overflow-x-auto pb-3 mb-6 text-xs scrollbar-none border-b border-slate-200">
        <a href="{{ route('seller.revenue.index') }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ empty($statusFilter) ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Tất cả ({{ $counts['all'] }})
        </a>
        <a href="{{ route('seller.revenue.index', ['status' => 'payable']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'payable' ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-700 hover:bg-sky-100' }}">
            Chờ chuyển tiền ({{ $counts['payable'] }})
        </a>
        <a href="{{ route('seller.revenue.index', ['status' => 'pending']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'pending' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
            Chờ hết hạn đổi trả ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('seller.revenue.index', ['status' => 'paid']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'paid' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
            Đã thanh toán ({{ $counts['paid'] }})
        </a>
        <a href="{{ route('seller.revenue.index', ['status' => 'cancelled']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
            Đã hủy ({{ $counts['cancelled'] }})
        </a>
    </div>

    <!-- 4. Danh Sách Các Cây Vợt Đã Bán & Tiền Nhận Được -->
    @if($payouts->isEmpty())
        <div class="bg-white rounded-3xl p-12 text-center border border-slate-200 shadow-sm">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-base font-bold text-slate-800 mb-1">Chưa có giao dịch hoàn tất nào</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto mb-6">
                Khi cây vợt ký gửi của bạn được khách đặt mua và giao hàng thành công, khoản tiền bán vợt (sau khi trừ phí hoa hồng) sẽ tự động xuất hiện tại đây.
            </p>
            <a href="{{ route('seller.products.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition-all shadow-md shadow-brand-600/20">
                <span>🏸</span> Đăng bán thêm vợt ký gửi
            </a>
        </div>
    @else
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs divide-y divide-slate-100">
                    <thead class="bg-slate-50/75 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-5 py-3.5">Cây Vợt Đã Bán</th>
                            <th class="px-5 py-3.5">Mã Đơn / Ngày Mua</th>
                            <th class="px-5 py-3.5 text-right">Giá Bán</th>
                            <th class="px-5 py-3.5 text-right">Hoa Hồng Sàn</th>
                            <th class="px-5 py-3.5 text-right">Thực Nhận</th>
                            <th class="px-5 py-3.5 text-center">Trạng Thái Chi Trả</th>
                            <th class="px-5 py-3.5">Thông Tin Thanh Toán</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($payouts as $payout)
                            @php
                                $item = $payout->orderItem;
                                $order = $item?->order;
                                $product = $item?->product;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- 1. Thông tin cây vợt -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        @if($product && $product->primary_image_url)
                                            <img src="{{ $product->primary_image_url }}" alt="{{ $item?->product_name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-100 flex-shrink-0">
                                        @else
                                            <div class="w-11 h-11 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 flex-shrink-0">
                                                🏸
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-bold text-slate-900 line-clamp-1 max-w-[200px] sm:max-w-[260px]">
                                                {{ $item?->product_name ?? 'Cây vợt đã xóa' }}
                                            </div>
                                            <div class="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5">
                                                <span>SKU: <strong class="text-slate-600 font-mono">{{ $item?->product_sku ?? '—' }}</strong></span>
                                                @if($product && $product->condition_grade)
                                                    <span>•</span>
                                                    <span class="font-semibold text-brand-600">{{ $product->condition_grade }} ({{ $product->condition_percent }}%)</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- 2. Mã đơn & Ngày mua -->
                                <td class="px-5 py-4">
                                    <div class="font-bold text-brand-600 font-mono">
                                        {{ $order?->order_code ?? '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $payout->created_at->format('d/m/Y H:i') }}
                                    </div>
                                </td>

                                <!-- 3. Giá bán -->
                                <td class="px-5 py-4 text-right font-medium text-slate-700">
                                    {{ number_format((float) $payout->gross_amount, 0, ',', '.') }}đ
                                </td>

                                <!-- 4. Hoa hồng sàn -->
                                <td class="px-5 py-4 text-right">
                                    <span class="font-semibold text-amber-600">
                                        -{{ number_format((float) $payout->commission_amount, 0, ',', '.') }}đ
                                    </span>
                                    <div class="text-[10px] text-slate-400">
                                        ({{ $item?->effective_commission_rate ?? 10 }}%)
                                    </div>
                                </td>

                                <!-- 5. Số tiền thực nhận -->
                                <td class="px-5 py-4 text-right font-black text-sm text-emerald-600">
                                    {{ number_format((float) $payout->payout_amount, 0, ',', '.') }}đ
                                </td>

                                <!-- 6. Trạng thái -->
                                <td class="px-5 py-4 text-center">
                                    @if($payout->status === 'paid')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Đã chuyển khoản
                                        </span>
                                    @elseif($payout->status === 'payable')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                                            Chờ chuyển tiền
                                        </span>
                                    @elseif($payout->status === 'pending')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Chờ hạn đổi trả
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Đã hủy (Đổi trả)
                                        </span>
                                    @endif
                                </td>

                                <!-- 7. Tiến độ & Ghi chú -->
                                <td class="px-5 py-4">
                                    @if($payout->status === 'paid')
                                        <div class="text-[11px] text-emerald-700 font-semibold">
                                            Ngày nhận: {{ $payout->paid_at?->format('d/m/Y H:i') ?? '—' }}
                                        </div>
                                        @if($payout->note)
                                            <div class="text-[10px] text-slate-500 truncate max-w-[180px]" title="{{ $payout->note }}">
                                                {{ $payout->note }}
                                            </div>
                                        @endif
                                    @elseif($payout->status === 'payable')
                                        <div class="text-[11px] text-sky-700 font-medium">
                                            Đã đủ ngày từ: {{ $payout->payable_at?->format('d/m/Y') ?? 'Hôm nay' }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            Shop sẽ chuyển trong ngày làm việc
                                        </div>
                                    @elseif($payout->status === 'pending')
                                        <div class="text-[11px] text-amber-700 font-medium">
                                            Dự kiến chuyển: {{ $payout->created_at->addDays(config('shop.return_window_days', 7))->format('d/m/Y') }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            (Sau {{ config('shop.return_window_days', 7) }} ngày bao test)
                                        </div>
                                    @else
                                        <div class="text-[11px] text-rose-600 font-medium">
                                            Khách trả hàng
                                        </div>
                                        @if($payout->note)
                                            <div class="text-[10px] text-slate-500 truncate max-w-[180px]" title="{{ $payout->note }}">
                                                {{ $payout->note }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            @if($payouts->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $payouts->links() }}
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
