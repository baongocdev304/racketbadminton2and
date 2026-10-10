<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductApprovedNotification extends Notification implements ShouldQueue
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
     * Nội dung email thông báo tin đăng được duyệt
     */
    public function toMail(object $notifiable): MailMessage
    {
        $listingPriceFormatted = number_format($this->product->price, 0, ',', '.') . 'đ';
        $commissionRate = $this->product->commission_rate ?? 10.0;

        return (new MailMessage)
            ->subject("[Badminton 2Hand] Tin đăng \"{$this->product->name}\" đã được phê duyệt!")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Tin đăng bán cây vợt **{$this->product->name}** (Mã SKU: {$this->product->sku}) của bạn đã được quản trị viên duyệt thành công.")
            ->line("• **Giá bán niêm yết trên sàn:** {$listingPriceFormatted}")
            ->line("• **Tỷ lệ hoa hồng sàn:** {$commissionRate}%")
            ->action('Xem cây vợt trên cửa hàng', route('products.show', $this->product->slug))
            ->line('Cây vợt hiện đã sẵn sàng để khách hàng đặt mua. Cảm ơn bạn đã tin tưởng dịch vụ ký gửi của chúng tôi!');
    }

    /**
     * Dữ liệu lưu trữ vào bảng notifications trong cơ sở dữ liệu
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type'            => 'product_approved',
            'product_id'      => $this->product->id,
            'product_name'    => $this->product->name,
            'product_sku'     => $this->product->sku,
            'price'           => $this->product->price,
            'commission_rate' => $this->product->commission_rate,
            'title'           => 'Tin đăng đã được duyệt thành công',
            'message'         => "Cây vợt \"{$this->product->name}\" của bạn đã được xuất bản lên sàn với giá niêm yết " . number_format($this->product->price, 0, ',', '.') . 'đ.',
            'url'             => route('products.show', $this->product->slug),
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
