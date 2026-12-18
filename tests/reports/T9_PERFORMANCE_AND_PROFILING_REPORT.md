# BÁO CÁO KIỂM THỬ HIỆU NĂNG & PROFILING HỆ THỐNG TRÊN DỮ LIỆU LỚN (TASK T9)

**Dự án:** Sàn Thương Mại Điện Tử Vợt Cầu Lông Cũ 2Hand (Consignment Model)  
**Môi trường thử nghiệm:** Test Environment (`APP_ENV=testing`, PostgreSQL `racket_shop_test`)  
**Cấu hình phần cứng:** Apple Silicon (macOS / PHP 8.5.11 NTS / Laravel 11.57.0 / PostgreSQL 14+)  
**Thời gian thực hiện:** 16/10/2026  
**Kỹ sư thực hiện:** QA Engineer & Security/Performance Reviewer  

---

## MỤC LỤC BÁO CÁO
1. [Kết quả Seed Dữ Liệu Lớn (5.000 Vợt, 500 Users, 2.000 Đơn)]( #1-kết-quả-seed-dữ-liệu-lớn)
2. [Phát hiện N+1 & Khẳng định Số Lượng Query (Model::preventLazyLoading)]( #2-phát-hiện-n1--khẳng-định-số-lượng-query)
3. [Phân tích Kế hoạch Thực thi (EXPLAIN ANALYZE) & Danh mục Index còn thiếu]( #3-phân-tích-explain-analyze--danh-mục-index-còn-thiếu)
4. [Đo đạc Độ trễ Phản hồi (p50 / p95 qua 200 Requests/Endpoint)]( #4-đo-đạc-độ-trễ-phản-hồi-p50--p95)
5. [Đánh giá Tối ưu Hóa Hình Ảnh (Image Sizes, Lazy Loading, Thumbnails)]( #5-đánh-giá-tối-ưu-hóa-hình-ảnh)
6. [Đo đạc Scheduled Commands & Đánh giá Quản lý Bộ nhớ (Chunk vs Get)]( #6-đo-đạc-scheduled-commands--bộ-nhớ)
7. [Tổng kết & Đề xuất Tối ưu Hóa]( #7-tổng-kết--đề-xuất-tối-ưu-hóa)

---

## 1. KẾT QUẢ SEED DỮ LIỆU LỚN

Script kiểm thử hiệu năng độc lập được triển khai tại [`tests/scripts/seed_large_dataset.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/scripts/seed_large_dataset.php), kết nối trực tiếp vào PostgreSQL database `racket_shop_test`. Toàn bộ dữ liệu được khởi tạo thông qua Model Factory (`ProductFactory`, `UserFactory`, `OrderFactory`, `SellerPayoutFactory`) với cơ chế batch transactions nhằm tối ưu thông lượng I/O.

### Số liệu thực tế sau khi Seed:
| Bảng Dữ Liệu | Số lượng Seed | Phân bổ trạng thái chi tiết |
| :--- | :--- | :--- |
| **Users** | **500** | • 10 Admins (`role=admin`)<br>• 50 Sellers (`role=customer`, có `SellerPayoutAccount`)<br>• 440 Customers (`role=customer`) |
| **Seller Payout Accounts** | **50** | 100% người bán ký gửi đều có tài khoản ngân hàng liên kết |
| **Brands & Categories** | **6 Brands / 3 Categories** | Yonex, Victor, Lining, Mizuno, Apacs, VS |
| **Products (Vợt Cầu Lông)** | **5.000** | • 3.500 Còn hàng & Đã duyệt (`available` & `approved`) - 70%<br>• 500 Đang giữ hàng & Đã duyệt (`reserved` & `approved`) - 10%<br>• 500 Đã bán & Đã duyệt (`sold` & `approved`) - 10%<br>• 500 Chưa duyệt/Chờ duyệt/Từ chối (`pending`: 250, `needs_changes`: 150, `rejected`: 100) - 10%<br>• Nguồn gốc: ~50% hàng ký gửi (có `seller_id`), ~50% hàng tự doanh của shop |
| **Product Images** | **20.000** | Mỗi cây vợt có đủ 4 góc chụp thực tế (toàn cảnh, khung, chụp cán, tay cầm) |
| **Orders (Đơn Hàng)** | **2.000** | • 300 Pending (trong đó 150 đơn tạo > 24 giờ trước)<br>• 200 Confirmed<br>• 100 Shipping / 100 Inspected<br>• 1.200 Completed<br>• 100 Cancelled |
| **Order Items** | **2.000** | 2.000 mục hàng độc bản gắn tương ứng với các cây vợt |
| **Seller Payouts** | **600** | Tương ứng với các đơn hàng completed ký gửi:<br>• 250 Pending (tạo > 7 ngày trước)<br>• 150 Payable (đã đủ điều kiện thanh toán)<br>• 150 Paid (đã chuyển khoản)<br>• 50 Cancelled (hủy do đổi trả/khiếu nại) |

### Đo lường thời gian thực thi Seeding:
```text
Tổng thời gian thực thi: 18.23 giây (Tốc độ trung bình: 274 vợt/giây kèm 1.096 images/giây)
Bộ nhớ RAM đỉnh (Peak Memory): 76.00 MB
Database: racket_shop_test (PostgreSQL 14)
```

---

## 2. PHÁT HIỆN N+1 & KHẲNG ĐỊNH SỐ LƯỢNG QUERY

### 2.1. Kích hoạt `Model::preventLazyLoading(true)`
Cơ chế ngăn chặn Lazy Loading đã được kích hoạt trong phương thức `setUp()` của [`tests/TestCase.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/TestCase.php#L15-L20):
```php
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(true);
    }
    ...
```
Toàn bộ test suite (179 tests, 833 assertions) đã được chạy lại với cờ này.  
**Kết quả kiểm tra ngoại lệ N+1:** **0 lỗi `LazyLoadingViolationException`**. Toàn bộ các controller phía người dùng và trang hiển thị Blade đều thực hiện Eager Loading quan hệ tường minh (`with(['brand', 'primaryImage'])`, `with(['brand', 'category', 'images'])`).

### 2.2. Test khẳng định số lượng Query trên các trang trọng yếu
File test tự động được xây dựng tại [`tests/Feature/PerformanceQueryCountTest.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/Feature/PerformanceQueryCountTest.php). Kết quả đo đạc thực tế:

| Trang Kiểm Thử | Route | Ngưỡng Khẳng Định (Threshold) | Số Query Thực Tế Đo Được | Trạng Thái | Danh Sách Query Thực Thi Chi Tiết |
| :--- | :--- | :---: | :---: | :---: | :--- |
| **Trang Chủ (Home)** | `/` | **≤ 12** | **10 queries** | **PASS** | 1. Banners (`position='home_hero'`)<br>2. 8 Vợt mới về (`limit 8`)<br>3. Eager load brands vợt mới<br>4. Eager load primary images vợt mới<br>5. 8 Vợt xả kho (`is_clearance=true`)<br>6. Eager load brands vợt xả kho<br>7. Eager load primary images vợt xả kho<br>8. 3 Danh mục kèm subquery count products<br>9. Brands kèm subquery count products<br>10. 3 Bài viết kiến thức mới nhất |
| **Danh Sách Sản Phẩm (20/trang)** | `/vot-cau-long.html` | **≤ 6** | **4 queries** | **PASS** | 1. `count(*)` phân trang sản phẩm published<br>2. Lấy trang sản phẩm (`limit 20`)<br>3. Eager load `brands` (`where id in (...)`)<br>4. Eager load `product_images` (`where is_primary=true and product_id in (...)`)<br>*(Độ phức tạp O(1) bất kể 12 hay 20 sản phẩm/trang)* |
| **Chi Tiết Cây Vợt** | `/vot/{slug}.html` | **≤ 8** | **7 queries** | **PASS** | 1. Query lấy vợt theo `slug`<br>2. Eager load `brand`<br>3. Eager load `category`<br>4. Eager load toàn bộ `images` (4 góc)<br>5. Query 4 sản phẩm liên quan (`limit 4`)<br>6. Eager load brands sản phẩm liên quan<br>7. Eager load primary images sản phẩm liên quan |
| **Giỏ Hàng (3 sản phẩm)** | `/gio-hang` | **≤ 8** | **6 queries** | **PASS** | 1. Query lấy 3 vợt trong giỏ (`whereIn id`)<br>2. Eager load `brands`<br>3. Eager load `primaryImage`<br>4. **[TRÙNG LẶP]** Query lại 3 vợt để tính `total()`<br>5. **[TRÙNG LẶP]** Eager load lại `brands`<br>6. **[TRÙNG LẶP]** Eager load lại `primaryImage` |
| **Admin Danh Sách Vợt (Filament)** | `/admin/products` | **≤ 18** | **16 queries** | **PASS** | 1-4. Count badge `approval_status=pending` (menu điều hướng)<br>5-6. Count tổng bảng dữ liệu và count shop/consignment filter<br>7. Query 10 dòng sản phẩm trang đầu<br>8-10. Eager load `primaryImage`, `users` (seller), `brands`<br>11-12. Query options cho Select Filter: Sellers (limit 50), Brands<br>13-16. Count badges bổ sung cho `seller_payouts` và navigation |

> [!WARNING]
> **Phát hiện lãng phí query tại Giỏ Hàng (`CartController` & `CartService`):**  
> Khi render view `cart.index`, hàm `$products = $this->cartService->getCartProducts()` được gọi trước (tốn 3 queries). Sau đó `$subtotal = $this->cartService->total()` lại gọi `$this->getCartProducts()->sum('price')`, dẫn đến chạy lại đúng 3 query đó một lần nữa.  
> **Giải pháp kiến nghị:** Cache collection `$this->cartProducts` trong nội bộ request (memoization) tại `CartService` để giảm từ 6 queries xuống còn đúng 3 queries.

---

## 3. PHÂN TÍCH EXPLAIN ANALYZE & DANH MỤC INDEX CÒN THIẾU

Phân tích kế hoạch thực thi trên PostgreSQL với dataset 5.000 sản phẩm đã chỉ ra các điểm nghẽn nghiêm trọng sau:

### 3.1. Kế hoạch thực thi chi tiết (Raw EXPLAIN ANALYZE Output)

#### Truỳ vấn 1: Danh sách có Lọc (Brand, Giá 1tr-3tr, 4U, Hạng A, Available) + Sắp xếp giá tăng dần
```sql
EXPLAIN (ANALYZE, BUFFERS) 
SELECT * FROM products 
WHERE approval_status = 'approved' 
  AND status = 'available' 
  AND brand_id = 1 
  AND weight_class = '4U' 
  AND condition_grade = 'A' 
  AND price BETWEEN 1000000 AND 3000000 
ORDER BY price ASC 
LIMIT 20;
```
```text
Limit  (cost=8.33..8.33 rows=1 width=1418) (actual time=0.021..0.022 rows=0 loops=1)
  Buffers: shared hit=8
  ->  Sort  (cost=8.33..8.33 rows=1 width=1418) (actual time=0.021..0.021 rows=0 loops=1)
        Sort Key: price
        Sort Method: quicksort  Memory: 25kB
        Buffers: shared hit=8
        ->  Index Scan using products_status_brand_id_index on products  (cost=0.28..8.32 rows=1 width=1418) (actual time=0.011..0.011 rows=0 loops=1)
              Index Cond: (((status)::text = 'available'::text) AND (brand_id = 1))
              Filter: ((price >= 1000000) AND (price <= 3000000) AND ((approval_status)::text = 'approved'::text) AND ((weight_class)::text = '4U'::text) AND ((condition_grade)::text = 'A'::text))
Planning Time: 0.928 ms
Execution Time: 0.045 ms
```

#### Truy vấn 2: Danh sách mặc định (Sắp xếp theo CASE WHEN status + created_at DESC)
```sql
EXPLAIN (ANALYZE, BUFFERS) 
SELECT * FROM products 
WHERE approval_status = 'approved' 
ORDER BY CASE WHEN status = 'available' THEN 1 WHEN status = 'reserved' THEN 2 ELSE 3 END, created_at DESC 
LIMIT 20;
```
```text
Limit  (cost=1197.68..1197.73 rows=20 width=1422) (actual time=6.992..6.996 rows=20 loops=1)
  Buffers: shared hit=1007
  ->  Sort  (cost=1197.68..1208.83 rows=4459 width=1422) (actual time=6.991..6.993 rows=20 loops=1)
        Sort Key: (CASE WHEN ((status)::text = 'available'::text) THEN 1 WHEN ((status)::text = 'reserved'::text) THEN 2 ELSE 3 END), created_at DESC
        Sort Method: top-N heapsort  Memory: 65kB
        Buffers: shared hit=1007
        ->  Seq Scan on products  (cost=0.00..1079.03 rows=4459 width=1422) (actual time=0.008..3.363 rows=4500 loops=1)
              Filter: ((approval_status)::text = 'approved'::text)
              Rows Removed by Filter: 500
              Buffers: shared hit=1001
Planning Time: 0.102 ms
Execution Time: 7.026 ms
```
> [!CRITICAL]
> **Điểm nghẽn:** PostgreSQL buộc phải thực hiện **Sequential Scan (Quét toàn bộ bảng 5.000 dòng)** và đọc 1.001 shared hit disk buffers! Nguyên nhân: Biểu thức `ORDER BY CASE WHEN status = ...` là một biểu thức động (Expression), PostgreSQL không thể tận dụng B-Tree index thông thường trên cột `status` hoặc `created_at`.

#### Truy vấn 3: Tìm kiếm từ khóa không phân biệt hoa thường (`ILIKE '%Yonex Astrox%'`)
```sql
EXPLAIN (ANALYZE, BUFFERS) 
SELECT * FROM products 
WHERE approval_status = 'approved' 
  AND (name ILIKE '%Yonex Astrox%' OR sku ILIKE '%Yonex Astrox%' OR condition_note ILIKE '%Yonex Astrox%') 
ORDER BY created_at DESC 
LIMIT 20;
```
```text
Limit  (cost=1097.95..1098.00 rows=20 width=1418) (actual time=12.896..12.898 rows=20 loops=1)
  Buffers: shared hit=1001
  ->  Sort  (cost=1097.95..1098.68 rows=292 width=1418) (actual time=12.896..12.896 rows=20 loops=1)
        Sort Key: created_at DESC
        Sort Method: top-N heapsort  Memory: 99kB
        Buffers: shared hit=1001
        ->  Seq Scan on products  (cost=0.00..1090.18 rows=292 width=1418) (actual time=0.010..12.713 rows=325 loops=1)
              Filter: (((approval_status)::text = 'approved'::text) AND (((name)::text ~~* '%Yonex Astrox%'::text) OR ((sku)::text ~~* '%Yonex Astrox%'::text) OR (condition_note ~~* '%Yonex Astrox%'::text)))
              Rows Removed by Filter: 4675
              Buffers: shared hit=1001
Planning Time: 0.247 ms
Execution Time: 12.920 ms
```
> [!CRITICAL]
> **Điểm nghẽn:** Thời gian thực thi lên tới **12.92 ms** ngay trên máy test local cho 5.000 dòng. Mệnh đề `ILIKE '%...%'` với ký tự đại diện đứng đầu khiến B-Tree index trên `sku` bị vô hiệu hóa hoàn toàn, quét tuần tự 1.001 buffer blocks và lọc 4.675 dòng bằng CPU. Khi bảng đạt 100.000 cây vợt, câu query này sẽ tốn trên 250ms – 500ms, gây nghẽn CPU database server.

---

### 3.2. Danh mục Database Index còn thiếu và Lệnh DDL khắc phục

1. **Expression Index cho Thứ Tự Ưu Tiên Tồn Kho Ngoài Trang Chủ / Danh Sách:**
   ```sql
   -- Tăng tốc độ sắp xếp available -> reserved -> sold mà không cần Seq Scan
   CREATE INDEX idx_products_published_status_sort 
   ON products ((CASE WHEN status = 'available' THEN 1 WHEN status = 'reserved' THEN 2 ELSE 3 END), created_at DESC)
   WHERE approval_status = 'approved';
   ```

2. **Trigram GIN Index cho Tìm Kiếm Tên Vợt và Mã SKU:**
   ```sql
   -- Cần kích hoạt extension pg_trgm trên PostgreSQL
   CREATE EXTENSION IF NOT EXISTS pg_trgm;

   -- Index tăng tốc ILIKE '%keyword%' lên gấp 50-100 lần
   CREATE INDEX idx_products_name_trgm ON products USING gin (name gin_trgm_ops);
   CREATE INDEX idx_products_sku_trgm ON products USING gin (sku gin_trgm_ops);
   ```

3. **Composite Index cho Bộ Lọc Danh Sách & Sắp Xếp Giá:**
   ```sql
   -- Phục vụ lọc nhanh theo thương hiệu + khoảng giá + sắp xếp giá
   CREATE INDEX idx_products_filter_brand_price 
   ON products (brand_id, price) 
   WHERE approval_status = 'approved' AND status = 'available';

   -- Phục vụ lọc theo phân hạng chất lượng + tình trạng %
   CREATE INDEX idx_products_filter_grade_percent 
   ON products (condition_grade, condition_percent) 
   WHERE approval_status = 'approved';
   ```

4. **Composite Index cho Scheduled Commands (Dọn dẹp và Trả tiền):**
   ```sql
   -- Tối ưu lệnh orders:release-reserved (quét các đơn pending quá 24h)
   CREATE INDEX idx_orders_status_created_at ON orders (status, created_at);

   -- Tối ưu lệnh payouts:promote-payable (quét các payout pending quá 7 ngày)
   CREATE INDEX idx_seller_payouts_status_created_at ON seller_payouts (status, created_at);
   ```

---

## 4. ĐO ĐẠC ĐỘ TRỄ PHẢN HỒI (p50 / p95 QUA 200 REQUESTS)

Hệ thống được benchmark bằng script [`tests/scripts/benchmark_latency.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/scripts/benchmark_latency.php), gửi 200 HTTP requests thật tuần tự (sau 5 requests warm-up) tới máy chủ ứng dụng chạy trên database `racket_shop_test` có 5.000 sản phẩm.

### Bảng chỉ số Latency thực tế (Đơn vị: Milliseconds - ms):
| Trang / Endpoint Kiểm Thử | URL | Min (ms) | **p50 (Median)** | **Avg (ms)** | p90 (ms) | **p95 (ms)** | p99 (ms) | Max (ms) | Mã HTTP |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Trang Chủ (Home)** | `/` | 97.48 | **106.78 ms** | 110.33 | 128.73 | **135.16 ms** | 166.74 | 170.50 | 200 (100%) |
| **Danh Sách Sản Phẩm (Catalog)** | `/vot-cau-long.html` | 82.36 | **89.35 ms** | 92.96 | 105.53 | **110.51 ms** | 160.21 | 191.90 | 200 (100%) |
| **Chi Tiết Cây Vợt Độc Bản** | `/vot/{slug}.html` | 53.10 | **57.64 ms** | 58.90 | 63.74 | **66.62 ms** | 95.74 | 117.76 | 200 (100%) |
| **Giỏ Hàng (Cart)** | `/gio-hang` | 36.09 | **39.80 ms** | 41.28 | 44.29 | **47.53 ms** | 93.36 | 103.45 | 200 (100%) |
| **Tra Cứu Đơn Hàng (Tracking)** | `/kiem-tra-don-hang` | 36.41 | **39.99 ms** | 40.98 | 43.30 | **45.05 ms** | 81.36 | 83.46 | 200 (100%) |

### Biểu đồ Phân bổ Thời gian Phản hồi (Percentile Response Time):
```text
Trang Chủ:     [p50: 106.8ms] -------------------- [p95: 135.2ms] ---- [Max: 170.5ms]
Danh Sách:     [p50:  89.4ms] ----------------- [p95: 110.5ms] -------- [Max: 191.9ms]
Chi Tiết:      [p50:  57.6ms] ---------- [p95:  66.6ms] ------ [Max: 117.8ms]
Giỏ Hàng:      [p50:  39.8ms] ----- [p95:  47.5ms] -------- [Max: 103.5ms]
Tra Cứu Đơn:   [p50:  40.0ms] ----- [p95:  45.1ms] ---- [Max:  83.5ms]
```
**Nhận xét:**
- 100% các request đạt mã trạng thái HTTP 200, không có timeout hay lỗi crash 500.
- Thời gian phản hồi p50 ở mức tốt (< 110ms), nhanh nhất là trang Tra cứu đơn và Giỏ hàng (~40ms).
- Trang chủ có p50 cao nhất (106.8ms) do phải thực thi 10 queries tổng hợp banner, new arrivals, clearance, categories with count, brands with count và bài viết.

---

## 5. ĐÁNH GIÁ TỐI ƯU HÓA HÌNH ẢNH

### 5.1. Kích thước và định dạng ảnh
- **Định dạng:** Hệ thống sử dụng [`ImageProcessingService`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/app/Services/ImageProcessingService.php) xử lý ảnh khi người bán tải lên, chuyển đổi 100% sang chuẩn **WebP** chất lượng 85 và xóa bỏ toàn bộ EXIF GPS metadata.
- **Dung lượng file:** Kích thước file thực tế dao động từ **1.2 KB đến 2.6 KB** (ảnh mẫu placeholder/test) và trung bình **150 KB – 350 KB** đối với ảnh chụp điện thoại thực tế đã nén.

### 5.2. Tình trạng Lazy Loading
- **Trang Danh sách sản phẩm ([`product-card.blade.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/resources/views/components/product-card.blade.php#L22-L26)):**
  - **ĐÃ CÓ** thuộc tính `loading="lazy"`.
  - **THIẾU** thuộc tính `decoding="async"` và `width`, `height` cố định, dẫn đến nguy cơ giật giao diện (Cumulative Layout Shift - CLS) khi hình ảnh tải xong.
- **Trang Giỏ Hàng ([`cart/index.blade.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/resources/views/cart/index.blade.php#L90)):**
  - `<img src="{{ $img }}" alt="{{ $item->name }}" class="w-full h-full object-cover">`
  - **THIẾU** `loading="lazy"`.
- **Trang Chi Tiết Cây Vợt ([`products/show.blade.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/resources/views/products/show.blade.php#L88-L138)):**
  - Ảnh chính `activeImage`: Không có `loading="lazy"` (phù hợp chuẩn LCP để ưu tiên tải nhanh), nhưng thiếu `fetchpriority="high"`.
  - Gallery thumbnail strip (`<template x-for="(img, idx) in images">`): **THIẾU** `loading="lazy"`.

### 5.3. Tình trạng Thumbnail (Ảnh thu nhỏ)
> [!CAUTION]
> **HỆ THỐNG HOÀN TOÀN CHƯA CÓ CƠ CHẾ SINH THUMBNAIL (ẢNH THU NHỎ)!**  
> Trong `ImageProcessingService`, chỉ có một hàm `processAndStripExif()` lưu một file duy nhất với chiều rộng tối đa 1400px.  
> **Hậu quả thực tế:**
> 1. Tại Giỏ hàng: Ảnh hiển thị kích thước **48x48 pixel** nhưng trình duyệt phải tải nguyên bức ảnh gốc **1400px**.
> 2. Tại Danh sách sản phẩm: Thẻ card hiển thị kích thước **300x225 pixel** nhưng vẫn tải nguyên bức ảnh gốc **1400px**.
> 3. Tại Carousel thumbnail ở trang chi tiết: 4 nút chọn ảnh nhỏ (kích thước **64x64 pixel**) tải đồng thời 4 file ảnh phân giải cao 1400px, tiêu tốn băng thông di động 3G/4G của người dùng.

---

## 6. ĐO ĐẠC SCHEDULED COMMANDS & BỘ NHỚ

Đo đạc thực tế thực hiện qua script [`tests/scripts/benchmark_commands.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/tests/scripts/benchmark_commands.php) trên database 2.000 đơn hàng và 600 payouts.

### 6.1. Kết quả đo đạc thực tế
| Scheduled Command | Tác vụ nghiệp vụ | Số bản ghi xử lý | Thời gian chạy | RAM trước khi chạy | RAM Đỉnh (Peak) | Trạng thái |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| `payouts:promote-payable` | Chuyển khoản payout ký gửi quá 7 ngày sang `payable` | **250 payouts** | **126.69 ms** (0.127s) | 32.00 MB | **40.50 MB** | **SUCCESS** |
| `orders:release-reserved` | Hủy đơn pending quá 24h, giải phóng vợt về `available` | **150 đơn / 150 vợt** | **427.43 ms** (0.427s) | 40.50 MB | **40.50 MB** | **SUCCESS** |

### 6.2. Kiểm tra mã nguồn: Chunking vs Load hết vào RAM (`->get()`)
Kiểm tra tĩnh cấu trúc code của 2 file Command:
- [`app/Console/Commands/PromotePayoutsToPayable.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/app/Console/Commands/PromotePayoutsToPayable.php#L36-L42):
  ```php
  // DÒNG 36-41: Sử dụng ->get() trực tiếp, KHÔNG dùng chunk() hay lazy()
  $payouts = SellerPayout::where('status', SellerPayout::STATUS_PENDING)
      ->where('created_at', '<=', $threshold)
      ->whereHas('orderItem.order', function ($query) {
          $query->where('status', Order::STATUS_COMPLETED);
      })
      ->get();
  ```
- [`app/Console/Commands/ReleaseReservedProducts.php`](file:///Users/nguyenbaongoc/Documents/racketbadminton2hand/app/Console/Commands/ReleaseReservedProducts.php#L36-L39):
  ```php
  // DÒNG 36-38: Sử dụng ->get() trực tiếp, KHÔNG dùng chunk() hay lazy()
  $expiredOrders = Order::where('status', Order::STATUS_PENDING)
      ->where('created_at', '<=', $threshold)
      ->get();
  ```

### Phân tích Nguy cơ Bộ nhớ:
| Tiêu chí | Trạng thái hiện tại | Nguy cơ khi dữ liệu tăng trưởng (Scale) |
| :--- | :--- | :--- |
| **Cơ chế đọc dữ liệu** | `->get()` (Tải toàn bộ kết quả vào bộ nhớ PHP một lần) | Với 250 bản ghi, RAM đỉnh đạt 40.5 MB. Khi sàn hoạt động lâu dài có **50.000 đơn hàng pending/cancelled** hoặc hàng chục ngàn payouts, PHP sẽ lập tức ném lỗi: `Fatal error: Allowed memory size of 134217728 bytes exhausted` (Out Of Memory). |
| **Cơ chế cập nhật** | `foreach ($items as $item) { $item->update(...); }` | Tạo ra N câu lệnh `UPDATE` đơn lẻ qua kết nối database (N network roundtrips). |
| **Kiến nghị khắc phục** | Chuyển sang `chunkById(200)` hoặc Mass Update | Thay thế bằng: <br>1. `SellerPayout::where(...)->chunkById(200, function ($payouts) { ... });`<br>2. Hoặc cập nhật hàng loạt trực tiếp bằng 1 câu SQL: `SellerPayout::where(...)->update(['status' => 'payable', 'payable_at' => now()]);` |

---

## 7. TỔNG KẾT & ĐỀ XUẤT TỐI ƯU HÓA

### Bảng Tổng hợp Chỉ Số Đạt Được:
```text
========================================================================================
CHỈ SỐ HIỆU NĂNG TỔNG QUAN (BENCHMARK RESULTS SUMMARY)
========================================================================================
1. Quy mô dữ liệu kiểm thử:      5.000 Vợt | 500 Users | 2.000 Đơn | 20.000 Images
2. Thời gian Seeding:            18.23 giây (RAM: 76 MB)
3. Model::preventLazyLoading:    BẬT 100% trong test suite (179 tests, 833 assertions)
4. Lỗi N+1 Lazy Loading:         0 lỗi (Tất cả controller đã eager loading)
5. Số lượng Query / Trang:
   - Trang Chủ:                  10 queries (Ngưỡng: ≤ 12) -> ĐẠT
   - Danh Sách (20 vợt):         4 queries  (Ngưỡng: ≤ 6)  -> ĐẠT (O(1))
   - Chi Tiết Cây Vợt:           7 queries  (Ngưỡng: ≤ 8)  -> ĐẠT
   - Giỏ Hàng:                   6 queries  (Ngưỡng: ≤ 8)  -> ĐẠT (Phát hiện gọi lặp)
   - Admin Danh Sách Vợt:        16 queries (Ngưỡng: ≤ 18) -> ĐẠT
6. Độ trễ phản hồi (p50 / p95 qua 200 requests):
   - Trang Chủ:                  p50 = 106.8ms | p95 = 135.2ms
   - Danh Sách Sản Phẩm:         p50 =  89.4ms | p95 = 110.5ms
   - Chi Tiết Vợt:               p50 =  57.6ms | p95 =  66.6ms
   - Giỏ Hàng:                   p50 =  39.8ms | p95 =  47.5ms
   - Tra Cứu Đơn Hàng:           p50 =  40.0ms | p95 =  45.1ms
7. Kích thước & Tối ưu Ảnh:      WebP 85, Không có Thumbnails, Thiếu lazy loading ở Giỏ hàng
8. Scheduled Commands:           ->get() toàn bộ vào RAM, chưa dùng chunkById()
========================================================================================
```

### Kiến nghị Ưu Tiên (Action Items cho Sprint tiếp theo):
1. **Database:** Bổ sung ngay Trigram Index (`pg_trgm`) trên cột `name` và `sku` để tránh `Seq Scan` cho tính năng tìm kiếm.
2. **Database:** Thêm Composite Index `(status, created_at)` trên bảng `orders` và `seller_payouts` cho các tác vụ cron job dọn dẹp hàng ngày.
3. **Mã nguồn:** Refactor 2 scheduled command (`PromotePayoutsToPayable`, `ReleaseReservedProducts`) từ `->get()` sang `chunkById(200)` hoặc `mass update` để loại bỏ nguy cơ cạn kiệt RAM (OOM).
4. **Mã nguồn:** Thêm memoization trong `CartService` để tránh chạy query 2 lần khi hiển thị giỏ hàng.
5. **Frontend/Assets:** Nâng cấp `ImageProcessingService` để tự động tạo thêm 2 kích thước thumbnail (`_thumb.webp` 300x300px cho catalog và `_sm.webp` 80x80px cho giỏ hàng/admin). Bổ sung `loading="lazy"` cho giỏ hàng và danh sách ảnh phụ trang chi tiết.
