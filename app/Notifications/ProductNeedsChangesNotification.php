<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductNeedsChangesNotification extends Notification implements ShouldQueue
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
     * Nội dung email thông báo cần chỉnh sửa tin
     */
    public function toMail(object $notifiable): MailMessage
    {
        $reason = $this->product->rejection_reason ?: 'Vui lòng kiểm tra lại thông tin và ảnh chụp cây vợt.';

        return (new MailMessage)
            ->subject("[Badminton 2Hand] Yêu cầu chỉnh sửa tin đăng \"{$this->product->name}\"")
            ->greeting("Xin chào {$notifiable->name},")
            ->line("Cây vợt **{$this->product->name}** (Mã SKU: {$this->product->sku}) của bạn cần bổ sung hoặc chỉnh sửa thông tin trước khi có thể xuất bản.")
            ->line("• **Lý do từ quản trị viên:**")
            ->line("> {$reason}")
            ->action('Chỉnh sửa tin đăng ngay', route('seller.products.edit', $this->product->id))
            ->line('Sau khi bạn cập nhật lại, tin đăng sẽ tự động được gửi lại vào danh sách chờ duyệt của chúng tôi.');
    }

    /**
     * Dữ liệu lưu trữ vào bảng notifications trong cơ sở dữ liệu
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type'             => 'product_needs_changes',
            'product_id'       => $this->product->id,
            'product_name'     => $this->product->name,
            'product_sku'      => $this->product->sku,
            'rejection_reason' => $this->product->rejection_reason,
            'title'            => 'Yêu cầu chỉnh sửa tin đăng',
            'message'          => "Cây vợt \"{$this->product->name}\" cần được sửa đổi. Lý do: {$this->product->rejection_reason}",
            'url'              => route('seller.products.edit', $this->product->id),
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
