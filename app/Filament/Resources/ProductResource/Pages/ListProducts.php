<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Đăng Vợt 2Hand Mới'),
        ];
    }

    /**
     * Tabs phân loại tin đăng theo quy trình duyệt và nguồn gốc
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tất cả'),

            'pending' => Tab::make('Chờ duyệt')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('approval_status', Product::APPROVAL_PENDING))
                ->badge(Product::where('approval_status', Product::APPROVAL_PENDING)->count() ?: null)
                ->badgeColor('warning'),

            'needs_changes' => Tab::make('Cần chỉnh sửa')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('approval_status', Product::APPROVAL_NEEDS_CHANGES))
                ->badge(Product::where('approval_status', Product::APPROVAL_NEEDS_CHANGES)->count() ?: null)
                ->badgeColor('info'),

            'approved' => Tab::make('Đã duyệt')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('approval_status', Product::APPROVAL_APPROVED))
                ->badge(Product::where('approval_status', Product::APPROVAL_APPROVED)->count() ?: null)
                ->badgeColor('success'),

            'rejected' => Tab::make('Từ chối')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('approval_status', Product::APPROVAL_REJECTED))
                ->badge(Product::where('approval_status', Product::APPROVAL_REJECTED)->count() ?: null)
                ->badgeColor('danger'),

            'shop' => Tab::make('Hàng của shop')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('seller_id'))
                ->badge(Product::whereNull('seller_id')->count() ?: null),
        ];
    }
}
