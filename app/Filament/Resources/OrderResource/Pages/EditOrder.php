<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\OrderItem;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('mark_seller_paid')
                ->label('Đã trả tiền cho người bán')
                ->icon('heroicon-m-banknotes')
                ->color('success')
                ->visible(fn () => $this->record->items->contains(fn (OrderItem $item) => $item->isConsignment() && $item->seller_payout_status !== 'paid'))
                ->requiresConfirmation()
                ->modalHeading('Xác nhận đã chuyển tiền cho người bán')
                ->modalDescription('Đánh dấu các món hàng ký gửi trong đơn này đã được chuyển trả tiền cho người bán?')
                ->action(function () {
                    $this->record->markAllConsignmentItemsPaid();
                    Notification::make()->title('Đã đánh dấu trả tiền cho người bán thành công')->success()->send();
                    $this->fillForm();
                }),

            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
