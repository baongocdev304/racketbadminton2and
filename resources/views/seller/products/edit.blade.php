@extends('layouts.app')

@section('title', 'Chỉnh Sửa Tin Đăng - ' . $product->name)

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-brand-600">Trang chủ</a>
        <span>/</span>
        <a href="{{ route('seller.products.index') }}" class="hover:text-brand-600">Kênh người bán</a>
        <span>/</span>
        <span class="text-slate-800 font-semibold">Chỉnh sửa tin</span>
    </nav>

    <!-- Header Box -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="font-mono text-xs font-bold text-slate-400">Mã SKU: #{{ $product->sku }}</span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">Chỉnh Sửa Cây Vợt Ký Gửi</h1>
            </div>
            
            <div>
                @if($product->approval_status === \App\Models\Product::APPROVAL_NEEDS_CHANGES)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        Trạng thái: Cần chỉnh sửa
                    </span>
                @elseif($product->approval_status === \App\Models\Product::APPROVAL_REJECTED)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                        <span class="w-2 h-2 rounded-full bg-red-500"></span>
                        Trạng thái: Bị từ chối
                    </span>
                @elseif($product->approval_status === \App\Models\Product::APPROVAL_APPROVED)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Trạng thái: Đang mở bán (Approved)
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        Trạng thái: Chờ duyệt (Pending)
                    </span>
                @endif
            </div>
        </div>

        @if($product->rejection_reason)
            <div class="mt-4 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                <strong class="font-bold block mb-1 text-sm">Góp ý từ Ban Quản Trị:</strong>
                <p class="leading-relaxed">{{ $product->rejection_reason }}</p>
                <p class="text-[11px] text-amber-600 mt-2 font-medium">💡 Sau khi bạn cập nhật lại các thông tin này, tin sẽ tự động được gửi lại vào danh sách Chờ duyệt để admin kiểm tra.</p>
            </div>
        @endif
    </div>

    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs">
            <strong class="font-bold block mb-2 text-sm">Vui lòng kiểm tra lại các mục sau:</strong>
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('seller.products.update', $product->id) }}" 
          method="POST" 
          enctype="multipart/form-data" 
          class="space-y-8"
          x-data="{
              sellerPrice: {{ old('seller_price', $product->seller_price ?? $product->price) }},
              get listingPrice() {
                  let p = parseFloat(this.sellerPrice) || 0;
                  if (p <= 0) return 0;
                  return Math.round((p / 0.9) / 10000) * 10000;
              },
              get commission() {
                  return this.listingPrice - (parseFloat(this.sellerPrice) || 0);
              },
              formatVnd(num) {
                  return new Intl.NumberFormat('vi-VN').format(num) + 'đ';
              }
          }">
        @csrf
        @method('PUT')

        <!-- PHẦN 1: THÔNG TIN CƠ BẢN -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">
                1. Thông Tin Nhận Diện Cây Vợt
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">Tên Cây Vợt</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $product->name) }}" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>

                <div>
                    <label for="brand_id" class="block text-xs font-bold text-slate-700 mb-1.5">Thương Hiệu</label>
                    <select id="brand_id" name="brand_id" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        @foreach($brands as $b)
                            <option value="{{ $b->id }}" {{ old('brand_id', $product->brand_id) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-bold text-slate-700 mb-1.5">Danh Mục Lối Chơi</label>
                    <select id="category_id" name="category_id" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ old('category_id', $product->category_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- PHẦN 2: THÔNG SỐ -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">
                2. Thông Số Kỹ Thuật
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                <div>
                    <label for="weight_class" class="block text-xs font-bold text-slate-700 mb-1.5">Trọng Lượng</label>
                    <select id="weight_class" name="weight_class" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="4U" {{ old('weight_class', $product->weight_class) == '4U' ? 'selected' : '' }}>4U (80 - 84g)</option>
                        <option value="3U" {{ old('weight_class', $product->weight_class) == '3U' ? 'selected' : '' }}>3U (85 - 89g)</option>
                        <option value="5U" {{ old('weight_class', $product->weight_class) == '5U' ? 'selected' : '' }}>5U (75 - 79g)</option>
                        <option value="2U" {{ old('weight_class', $product->weight_class) == '2U' ? 'selected' : '' }}>2U (90 - 94g)</option>
                    </select>
                </div>

                <div>
                    <label for="grip_size" class="block text-xs font-bold text-slate-700 mb-1.5">Chu Vi Cán (Grip)</label>
                    <select id="grip_size" name="grip_size" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="G5" {{ old('grip_size', $product->grip_size) == 'G5' ? 'selected' : '' }}>G5</option>
                        <option value="G6" {{ old('grip_size', $product->grip_size) == 'G6' ? 'selected' : '' }}>G6</option>
                        <option value="G4" {{ old('grip_size', $product->grip_size) == 'G4' ? 'selected' : '' }}>G4</option>
                    </select>
                </div>

                <div>
                    <label for="max_tension_lbs" class="block text-xs font-bold text-slate-700 mb-1.5">Mức Căng Max (LBS)</label>
                    <input type="number" id="max_tension_lbs" name="max_tension_lbs" value="{{ old('max_tension_lbs', $product->max_tension_lbs) }}" min="20" max="35" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>

                <div>
                    <label for="balance" class="block text-xs font-bold text-slate-700 mb-1.5">Điểm Cân Bằng</label>
                    <select id="balance" name="balance" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="Nặng đầu (~305mm)" {{ old('balance', $product->balance) == 'Nặng đầu (~305mm)' ? 'selected' : '' }}>Nặng đầu (~305mm)</option>
                        <option value="Hơi nặng đầu (~300mm)" {{ old('balance', $product->balance) == 'Hơi nặng đầu (~300mm)' ? 'selected' : '' }}>Hơi nặng đầu (~300mm)</option>
                        <option value="Cân bằng (~295mm)" {{ old('balance', $product->balance) == 'Cân bằng (~295mm)' ? 'selected' : '' }}>Cân bằng (~295mm)</option>
                        <option value="Nhẹ đầu (~285mm)" {{ old('balance', $product->balance) == 'Nhẹ đầu (~285mm)' ? 'selected' : '' }}>Nhẹ đầu (~285mm)</option>
                    </select>
                </div>

                <div>
                    <label for="flex" class="block text-xs font-bold text-slate-700 mb-1.5">Độ Cứng Đũa</label>
                    <select id="flex" name="flex" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="Cứng (Stiff)" {{ old('flex', $product->flex) == 'Cứng (Stiff)' ? 'selected' : '' }}>Cứng (Stiff)</option>
                        <option value="Cứng vừa (Medium Stiff)" {{ old('flex', $product->flex) == 'Cứng vừa (Medium Stiff)' ? 'selected' : '' }}>Cứng vừa (Medium Stiff)</option>
                        <option value="Trung bình (Medium)" {{ old('flex', $product->flex) == 'Trung bình (Medium)' ? 'selected' : '' }}>Trung bình (Medium)</option>
                        <option value="Dẻo (Flexible)" {{ old('flex', $product->flex) == 'Dẻo (Flexible)' ? 'selected' : '' }}>Dẻo (Flexible)</option>
                    </select>
                </div>

                <div>
                    <label for="year" class="block text-xs font-bold text-slate-700 mb-1.5">Năm Sản Xuất / Ra Mắt</label>
                    <input type="number" id="year" name="year" value="{{ old('year', $product->year) }}" min="2010" max="2030" class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>
        </div>

        <!-- PHẦN 3: TÌNH TRẠNG & GIÁ BÁN -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100">
                3. Tình Trạng & Giá Bán Mong Muốn
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <div>
                    <label for="condition_grade" class="block text-xs font-bold text-slate-700 mb-1.5">Phân Hạng Tình Trạng</label>
                    <select id="condition_grade" name="condition_grade" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="A" {{ old('condition_grade', $product->condition_grade) == 'A' ? 'selected' : '' }}>Hạng A (Siêu lướt 95-99%)</option>
                        <option value="B" {{ old('condition_grade', $product->condition_grade) == 'B' ? 'selected' : '' }}>Hạng B (Đẹp 88-94%)</option>
                        <option value="C" {{ old('condition_grade', $product->condition_grade) == 'C' ? 'selected' : '' }}>Hạng C (Khá 80-87%)</option>
                    </select>
                </div>

                <div>
                    <label for="condition_percent" class="block text-xs font-bold text-slate-700 mb-1.5">Độ Mới Thực Tế (%)</label>
                    <input type="number" id="condition_percent" name="condition_percent" value="{{ old('condition_percent', $product->condition_percent) }}" min="80" max="99" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label for="condition_note" class="block text-xs font-bold text-slate-700 mb-1.5">Mô Tả Chi Tiết Vết Xước, Nước Sơn</label>
                    <textarea id="condition_note" name="condition_note" rows="3" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">{{ old('condition_note', $product->condition_note) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label for="seller_price" class="block text-xs font-bold text-slate-700 mb-1.5">Số Tiền Bạn Muốn Nhận Về (VND)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <input type="number" id="seller_price" name="seller_price" x-model.number="sellerPrice" required step="10000" min="100000" max="50000000" class="w-full text-base font-bold p-3.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none text-brand-600">
                        <div class="p-3 bg-slate-50 rounded-xl text-xs text-slate-600 border border-slate-200">
                            Niêm yết bán: <strong class="text-slate-900" x-text="formatVnd(listingPrice)">0đ</strong> | Bạn thực nhận: <strong class="text-emerald-600" x-text="formatVnd(sellerPrice)">0đ</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PHẦN 4: HÌNH ẢNH HIỆN CÓ & TẢI THÊM -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-3">
                4. Ảnh Chụp Cây Vợt
            </h2>

            <div class="mb-4">
                <span class="text-xs font-bold text-slate-600 block mb-2">Ảnh hiện có trên hệ thống:</span>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach($product->images as $img)
                        <div class="relative rounded-xl overflow-hidden border border-slate-200 aspect-square group">
                            <img src="{{ $img->image_path }}" alt="Ảnh vợt" class="w-full h-full object-cover">
                            @if($img->is_primary)
                                <span class="absolute top-1.5 left-1.5 bg-brand-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded">Ảnh đại diện</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <label for="new_images" class="block text-xs font-bold text-slate-700 mb-1.5">Tải Thêm Ảnh Bổ Sung (Tùy chọn, tối đa 8 ảnh):</label>
                <input type="file" id="new_images" name="new_images[]" multiple accept="image/jpeg,image/png,image/webp" class="text-xs text-slate-600">
                <p class="text-[11px] text-slate-400 mt-1">Ảnh mới tải lên cũng sẽ được tự động xóa sạch dữ liệu EXIF.</p>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('seller.products.index') }}" class="px-6 py-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                Hủy bỏ
            </a>

            <button type="submit" class="px-8 py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-brand-600/20">
                Lưu Thay Đổi & Gửi Duyệt
            </button>
        </div>

    </form>

</div>
@endsection
