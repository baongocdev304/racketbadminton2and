<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Quản lý Cửa Hàng';

    protected static ?string $modelLabel = 'Đơn Hàng';

    protected static ?string $pluralModelLabel = 'Quản Lý Đơn Hàng';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // THÔNG TIN KHÁCH HÀNG & GIAO HÀNG
                Section::make('Thông Tin Người Nhận & Giao Hàng')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('order_code')
                                ->label('Mã đơn hàng')
                                ->disabled()
                                ->required(),

                            TextInput::make('customer_name')
                                ->label('Họ tên khách hàng')
                                ->required(),

                            TextInput::make('customer_phone')
                                ->label('Số điện thoại')
                                ->tel()
                                ->required(),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('customer_email')
                                ->label('Email liên hệ')
                                ->email(),

                            TextInput::make('shipping_address')
                                ->label('Địa chỉ giao hàng')
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            TextInput::make('shipping_city')->label('Tỉnh / Thành phố'),
                            TextInput::make('shipping_district')->label('Quận / Huyện'),
                            TextInput::make('shipping_ward')->label('Phường / Xã'),
                        ]),

                        Textarea::make('note')
                            ->label('Ghi chú của khách')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                // DANH SÁCH VỢT 2HAND ĐƯỢC ĐẶT MUA KÈM THÔNG TIN NGƯỜI BÁN & HOA HỒNG
                Section::make('Chi Tiết Sản Phẩm & Trả Tiền Người Bán Ký Gửi')
                    ->description('Thông tin từng cây vợt, hoa hồng sàn, số tiền phải trả người bán và trạng thái thanh toán')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->schema([
                                Forms\Components\Hidden::make('product_id'),

                                Grid::make(4)->schema([
                                    TextInput::make('product_name')
                                        ->label('Tên sản phẩm')
                                        ->disabled()
                                        ->columnSpan(2),

                                    TextInput::make('product_sku')
                                        ->label('Mã SKU')
                                        ->disabled()
                                        ->columnSpan(1),

                                    TextInput::make('price')
                                        ->label('Giá chốt (VND)')
                                        ->numeric()
                                        ->disabled()
                                        ->formatStateUsing(fn ($state) => number_format((int)$state, 0, ',', '.') . 'đ')
                                        ->columnSpan(1),
                                ]),

                                Grid::make(4)->schema([
                                    TextInput::make('seller_info')
                                        ->label('Người bán')
                                        ->disabled()
                                        ->columnSpan(1),

                                    TextInput::make('commission_info')
                                        ->label('Tiền hoa hồng')
                                        ->disabled()
                                        ->columnSpan(1),

                                    TextInput::make('seller_payout_info')
                                        ->label('Tiền phải trả người bán')
                                        ->disabled()
                                        ->columnSpan(1),

                                    Select::make('seller_payout_status')
                                        ->label('Trạng thái trả tiền người bán')
                                        ->options([
                                            'unpaid'         => 'Chưa trả tiền người bán',
                                            'paid'           => 'Đã trả tiền cho người bán',
                                            'not_applicable' => 'Không áp dụng (Shop)',
                                        ])
                                        ->default('unpaid')
                                        ->suffixAction(
                                            Forms\Components\Actions\Action::make('markAsPaid')
                                                ->icon('heroicon-m-check-badge')
                                                ->color('success')
                                                ->tooltip('Đánh dấu: Đã trả tiền cho người bán')
                                                ->action(function (Forms\Set $set) {
                                                    $set('seller_payout_status', 'paid');
                                                    Notification::make()->title('Đã chọn: Đã trả tiền cho người bán')->success()->send();
                                                })
                                        )
                                        ->columnSpan(1),
                                ]),
                            ])
                            ->addable(false)
                            ->deletable(false)
                            ->columnSpanFull(),
                    ]),

                // TÀI CHÍNH & TRẠNG THÁI
                Section::make('Thanh Toán & Trạng Thái Xử Lý')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('total_amount')
                                ->label('Tổng tiền hàng (VND)')
                                ->numeric()
                                ->disabled()
                                ->formatStateUsing(fn ($state) => number_format((int)$state, 0, ',', '.') . 'đ'),

                            TextInput::make('shipping_fee')
                                ->label('Phí vận chuyển (VND)')
                                ->numeric()
                                ->default(0),
                        ]),

                        Grid::make(3)->schema([
                            Select::make('payment_method')
                                ->label('Phương thức thanh toán')
                                ->options([
                                    'cod'     => 'Thanh toán khi nhận hàng (COD)',
                                    'banking' => 'Chuyển khoản ngân hàng (QR Code)',
                                    'vnpay'   => 'Cổng thanh toán VNPay',
                                ])
                                ->required(),

                            Select::make('payment_status')
                                ->label('Trạng thái thanh toán')
                                ->options([
                                    'unpaid'   => 'Chưa thanh toán',
                                    'paid'     => 'Đã thanh toán',
                                    'refunded' => 'Đã hoàn tiền',
                                ])
                                ->required(),

                            Select::make('status')
                                ->label('Trạng thái đơn hàng')
                                ->options([
                                    'pending'          => 'Chờ xử lý (Pending)',
                                    'confirmed'        => 'Đã xác nhận (Confirmed)',
                                    'seller_shipping'  => 'Chờ người bán gửi về shop (Seller Shipping)',
                                    'received_at_shop' => 'Shop đã nhận hàng (Received at Shop)',
                                    'inspected'        => 'Đã kiểm định đạt chuẩn (Inspected)',
                                    'shipping'         => 'Đang giao hàng (Shipping)',
                                    'completed'        => 'Hoàn tất (Completed)',
                                    'cancelled'        => 'Đã hủy (Cancelled)',
                                    'returned'         => 'Đã trả hàng / Đổi trả (Returned)',
                                ])
                                ->required(),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_code')
                    ->label('Mã Đơn')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('customer_name')
                    ->label('Khách hàng')
                    ->searchable(),

                TextColumn::make('customer_phone')
                    ->label('Số điện thoại')
                    ->searchable(),

                TextColumn::make('total_amount')
                    ->label('Tổng tiền')
                    ->formatStateUsing(fn ($state) => number_format((int)$state, 0, ',', '.') . 'đ')
                    ->weight('bold')
                    ->color('danger')
                    ->sortable(),

                // CỘT TÌNH TRẠNG TRẢ TIỀN CHO NGƯỜI BÁN KÝ GỬI
                TextColumn::make('payout_summary')
                    ->label('Tiền người bán')
                    ->badge()
                    ->getStateUsing(function (Order $record) {
                        if (!$record->hasConsignmentItems()) {
                            return 'shop';
                        }
                        $hasUnpaid = $record->items->contains(fn ($item) => $item->isConsignment() && $item->seller_payout_status !== 'paid');
                        return $hasUnpaid ? 'unpaid' : 'paid';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid'   => 'success',
                        'unpaid' => 'warning',
                        default  => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid'   => 'Đã trả người bán',
                        'unpaid' => 'Chưa trả người bán',
                        default  => 'Hàng của Shop',
                    }),

                TextColumn::make('payment_status')
                    ->label('Thanh toán')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid'     => 'success',
                        'unpaid'   => 'warning',
                        'refunded' => 'danger',
                        default    => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid'     => 'Đã thanh toán',
                        'unpaid'   => 'Chưa trả tiền',
                        'refunded' => 'Đã hoàn tiền',
                        default    => $state,
                    }),

                TextColumn::make('status')
                    ->label('Trạng thái đơn')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending'          => 'warning',
                        'confirmed'        => 'info',
                        'seller_shipping'  => 'gray',
                        'received_at_shop' => 'warning',
                        'inspected'        => 'info',
                        'shipping'         => 'primary',
                        'completed'        => 'success',
                        'cancelled'        => 'danger',
                        'returned'         => 'danger',
                        default            => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending'          => 'Chờ xử lý',
                        'confirmed'        => 'Đã xác nhận',
                        'seller_shipping'  => 'Chờ gửi về shop',
                        'received_at_shop' => 'Shop đã nhận',
                        'inspected'        => 'Đã kiểm hàng',
                        'shipping'         => 'Đang giao',
                        'completed'        => 'Hoàn tất',
                        'cancelled'        => 'Đã hủy',
                        'returned'         => 'Đã đổi trả',
                        default            => $state,
                    }),

                TextColumn::make('created_at')
                    ->label('Thời gian đặt')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái đơn hàng')
                    ->options([
                        'pending'          => 'Chờ xử lý',
                        'confirmed'        => 'Đã xác nhận',
                        'seller_shipping'  => 'Chờ gửi về shop',
                        'received_at_shop' => 'Shop đã nhận',
                        'inspected'        => 'Đã kiểm hàng',
                        'shipping'         => 'Đang giao',
                        'completed'        => 'Hoàn tất',
                        'cancelled'        => 'Đã hủy',
                        'returned'         => 'Đã đổi trả',
                    ]),

                SelectFilter::make('payment_status')
                    ->label('Trạng thái thanh toán')
                    ->options([
                        'unpaid'   => 'Chưa thanh toán',
                        'paid'     => 'Đã thanh toán',
                        'refunded' => 'Đã hoàn tiền',
                    ]),
            ])
            ->actions([
                // Nút Đánh dấu đã trả tiền cho người bán
                Action::make('mark_seller_paid')
                    ->label('Đã trả tiền người bán')
                    ->icon('heroicon-m-banknotes')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->items->contains(fn ($item) => $item->isConsignment() && $item->seller_payout_status !== 'paid'))
                    ->requiresConfirmation()
                    ->modalHeading('Thanh toán tiền cho người bán ký gửi')
                    ->modalDescription('Xác nhận đã chuyển trả tiền bán vợt cho chủ sở hữu ký gửi? Trạng thái sẽ được đổi thành "Đã trả tiền cho người bán".')
                    ->action(function (Order $record) {
                        $record->markAllConsignmentItemsPaid();
                        Notification::make()->title('Đã đánh dấu trả tiền cho người bán thành công')->success()->send();
                    }),

                // 1. Chuyển trạng thái: Pending -> Confirmed
                Action::make('confirm')
                    ->label('Xác nhận')
                    ->icon('heroicon-m-check')
                    ->color('info')
                    ->visible(fn (Order $record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Xác nhận đơn hàng')
                    ->modalDescription('Bạn có chắc chắn muốn xác nhận đơn hàng này?')
                    ->action(function (Order $record) {
                        $record->update(['status' => 'confirmed']);
                        Notification::make()->title('Đã xác nhận đơn hàng thành công')->success()->send();
                    }),

                // 2. Với hàng ký gửi: Confirmed -> Seller Shipping (Chờ người bán gửi về shop)
                Action::make('request_seller_ship')
                    ->label('Chờ người bán gửi')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('warning')
                    ->visible(fn (Order $record) => $record->status === 'confirmed' && $record->hasConsignmentItems())
                    ->requiresConfirmation()
                    ->modalHeading('Chờ người bán gửi vợt về shop')
                    ->modalDescription('Chuyển trạng thái đơn sang "Chờ người bán gửi vợt về shop" để kiểm tra trước khi gửi khách?')
                    ->action(function (Order $record) {
                        $record->update(['status' => 'seller_shipping']);
                        Notification::make()->title('Đã chuyển trạng thái: Chờ người bán gửi vợt về shop')->info()->send();
                    }),

                // 3. Với hàng ký gửi: Seller Shipping -> Received At Shop (Shop đã nhận vợt)
                Action::make('receive_at_shop')
                    ->label('Shop đã nhận hàng')
                    ->icon('heroicon-m-building-storefront')
                    ->color('warning')
                    ->visible(fn (Order $record) => in_array($record->status, ['confirmed', 'seller_shipping']) && $record->hasConsignmentItems())
                    ->requiresConfirmation()
                    ->modalHeading('Shop đã nhận được vợt từ người bán')
                    ->modalDescription('Xác nhận shop đã nhận được kiện hàng từ người bán ký gửi để tiến hành kiểm định?')
                    ->action(function (Order $record) {
                        $record->update(['status' => 'received_at_shop']);
                        Notification::make()->title('Đã xác nhận: Vợt đã về đến shop')->success()->send();
                    }),

                // 4. Với hàng ký gửi: Received At Shop -> Inspected (Kiểm hàng đạt chuẩn)
                Action::make('pass_inspection')
                    ->label('Kiểm hàng đạt')
                    ->icon('heroicon-m-shield-check')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->status === 'received_at_shop' && $record->hasConsignmentItems())
                    ->requiresConfirmation()
                    ->modalHeading('Xác nhận kiểm tra hàng đạt chuẩn')
                    ->modalDescription('Xác nhận cây vợt đúng mô tả, phôi carbon nguyên zin, không nứt gãy và đủ điều kiện giao khách?')
                    ->action(function (Order $record) {
                        $record->update(['status' => 'inspected']);
                        Notification::make()->title('Đã kiểm định: Vợt đạt chuẩn chất lượng')->success()->send();
                    }),

                // 5. Với hàng ký gửi: Kiểm hàng KHÔNG đạt (hàng giả / sai mô tả) -> Hủy đơn, gỡ vợt khỏi web, hoàn tiền người mua
                Action::make('fail_inspection')
                    ->label('Kiểm hàng không đạt')
                    ->icon('heroicon-m-exclamation-triangle')
                    ->color('danger')
                    ->visible(fn (Order $record) => in_array($record->status, ['seller_shipping', 'received_at_shop']) && $record->hasConsignmentItems())
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Lý do kiểm định không đạt (Hàng giả / Sai mô tả / Nứt gãy...)')
                            ->required()
                            ->placeholder('Ví dụ: Vợt có vết nứt ngầm không đúng mô tả, hoặc phát hiện hàng fake...'),
                    ])
                    ->modalHeading('Kiểm định không đạt - Hủy đơn & Gỡ vợt')
                    ->modalDescription('Hành động này sẽ: HỦY ĐƠN HÀNG, HOÀN TIỀN cho người mua và GỠ CÂY VỢT khỏi sàn (chuyển sang rejected với lý do).')
                    ->action(function (Order $record, array $data) {
                        $record->failInspection($data['rejection_reason']);
                        Notification::make()->title('Đã hủy đơn, hoàn tiền khách và từ chối tin đăng vợt')->warning()->send();
                    }),

                // 6. Chuyển trạng thái: Giao hàng cho khách (Shipping)
                // Hàng của shop: đi từ confirmed -> shipping (bỏ qua seller_shipping, received_at_shop, inspected)
                // Hàng ký gửi: đi từ inspected -> shipping
                Action::make('ship')
                    ->label('Giao cho khách')
                    ->icon('heroicon-m-truck')
                    ->color('primary')
                    ->visible(fn (Order $record) => 
                        ($record->isShopOnly() && $record->status === 'confirmed') || 
                        ($record->hasConsignmentItems() && $record->status === 'inspected')
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Bắt đầu giao hàng cho khách')
                    ->modalDescription('Chuyển đơn hàng sang trạng thái "Đang giao hàng"?')
                    ->action(function (Order $record) {
                        $record->update(['status' => 'shipping']);
                        Notification::make()->title('Đơn hàng đã được chuyển cho đơn vị vận chuyển')->success()->send();
                    }),

                // 7. Chuyển trạng thái: Shipping -> Completed
                Action::make('complete')
                    ->label('Hoàn tất')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->status === 'shipping')
                    ->requiresConfirmation()
                    ->modalHeading('Hoàn tất giao hàng')
                    ->modalDescription('Khách hàng đã nhận được vợt và thanh toán đủ tiền? Đơn sẽ chuyển sang Hoàn tất và tạo payout chờ chi trả.')
                    ->action(function (Order $record) {
                        $record->update([
                            'status'         => 'completed',
                            'payment_status' => 'paid',
                        ]);

                        foreach ($record->items as $item) {
                            $item->product?->update(['status' => 'sold']);
                        }

                        Notification::make()->title('Đơn hàng đã hoàn tất thành công. Khoản thanh toán ký gửi đã được tạo.')->success()->send();
                    }),

                // 8. Đổi trả hàng (Returned): Khách trả hàng trong thời hạn đổi trả
                Action::make('return_order')
                    ->label('Đổi trả hàng')
                    ->icon('heroicon-m-arrow-path-rounded-square')
                    ->color('danger')
                    ->visible(fn (Order $record) => $record->status === 'completed')
                    ->requiresConfirmation()
                    ->modalHeading('Xác nhận đổi trả hàng')
                    ->modalDescription('Đơn hàng chuyển sang "Đã trả hàng": các khoản payout liên quan sẽ bị HỦY và cây vợt sẽ trở về trạng thái "available" (có thể bán lại).')
                    ->action(function (Order $record) {
                        $record->update([
                            'status'         => 'returned',
                            'payment_status' => 'refunded',
                        ]);
                        Notification::make()->title('Đã ghi nhận đổi trả hàng thành công. Vợt đã mở lại trạng thái available và hủy payout.')->warning()->send();
                    }),

                // 9. Hủy đơn hàng: Pending/Confirmed/Seller_shipping -> Cancelled
                Action::make('cancel')
                    ->label('Hủy đơn')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->visible(fn (Order $record) => in_array($record->status, ['pending', 'confirmed', 'seller_shipping']))
                    ->requiresConfirmation()
                    ->modalHeading('Hủy đơn hàng')
                    ->modalDescription('Cảnh báo: Hủy đơn sẽ mở khóa lại cây vợt 2hand sang trạng thái Có sẵn (available) để khách khác có thể đặt mua.')
                    ->action(function (Order $record) {
                        $record->update(['status' => 'cancelled']);

                        // Nhả lại cây vợt 2hand sang 'available'
                        foreach ($record->items as $item) {
                            Product::where('id', $item->product_id)->update(['status' => 'available']);
                        }

                        Notification::make()->title('Đã hủy đơn hàng và hoàn trả vợt về kho')->warning()->send();
                    }),

                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit'   => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
