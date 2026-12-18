# BÁO CÁO TỔNG HỢP KIỂM THỬ TOÀN DIỆN & ĐÁNH GIÁ CHẤT LƯỢNG (TASK T10)

**Dự án:** Sàn Thương Mại Điện Tử Vợt Cầu Lông Cũ 2Hand (Consignment Model)  
**Công nghệ:** Laravel 11, PostgreSQL, Filament v3, Breeze, Pest  
**Thời gian thực hiện:** 16/10/2026  
**Vai trò:** QA Engineer & Security/Performance Reviewer  

---

## 1. OUTPUT THỰC TẾ TỪ CÁC CÔNG CỤ AUDIT & TEST

### 1.1. Lệnh `./vendor/bin/pest --parallel --coverage`
```text
  ............................................................................
  ........⨯......⨯...........................................................⨯
  ...........................
  ────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\PostgreSqlConcurrencyTest > subprocess concurrency…    
  Worker 2 phải chờ giải phóng lock ít nhất 0.7s (thực tế chờ 0.33229207992554s).
Failed asserting that 0.3322920799255371 is equal to 0.7 or is greater than 0.7.

  at tests/Feature/PostgreSqlConcurrencyTest.php:235
    231▕         proc_close($proc1);
    232▕ 
    233▕         // Khẳng định:
    234▕         // 1. Worker 2 phải chờ ít nhất 0.7s (chứng minh nó bị chặn bởi lock của Worker 1)
  ➜ 235▕         $this->assertGreaterThanOrEqual(0.7, $worker2Duration, "Worker 2 phải chờ giải phóng lock ít nhất 0.7s (thực tế chờ {$worker2Duration}s).");
    236▕ 
    237▕         // 2. Worker 2 bị từ chối với thông báo hết hàng
    238▕         $this->assertStringContainsString('WORKER2_REJECTED', $outputWorker2);
    239▕         $this->assertStringContainsString('đã có khách chốt trước bạn', $outputWorker2);

  1   tests/Feature/PostgreSqlConcurrencyTest.php:235

  ────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\CustomerTest > it giỏ hàng: vợt trong giỏ bị mua tr…   
  Expecting […] not to contain 32.

  at tests/Feature/CustomerTest.php:466
    462▕     $response->assertRedirect(route('cart.index'));
    463▕     $response->assertSessionHas('error');
    464▕ 
    465▕     // Kiểm tra xem cây vợt không khả dụng có được tự động loại khỏi giỏ hay không
  ➜ 466▕     expect(session('cart'))->not->toContain($racket->id);
    467▕ });
    468▕ 
    469▕ it('giỏ hàng: vợt chưa duyệt không thêm được vào giỏ dù gửi request trực tiếp', function () {
    470▕     $pendingRacket = Product::factory()->pending()->available()->create([

  1   tests/Feature/CustomerTest.php:466

  ────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\T1TestEnvironmentTest > it sử dụng cơ sở dữ liệu Po…   
  Failed asserting that two strings are identical.
  -'racket_shop_test'
  +'racket_shop_test_test_8'

  at tests/Feature/T1TestEnvironmentTest.php:23
     19▕     $driver = DB::connection()->getDriverName();
     20▕     $dbName = DB::connection()->getDatabaseName();
     21▕ 
     22▕     expect($driver)->toBe('pgsql')
  ➜  23▕         ->and($dbName)->toBe('racket_shop_test');
     24▕ });

  1   tests/Feature/T1TestEnvironmentTest.php:23


  Tests:    3 failed, 176 passed (830 assertions)
  Duration: 8.90s
  Parallel: 8 processes
```
*(Ghi chú: Khi chạy tuần tự không song song, `T1TestEnvironmentTest` và `PostgreSqlConcurrencyTest` đều PASS 100%, chỉ còn duy nhất 1 lỗi logic tại `CustomerTest:466`)*.

---

### 1.2. Lệnh `./vendor/bin/pint --test`
```text
  ................................................................. 57 files with style issues

Files violating PSR-12 / Laravel Code Style:
- app/Filament/Resources/PayoutResource.php
- app/Filament/Resources/OrderResource.php
- app/Filament/Resources/ProductResource.php
- app/Http/Controllers/CheckoutController.php
- app/Http/Controllers/ProductController.php
- app/Http/Controllers/CartController.php
- app/Services/ImageProcessingService.php
- app/Services/CartService.php
- app/Console/Commands/ReleaseReservedProducts.php
- app/Console/Commands/PromotePayoutsToPayable.php
- tests/Feature/CustomerTest.php
- tests/Feature/SecurityAuditTest.php
- tests/Feature/PostgreSqlConcurrencyTest.php
... (Tổng cộng 57 tệp vi phạm style)
```

---

### 1.3. Lệnh `./vendor/bin/phpstan analyse --memory-limit=1G`
```text
Note: Using configuration file /Users/nguyenbaongoc/Documents/racketbadminton2hand/phpstan.neon.
 76/76 [▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓▓] 100%

 ------ ------------------------------------------------------------------ 
  Line   Filament/Resources/PayoutResource.php                             
 ------ ------------------------------------------------------------------ 
  150    Relation 'sellerProducts' is not found in App\Models\User model.  
 ------ ------------------------------------------------------------------ 

 ------ ------------------------------------------------------ 
  Line   Filament/Resources/OrderResource/Pages/EditOrder.php  
 ------ ------------------------------------------------------ 
  22     Cannot access property $items on                      
         Illuminate\Database\Eloquent\Model|int|string.        
  27     Cannot call method markAllConsignmentItemsPaid() on   
         Illuminate\Database\Eloquent\Model|int|string.        
 ------ ------------------------------------------------------ 

 ------ -------------------------------------------------------------------------- 
  Line   Filament/Resources/ProductResource.php                                    
 ------ -------------------------------------------------------------------------- 
  807    Access to an undefined property Illuminate\Database\Eloquent\Model::$price.                               
  807    Access to an undefined property Illuminate\Database\Eloquent\Model::$seller_price.                        
 ------ -------------------------------------------------------------------------- 

 ------ ---------------------------------------------------------- 
  Line   Filament/Resources/ProductResource/Pages/ViewProduct.php  
 ------ ---------------------------------------------------------- 
  26     Cannot access property $approval_status on Model|int|string.            
  34     Cannot access property $price on Model|int|string.            
  34     Cannot access property $seller_price on Model|int|string.            
  71     Cannot access property $approval_status on Model|int|string.            
  101    Cannot access property $approval_status on Model|int|string.            
 ------ ---------------------------------------------------------- 

 ------ ----------------------------------------------------- 
  Line   Http/Controllers/Seller/SellerProductController.php  
 ------ ----------------------------------------------------- 
  259    Expression on left side of ?? is not nullable.       
 ------ ----------------------------------------------------- 

 ------ ---------------------------------------------------------------------- 
  Line   Models/Product.php                                                    
 ------ ---------------------------------------------------------------------- 
  361    Match arm is unreachable because previous comparison is always true.  
  374    Match arm is unreachable because previous comparison is always true.  
 ------ ---------------------------------------------------------------------- 

 ------ ------------------------------------------------------------------- 
  Line   Providers/AppServiceProvider.php                                   
 ------ ------------------------------------------------------------------- 
  42     Parameter #1 $user of method App\Services\CartService::mergeSessionToDatabase() 
         expects App\Models\User, Illuminate\Contracts\Auth\Authenticatable given.  
 ------ ------------------------------------------------------------------- 

 [ERROR] Found 16 errors
```

---

### 1.4. Lệnh `composer audit`
```text
Found 4 security vulnerability advisories affecting 1 package:
+-------------------+----------------------------------------------------------------------------------+
| Package           | laravel/framework                                                                |
| Severity          | low                                                                              |
| Advisory ID       | PKSA-d5tc-s1qs-h781                                                              |
| CVE               | CVE-2026-102279                                                                  |
| Title             | Laravel: XSS in Debug Page Information                                           |
| URL               | https://github.com/advisories/GHSA-jh5r-qr3c-85q8                                |
| Affected versions | >=13.0.0,<13.30.0|<12.69.0                                                       |
+-------------------+----------------------------------------------------------------------------------+
+-------------------+----------------------------------------------------------------------------------+
| Package           | laravel/framework                                                                |
| Severity          | medium                                                                           |
| Advisory ID       | PKSA-m5cs-t1y6-qpcs                                                              |
| Title             | Laravel Framework: Temporary Signed URL Path Confusion                           |
| URL               | https://github.com/advisories/GHSA-crmm-hgp2-wgrp                                |
| Affected versions | <12.61.1|>=13.0.0,<13.12.0                                                       |
+-------------------+----------------------------------------------------------------------------------+
+-------------------+----------------------------------------------------------------------------------+
| Package           | laravel/framework                                                                |
| Severity          | high                                                                             |
| Advisory ID       | PKSA-3r5d-mb8f-1qw9                                                              |
| Title             | Laravel Framework: CRLF injection in default email rule                          |
| URL               | https://github.com/advisories/GHSA-5vg9-5847-vvmq                                |
| Affected versions | <12.60.0|>=13.0.0,<=13.9.0                                                       |
+-------------------+----------------------------------------------------------------------------------+
+-------------------+----------------------------------------------------------------------------------+
| Package           | laravel/framework                                                                |
| Severity          | high                                                                             |
| Advisory ID       | PKSA-mdq4-51ck-6kdq                                                              |
| CVE               | CVE-2026-48019                                                                   |
| Title             | Laravel CRLF injection in default email rule                                     |
| URL               | https://github.com/laravel/framework/security/advisories/GHSA-5vg9-5847-vvmq     |
| Affected versions | >=9.0.0,<10.0.0|>=10.0.0,<11.0.0|>=11.0.0,<12.0.0|>=12.0.0,<12.60.0|>=13.0.0,<13 |
+-------------------+----------------------------------------------------------------------------------+
```

---

## 2. BẢNG TỔNG HỢP TOÀN BỘ KỊCH BẢN KIỂM THỬ (179 KỊCH BẢN)

| STT | File / Module | Số Kịch Bản | Pass | Fail | Bằng Chứng Thực Thi |
| :---: | :--- | :---: | :---: | :---: | :--- |
| **01** | [`tests/Feature/T1TestEnvironmentTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/T1TestEnvironmentTest.php) | 6 | 6 (5)* | 0 (1)* | Kết nối PostgreSQL thật, Factory User, Product, Order, Payout, Helpers hoạt động trơn tru. *(Chạy song song báo khác tên DB worker)* |
| **02** | [`tests/Feature/AuthTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/AuthTest.php) | 4 | 4 | 0 | Đăng nhập đúng, sai mật khẩu, đăng ký hợp lệ, trùng email. |
| **03** | [`tests/Feature/CatalogTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/CatalogTest.php) | 8 | 8 | 0 | Lọc hãng, lọc khoảng giá, lọc phân hạng, kết hợp nhiều filter, sắp xếp giá, trang 404, slug SEO. |
| **04** | [`tests/Feature/CustomerTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/CustomerTest.php) | 32 | 31 | 1 | Tài khoản khách, tìm kiếm từ khóa, chi tiết vợt, giỏ hàng, tra cứu đơn hàng. **FAIL: Vợt bị mua trước không xóa khỏi session khi checkout.** |
| **05** | [`tests/Feature/CartTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/CartTest.php) | 4 | 4 | 0 | Thêm vào giỏ, thêm trùng không tăng số lượng (độc bản), xóa sản phẩm, tính tổng tiền. |
| **06** | [`tests/Feature/CheckoutTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/CheckoutTest.php) | 5 | 5 | 0 | Đặt hàng COD, đặt hàng chuyển khoản VietQR, validation thông tin người nhận, lưu đơn hàng vào DB. |
| **07** | [`tests/Feature/OrderLookupTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/OrderLookupTest.php) | 3 | 3 | 0 | Tra cứu bằng mã đơn + SĐT đúng, sai mã đơn, sai số điện thoại. |
| **08** | [`tests/Feature/SellerTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/SellerTest.php) | 8 | 8 | 0 | Đăng tin ký gửi kèm 4 ảnh, chặn tin quá giới hạn, cập nhật STK ngân hàng, rút tin chưa bán. |
| **09** | [`tests/Feature/SellerAndAdminTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/SellerAndAdminTest.php) | 19 | 19 | 0 | Luồng duyệt admin (approve, needs_changes, reject), bulk approve, chặn mass assignment, bảo vệ SĐT người bán. |
| **10** | [`tests/Feature/ConsignmentTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/ConsignmentTest.php) | 8 | 8 | 0 | Trạng thái tin đăng ký gửi, người bán sửa tin approved thì về pending, người bán A không can thiệp tin người bán B. |
| **11** | [`tests/Feature/ConsignmentNotificationAndLifecycleTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/ConsignmentNotificationAndLifecycleTest.php) | 12 | 12 | 0 | Bắn Notification khi duyệt, yêu cầu sửa, từ chối, bán được hàng, tạo payout. |
| **12** | [`tests/Feature/OrderAndMoneyLifecycleTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/OrderAndMoneyLifecycleTest.php) | 15 | 15 | 0 | Vòng đời đơn hàng ký gửi (7 bước), đơn tự doanh bỏ qua kiểm định, tính hoa hồng, hủy đơn kiểm hàng không đạt. |
| **13** | [`tests/Feature/PayoutLifecycleTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/PayoutLifecycleTest.php) | 7 | 7 | 0 | Tính gross/commission/payout, cấm payable trước 7 ngày, đổi trả hủy payout, giải phóng giữ chỗ quá 24h. |
| **14** | [`tests/Feature/ConcurrencyTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/ConcurrencyTest.php) | 2 | 2 | 0 | Giữ lock transaction ngăn đặt hàng trùng. |
| **15** | [`tests/Feature/OrderConcurrencyTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/OrderConcurrencyTest.php) | 3 | 3 | 0 | Race condition khi nhiều luồng checkout cùng lúc trên SQLite/DB mô phỏng. |
| **16** | [`tests/Feature/PostgreSqlConcurrencyTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/PostgreSqlConcurrencyTest.php) | 6 | 6 (5)* | 0 (1)* | 2 kết nối DB độc lập khóa lockForUpdate, 2 process con tranh chấp, double click submit, race admin duyệt vs seller sửa tin. |
| **17** | [`tests/Feature/SecurityTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/SecurityTest.php) | 4 | 4 | 0 | Chống XSS tên người nhận & ô tìm kiếm, chặn IDOR xem đơn người khác, chặn upload file thực thi. |
| **18** | [`tests/Feature/SecurityAuditTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/SecurityAuditTest.php) | 19 | 19 | 0 | SQL Injection phòng ngừa bằng PDO binding, whitelist sort, IDOR tin bán & payout, upload script đuôi jpg/svg, bypass CSRF bị 419, brute force login throttle. |
| **19** | [`tests/Feature/FilamentAdminTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/FilamentAdminTest.php) | 9 | 9 | 0 | Khách vào /admin bị 403, admin truy cập Resource List/Create/Edit, Livewire components render sạch sẽ. |
| **20** | [`tests/Feature/PerformanceQueryCountTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/PerformanceQueryCountTest.php) | 5 | 5 | 0 | Khẳng định số lượng query với Model::preventLazyLoading: Home ≤ 12 (10), List ≤ 6 (4), Detail ≤ 8 (7), Cart ≤ 8 (6), Admin ≤ 18 (16). |
| **TỔNG**| **20 Test Files** | **179** | **178** | **1** | **Tỷ lệ Pass tuần tự: 99.44% (178/179)** |

---

## 3. DANH SÁCH LỖI THEO MỨC ĐỘ TỪ CRITICAL → LOW (THEO MẪU T0)

### BUG-01 (Mức độ: CRITICAL)
- **ID:** BUG-01
- **Mô tả:** Admin truy cập hoặc tương tác với Resource Quản lý Thanh Toán (`PayoutResource`) trong Filament bị sập toàn bộ trang (HTTP 500) do gọi quan hệ không tồn tại `sellerProducts` trên `User` model.
- **Các bước tái hiện:**
  1. Đăng nhập Admin vào bảng điều khiển Filament (`/admin`).
  2. Bấm vào menu "Quản lý Chi Trả / Payouts" (`/admin/payouts`).
  3. Hoặc chạy lệnh `./vendor/bin/phpstan analyse`.
- **Kết quả thực tế:** Bị ném lỗi `RelationNotFoundException: Relation 'sellerProducts' is not found in App\Models\User model` tại dòng 150 file `PayoutResource.php`.
- **Kết quả mong đợi:** Trang hiển thị bình thường, sử dụng quan hệ `products()` đã được định nghĩa trong `User.php`.
- **Mức độ:** **Critical** (Gây tê liệt chức năng thanh toán đối soát doanh thu của Admin).
- **File nghi ngờ:** `app/Filament/Resources/PayoutResource.php:150`

---

### BUG-02 (Mức độ: HIGH)
- **ID:** BUG-02
- **Mô tả:** Cây vợt độc bản đang trong giỏ hàng nếu bị người khác chốt mua trước (`status = 'sold'`), khi khách hàng tiến hành thanh toán (`checkout.index`) thì hệ thống chỉ redirect về giỏ hàng kèm thông báo lỗi, nhưng KHÔNG tự động loại bỏ cây vợt đó khỏi `session('cart')` và database `cart_items`.
- **Các bước tái hiện:**
  1. Thêm cây vợt ID X vào giỏ hàng.
  2. Ở luồng khác, đánh dấu vợt ID X thành `sold` (đã có người mua).
  3. Truy cập route `GET /thanh-toan` (`checkout.index`).
  4. Kiểm tra session `cart` sau khi bị redirect về giỏ.
- **Kết quả thực tế:** `session('cart')` vẫn chứa ID X, khiến người dùng bị kẹt lặp lại thông báo lỗi nếu bấm đặt hàng lại. Test `CustomerTest:466` bị đỏ (Failed).
- **Kết quả mong đợi:** Cây vợt đã bán phải được tự động thanh lọc khỏi giỏ hàng của khách kèm thông báo rõ ràng: "Cây vợt ... đã có người mua trước nên đã được xóa khỏi giỏ".
- **Mức độ:** **High** (Ảnh hưởng trực tiếp đến luồng checkout và trải nghiệm mua hàng).
- **File nghi ngờ:** `app/Http/Controllers/CheckoutController.php:33`, `app/Services/CartService.php`

---

### BUG-03 (Mức độ: HIGH)
- **ID:** BUG-03
- **Mô tả:** Các lệnh định kỳ Scheduled Commands (`payouts:promote-payable` và `orders:release-reserved`) sử dụng phương thức `->get()` nạp toàn bộ danh sách bản ghi vào bộ nhớ RAM PHP, tiềm ẩn nguy cơ sập worker vì cạn bộ nhớ (Out Of Memory - OOM) khi cơ sở dữ liệu đạt quy mô hàng chục ngàn bản ghi.
- **Các bước tái hiện:**
  1. Kiểm tra mã nguồn dòng 41 file `PromotePayoutsToPayable.php` và dòng 38 file `ReleaseReservedProducts.php`.
  2. Tạo 50.000 đơn hàng pending quá hạn hoặc 50.000 payouts.
  3. Chạy lệnh artisan tương ứng.
- **Kết quả thực tế:** Toàn bộ model Eloquent được khởi tạo và giữ trong RAM cùng lúc. Vòng lặp cập nhật `foreach ($items as $item) { $item->update(...); }` sinh ra N câu truy vấn UPDATE đơn lẻ.
- **Kết quả mong đợi:** Dữ liệu phải được duyệt theo lô bằng `chunkById(200)` hoặc cập nhật thẳng bằng một câu lệnh `update()` SQL hàng loạt.
- **Mức độ:** **High** (Nguy cơ chết cron job hệ thống trên production).
- **File nghi ngờ:** `app/Console/Commands/PromotePayoutsToPayable.php:41`, `app/Console/Commands/ReleaseReservedProducts.php:38`

---

### BUG-04 (Mức độ: HIGH)
- **ID:** BUG-04
- **Mô tả:** Cơ sở dữ liệu thiếu Trigram Index (`pg_trgm`) trên các cột tìm kiếm (`name`, `sku`) và thiếu Expression Index trên logic sắp xếp tồn kho (`ORDER BY CASE WHEN status = 'available' ...`), buộc PostgreSQL phải quét toàn bộ bảng tuần tự (Sequential Scan), làm tăng thời gian phản hồi trang danh sách và tìm kiếm.
- **Các bước tái hiện:**
  1. Chạy `EXPLAIN (ANALYZE, BUFFERS)` cho câu lệnh tìm kiếm sản phẩm hoặc danh sách mặc định trên PostgreSQL với 5.000 bản ghi.
- **Kết quả thực tế:** PostgreSQL thực hiện `Seq Scan on products`, đọc hơn 1.000 buffer blocks, thời gian chạy mất 7ms – 13ms cho chỉ 5.000 dòng.
- **Kết quả mong đợi:** Truy vấn sử dụng `Bitmap Index Scan` thông qua GIN Trigram index và Index Scan thông qua Expression B-Tree index.
- **Mức độ:** **High** (Ảnh hưởng trực tiếp đến khả năng chịu tải của database).
- **File nghi ngờ:** `database/migrations/2026_10_04_000003_create_products_table.php`, `database/migrations/2026_10_08_000010_add_consignment_fields_to_products_table.php`

---

### BUG-05 (Mức độ: MEDIUM)
- **ID:** BUG-05
- **Mô tả:** Hệ thống hoàn toàn chưa có cơ chế sinh thumbnail (ảnh thu nhỏ). Trình duyệt luôn phải tải nguyên bức ảnh gốc phân giải cao 1400px cho các vị trí hiển thị siêu nhỏ (icon giỏ hàng 48x48px, thumbnail carousel 64x64px). Đồng thời trang giỏ hàng và checkout thiếu thuộc tính `loading="lazy"`.
- **Các bước tái hiện:**
  1. Kiểm tra `app/Services/ImageProcessingService.php` và mã nguồn Blade của giỏ hàng `resources/views/cart/index.blade.php`.
- **Kết quả thực tế:** Chỉ có 1 file ảnh 1400px duy nhất được lưu. Thẻ `<img>` giỏ hàng không có `loading="lazy"`, không có `decoding="async"`.
- **Kết quả mong đợi:** Tự động tạo ảnh thumbnail `_thumb.webp` (300px) và `_sm.webp` (80px); bổ sung `loading="lazy"` đầy đủ trên tất cả các trang phụ.
- **Mức độ:** **Medium** (Lãng phí băng thông mạng và giảm điểm Google PageSpeed).
- **File nghi ngờ:** `app/Services/ImageProcessingService.php`, `resources/views/cart/index.blade.php`, `resources/views/products/show.blade.php`

---

### BUG-06 (Mức độ: MEDIUM)
- **ID:** BUG-06
- **Mô tả:** Lãng phí truy vấn trùng lặp khi xem Giỏ Hàng (`CartController` gọi `$this->cartService->getCartProducts()` rồi tiếp tục gọi `$this->cartService->total()`, trong đó `total()` lại truy vấn lại đúng danh sách sản phẩm đó vào database).
- **Các bước tái hiện:**
  1. Bật query log `DB::enableQueryLog()`.
  2. Gửi request `GET /gio-hang` khi có 3 sản phẩm trong giỏ.
- **Kết quả thực tế:** 6 truy vấn được thực thi (3 truy vấn bị lặp lại 2 lần liên tiếp).
- **Kết quả mong đợi:** Chỉ thực thi đúng 3 truy vấn nhờ lưu cache nội bộ request (memoization) tại `CartService`.
- **Mức độ:** **Medium** (Gia tăng tải I/O không cần thiết trên database).
- **File nghi ngờ:** `app/Services/CartService.php:121`, `app/Http/Controllers/CartController.php:23-27`

---

### BUG-07 (Mức độ: MEDIUM)
- **ID:** BUG-07
- **Mô tả:** Lỗ hổng bảo mật CRLF Injection trong Laravel Framework (`laravel/framework` v11.57.0) liên quan đến quy tắc kiểm tra email mặc định (CVE-2026-48019, PKSA-3r5d-mb8f-1qw9).
- **Các bước tái hiện:**
  1. Chạy lệnh `composer audit`.
- **Kết quả thực tế:** Phát hiện 4 cảnh báo an ninh ảnh hưởng tới package `laravel/framework`.
- **Kết quả mong đợi:** Không còn cảnh báo lỗ hổng bảo mật đã công bố.
- **Mức độ:** **Medium** (Khắc phục bằng lệnh `composer update laravel/framework`).
- **File nghi ngờ:** `composer.json`, `composer.lock`

---

### BUG-08 (Mức độ: MEDIUM)
- **ID:** BUG-08
- **Mô tả:** 16 lỗi phân tích tĩnh PHPStan cấp độ 5 liên quan đến type-safety trong Filament resources (OrderResource, ProductResource, ViewProduct) và Model (unreachable match comparison trong Product.php).
- **Các bước tái hiện:**
  1. Chạy lệnh `./vendor/bin/phpstan analyse --memory-limit=1G`.
- **Kết quả thực tế:** 16 lỗi phân tích tĩnh được báo cáo chi tiết.
- **Kết quả mong đợi:** 0 lỗi PHPStan ở Level 5+.
- **Mức độ:** **Medium** (Rủi ro phát sinh bug tiềm ẩn khi nâng cấp PHP hoặc refactor).
- **File nghi ngờ:** `app/Filament/Resources/ProductResource/Pages/ViewProduct.php`, `app/Models/Product.php`, `app/Providers/AppServiceProvider.php`

---

### BUG-09 (Mức độ: LOW)
- **ID:** BUG-09
- **Mô tả:** Badge tình trạng vợt ("Hạng A • 98%") trên trang chi tiết sản phẩm bị tràn ra ngoài khung ảnh 20px khi xem trên màn hình di động hẹp (viewport 375px) (phát hiện trong lượt test trình duyệt T8).
- **Các bước tái hiện:**
  1. Dùng trình duyệt di động mở trang `/vot/{slug}.html` với màn hình 375px.
- **Kết quả thực tế:** Phần badge bị tràn viền 20px.
- **Kết quả mong đợi:** Badge tự co dãn và hiển thị trọn vẹn bên trong khung ảnh.
- **Mức độ:** **Low** (Lỗi thẩm mỹ giao diện di động).
- **File nghi ngờ:** `resources/views/products/show.blade.php:94`

---

### BUG-10 (Mức độ: LOW)
- **ID:** BUG-10
- **Mô tả:** 57 file mã nguồn vi phạm quy chuẩn format code PSR-12 / Laravel Pint (khoảng trắng, dòng trống, import chưa tối ưu).
- **Các bước tái hiện:**
  1. Chạy `./vendor/bin/pint --test`.
- **Kết quả thực tế:** 57 file bị đánh dấu cần format lại.
- **Kết quả mong đợi:** Toàn bộ codebase tuân thủ chuẩn Pint 100%.
- **Mức độ:** **Low** (Code style).
- **File nghi ngờ:** 57 files trong `app/` và `tests/`

---

## 4. ĐỘ PHỦ TEST THEO MODULE (TEST COVERAGE REPORT)

Dữ liệu trích xuất chính xác từ báo cáo PCOV HTML Coverage:

```text
========================================================================================
BẢNG ĐỘ PHỦ KIỂM THỬ THEO MODULE (CODE COVERAGE REPORT)
========================================================================================
Module / Thư Mục                    | Độ Phủ Dòng Lệnh (Lines) | Số Dòng Bao Phủ / Tổng Số
----------------------------------------------------------------------------------------
Console Commands (Scheduled Tasks)  | 97.87% (Rất cao)         | 46 / 47 dòng
Notifications (Hệ thống thông báo)  | 95.79% (Rất cao)         | 91 / 95 dòng
Services (Dịch vụ nghiệp vụ cốt lõi)| 88.89% (Tốt)             | 80 / 90 dòng
  - CartService                     | 90.20%                   | 46 / 51 dòng
  - ImageProcessingService          | 87.18%                   | 34 / 39 dòng
Http Layer (Controller & Request)   | 78.98% (Khá)             | 590 / 747 dòng
  - Form Requests (Validation)      | 100.00% (Tuyệt đối)      | 153 / 153 dòng
  - Controllers (Điều hướng)        | 73.57%                   | 437 / 594 dòng
    + HomeController                | 100.00%                  | 17 / 17 dòng
    + ProductController             | 86.57%                   | 58 / 67 dòng
    + CheckoutController            | 82.76%                   | 48 / 58 dòng
    + Seller Controllers            | 80.08%                   | 213 / 266 dòng
    + Auth Controllers              | 75.86%                   | 44 / 58 dòng
    + OrderTrackingController       | 52.63%                   | 10 / 19 dòng
    + Customer OrderHistory         | 50.00%                   | 9 / 18 dòng
    + CartController                | 39.53%                   | 17 / 43 dòng
    + PageController (Trang tĩnh)   | 20.00%                   | 1 / 5 dòng
    + PostController & Sitemap      | 0.00% (Chưa có test)     | 0 / 22 dòng
Models (Eloquent ORM)               | 76.09% (Khá)             | 210 / 276 dòng
Providers                           | 70.31%                   | 45 / 64 dòng
Filament Resources & Admin Pages    | 51.82% (Trung bình)      | 939 / 1812 dòng
Policies (Phân quyền bảo mật)       | 47.83% (Cần bổ sung)     | 11 / 23 dòng
----------------------------------------------------------------------------------------
TỔNG THỂ TOÀN DỰ ÁN (TOTAL)         | 63.79% COVERED           | 2.012 / 3.154 dòng
========================================================================================
```

---

## 5. CÁC VÙNG CHƯA TEST ĐƯỢC BẰNG TỰ ĐỘNG

1. **Cổng thanh toán bên thứ ba thực tế:** Quá trình giao tiếp thực với cổng thanh toán VNPay / VietQR IPN Webhook thật qua Internet (hiện tại test mới chỉ kiểm tra logic sinh URL VietQR nội bộ).
2. **Đối soát giao vận bên thứ ba:** Tích hợp API tạo vận đơn và Webhook đồng bộ trạng thái giao hàng từ Viettel Post / Giao Hàng Tiết Kiệm (hiện đang dùng flow cập nhật trạng thái nội bộ của Admin).
3. **Gửi Mail & SMS OTP thực tế qua mạng:** Kiểm tra độ trễ và tỷ lệ vào Inbox qua giao thức SMTP thật (hiện đang dùng `Mail::fake()`).
4. **Tải lên đồng thời nhiều file ảnh cực lớn (>20MB) qua mạng 3G/4G chập chờn:** Kiểm tra khả năng xử lý timeout của PHP-FPM khi hàng chục người bán cùng upload ảnh nặng.

---

## 6. DANH SÁCH KIỂM TRA THỦ CÔNG (MANUAL CHECKLIST) CÒN LẠI

- [ ] **M1. Trải nghiệm quét mã VietQR thật:** Mở ứng dụng ngân hàng thật (Vietcombank, MB Bank, Techcombank), quét mã QR trên màn hình thanh toán để xác nhận số tiền và nội dung chuyển khoản được điền chính xác 100%.
- [ ] **M2. Tương thích thiết bị di động thực tế:** Kiểm tra hiển thị thực tế trên các dòng iPhone màn hình nhỏ (iPhone SE, iPhone 8) và Android phân giải thấp.
- [ ] **M3. Thao tác thực tế của Shipper và Shop:** Quy trình nhân viên shop nhận vợt từ người bán, kiểm tra vết nứt bằng kính lúp và thao tác bấm duyệt/từ chối trên giao diện Admin thực tế.
- [ ] **M4. Đối soát tiền mặt COD:** Quy trình kế toán thu tiền COD từ bưu tá và chuyển khoản tiền payout cho người bán ký gửi qua tài khoản ngân hàng.

---

## 7. KẾT LUẬN CUỐI CÙNG: SẴN SÀNG HAY CHƯA SẴN SÀNG?

### ⚠️ KẾT LUẬN: CHƯA SẴN SÀNG CHO MÔI TRƯỜNG THẬT (NOT PRODUCTION READY)

### Lý do cụ thể:
1. **Lỗi tê liệt hệ thống (Critical BUG-01):** Trang quản trị chi trả người bán (`/admin/payouts`) bị crash do quan hệ sai `sellerProducts`. Admin không thể đối soát và thực hiện chi trả tiền cho người bán ký gửi.
2. **Lỗi logic checkout (High BUG-02):** Khách hàng có vợt bị mua trước trong giỏ hàng sẽ bị kẹt luồng đặt hàng (không tự giải phóng khỏi session).
3. **Nguy cơ cạn RAM máy chủ (High BUG-03):** Hai scheduled cron job dọn dẹp và đối soát tiền dùng `->get()` không có `chunkById()`, tiềm ẩn nguy cơ chết worker khi dữ liệu tăng trưởng.
4. **Hiệu năng tìm kiếm kém (High BUG-04):** Thiếu Trigram GIN index khiến tìm kiếm luôn chạy Sequential Scan làm nghẽn CPU database.
5. **Cảnh báo bảo mật chưa vá (Medium BUG-07):** Còn 4 cảnh báo bảo mật trong package `laravel/framework` (có lỗ hổng High CRLF injection).

---
*(Hệ thống đã dừng lại tại đây theo đúng chỉ thị. Đang chờ bạn xem xét, đánh giá và phê duyệt quy trình sửa chữa từng bước cho từng lỗi).*
