<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PayoutResource\Pages;
use App\Models\SellerPayout;
use App\Models\User;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutResource extends Resource
{
    protected static ?string $model = SellerPayout::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Quản lý Cửa Hàng';

    protected static ?string $modelLabel = 'Khoản Chi Trả';

    protected static ?string $pluralModelLabel = 'Quản Lý Trả Tiền Người Bán';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('seller.name')
                    ->label('Người Bán')
                    ->description(fn (SellerPayout $record) => $record->seller?->phone ?? $record->seller?->email)
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('bank_account_info')
                    ->label('Tài Khoản Thụ Hưởng')
                    ->getStateUsing(function (SellerPayout $record) {
                        $acc = $record->seller?->payoutAccount;
                        if (!$acc) {
                            return 'Chưa cài đặt STK';
                        }
                        return "{$acc->bank_name}\nSTK: {$acc->account_number}\nChủ TK: {$acc->account_holder}";
                    })
                    ->wrap()
                    ->color(fn (SellerPayout $record) => $record->seller?->payoutAccount ? 'gray' : 'danger'),

                TextColumn::make('orderItem.order.order_code')
                    ->label('Mã Đơn')
                    ->searchable()
                    ->copyable()
                    ->color('primary')
                    ->weight('bold'),

                TextColumn::make('orderItem.product_name')
                    ->label('Cây Vợt')
                    ->limit(25)
                    ->tooltip(fn (SellerPayout $record) => $record->orderItem?->product_name),

                TextColumn::make('gross_amount')
                    ->label('Giá Bán')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.') . 'đ')
                    ->sortable(),

                TextColumn::make('commission_amount')
                    ->label('Hoa Hồng Sàn')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.') . 'đ')
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('payout_amount')
                    ->label('Thực Trả Người Bán')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.') . 'đ')
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Trạng Thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending'   => 'warning',
                        'payable'   => 'info',
                        'paid'      => 'success',
                        'cancelled' => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending'   => 'Chờ đủ ngày',
                        'payable'   => 'Chờ chuyển tiền',
                        'paid'      => 'Đã thanh toán',
                        'cancelled' => 'Đã hủy',
                        default     => $state,
                    }),

                TextColumn::make('payable_at')
                    ->label('Ngày Đến Hạn')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('paid_at')
                    ->label('Ngày Đã Trả')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('note')
                    ->label('Ghi Chú')
                    ->limit(20)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Ngày Tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái chi trả')
                    ->options([
                        'payable'   => 'Chờ chuyển tiền (Payable)',
                        'pending'   => 'Chờ hết hạn đổi trả (Pending)',
                        'paid'      => 'Đã thanh toán (Paid)',
                        'cancelled' => 'Đã hủy (Cancelled)',
                    ]),

                SelectFilter::make('seller_id')
                    ->label('Lọc theo người bán')
                    ->options(fn () => User::has('sellerProducts')->pluck('name', 'id')->toArray())
                    ->searchable(),
            ])
            ->headerActions([
                // Nút Export CSV danh sách chuyển khoản
                Action::make('export_csv')
                    ->label('Xuất CSV Danh Sách Chuyển Khoản')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->color('success')
                    ->action(function (): StreamedResponse {
                        $payouts = SellerPayout::where('status', SellerPayout::STATUS_PAYABLE)
                            ->with(['seller.payoutAccount', 'orderItem.order'])
                            ->orderBy('seller_id')
                            ->get();

                        $headers = [
                            'Content-Type'        => 'text/csv; charset=UTF-8',
                            'Content-Disposition' => 'attachment; filename="danh-sach-chuyen-khoan-' . now()->format('Ymd-His') . '.csv"',
                        ];

                        return response()->stream(function () use ($payouts) {
                            $handle = fopen('php://output', 'w');
                            // Ghi UTF-8 BOM để Excel hiển thị đúng dấu tiếng Việt
                            fputs($handle, "\xEF\xBB\xBF");
                            
                            fputcsv($handle, [
                                'STT',
                                'Người Bán',
                                'Số Điện Thoại',
                                'Email',
                                'Ngân Hàng',
                                'Số Tài Khoản',
                                'Chủ Tài Khoản',
                                'Số Tiền Cần Chuyển (VND)',
                                'Mã Đơn Hàng',
                                'Tên Cây Vợt',
                                'Ngày Hết Hạn Đổi Trả',
                                'Ghi Chú',
                            ]);

                            $stt = 1;
                            foreach ($payouts as $p) {
                                $account = $p->seller?->payoutAccount;
                                fputcsv($handle, [
                                    $stt++,
                                    $p->seller?->name ?? 'N/A',
                                    $p->seller?->phone ?? 'N/A',
                                    $p->seller?->email ?? 'N/A',
                                    $account?->bank_name ?? 'Chưa cập nhật',
                                    $account?->account_number ?? 'Chưa cập nhật',
                                    $account?->account_holder ?? 'Chưa cập nhật',
                                    (int) $p->payout_amount,
                                    $p->orderItem?->order?->order_code ?? 'N/A',
                                    $p->orderItem?->product_name ?? 'N/A',
                                    $p->payable_at?->format('d/m/Y H:i') ?? '',
                                    $p->note ?? '',
                                ]);
                            }

                            fclose($handle);
                        }, 200, $headers);
                    }),
            ])
            ->actions([
                // Nút Đánh dấu đã trả: nhập mã giao dịch/ghi chú
                Action::make('mark_as_paid')
                    ->label('Đánh dấu đã trả')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->visible(fn (SellerPayout $record) => in_array($record->status, [SellerPayout::STATUS_PAYABLE, SellerPayout::STATUS_PENDING]))
                    ->form([
                        TextInput::make('transaction_code')
                            ->label('Mã giao dịch ngân hàng / Mã tham chiếu')
                            ->placeholder('Ví dụ: FT262849182374')
                            ->required(),

                        Textarea::make('note')
                            ->label('Ghi chú chuyển khoản')
                            ->placeholder('Nhập ghi chú thêm nếu có...'),
                    ])
                    ->modalHeading('Xác nhận đã chuyển khoản cho người bán')
                    ->modalDescription('Cập nhật trạng thái sang "Đã thanh toán" và lưu lại mã giao dịch ngân hàng làm bằng chứng đối soát.')
                    ->action(function (SellerPayout $record, array $data) {
                        $noteText = 'Mã GD: ' . trim($data['transaction_code']);
                        if (!empty($data['note'])) {
                            $noteText .= ' - ' . trim($data['note']);
                        }

                        $record->markAsPaid($noteText);

                        Notification::make()
                            ->title('Đã đánh dấu thanh toán thành công cho người bán')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayouts::route('/'),
        ];
    }
}
