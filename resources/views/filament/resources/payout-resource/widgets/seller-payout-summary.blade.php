<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
            <div>
                <h3 class="text-base font-bold text-gray-950 dark:text-white flex items-center gap-2">
                    <x-heroicon-m-banknotes class="w-5 h-5 text-emerald-600 dark:text-emerald-400" />
                    Tổng Hợp Tiền Cần Chi Trả Theo Từng Người Bán
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Danh sách tổng tiền chờ trả (trạng thái payable) đã hết hạn đổi trả, cần chuyển khoản cho chủ vợt ký gửi.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    <span>Tổng nợ cần trả:</span>
                    <strong class="text-sm font-black">{{ number_format($this->getTotalPayableAmount(), 0, ',', '.') }}đ</strong>
                </span>
            </div>
        </div>

        @php
            $summaries = $this->getSellerSummaries();
        @endphp

        @if($summaries->isEmpty())
            <div class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                <x-heroicon-o-check-circle class="w-8 h-8 text-emerald-500 mx-auto mb-2 opacity-75" />
                Hiện không có khoản tiền nào đang ở trạng thái chờ chi trả (payable). Mọi khoản thanh toán đã hoàn tất hoặc đang trong thời hạn chờ đổi trả.
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-800">
                <table class="w-full text-left text-xs divide-y divide-gray-100 dark:divide-gray-800">
                    <thead class="bg-gray-50/75 dark:bg-gray-900/50 text-gray-600 dark:text-gray-300 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-4 py-2.5">Người bán</th>
                            <th class="px-4 py-2.5">Số điện thoại</th>
                            <th class="px-4 py-2.5">Ngân hàng thụ hưởng</th>
                            <th class="px-4 py-2.5">Số tài khoản</th>
                            <th class="px-4 py-2.5">Chủ tài khoản</th>
                            <th class="px-4 py-2.5 text-center">Số cây vợt</th>
                            <th class="px-4 py-2.5 text-right">Tổng tiền cần trả</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                        @foreach($summaries as $item)
                            @php
                                $seller = $item->seller;
                                $account = $seller?->payoutAccount;
                            @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $seller?->name ?? 'Người dùng đã xóa' }}
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $seller?->phone ?? 'Chưa cập nhật' }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-200">
                                    {{ $account?->bank_name ?? 'Chưa cập nhật' }}
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-gray-900 dark:text-white">
                                    {{ $account?->account_number ?? '—' }}
                                </td>
                                <td class="px-4 py-3 uppercase text-gray-700 dark:text-gray-300">
                                    {{ $account?->account_holder ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                        {{ $item->total_items }} cây
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-sm text-emerald-600 dark:text-emerald-400">
                                    {{ number_format((float) $item->total_payable, 0, ',', '.') }}đ
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
