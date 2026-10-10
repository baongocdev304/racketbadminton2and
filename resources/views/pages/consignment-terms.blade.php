@extends('layouts.app')

@section('title', 'Điều Khoản & Quy Định Ký Gửi Vợt Cầu Lông - Vợt Cầu Lông 2Hand PRO')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16">
    
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-brand-600">Trang chủ</a>
        <span>/</span>
        <span class="text-slate-800 font-semibold">Chính sách & Quy định</span>
        <span>/</span>
        <span class="text-brand-600 font-semibold">Điều khoản ký gửi</span>
    </nav>

    <!-- Header Box -->
    <div class="bg-gradient-to-tr from-badminton-navy via-slate-900 to-badminton-navy rounded-3xl p-8 sm:p-12 text-white shadow-xl mb-12 relative overflow-hidden">
        <div class="relative z-10">
            <span class="px-3.5 py-1.5 rounded-full bg-emerald-500/20 text-emerald-400 text-xs font-bold uppercase tracking-wider border border-emerald-400/30">
                Chính Sách & Quy Định Ký Gửi
            </span>
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight mt-4">
                Điều Khoản Ký Gửi Vợt Cầu Lông 2Hand
            </h1>
            <p class="text-slate-300 text-xs sm:text-sm mt-3 max-w-2xl leading-relaxed">
                Nền tảng ký gửi vợt cầu lông cũ số 1 Việt Nam. Bảo vệ quyền lợi tuyệt đối cho người bán và người mua qua quy trình kiểm định carbon độc quyền.
            </p>
        </div>
        <div class="absolute -right-12 -bottom-12 w-64 h-64 bg-emerald-500/10 rounded-full blur-3xl"></div>
    </div>

    <!-- Nội dung điều khoản -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-10 shadow-sm space-y-8 text-xs sm:text-sm text-slate-700 leading-relaxed">
        
        <!-- Mục 1: Mô hình hoạt động -->
        <div>
            <div class="flex items-center gap-2 text-base sm:text-lg font-extrabold text-slate-900 mb-3">
                <span class="w-7 h-7 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs font-black">1</span>
                Mô Hình Ký Gửi Hoạt Động Như Thế Nào?
            </div>
            <p>
                <strong>Vợt Cầu Lông 2Hand PRO</strong> hoạt động theo mô hình sàn ký gửi trung gian có bảo chứng chất lượng:
            </p>
            <ul class="list-disc list-inside space-y-1.5 mt-2 pl-2 text-slate-600">
                <li>Người bán đăng tin mô tả và cung cấp 4 - 8 hình ảnh thật của cây vợt qua website.</li>
                <li>Ban Quản Trị thẩm định hình ảnh, phân hạng (A/B/C) và duyệt tin đăng trong vòng <strong>24 giờ làm việc</strong>.</li>
                <li>Người mua đặt hàng qua website và thanh toán cho Shop (tiền mặt khi nhận COD hoặc chuyển khoản).</li>
                <li>Shop chịu trách nhiệm đóng gói, vận chuyển, giao hàng và bảo hành bao test 7 ngày cho người mua.</li>
                <li>Khi đơn hàng hoàn tất, Shop chuyển tiền thanh toán cho Người bán qua tài khoản ngân hàng đã đăng ký.</li>
            </ul>
        </div>

        <!-- Mục 2: Biểu phí hoa hồng -->
        <div>
            <div class="flex items-center gap-2 text-base sm:text-lg font-extrabold text-slate-900 mb-3">
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-black">2</span>
                Biểu Phí Hoa Hồng Sàn & Minh Bạch Tài Chính
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                <div class="flex items-center justify-between text-slate-800 font-bold">
                    <span>Mức phí hoa hồng sàn:</span>
                    <span class="text-emerald-700 text-base">Cố định 10% / giao dịch thành công</span>
                </div>
                <p class="text-xs text-slate-600">
                    Phí hoa hồng 10% này bao gồm: Chi phí kiểm định chất lượng, chi phí chụp hình quay video sản phẩm, chi phí lưu kho, chi phí vận hành website và bảo hành 7 ngày cho người mua.
                </p>
                <p class="text-xs text-emerald-800 font-semibold pt-1">
                    ✓ Đăng tin miễn phí 100%. Nếu cây vợt chưa bán được hoặc bạn quyết định rút tin, bạn <strong>HOÀN TOÀN KHÔNG MẤT BẤT KỲ CHI PHÍ NÀO</strong>.
                </p>
            </div>
        </div>

        <!-- Mục 3: Thời hạn ký gửi & Rút tin -->
        <div>
            <div class="flex items-center gap-2 text-base sm:text-lg font-extrabold text-slate-900 mb-3">
                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs font-black">3</span>
                Thời Hạn Ký Gửi & Quyền Rút Tin Tự Do
            </div>
            <ul class="list-disc list-inside space-y-1.5 pl-2 text-slate-600">
                <li>Thời hạn niêm yết tiêu chuẩn cho mỗi cây vợt là <strong>60 ngày</strong> kể từ khi tin được duyệt.</li>
                <li><strong>Quyền rút tin linh hoạt:</strong> Bất cứ khi nào bạn có nhu cầu giữ lại vợt để chơi hoặc bán cho bạn bè bên ngoài, bạn có thể bấm nút <strong>"Rút tin"</strong> trên trang quản lý của mình bất cứ lúc nào (miễn là cây vợt chưa có khách chốt mua).</li>
                <li>Không phát sinh bất kỳ khoản phí phạt hay ràng buộc nào khi rút tin.</li>
            </ul>
        </div>

        <!-- Mục 4: Cam kết chống hàng giả & vợt nứt phôi -->
        <div>
            <div class="flex items-center gap-2 text-base sm:text-lg font-extrabold text-red-600 mb-3">
                <span class="w-7 h-7 rounded-lg bg-red-50 text-red-600 flex items-center justify-center text-xs font-black">4</span>
                Quy Định Nghiêm Ngặt Về Nguồn Gốc & Chống Vợt Hàn Nhiệt
            </div>
            <div class="p-4 rounded-2xl bg-red-50/60 border border-red-200 text-red-900 space-y-2">
                <p class="font-bold">
                    Tuyệt đối nói KHÔNG với hàng giả (Fake), hàng nhái Super Fake, vợt bị nứt phôi ngầm, vợt đã qua hàn nhiệt hoặc ép carbon sửa chữa!
                </p>
                <p class="text-xs text-red-800">
                    Khi shop nhận vợt để kiểm định thực tế hoặc trước khi đóng gói gửi cho khách:
                </p>
                <ul class="list-disc list-inside text-xs space-y-1 text-red-700">
                    <li>Nếu phát hiện cây vợt là hàng giả hoặc đã qua hàn nhiệt sửa chữa mà người bán không khai báo trung thực: Cây vợt sẽ bị từ chối ngay lập tức, tài khoản người bán bị khóa vĩnh viễn.</li>
                    <li>Người bán chịu trách nhiệm bồi thường chi phí thẩm định và phí vận chuyển 2 chiều liên quan.</li>
                </ul>
            </div>
        </div>

        <!-- Mục 5: Quy trình thanh toán giải ngân -->
        <div>
            <div class="flex items-center gap-2 text-base sm:text-lg font-extrabold text-slate-900 mb-3">
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-black">5</span>
                Quy Trình Giải Ngân & Thanh Toán Cho Người Bán
            </div>
            <p>
                Sau khi cây vợt được giao thành công tới người mua và hết thời gian đồng kiểm:
            </p>
            <ul class="list-disc list-inside space-y-1.5 mt-2 pl-2 text-slate-600">
                <li>Hệ thống tự động kích hoạt lệnh chuyển khoản số tiền thực nhận vào tài khoản ngân hàng của người bán.</li>
                <li>Thời gian nhận tiền: <strong>Trong vòng 24 giờ</strong> (làm việc cả Thứ 7 và Chủ Nhật qua hệ thống Napas 247).</li>
                <li>Biên lai chuyển khoản và thông báo trạng thái sẽ được gửi tự động qua email của bạn.</li>
            </ul>
        </div>

        <!-- Mục 6: Bảo mật thông tin người bán -->
        <div>
            <div class="flex items-center gap-2 text-base sm:text-lg font-extrabold text-slate-900 mb-3">
                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs font-black">6</span>
                Chính Sách Bảo Mật Số Điện Thoại Người Bán
            </div>
            <div class="p-4 rounded-2xl bg-slate-900 text-slate-300 space-y-2">
                <p class="text-white font-bold">
                    🔒 Chúng tôi bảo vệ sự riêng tư và thời gian của bạn:
                </p>
                <p class="text-xs leading-relaxed">
                    Số điện thoại, địa chỉ nhà và tài khoản ngân hàng của bạn được mã hóa an toàn trên hệ thống. 
                    <strong class="text-amber-400">Số điện thoại của người bán TUYỆT ĐỐI KHÔNG BAO GIỜ hiển thị trên website công khai</strong>. 
                    Bạn sẽ không bao giờ bị làm phiền bởi các cuộc gọi hỏi giá hay ép giá vô lý. Mọi khâu tư vấn, chăm sóc khách hàng và chốt đơn đều do chuyên viên của Shop phụ trách.
                </p>
            </div>
        </div>

        <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
            <span class="text-xs text-slate-500">Mọi thắc mắc về ký gửi, vui lòng gọi hotline: <strong class="text-slate-900">0901.234.567</strong></span>
            <a href="{{ route('seller.products.create') }}" class="px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-brand-600/20">
                Đăng bán vợt ngay &rarr;
            </a>
        </div>

    </div>
</div>
@endsection
