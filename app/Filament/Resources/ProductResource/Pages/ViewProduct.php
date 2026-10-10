<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Action Duyệt tin
            Actions\Action::make('approve')
                ->label('Duyệt tin này')
                ->icon('heroicon-m-check-badge')
                ->color('success')
                ->visible(fn () => $this->record->approval_status !== Product::APPROVAL_APPROVED)
                ->form([
                    Grid::make(2)->schema([
                        TextInput::make('price')
                            ->label('Giá niêm yết bán (VND)')
                            ->numeric()
                            ->required()
                            ->suffix('đ')
                            ->default(fn () => $this->record->price > 0 ? $this->record->price : ($this->record->seller_price ? (int)$this->record->seller_price : 0))
                            ->helperText('Giá niêm yết công khai trên website cho khách hàng đặt mua.'),

                        TextInput::make('commission_rate')
                            ->label('Tỷ lệ hoa hồng (%)')
                            ->numeric()
                            ->required()
                            ->suffix('%')
                            ->default(fn () => $this->record->commission_rate ?? 10)
                            ->helperText('Tỷ lệ hoa hồng sàn sẽ nhận.'),
                    ]),
                ])
                ->modalHeading('Duyệt tin bán vợt')
                ->modalDescription('Thiết lập giá bán và hoa hồng trước khi xuất bản tin.')
                ->action(function (array $data) {
                    $this->record->update([
                        'price'            => (int) $data['price'],
                        'commission_rate'  => (float) $data['commission_rate'],
                        'approval_status'  => Product::APPROVAL_APPROVED,
                        'rejection_reason' => null,
                        'reviewed_by'      => auth()->id(),
                        'reviewed_at'      => now(),
                    ]);

                    Notification::make()
                        ->title('Đã duyệt tin đăng thành công')
                        ->success()
                        ->send();

                    $this->fillForm();
                }),

            // Action Yêu cầu sửa
            Actions\Action::make('needs_changes')
                ->label('Yêu cầu sửa')
                ->icon('heroicon-m-pencil-square')
                ->color('warning')
                ->visible(fn () => in_array($this->record->approval_status, [Product::APPROVAL_PENDING, Product::APPROVAL_REJECTED]))
                ->form([
                    Textarea::make('rejection_reason')
                        ->label('Lý do yêu cầu sửa đổi')
                        ->placeholder('Nhập chi tiết các mục người bán cần bổ sung/chỉnh sửa...')
                        ->required()
                        ->rows(4),
                ])
                ->modalHeading('Yêu cầu người bán sửa đổi tin')
                ->action(function (array $data) {
                    $this->record->update([
                        'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
                        'rejection_reason' => $data['rejection_reason'],
                        'reviewed_by'      => auth()->id(),
                        'reviewed_at'      => now(),
                    ]);

                    Notification::make()
                        ->title('Đã gửi yêu cầu chỉnh sửa cho người bán')
                        ->warning()
                        ->send();

                    $this->fillForm();
                }),

            // Action Từ chối
            Actions\Action::make('reject')
                ->label('Từ chối')
                ->icon('heroicon-m-x-circle')
                ->color('danger')
                ->visible(fn () => in_array($this->record->approval_status, [Product::APPROVAL_PENDING, Product::APPROVAL_NEEDS_CHANGES]))
                ->form([
                    Textarea::make('rejection_reason')
                        ->label('Lý do từ chối')
                        ->placeholder('Nhập lý do không duyệt cây vợt này...')
                        ->required()
                        ->rows(4),
                ])
                ->modalHeading('Từ chối duyệt tin đăng')
                ->action(function (array $data) {
                    $this->record->update([
                        'approval_status'  => Product::APPROVAL_REJECTED,
                        'rejection_reason' => $data['rejection_reason'],
                        'reviewed_by'      => auth()->id(),
                        'reviewed_at'      => now(),
                    ]);

                    Notification::make()
                        ->title('Đã từ chối tin đăng')
                        ->danger()
                        ->send();

                    $this->fillForm();
                }),

            Actions\EditAction::make()
                ->label('Chỉnh sửa'),
        ];
    }
}
