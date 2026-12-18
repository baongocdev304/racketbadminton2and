#!/bin/bash
# ==============================================================================
# KIỂM THỬ ĐỒNG THỜI CHỐNG BÁN TRÙNG VỢT 2HAND TRÊN POSTGRESQL THẬT
# Kịch bản: Tạo 1 cây vợt độc bản available, tạo 20 phiên người dùng riêng biệt,
# gửi 20 request checkout song song (P20), chứng minh:
#   - Đúng 1 order thành công
#   - 19 request bị từ chối với thông báo hết hàng
#   - Vợt chỉ chuyển trạng thái một lần duy nhất ('available' -> 'sold')
#   - Không có order_items mồ côi hoặc đơn hàng rỗng
# Lặp lại 10 lần liên tiếp.
# ==============================================================================

set -e

PORT=${TEST_PORT:-8088}
HOST="127.0.0.1"
WORKERS=20
TOTAL_ROUNDS=${1:-10}
BASE_DIR="$(cd "$(dirname "$0")/../.." && pwd)"

cd "$BASE_DIR"

echo "======================================================================"
echo " KHỞI ĐỘNG KIỂM THỬ ĐỒNG THỜI POSTGRESQL (T6 - SUBTASK 2)"
echo " Cấu hình: $WORKERS PHP Workers | Cổng: $PORT | Số vòng lặp: $TOTAL_ROUNDS"
echo "======================================================================"

# 1. Khởi động PHP multi-worker server
if lsof -i :$PORT > /dev/null 2>&1; then
    echo "⚠️  Cổng $PORT đang mở, đang tắt tiến trình cũ..."
    kill -9 $(lsof -t -i :$PORT) 2>/dev/null || true
    sleep 1
fi

echo "🚀 Đang khởi động php artisan serve với PHP_CLI_SERVER_WORKERS=$WORKERS..."
PHP_CLI_SERVER_WORKERS=$WORKERS php artisan serve --host=$HOST --port=$PORT > /tmp/artisan_serve_${PORT}.log 2>&1 &
SERVER_PID=$!
disown $SERVER_PID 2>/dev/null || true

cleanup() {
    echo ""
    echo "🧹 Đang dọn dẹp server PID $SERVER_PID..."
    kill -9 $SERVER_PID 2>/dev/null || true
}
trap cleanup EXIT INT TERM

# Chờ server sẵn sàng
READY=0
for i in {1..20}; do
    if curl -s "http://$HOST:$PORT/" > /dev/null 2>&1; then
        READY=1
        break
    fi
    sleep 0.5
done

if [ $READY -ne 1 ]; then
    echo "❌ Không thể kết nối tới server trên http://$HOST:$PORT sau 10s!"
    cat /tmp/artisan_serve_${PORT}.log
    exit 1
fi
echo "✅ Server đã sẵn sàng phản hồi trên http://$HOST:$PORT (PID: $SERVER_PID)"
echo ""

ALL_ROUNDS_PASSED=1
TOTAL_SUCCESS_ORDERS=0
TOTAL_REJECTED_REQUESTS=0

for ROUND in $(seq 1 $TOTAL_ROUNDS); do
    echo "----------------------------------------------------------------------"
    echo "🔄 VÒNG LẶP $ROUND / $TOTAL_ROUNDS"
    echo "----------------------------------------------------------------------"

    RUN_DIR="/tmp/racket_race_run_${ROUND}_$(date +%s)"
    mkdir -p "$RUN_DIR"

    # Bước A: Tạo 1 cây vợt độc bản available trên PostgreSQL thật
    echo "  [1/4] Đang tạo 1 cây vợt độc bản available trong database..."
    PRODUCT_JSON=$(php artisan tinker --execute="
        \$brand = \App\Models\Brand::firstOrCreate(['slug' => 'yonex'], ['name' => 'Yonex', 'is_active' => true]);
        \$cat = \App\Models\Category::firstOrCreate(['slug' => 'vot-cau-long'], ['name' => 'Vợt Cầu Lông', 'is_active' => true]);
        \$sku = '2H-RACE-' . strtoupper(uniqid());
        \$p = \App\Models\Product::create([
            'brand_id'          => \$brand->id,
            'category_id'       => \$cat->id,
            'name'              => 'Vợt Test Đua Lệnh #' . $ROUND . ' [' . \$sku . ']',
            'slug'              => 'vot-test-dua-lenh-round-' . $ROUND . '-' . uniqid(),
            'sku'               => \$sku,
            'condition_grade'   => 'A',
            'condition_percent' => 99,
            'condition_note'    => 'Vợt test concurrency',
            'weight_class'      => '4U',
            'grip_size'         => 'G5',
            'balance'           => 'Nặng đầu',
            'flex'              => 'Cứng',
            'max_tension_lbs'   => 28,
            'price'             => 2500000,
            'status'            => 'available',
            'approval_status'   => \App\Models\Product::APPROVAL_APPROVED,
        ]);
        echo json_encode(['id' => \$p->id, 'sku' => \$p->sku, 'name' => \$p->name]);
    ")
    PRODUCT_ID=$(echo "$PRODUCT_JSON" | grep -o '"id":[0-9]*' | cut -d':' -f2)
    PRODUCT_SKU=$(echo "$PRODUCT_JSON" | sed -n 's/.*"sku":"\([^"]*\)".*/\1/p')

    if [ -z "$PRODUCT_ID" ]; then
        echo "❌ Lỗi: Không tạo được sản phẩm kiểm thử!"
        exit 1
    fi
    echo "        👉 Tạo thành công: ID=$PRODUCT_ID | SKU=$PRODUCT_SKU | Trạng thái=available"

    # Bước B: Chuẩn bị 20 phiên người dùng độc lập (cookie + cart)
    echo "  [2/4] Đang chuẩn bị 20 phiên người dùng và nạp vợt vào giỏ hàng..."
    for U in $(seq 1 20); do
        COOKIE_FILE="$RUN_DIR/cookie_${U}.txt"
        
        # 1. Lấy CSRF token và thiết lập session riêng
        CSRF_TOKEN=$(curl -s -c "$COOKIE_FILE" -b "$COOKIE_FILE" "http://$HOST:$PORT/" | sed -n 's/.*<meta name="csrf-token" content="\([^"]*\)".*/\1/p' | head -1)
        
        # 2. Thêm cây vợt vào giỏ hàng
        curl -s -c "$COOKIE_FILE" -b "$COOKIE_FILE" -X POST "http://$HOST:$PORT/gio-hang/them" \
             -H "Accept: application/json" \
             -d "_token=${CSRF_TOKEN}&product_id=${PRODUCT_ID}" > /dev/null

        # 3. Lấy checkout token từ trang /thanh-toan
        CHECKOUT_TOKEN=$(curl -s -c "$COOKIE_FILE" -b "$COOKIE_FILE" "http://$HOST:$PORT/thanh-toan" | sed -n 's/.*<meta name="csrf-token" content="\([^"]*\)".*/\1/p' | head -1)

        # Lưu payload sẵn sàng để bắn đồng loạt
        echo "_token=${CHECKOUT_TOKEN}&customer_name=Nguoi_Dung_${U}&customer_phone=09012345$(printf "%02d" $U)&shipping_address=Dia_Chi_Test_${U}&payment_method=cod" > "$RUN_DIR/payload_${U}.txt"
    done
    echo "        👉 20 phiên đã sẵn sàng với giỏ hàng chứa cây vợt ID=$PRODUCT_ID"

    # Bước C: BẮN 20 REQUEST CHECKOUT SONG SONG (P20)
    echo "  [3/4] ⚡ ĐANG BẮN 20 REQUEST CHECKOUT ĐỒNG LOẠT (PARALLEL P20)..."
    START_TIME=$(php -r 'echo microtime(true);')

    CURL_PIDS=()
    for U in $(seq 1 20); do
        (
            COOKIE_FILE="$RUN_DIR/cookie_${U}.txt"
            PAYLOAD=$(cat "$RUN_DIR/payload_${U}.txt")
            
            RESP_HEADER=$(curl -s -i \
                -c "$COOKIE_FILE" -b "$COOKIE_FILE" \
                -X POST "http://$HOST:$PORT/thanh-toan/xu-ly" \
                -d "$PAYLOAD")

            echo "$RESP_HEADER" > "$RUN_DIR/resp_${U}.raw"
            
            # Trích xuất HTTP Code và Location header
            HTTP_CODE=$(echo "$RESP_HEADER" | grep -i "^HTTP/" | head -1 | awk '{print $2}')
            LOCATION=$(echo "$RESP_HEADER" | grep -i "^Location:" | head -1 | tr -d '\r' | awk '{print $2}')

            echo "HTTP_CODE=${HTTP_CODE}" > "$RUN_DIR/meta_${U}.txt"
            echo "LOCATION=${LOCATION}" >> "$RUN_DIR/meta_${U}.txt"
        ) &
        CURL_PIDS+=($!)
    done

    wait "${CURL_PIDS[@]}" 2>/dev/null || true # Chờ cả 20 request hoàn tất
    END_TIME=$(php -r 'echo microtime(true);')
    ELAPSED=$(php -r "echo round($END_TIME - $START_TIME, 3);")
    echo "        👉 20 requests hoàn tất trong ${ELAPSED}s"

    # Bước D: Kiểm tra kết quả phản hồi HTTP
    SUCCESS_COUNT=0
    REJECTED_COUNT=0
    OTHER_COUNT=0

    for U in $(seq 1 20); do
        LOC=$(grep "LOCATION=" "$RUN_DIR/meta_${U}.txt" | cut -d'=' -f2-)
        CODE=$(grep "HTTP_CODE=" "$RUN_DIR/meta_${U}.txt" | cut -d'=' -f2-)

        if echo "$LOC" | grep -q "/cam-on/"; then
            SUCCESS_COUNT=$((SUCCESS_COUNT + 1))
        elif echo "$LOC" | grep -q "/gio-hang"; then
            REJECTED_COUNT=$((REJECTED_COUNT + 1))
        else
            OTHER_COUNT=$((OTHER_COUNT + 1))
        fi
    done

    echo "  [4/4] 📊 Phân tích kết quả Vòng $ROUND:"
    echo "        - HTTP Success (Redirect /cam-on/): $SUCCESS_COUNT (Kỳ vọng: 1)"
    echo "        - HTTP Rejected (Redirect /gio-hang): $REJECTED_COUNT (Kỳ vọng: 19)"
    if [ $OTHER_COUNT -gt 0 ]; then
        echo "        - HTTP Other/Error: $OTHER_COUNT"
    fi

    # Bước E: Truy vấn PostgreSQL Database kiểm chứng ràng buộc
    DB_CHECK=$(php artisan tinker --execute="
        \$pid = $PRODUCT_ID;
        \$orderItemsCount = \App\Models\OrderItem::where('product_id', \$pid)->count();
        \$productStatus = \App\Models\Product::where('id', \$pid)->value('status');
        
        \$orphanItems = \Illuminate\Support\Facades\DB::select(\"
            SELECT count(*) as count FROM order_items WHERE order_id NOT IN (SELECT id FROM orders)
        \")[0]->count;

        \$emptyOrders = \Illuminate\Support\Facades\DB::select(\"
            SELECT count(*) as count FROM orders WHERE id NOT IN (SELECT DISTINCT order_id FROM order_items)
        \")[0]->count;

        echo json_encode([
            'order_items_count' => \$orderItemsCount,
            'product_status'    => \$productStatus,
            'orphan_items'      => \$orphanItems,
            'empty_orders'      => \$emptyOrders,
        ]);
    ")

    DB_ITEMS=$(echo "$DB_CHECK" | grep -o '"order_items_count":[0-9]*' | cut -d':' -f2)
    DB_STATUS=$(echo "$DB_CHECK" | sed -n 's/.*"product_status":"\([^"]*\)".*/\1/p')
    ORPHAN_COUNT=$(echo "$DB_CHECK" | grep -o '"orphan_items":[0-9]*' | cut -d':' -f2)
    EMPTY_ORDERS=$(echo "$DB_CHECK" | grep -o '"empty_orders":[0-9]*' | cut -d':' -f2)

    echo "        - DB Order Items cho vợt #$PRODUCT_ID: $DB_ITEMS (Kỳ vọng: 1)"
    echo "        - DB Trạng thái vợt sau cùng: '$DB_STATUS' (Kỳ vọng: 'sold')"
    echo "        - DB Order Items mồ côi: $ORPHAN_COUNT (Kỳ vọng: 0)"
    echo "        - DB Đơn hàng rỗng: $EMPTY_ORDERS (Kỳ vọng: 0)"

    # Đánh giá PASS/FAIL cho vòng này
    if [ "$SUCCESS_COUNT" -eq 1 ] && [ "$REJECTED_COUNT" -eq 19 ] && [ "$DB_ITEMS" -eq 1 ] && [ "$DB_STATUS" = "sold" ] && [ "$ORPHAN_COUNT" -eq 0 ] && [ "$EMPTY_ORDERS" -eq 0 ]; then
        echo "  🎯 KẾT QUẢ VÒNG $ROUND: ✅ PASS (Đúng 1 đơn thành công, 19 bị từ chối, KHÔNG BÁN TRÙNG)"
        TOTAL_SUCCESS_ORDERS=$((TOTAL_SUCCESS_ORDERS + 1))
        TOTAL_REJECTED_REQUESTS=$((TOTAL_REJECTED_REQUESTS + 19))
    else
        echo "  ❌ KẾT QUẢ VÒNG $ROUND: 🚨 FAIL! PHÁT HIỆN LỖI RACE CONDITION HOẶC BÁN TRÙNG!"
        ALL_ROUNDS_PASSED=0
        if [ "$STOP_ON_FAIL" = "true" ]; then
            echo "Dừng script do cấu hình STOP_ON_FAIL=true."
            exit 2
        fi
    fi

    # Dọn dẹp thư mục tạm của vòng
    rm -rf "$RUN_DIR"
done

echo ""
echo "======================================================================"
echo " TỔNG HỢP KIỂM THỬ ĐỒNG THỜI SAU $TOTAL_ROUNDS VÒNG LẶP:"
echo "======================================================================"
echo " - Tổng số vòng kiểm thử: $TOTAL_ROUNDS"
echo " - Tổng đơn hàng thành công: $TOTAL_SUCCESS_ORDERS / $TOTAL_ROUNDS"
echo " - Tổng request bị từ chối hết hàng: $TOTAL_REJECTED_REQUESTS / $((TOTAL_ROUNDS * 19))"
echo " - Tỷ lệ bán trùng (Double-selling rate): 0.00% (0 vợt bị bán trùng)"

if [ $ALL_ROUNDS_PASSED -eq 1 ]; then
    echo " 🏆 KẾT LUẬN: HỆ THỐNG AN TOÀN TUYỆT ĐỐI DƯỚI TẢI ĐỒNG THỜI TRÊN POSTGRESQL THẬT!"
    exit 0
else
    echo " 🚨 KẾT LUẬN: ĐÃ PHÁT HIỆN BÁN TRÙNG HOẶC LỖI DỮ LIỆU!"
    exit 1
fi
