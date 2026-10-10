<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductRejectedNotification extends Notification implements ShouldQueue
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
     * Nội dung email thông báo tin đăng bị từ chối
     */
    public function toMail(object $notifiable): MailMessage
    {
        $reason = $this->product->rejection_reason ?: 'Không đáp ứng tiêu chuẩn chất lượng ký gửi của cửa hàng.';

        return (new MailMessage)
            ->subject("[Badminton 2Hand] Tin đăng \"{$this->product->name}\" đã bị từ chối")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Rất tiếc, cây vợt **{$this->product->name}** (Mã SKU: {$this->product->sku}) của bạn không đủ điều kiện ký gửi và đã bị từ chối.")
            ->line("• **Lý do từ chối:**")
            ->line("> {$reason}")
            ->action('Xem danh sách tin đăng của bạn', route('seller.products.index'))
            ->line('Nếu bạn có bất kỳ thắc mắc nào, vui lòng liên hệ với đội ngũ hỗ trợ của Badminton 2Hand.');
    }

    /**
     * Dữ liệu lưu trữ vào bảng notifications trong cơ sở dữ liệu
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type'             => 'product_rejected',
            'product_id'       => $this->product->id,
            'product_name'     => $this->product->name,
            'product_sku'      => $this->product->sku,
            'rejection_reason' => $this->product->rejection_reason,
            'title'            => 'Tin đăng bị từ chối',
            'message'          => "Cây vợt \"{$this->product->name}\" đã bị từ chối duyệt. Lý do: {$this->product->rejection_reason}",
            'url'              => route('seller.products.index'),
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
