<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Infolists\Components\Grid as InfoGrid;
use Filament\Infolists\Components\Section as InfoSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Quản lý Cửa Hàng';

    protected static ?string $modelLabel = 'Vợt Cầu Lông';

    protected static ?string $pluralModelLabel = 'Danh Sách Vợt 2Hand';

    protected static ?int $navigationSort = 1;

    /**
     * Badge hiển thị số lượng tin chờ duyệt trên menu điều hướng bên trái
     */
    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('approval_status', Product::APPROVAL_PENDING)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // SECTION 1: THÔNG TIN CHUNG
                Section::make('Thông Tin Chung')
                    ->description('Tên vợt, mã SKU định danh độc bản, thương hiệu và danh mục')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('name')
                                ->label('Tên cây vợt')
                                ->placeholder('VD: Vợt Cầu Lông Yonex Astrox 88D Pro')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Set $set, ?string $state, ?string $operation) {
                                    if ($operation === 'create' && filled($state)) {
                                        $set('slug', Str::slug($state) . '-' . strtolower(Str::random(4)));
                                    }
                                })
                                ->columnSpan(2),

                            TextInput::make('sku')
                                ->label('Mã định danh SKU (Độc bản)')
                                ->default(fn () => '2H-' . strtoupper(Str::random(6)))
                                ->unique(Product::class, 'sku', ignoreRecord: true)
                                ->required()
                                ->columnSpan(1),
                        ]),

                        Grid::make(3)->schema([
                            TextInput::make('slug')
                                ->label('Đường dẫn URL (Slug)')
                                ->required()
                                ->unique(Product::class, 'slug', ignoreRecord: true)
                                ->columnSpan(1),

                            Select::make('brand_id')
                                ->label('Thương hiệu')
                                ->relationship('brand', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->columnSpan(1),

                            Select::make('category_id')
                                ->label('Danh mục')
                                ->relationship('category', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->columnSpan(1),
                        ]),

                        RichEditor::make('description')
                            ->label('Bài viết mô tả chi tiết & Cảm nhận thực tế')
                            ->placeholder('Mô tả lối chơi, cảm giác cầm, công nghệ nổi bật...')
                            ->columnSpanFull(),
                    ]),

                // SECTION: KÝ GỬI & DUYỆT TIN
                Section::make('Ký Gửi & Quản Lý Kiểm Duyệt')
                    ->description('Thông tin người bán ký gửi, trạng thái kiểm duyệt và hoa hồng sàn')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('seller_id')
                                ->label('Người bán (Ký gửi)')
                                ->relationship('seller', 'name')
                                ->searchable()
                                ->preload()
                                ->placeholder('Hàng của Shop (Không ký gửi)'),

                            Select::make('approval_status')
                                ->label('Trạng thái kiểm duyệt')
                                ->options(Product::APPROVAL_STATUSES)
                                ->default(Product::APPROVAL_APPROVED)
                                ->required(),

                            TextInput::make('commission_rate')
                                ->label('Tỷ lệ hoa hồng (%)')
                                ->numeric()
                                ->default(10)
                                ->suffix('%'),
                        ]),

                        Grid::make(2)->schema([
                            TextInput::make('seller_price')
                                ->label('Giá người bán mong muốn (VND)')
                                ->numeric()
                                ->suffix('đ'),

                            Textarea::make('rejection_reason')
                                ->label('Lý do yêu cầu sửa / Từ chối')
                                ->rows(2),
                        ]),
                    ]),

                // SECTION 2: THÔNG SỐ KỸ THUẬT
                Section::make('Thông Số Kỹ Thuật Chuyên Sâu')
                    ->description('Trọng lượng, độ cứng đũa, chu vi cán và sức căng của vợt')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('weight_class')
                                ->label('Trọng lượng')
                                ->options([
                                    '2U' => '2U (90 - 94g)',
                                    '3U' => '3U (85 - 89g)',
                                    '4U' => '4U (80 - 84g)',
                                    '5U' => '5U (75 - 79g)',
                                ])
                                ->default('4U')
                                ->required(),

                            Select::make('grip_size')
                                ->label('Chu vi cán cầm')
                                ->options([
                                    'G3' => 'G3 (Chu vi lớn)',
                                    'G4' => 'G4',
                                    'G5' => 'G5 (Chuẩn phổ biến nhất)',
                                    'G6' => 'G6 (Cán nhỏ cho tay bé)',
                                ])
                                ->default('G5')
                                ->required(),

                            TextInput::make('balance')
                                ->label('Điểm cân bằng')
                                ->placeholder('VD: Nặng đầu (~305mm)')
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            Select::make('flex')
                                ->label('Độ cứng đũa')
                                ->options([
                                    'Siêu cứng (Extra Stiff)'   => 'Siêu cứng (Extra Stiff)',
                                    'Cứng (Stiff)'             => 'Cứng (Stiff)',
                                    'Cứng vừa (Medium Stiff)'  => 'Cứng vừa (Medium Stiff)',
                                    'Trung bình (Medium)'      => 'Trung bình (Medium)',
                                    'Dẻo (Flexible)'           => 'Dẻo (Flexible)',
                                ])
                                ->default('Cứng (Stiff)')
                                ->required(),

                            TextInput::make('max_tension_lbs')
                                ->label('Mức căng tối đa')
                                ->numeric()
                                ->suffix('LBS (~kg)')
                                ->default(28)
                                ->required(),

                            TextInput::make('year')
                                ->label('Năm sản xuất / Ra mắt')
                                ->numeric()
                                ->default(date('Y')),
                        ]),

                        KeyValue::make('specifications')
                            ->label('Thông số mở rộng (Nếu có)')
                            ->keyLabel('Tên thuộc tính')
                            ->valueLabel('Giá trị')
                            ->reorderable()
                            ->columnSpanFull(),
                    ]),

                // SECTION 3: TÌNH TRẠNG 2HAND (ĐẶC THÙ HÀNG CŨ)
                Section::make('Tình Trạng Vợt 2Hand (Hàng Độc Bản)')
                    ->description('Đánh giá phân hạng, độ mới % và chi tiết vết xước thực tế')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('condition_grade')
                                ->label('Phân hạng chất lượng')
                                ->options([
                                    'A' => 'Hạng A: Siêu lướt (95% - 99%)',
                                    'B' => 'Hạng B: Đẹp keng (88% - 94%)',
                                    'C' => 'Hạng C: Vết xước chiến đấu (80% - 87%)',
                                ])
                                ->required()
                                ->native(false),

                            TextInput::make('condition_percent')
                                ->label('Độ mới thực tế (%)')
                                ->numeric()
                                ->minValue(50)
                                ->maxValue(100)
                                ->suffix('%')
                                ->required(),

                            Select::make('status')
                                ->label('Trạng thái sản phẩm')
                                ->options([
                                    'available' => 'Còn hàng (Available)',
                                    'reserved'  => 'Đang giữ hàng (Reserved)',
                                    'sold'      => 'Đã bán (Sold)',
                                ])
                                ->default('available')
                                ->required()
                                ->native(false),
                        ]),

                        Toggle::make('is_clearance')
                            ->label('Đánh dấu: Hàng xả kho giá sốc (Clearance Sale)')
                            ->default(false),

                        Textarea::make('condition_note')
                            ->label('Ghi chú tình trạng thực tế chi tiết')
                            ->placeholder('VD: Xước nhẹ góc 11h do cọ thảm, gen zin 100% chưa lún, cam kết khung nguyên thủy không nứt hàn nhiệt...')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                    ]),

                // SECTION 4: GIÁ BÁN & KHUYẾN MÃI
                Section::make('Giá Bán (VND)')
                    ->description('Thiết lập giá bán thực tế và giá tham chiếu so sánh')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('price')
                                ->label('Giá bán thực tế (VND)')
                                ->numeric()
                                ->suffix('đ')
                                ->helperText('Mỗi cây vợt là độc bản, khi khách đặt hàng sẽ giữ hoặc chốt bán cây này.')
                                ->required(),

                            TextInput::make('original_price')
                                ->label('Giá niêm yết tham chiếu (VND)')
                                ->numeric()
                                ->suffix('đ')
                                ->helperText('Giá vợt mới trên thị trường để hệ thống tự động tính % tiết kiệm cho khách.'),
                        ]),
                    ]),

                // SECTION 5: UPLOAD NHIỀU ẢNH CÓ SẮP XẾP
                Section::make('Hình Ảnh Thực Tế Của Cây Vợt')
                    ->description('Tải lên nhiều ảnh chụp thật mọi góc cạnh (khung, chụp mũ, cán cầm, tem chính hãng) và kéo thả sắp xếp')
                    ->schema([
                        Repeater::make('images')
                            ->relationship('images')
                            ->label('Danh sách ảnh chụp thực tế')
                            ->schema([
                                FileUpload::make('image_path')
                                    ->label('Tệp ảnh chụp')
                                    ->image()
                                    ->directory('products')
                                    ->imageEditor()
                                    ->required(),

                                TextInput::make('alt_text')
                                    ->label('Mô tả ảnh (SEO / Chú thích)')
                                    ->placeholder('VD: Cận cảnh vết xước vành góc 2h'),

                                Toggle::make('is_primary')
                                    ->label('Ảnh đại diện chính')
                                    ->default(false),

                                TextInput::make('sort_order')
                                    ->label('Thứ tự hiển thị')
                                    ->numeric()
                                    ->default(1),
                            ])
                            ->orderColumn('sort_order')
                            ->defaultItems(1)
                            ->collapsible()
                            ->grid(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Trang xem chi tiết tin: hiển thị gallery ảnh lớn và thông tin người bán để dễ kiểm tra
     */
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                // SECTION 1: THÔNG TIN NGƯỜI BÁN
                InfoSection::make('Thông Tin Người Bán (Ký Gửi)')
                    ->description('Chủ sở hữu tin đăng và tài khoản ngân hàng nhận tiền')
                    ->icon('heroicon-o-user-circle')
                    ->schema([
                        InfoGrid::make(3)->schema([
                            TextEntry::make('seller.name')
                                ->label('Họ và tên người bán')
                                ->default('Hàng của shop (Tự nhập bán)')
                                ->weight('bold'),

                            TextEntry::make('seller.email')
                                ->label('Email liên hệ')
                                ->default('—'),

                            TextEntry::make('seller.phone')
                                ->label('Số điện thoại')
                                ->default('—'),
                        ]),

                        InfoGrid::make(3)->schema([
                            TextEntry::make('submitted_at')
                                ->label('Thời điểm gửi tin')
                                ->dateTime('d/m/Y H:i')
                                ->placeholder('—'),

                            TextEntry::make('seller_price')
                                ->label('Giá người bán mong muốn')
                                ->formatStateUsing(fn ($state) => $state ? number_format((int)$state, 0, ',', '.') . 'đ' : '—')
                                ->weight('bold')
                                ->color('primary'),

                            TextEntry::make('seller_payout_account_info')
                                ->label('Tài khoản ngân hàng nhận tiền')
                                ->weight('bold')
                                ->color('success'),
                        ]),
                    ]),

                // SECTION 2: THÔNG TIN CÂY VỢT & KIỂM DUYỆT
                InfoSection::make('Thông Tin Cây Vợt & Trạng Thái Phê Duyệt')
                    ->description('Chi tiết thông số kỹ thuật, đánh giá ngoại hình và kết quả xét duyệt')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->schema([
                        InfoGrid::make(4)->schema([
                            TextEntry::make('name')
                                ->label('Tên cây vợt')
                                ->weight('bold')
                                ->columnSpan(2),

                            TextEntry::make('sku')
                                ->label('Mã SKU (Độc bản)')
                                ->badge()
                                ->color('primary'),

                            TextEntry::make('approval_status')
                                ->label('Trạng thái duyệt')
                                ->badge()
                                ->color(fn (string $state): string => match ($state) {
                                    'pending'       => 'warning',
                                    'approved'      => 'success',
                                    'needs_changes' => 'info',
                                    'rejected'      => 'danger',
                                    default         => 'gray',
                                })
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    'pending'       => 'Chờ duyệt',
                                    'approved'      => 'Đã duyệt',
                                    'needs_changes' => 'Cần sửa đổi',
                                    'rejected'      => 'Từ chối',
                                    'draft'         => 'Bản nháp',
                                    default         => $state,
                                }),
                        ]),

                        InfoGrid::make(4)->schema([
                            TextEntry::make('brand.name')
                                ->label('Hãng'),

                            TextEntry::make('category.name')
                                ->label('Danh mục'),

                            TextEntry::make('condition_grade')
                                ->label('Phân hạng')
                                ->badge()
                                ->color(fn (string $state): string => match ($state) {
                                    'A' => 'success',
                                    'B' => 'info',
                                    'C' => 'warning',
                                    default => 'gray',
                                })
                                ->formatStateUsing(fn ($record) => "Hạng {$record->condition_grade} ({$record->condition_percent}%)"),

                            TextEntry::make('status')
                                ->label('Trạng thái kho')
                                ->badge()
                                ->color(fn (string $state): string => match ($state) {
                                    'available' => 'success',
                                    'reserved'  => 'warning',
                                    'sold'      => 'danger',
                                    default     => 'gray',
                                })
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    'available' => 'Còn hàng',
                                    'reserved'  => 'Đang giữ',
                                    'sold'      => 'Đã bán',
                                    default     => $state,
                                }),
                        ]),

                        InfoGrid::make(3)->schema([
                            TextEntry::make('price')
                                ->label('Giá niêm yết bán')
                                ->formatStateUsing(fn ($state) => number_format((int)$state, 0, ',', '.') . 'đ')
                                ->weight('bold')
                                ->color('danger'),

                            TextEntry::make('commission_rate')
                                ->label('Tỷ lệ hoa hồng sàn')
                                ->formatStateUsing(fn ($state) => ($state ?? 10) . '%'),

                            TextEntry::make('seller_payout_amount')
                                ->label('Tiền người bán thực nhận (Dự kiến)')
                                ->formatStateUsing(fn ($state) => $state ? number_format((int)$state, 0, ',', '.') . 'đ' : '—')
                                ->color('success')
                                ->weight('bold'),
                        ]),

                        InfoGrid::make(4)->schema([
                            TextEntry::make('weight_class')->label('Trọng lượng'),
                            TextEntry::make('grip_size')->label('Chu vi cán'),
                            TextEntry::make('balance')->label('Điểm cân bằng'),
                            TextEntry::make('flex')->label('Độ cứng đũa'),
                        ]),

                        TextEntry::make('condition_note')
                            ->label('Ghi chú tình trạng thực tế vết xước')
                            ->columnSpanFull(),

                        TextEntry::make('rejection_reason')
                            ->label('Lý do yêu cầu sửa / Lý do từ chối')
                            ->color('danger')
                            ->visible(fn ($record) => filled($record->rejection_reason))
                            ->columnSpanFull(),

                        InfoGrid::make(2)->schema([
                            TextEntry::make('reviewer.name')
                                ->label('Quản trị viên duyệt')
                                ->default('—'),

                            TextEntry::make('reviewed_at')
                                ->label('Thời gian duyệt')
                                ->dateTime('d/m/Y H:i')
                                ->placeholder('—'),
                        ]),
                    ]),

                // SECTION 3: GALLERY ẢNH LỚN
                InfoSection::make('Gallery Ảnh Chụp Thực Tế (Ảnh Lớn Dễ Kiểm Tra Vết Xước & Độ Mới)')
                    ->description('Bộ ảnh chụp chi tiết khung vợt, đũa vợt, tem mác chính hãng và các góc xước')
                    ->icon('heroicon-o-photo')
                    ->schema([
                        ViewEntry::make('gallery')
                            ->view('filament.resources.product.gallery')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('primaryImage.image_path')
                    ->label('Ảnh')
                    ->circular()
                    ->defaultImageUrl('/images/placeholder-racket.png'),

                TextColumn::make('sku')
                    ->label('Mã SKU')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('name')
                    ->label('Tên cây vợt')
                    ->searchable()
                    ->wrap()
                    ->limit(35),

                // CỘT NGƯỜI BÁN
                TextColumn::make('seller.name')
                    ->label('Người bán')
                    ->default('Hàng của Shop')
                    ->description(fn (Product $record) => $record->seller ? ($record->seller->phone ?? 'Ký gửi') : 'Shop tự nhập')
                    ->searchable()
                    ->sortable(),

                // CỘT NGÀY GỬI
                TextColumn::make('submitted_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                // CỘT TRẠNG THÁI DUYỆT
                TextColumn::make('approval_status')
                    ->label('Trạng thái duyệt')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending'       => 'warning',
                        'approved'      => 'success',
                        'needs_changes' => 'info',
                        'rejected'      => 'danger',
                        default         => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending'       => 'Chờ duyệt',
                        'approved'      => 'Đã duyệt',
                        'needs_changes' => 'Cần sửa',
                        'rejected'      => 'Từ chối',
                        'draft'         => 'Bản nháp',
                        default         => $state,
                    })
                    ->sortable(),

                TextColumn::make('brand.name')
                    ->label('Hãng')
                    ->sortable()
                    ->badge(),

                TextColumn::make('condition_grade')
                    ->label('Hạng')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'A' => 'success',
                        'B' => 'info',
                        'C' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($record) => "Hạng {$record->condition_grade} ({$record->condition_percent}%)"),

                TextColumn::make('price')
                    ->label('Giá bán')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', '.') . 'đ')
                    ->weight('bold')
                    ->color('danger'),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'reserved'  => 'warning',
                        'sold'      => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'Còn hàng',
                        'reserved'  => 'Đang giữ',
                        'sold'      => 'Đã bán',
                        default     => $state,
                    }),

                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // FILTER THEO APPROVAL_STATUS
                SelectFilter::make('approval_status')
                    ->label('Trạng thái duyệt')
                    ->options([
                        Product::APPROVAL_PENDING       => 'Chờ duyệt (Pending)',
                        Product::APPROVAL_NEEDS_CHANGES => 'Cần chỉnh sửa (Needs Changes)',
                        Product::APPROVAL_APPROVED      => 'Đã duyệt (Approved)',
                        Product::APPROVAL_REJECTED      => 'Từ chối (Rejected)',
                        Product::APPROVAL_DRAFT         => 'Bản nháp (Draft)',
                    ]),

                // FILTER THEO SELLER
                SelectFilter::make('seller_id')
                    ->label('Người bán')
                    ->relationship('seller', 'name')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('origin')
                    ->label('Nguồn gốc tin')
                    ->form([
                        Select::make('source')
                            ->label('Phân loại hàng')
                            ->options([
                                'shop'        => 'Hàng của shop',
                                'consignment' => 'Hàng người dùng ký gửi',
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (($data['source'] ?? null) === 'shop') {
                            return $query->whereNull('seller_id');
                        }
                        if (($data['source'] ?? null) === 'consignment') {
                            return $query->whereNotNull('seller_id');
                        }
                        return $query;
                    }),

                // FILTER THEO THƯƠNG HIỆU
                SelectFilter::make('brand_id')
                    ->label('Thương hiệu')
                    ->relationship('brand', 'name')
                    ->preload(),

                // FILTER THEO TRẠNG THÁI (AVAILABLE / RESERVED / SOLD)
                SelectFilter::make('status')
                    ->label('Trạng thái kho')
                    ->options([
                        'available' => 'Còn hàng (Available)',
                        'reserved'  => 'Đang giữ hàng (Reserved)',
                        'sold'      => 'Đã bán (Sold)',
                    ]),

                // FILTER THEO PHÂN HẠNG VỢT (A / B / C)
                SelectFilter::make('condition_grade')
                    ->label('Phân hạng vợt')
                    ->options([
                        'A' => 'Hạng A: Siêu lướt (95-99%)',
                        'B' => 'Hạng B: Đẹp keng (88-94%)',
                        'C' => 'Hạng C: Vết xước chiến đấu (80-87%)',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Xem chi tiết'),

                // ROW ACTION: DUYỆT TIN
                Action::make('approve')
                    ->label('Duyệt')
                    ->icon('heroicon-m-check-badge')
                    ->color('success')
                    ->visible(fn (Product $record) => $record->approval_status !== Product::APPROVAL_APPROVED)
                    ->form([
                        Grid::make(2)->schema([
                            TextInput::make('price')
                                ->label('Giá niêm yết bán (VND)')
                                ->numeric()
                                ->required()
                                ->suffix('đ')
                                ->default(fn (Product $record) => $record->price > 0 ? $record->price : ($record->seller_price ? (int)$record->seller_price : 0))
                                ->helperText('Giá công khai hiển thị trên website để khách hàng đặt mua.'),

                            TextInput::make('commission_rate')
                                ->label('Tỷ lệ hoa hồng (%)')
                                ->numeric()
                                ->required()
                                ->suffix('%')
                                ->default(fn (Product $record) => $record->commission_rate ?? 10)
                                ->helperText('Mặc định 10% phí hoa hồng sàn.'),
                        ]),
                    ])
                    ->modalHeading('Duyệt tin bán vợt ký gửi')
                    ->modalDescription('Kiểm tra giá niêm yết và hoa hồng trước khi công khai tin trên website.')
                    ->modalSubmitActionLabel('Xác nhận duyệt')
                    ->action(function (Product $record, array $data) {
                        $record->update([
                            'price'            => (int) $data['price'],
                            'commission_rate'  => (float) $data['commission_rate'],
                            'approval_status'  => Product::APPROVAL_APPROVED,
                            'rejection_reason' => null,
                            'reviewed_by'      => auth()->id(),
                            'reviewed_at'      => now(),
                        ]);

                        Notification::make()
                            ->title('Đã duyệt tin đăng thành công')
                            ->body("Cây vợt '{$record->name}' đã sẵn sàng hiển thị trên cửa hàng.")
                            ->success()
                            ->send();
                    }),

                // ROW ACTION: YÊU CẦU SỬA
                Action::make('needs_changes')
                    ->label('Yêu cầu sửa')
                    ->icon('heroicon-m-pencil-square')
                    ->color('warning')
                    ->visible(fn (Product $record) => in_array($record->approval_status, [Product::APPROVAL_PENDING, Product::APPROVAL_REJECTED]))
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Lý do yêu cầu sửa đổi (Bắt buộc)')
                            ->placeholder('VD: Ảnh chụp cán vợt bị mờ, vui lòng bổ sung ảnh chụp rõ số seri và tem mác...')
                            ->required()
                            ->rows(4),
                    ])
                    ->modalHeading('Yêu cầu người bán sửa đổi tin')
                    ->modalDescription('Người bán sẽ nhận được lý do này trong trang cá nhân để tiến hành chỉnh sửa lại.')
                    ->modalSubmitActionLabel('Gửi yêu cầu sửa')
                    ->action(function (Product $record, array $data) {
                        $record->update([
                            'approval_status'  => Product::APPROVAL_NEEDS_CHANGES,
                            'rejection_reason' => $data['rejection_reason'],
                            'reviewed_by'      => auth()->id(),
                            'reviewed_at'      => now(),
                        ]);

                        Notification::make()
                            ->title('Đã gửi yêu cầu chỉnh sửa cho người bán')
                            ->warning()
                            ->send();
                    }),

                // ROW ACTION: TỪ CHỐI
                Action::make('reject')
                    ->label('Từ chối')
                    ->icon('heroicon-m-x-circle')
                    ->color('danger')
                    ->visible(fn (Product $record) => in_array($record->approval_status, [Product::APPROVAL_PENDING, Product::APPROVAL_NEEDS_CHANGES]))
                    ->form([
                        Textarea::make('rejection_reason')
                            ->label('Lý do từ chối (Bắt buộc)')
                            ->placeholder('VD: Khung vợt có dấu hiệu nứt hàn nhiệt, không đủ tiêu chuẩn nhận ký gửi...')
                            ->required()
                            ->rows(4),
                    ])
                    ->modalHeading('Từ chối duyệt tin đăng')
                    ->modalDescription('Cây vợt sẽ bị từ chối và không được hiển thị trên hệ thống.')
                    ->modalSubmitActionLabel('Xác nhận từ chối')
                    ->action(function (Product $record, array $data) {
                        $record->update([
                            'approval_status'  => Product::APPROVAL_REJECTED,
                            'rejection_reason' => $data['rejection_reason'],
                            'reviewed_by'      => auth()->id(),
                            'reviewed_at'      => now(),
                        ]);

                        Notification::make()
                            ->title('Đã từ chối tin đăng')
                            ->danger()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // BULK ACTION: DUYỆT NHIỀU TIN
                    Tables\Actions\BulkAction::make('bulk_approve')
                        ->label('Duyệt nhiều tin đã chọn')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Duyệt hàng loạt tin đăng')
                        ->modalDescription('Tất cả các tin được chọn sẽ được chuyển sang trạng thái Đã duyệt. Bạn có chắc chắn?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $adminId = auth()->id();
                            $now = now();
                            $count = 0;
                            foreach ($records as $record) {
                                $updates = [
                                    'approval_status'  => Product::APPROVAL_APPROVED,
                                    'rejection_reason' => null,
                                    'reviewed_by'      => $adminId,
                                    'reviewed_at'      => $now,
                                ];
                                if (($record->price === null || $record->price <= 0) && $record->seller_price > 0) {
                                    $updates['price'] = (int) $record->seller_price;
                                }
                                $record->update($updates);
                                $count++;
                            }

                            Notification::make()
                                ->title("Đã duyệt thành công {$count} tin đăng")
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'view'   => Pages\ViewProduct::route('/{record}'),
            'edit'   => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
