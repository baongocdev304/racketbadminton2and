@extends('layouts.app')

@section('title', 'Đăng Bán Vợt Cầu Lông Ký Gửi - Vợt Cầu Lông 2Hand PRO')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-brand-600">Trang chủ</a>
        <span>/</span>
        <a href="{{ route('seller.products.index') }}" class="hover:text-brand-600">Kênh người bán</a>
        <span>/</span>
        <span class="text-slate-800 font-semibold">Đăng bán vợt</span>
    </nav>

    <!-- Header Box -->
    <div class="bg-gradient-to-r from-slate-900 via-badminton-navy to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl mb-8 relative overflow-hidden">
        <div class="relative z-10">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-300 text-xs font-bold mb-3">
                <span>🏸</span> Mô hình Ký Gửi An Toàn & Minh Bạch
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Đăng Bán Cây Vợt Của Bạn</h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-2 max-w-2xl leading-relaxed">
                Đăng tin miễn phí 100%. Shop kiểm định và niêm yết bán thay bạn. Sau khi có khách mua và nhận hàng thành công, tiền sẽ được chuyển vào tài khoản ngân hàng của bạn sau khi trừ 10% hoa hồng sàn.
            </p>
        </div>
        <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-brand-500/10 rounded-full blur-2xl"></div>
    </div>

    @if(session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm flex items-start gap-3">
            <svg class="w-5 h-5 flex-shrink-0 text-red-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <strong class="font-bold">Lưu ý:</strong> {{ session('error') }}
            </div>
        </div>
    @endif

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

    <!-- Form Đăng Bán -->
    <form action="{{ route('seller.products.store') }}" 
          method="POST" 
          enctype="multipart/form-data" 
          class="space-y-8"
          x-data="{
              sellerPrice: {{ old('seller_price', 0) }},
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

        <!-- PHẦN 1: THÔNG TIN CƠ BẢN & PHÂN LOẠI -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">1</span>
                Thông Tin Nhận Diện Cây Vợt
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <!-- Tên vợt -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tên Cây Vợt Đầy Đủ <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           value="{{ old('name') }}" 
                           required 
                           placeholder="VD: Vợt Cầu Lông Yonex Astrox 88D Pro Gen 3 2024" 
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Nêu rõ thương hiệu, dòng vợt và phiên bản (Pro, Tour, Game, Gen...) để người mua dễ tìm.</p>
                </div>

                <!-- Thương hiệu -->
                <div>
                    <label for="brand_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Thương Hiệu <span class="text-red-500">*</span>
                    </label>
                    <select id="brand_id" name="brand_id" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="">-- Chọn thương hiệu --</option>
                        @foreach($brands as $b)
                            <option value="{{ $b->id }}" {{ old('brand_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Danh mục -->
                <div>
                    <label for="category_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Danh Mục Lối Chơi <span class="text-red-500">*</span>
                    </label>
                    <select id="category_id" name="category_id" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="">-- Chọn danh mục --</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ old('category_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- PHẦN 2: THÔNG SỐ KỸ THUẬT -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">2</span>
                Thông Số Kỹ Thuật Chi Tiết
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                <!-- Trọng lượng -->
                <div>
                    <label for="weight_class" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Trọng Lượng <span class="text-red-500">*</span>
                    </label>
                    <select id="weight_class" name="weight_class" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="4U" {{ old('weight_class') == '4U' ? 'selected' : '' }}>4U (80 - 84g) - Phổ biến nhất</option>
                        <option value="3U" {{ old('weight_class') == '3U' ? 'selected' : '' }}>3U (85 - 89g) - Chuyên công đầm tay</option>
                        <option value="5U" {{ old('weight_class') == '5U' ? 'selected' : '' }}>5U (75 - 79g) - Nhẹ nhàng linh hoạt</option>
                        <option value="2U" {{ old('weight_class') == '2U' ? 'selected' : '' }}>2U (90 - 94g) - Nặng đặc biệt</option>
                    </select>
                </div>

                <!-- Chu vi cán cầm -->
                <div>
                    <label for="grip_size" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Chu Vi Cán (Grip) <span class="text-red-500">*</span>
                    </label>
                    <select id="grip_size" name="grip_size" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="G5" {{ old('grip_size') == 'G5' ? 'selected' : '' }}>G5 (Tiêu chuẩn người Việt)</option>
                        <option value="G6" {{ old('grip_size') == 'G6' ? 'selected' : '' }}>G6 (Cán nhỏ cho tay nhỏ)</option>
                        <option value="G4" {{ old('grip_size') == 'G4' ? 'selected' : '' }}>G4 (Cán to)</option>
                    </select>
                </div>

                <!-- Mức căng tối đa -->
                <div>
                    <label for="max_tension_lbs" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mức Căng Max (LBS) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           id="max_tension_lbs" 
                           name="max_tension_lbs" 
                           value="{{ old('max_tension_lbs', 28) }}" 
                           min="20" 
                           max="35" 
                           required 
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>

                <!-- Điểm cân bằng -->
                <div>
                    <label for="balance" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Điểm Cân Bằng <span class="text-red-500">*</span>
                    </label>
                    <select id="balance" name="balance" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="Nặng đầu (~305mm)" {{ old('balance') == 'Nặng đầu (~305mm)' ? 'selected' : '' }}>Nặng đầu (~305mm) - Tấn công</option>
                        <option value="Hơi nặng đầu (~300mm)" {{ old('balance') == 'Hơi nặng đầu (~300mm)' ? 'selected' : '' }}>Hơi nặng đầu (~300mm) - Công thủ toàn diện thiên công</option>
                        <option value="Cân bằng (~295mm)" {{ old('balance') == 'Cân bằng (~295mm)' ? 'selected' : '' }}>Cân bằng (~295mm) - Điều cầu, toàn diện</option>
                        <option value="Nhẹ đầu (~285mm)" {{ old('balance') == 'Nhẹ đầu (~285mm)' ? 'selected' : '' }}>Nhẹ đầu (~285mm) - Phản tạt, thủ cầu</option>
                    </select>
                </div>

                <!-- Độ cứng đũa -->
                <div>
                    <label for="flex" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Độ Cứng Thân Đũa <span class="text-red-500">*</span>
                    </label>
                    <select id="flex" name="flex" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="Cứng (Stiff)" {{ old('flex') == 'Cứng (Stiff)' ? 'selected' : '' }}>Cứng (Stiff) - Cho tay khỏe</option>
                        <option value="Cứng vừa (Medium Stiff)" {{ old('flex') == 'Cứng vừa (Medium Stiff)' ? 'selected' : '' }}>Cứng vừa (Medium Stiff)</option>
                        <option value="Trung bình (Medium)" {{ old('flex') == 'Trung bình (Medium)' ? 'selected' : '' }}>Trung bình (Medium) - Dễ chơi, trợ lực</option>
                        <option value="Dẻo (Flexible)" {{ old('flex') == 'Dẻo (Flexible)' ? 'selected' : '' }}>Dẻo (Flexible) - Rất trợ lực</option>
                    </select>
                </div>

                <!-- Năm sản xuất -->
                <div>
                    <label for="year" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Năm Ra Mắt / Mua (Tùy chọn)
                    </label>
                    <input type="number" 
                           id="year" 
                           name="year" 
                           value="{{ old('year', 2023) }}" 
                           min="2010" 
                           max="2030" 
                           placeholder="VD: 2023" 
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>
        </div>

        <!-- PHẦN 3: TÌNH TRẠNG VỢT 2HAND -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">3</span>
                Tình Trạng Thực Tế Của Cây Vợt
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                <!-- Phân hạng tình trạng -->
                <div>
                    <label for="condition_grade" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Phân Hạng Tình Trạng <span class="text-red-500">*</span>
                    </label>
                    <select id="condition_grade" name="condition_grade" required class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none bg-white">
                        <option value="A" {{ old('condition_grade') == 'A' ? 'selected' : '' }}>Hạng A (Siêu lướt 95-99% - Đẹp bóng không tì vết)</option>
                        <option value="B" {{ old('condition_grade', 'B') == 'B' ? 'selected' : '' }}>Hạng B (Đẹp 88-94% - Xước dăm nhẹ vành, phôi hoàn hảo)</option>
                        <option value="C" {{ old('condition_grade') == 'C' ? 'selected' : '' }}>Hạng C (Khá 80-87% - Tróc sơn nhưng không nứt phôi)</option>
                    </select>
                </div>

                <!-- % Mới thực tế -->
                <div>
                    <label for="condition_percent" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Độ Mới Ước Tính (%) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" 
                           id="condition_percent" 
                           name="condition_percent" 
                           value="{{ old('condition_percent', 92) }}" 
                           min="80" 
                           max="99" 
                           required 
                           class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Từ 80% đến 99%. Shop kiểm tra khung thật trước khi mở bán.</p>
                </div>

                <!-- Mô tả chi tiết tình trạng -->
                <div class="sm:col-span-2">
                    <label for="condition_note" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Mô Tả Chi Tiết Vết Xước, Nước Sơn & Gen Cước <span class="text-red-500">*</span>
                    </label>
                    <textarea id="condition_note" 
                              name="condition_note" 
                              rows="3" 
                              required 
                              placeholder="VD: Vợt mua tháng 10/2023, đánh phong trào tuần 2 buổi. Khung có 1 vết tróc sơn nhỏ góc 11h do cọ thảm, phôi carbon nguyên bản chưa từng đấu vợt hay sập cầu. Đang đan cước BG65 Ti 10.5kg." 
                              class="w-full text-xs p-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">{{ old('condition_note') }}</textarea>
                    <p class="text-[11px] text-slate-500 mt-1">Mô tả càng trung thực và chi tiết, vợt càng được duyệt nhanh và tạo độ tin cậy cao cho người mua.</p>
                </div>
            </div>
        </div>

        <!-- PHẦN 4: GIÁ BÁN & TÍNH TOÁN HOA HỒNG SÀN -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">4</span>
                Giá Ký Gửi & Quyền Lợi Của Bạn
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                <div>
                    <label for="seller_price" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Số Tiền Bạn Mong Muốn Nhận Về (VND) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" 
                               id="seller_price" 
                               name="seller_price" 
                               x-model.number="sellerPrice" 
                               required 
                               step="10000" 
                               min="100000" 
                               max="50000000" 
                               placeholder="VD: 2500000" 
                               class="w-full text-base font-bold p-3.5 pr-12 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none text-brand-600">
                        <span class="absolute right-4 top-3.5 text-xs font-bold text-slate-400">VND</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-2">
                        💡 Đây là số tiền thực tế bạn sẽ nhận được về tài khoản ngân hàng sau khi bán thành công.
                    </p>
                </div>

                <!-- Bảng tính nhẩm minh bạch -->
                <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-2 text-xs">
                    <div class="flex justify-between items-center text-slate-600">
                        <span>Giá niêm yết bán trên web:</span>
                        <strong class="text-slate-900 font-extrabold text-sm" x-text="formatVnd(listingPrice)">0đ</strong>
                    </div>
                    <div class="flex justify-between items-center text-slate-500">
                        <span>Hoa hồng sàn kiểm định (10%):</span>
                        <span class="text-amber-600 font-semibold" x-text="formatVnd(commission)">0đ</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-emerald-600 font-bold">
                        <span>Bạn thực nhận:</span>
                        <strong class="text-base text-emerald-600" x-text="formatVnd(sellerPrice)">0đ</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- PHẦN 5: TẢI LÊN 4 ĐẾN 8 ẢNH CHỤP THẬT (TỰ RESIZE VÀ XÓA EXIF) -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-extrabold text-slate-900 mb-2 flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">5</span>
                Ảnh Chụp Thực Tế (Tối thiểu 4 - Tối đa 8 ảnh) <span class="text-red-500">*</span>
            </h2>
            <p class="text-xs text-slate-500 mb-4 pb-3 border-b border-slate-100">
                🔒 <strong>Bảo mật riêng tư:</strong> Hệ thống tự động nén tối ưu và <strong>XÓA HOÀN TOÀN thông tin EXIF</strong> (tọa độ GPS nơi ở, loại điện thoại chụp) trước khi lưu trữ.
            </p>

            <!-- Hướng dẫn 4 góc chụp -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-5 text-[11px] text-slate-600">
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <span class="font-bold text-slate-800 block mb-0.5">📸 Ảnh 1: Toàn cảnh</span>
                    <span>Chụp nguyên cây vợt</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <span class="font-bold text-slate-800 block mb-0.5">📸 Ảnh 2: Khung vợt</span>
                    <span>Cận cảnh 2 mặt vành & vết xước</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <span class="font-bold text-slate-800 block mb-0.5">📸 Ảnh 3: Chụp mũ & Tem</span>
                    <span>Mã code khắc laser & tem Sunrise</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                    <span class="font-bold text-slate-800 block mb-0.5">📸 Ảnh 4: Cán cầm</span>
                    <span>Tình trạng tay cầm và quấn cán</span>
                </div>
            </div>

            <!-- Input upload file -->
            <div class="border-2 border-dashed border-slate-200 hover:border-brand-500 rounded-2xl p-6 sm:p-8 text-center transition-all bg-slate-50/50">
                <svg class="w-10 h-10 text-slate-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <label for="images" class="cursor-pointer font-bold text-brand-600 hover:text-brand-700 text-sm">
                    <span>Chọn 4 đến 8 bức ảnh từ thiết bị</span>
                    <input type="file" 
                           id="images" 
                           name="images[]" 
                           multiple 
                           accept="image/jpeg,image/png,image/webp" 
                           required 
                           class="sr-only">
                </label>
                <p class="text-xs text-slate-500 mt-1">Định dạng JPG, PNG, WEBP. Tối đa 5MB mỗi ảnh.</p>
            </div>
        </div>

        <!-- CAM KẾT & NÚT GỬI DUYỆT -->
        <div class="bg-amber-50 rounded-2xl p-4 border border-amber-200 text-xs text-amber-800 flex items-start gap-3">
            <span class="text-base">🛡️</span>
            <div>
                <strong class="font-bold">Cam kết nguồn gốc chính hãng:</strong> Bằng việc nộp tin, bạn xác nhận cây vợt là hàng chính hãng 100%, không bị nứt phôi ngầm hoặc hàn nhiệt. Đọc kỹ <a href="{{ route('pages.consignment-terms') }}" target="_blank" class="underline font-bold text-amber-900">Điều khoản ký gửi</a>.
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
            <a href="{{ route('seller.products.index') }}" class="w-full sm:w-auto text-center px-6 py-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                &larr; Quay lại danh sách tin
            </a>

            <button type="submit" class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-brand-600/30 transition-all flex items-center justify-center gap-2">
                <span>Gửi Tin Chờ Duyệt</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>

    </form>

</div>
@endsection
