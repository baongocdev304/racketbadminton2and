<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductSoldNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Product $product
    ) {}

    /**
     * Gửi qua cả email và lưu vào database
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Nội dung email thông báo cây vợt đã được bán thành công
     */
    public function toMail(object $notifiable): MailMessage
    {
        $soldPriceFormatted = number_format($this->product->price, 0, ',', '.') . 'đ';
        $payoutAmount = $this->product->seller_payout_amount ?? round($this->product->price * (1 - ($this->product->commission_rate ?? 10) / 100));
        $payoutAmountFormatted = number_format((int) $payoutAmount, 0, ',', '.') . 'đ';

        return (new MailMessage)
            ->subject("[Badminton 2Hand] Tin vui! Cây vợt \"{$this->product->name}\" của bạn đã được bán")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Chúng tôi vui mừng thông báo cây vợt ký gửi **{$this->product->name}** (Mã SKU: {$this->product->sku}) của bạn đã được khách hàng đặt mua thành công!")
            ->line("• **Giá chốt bán trên sàn:** {$soldPriceFormatted}")
            ->line("• **Số tiền bạn thực nhận (sau trừ hoa hồng sàn):** {$payoutAmountFormatted}")
            ->line('Shop sẽ tiến hành chuyển tiền vào tài khoản ngân hàng nhận tiền bạn đã đăng ký sau khi đơn hàng giao thành công.')
            ->action('Xem thông tin nhận tiền', route('seller.payout.edit'))
            ->line('Cảm ơn bạn đã đồng hành và tin tưởng dịch vụ ký gửi vợt cầu lông cũ tại Badminton 2Hand!');
    }

    /**
     * Dữ liệu lưu trữ vào bảng notifications trong cơ sở dữ liệu
     */
    public function toDatabase(object $notifiable): array
    {
        $payoutAmount = $this->product->seller_payout_amount ?? round($this->product->price * (1 - ($this->product->commission_rate ?? 10) / 100));

        return [
            'type'                 => 'product_sold',
            'product_id'           => $this->product->id,
            'product_name'         => $this->product->name,
            'product_sku'          => $this->product->sku,
            'price'                => $this->product->price,
            'seller_payout_amount' => (int) $payoutAmount,
            'title'                => 'Vợt ký gửi đã được bán thành công!',
            'message'              => "Cây vợt \"{$this->product->name}\" đã được bán. Số tiền bạn thực nhận dự kiến là " . number_format((int) $payoutAmount, 0, ',', '.') . 'đ.',
            'url'                  => route('seller.payout.edit'),
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
