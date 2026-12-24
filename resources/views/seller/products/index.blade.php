@extends('layouts.app')

@section('title', 'Tin Đăng Của Tôi - Quản Lý Vợt Ký Gửi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-2">
                <a href="{{ route('home') }}" class="hover:text-brand-600">Trang chủ</a>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Kênh người bán</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Tin Đăng Ký Gửi Của Tôi</h1>
            <p class="text-xs text-slate-500 mt-1">Theo dõi tiến độ kiểm duyệt, quản lý giá bán và nhận thông báo chốt đơn từ sàn.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('seller.revenue.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Doanh Thu Của Tôi
            </a>

            <a href="{{ route('seller.payout.edit') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                Tài Khoản Nhận Tiền
            </a>

            <a href="{{ route('seller.products.create') }}" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-extrabold uppercase tracking-wider shadow-md shadow-brand-600/20 flex items-center gap-1.5 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Đăng Bán Vợt Mới
            </a>
        </div>
    </div>

    <!-- Alert thông báo -->
    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center gap-2">
            <svg class="w-4 h-4 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Tabs Lọc Trạng Thái -->
    <div class="flex items-center gap-2 overflow-x-auto pb-3 mb-6 text-xs scrollbar-none border-b border-slate-200">
        <a href="{{ route('seller.products.index') }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ empty($statusFilter) ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Tất cả ({{ $counts['all'] }})
        </a>
        <a href="{{ route('seller.products.index', ['status' => 'pending']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'pending' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
            Chờ duyệt ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('seller.products.index', ['status' => 'approved']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'approved' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
            Đã duyệt ({{ $counts['approved'] }})
        </a>
        <a href="{{ route('seller.products.index', ['status' => 'needs_changes']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'needs_changes' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }}">
            Cần chỉnh sửa ({{ $counts['needs_changes'] }})
        </a>
        <a href="{{ route('seller.products.index', ['status' => 'rejected']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'rejected' ? 'bg-red-600 text-white' : 'bg-red-50 text-red-700 hover:bg-red-100' }}">
            Bị từ chối ({{ $counts['rejected'] }})
        </a>
        <a href="{{ route('seller.products.index', ['status' => 'sold']) }}" 
           class="px-4 py-2 rounded-full font-bold whitespace-nowrap transition-all {{ $statusFilter === 'sold' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
            Đã bán ({{ $counts['sold'] }})
        </a>
    </div>

    <!-- Bảng danh sách tin đăng -->
    @if($products->isEmpty())
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
            </div>
            <h3 class="text-base font-bold text-slate-800 mb-1">Chưa có tin đăng nào</h3>
            <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6">Bạn chưa có cây vợt nào trong mục này. Hãy bắt đầu đăng bán vợt cũ để tiếp cận hàng ngàn người chơi cầu lông.</p>
            <a href="{{ route('seller.products.create') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20">
                + Đăng bán cây vợt đầu tiên
            </a>
        </div>
    @else
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4 sm:px-6">Cây Vợt</th>
                            <th class="py-3.5 px-4">Thông Số</th>
                            <th class="py-3.5 px-4">Giá Mong Muốn</th>
                            <th class="py-3.5 px-4">Trạng Thái</th>
                            <th class="py-3.5 px-4 sm:px-6 text-right">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $p)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <!-- Cây vợt & Ảnh -->
                                <td class="py-4 px-4 sm:px-6">
                                    <div class="flex items-start gap-3">
                                        <div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0">
                                            @if($p->primaryImage)
                                                <img src="{{ $p->primaryImage->image_path }}" alt="{{ $p->name }}" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-slate-300">🏸</div>
                                            @endif
                                        </div>
                                        <div>
                                            <div class="font-extrabold text-slate-900 text-sm line-clamp-1 hover:text-brand-600">
                                                @if($p->isApproved())
                                                    <a href="{{ route('products.show', $p->slug) }}" target="_blank">{{ $p->name }}</a>
                                                @else
                                                    {{ $p->name }}
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                                                <span class="font-mono font-semibold text-slate-600">#{{ $p->sku }}</span>
                                                <span>&bull;</span>
                                                <span>{{ $p->brand->name ?? '' }}</span>
                                                <span>&bull;</span>
                                                <span class="font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200">
                                                    {{ $p->condition_grade_label }} ({{ $p->condition_percent }}%)
                                                </span>
                                            </div>

                                            <!-- Alert hiển thị lý do từ chối hoặc yêu cầu sửa -->
                                            @if($p->rejection_reason && in_array($p->approval_status, [\App\Models\Product::APPROVAL_NEEDS_CHANGES, \App\Models\Product::APPROVAL_REJECTED]))
                                                <div class="mt-2 p-2 rounded-lg bg-red-50 border border-red-200 text-red-700 text-[11px] max-w-md">
                                                    <strong class="font-bold">Góp ý từ Admin:</strong> {{ $p->rejection_reason }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Thông số -->
                                <td class="py-4 px-4 text-slate-600">
                                    <div class="space-y-0.5">
                                        <div>Trọng lượng: <strong class="text-slate-900">{{ $p->weight_class }}</strong> ({{ $p->grip_size }})</div>
                                        <div class="text-[11px] text-slate-500">{{ $p->balance }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $p->flex }} - Max {{ $p->max_tension_lbs }} LBS</div>
                                    </div>
                                </td>

                                <!-- Giá mong muốn thu về & Giá niêm yết -->
                                <td class="py-4 px-4">
                                    <div class="text-slate-900 font-extrabold text-sm text-emerald-600">
                                        {{ number_format($p->seller_price ?? $p->price, 0, ',', '.') }}đ
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        Niêm yết: {{ $p->formatted_price }}
                                    </div>
                                </td>

                                <!-- Badge Trạng thái -->
                                <td class="py-4 px-4">
                                    @if($p->status === 'sold')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                            Đã bán thành công
                                        </span>
                                    @elseif($p->approval_status === \App\Models\Product::APPROVAL_PENDING)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Chờ duyệt
                                        </span>
                                    @elseif($p->approval_status === \App\Models\Product::APPROVAL_APPROVED)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Đang mở bán
                                        </span>
                                    @elseif($p->approval_status === \App\Models\Product::APPROVAL_NEEDS_CHANGES)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            Cần chỉnh sửa
                                        </span>
                                    @elseif($p->approval_status === \App\Models\Product::APPROVAL_REJECTED)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            Bị từ chối
                                        </span>
                                    @endif
                                    
                                    <div class="text-[10px] text-slate-400 mt-1">
                                        {{ $p->submitted_at ? $p->submitted_at->format('d/m/Y H:i') : $p->created_at->format('d/m/Y') }}
                                    </div>
                                </td>

                                <!-- Thao tác -->
                                <td class="py-4 px-4 sm:px-6 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <!-- Nút Sửa -->
                                        @if($p->status !== 'sold')
                                            <a href="{{ route('seller.products.edit', $p->id) }}" 
                                               class="p-2 rounded-lg bg-slate-100 hover:bg-brand-50 text-slate-700 hover:text-brand-600 transition-colors font-bold text-xs" 
                                               title="Chỉnh sửa tin">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
                                        @endif

                                        <!-- Nút Rút tin -->
                                        @if($p->status !== 'sold')
                                            <form action="{{ route('seller.products.destroy', $p->id) }}" 
                                                  method="POST" 
                                                  onsubmit="return confirm('Bạn có chắc chắn muốn rút tin đăng cây vợt \'{{ $p->name }}\' này không? Toàn bộ hình ảnh và dữ liệu sẽ được xóa.')">
                                                @csrf
                                                <button type="submit" 
                                                        class="p-2 rounded-lg bg-slate-100 hover:bg-red-50 text-slate-500 hover:text-red-600 transition-colors font-bold text-xs" 
                                                        title="Rút tin">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Phân trang -->
            @if($products->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
