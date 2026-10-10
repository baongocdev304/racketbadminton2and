<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Thời Hạn Đổi Trả Hàng (Ngày)
    |--------------------------------------------------------------------------
    |
    | Sau khi đơn hàng hoàn tất (completed), sau số ngày quy định này mà không
    | có yêu cầu đổi trả thì khoản thanh toán (seller_payout) cho người bán
    | sẽ tự động chuyển từ trạng thái 'pending' sang 'payable'.
    |
    */
    'return_window_days' => (int) env('RETURN_WINDOW_DAYS', 7),
];
