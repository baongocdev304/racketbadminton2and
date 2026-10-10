<?php
    $images = $getRecord()->images ?? collect();
?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($images->isEmpty()): ?>
    <div class="flex items-center justify-center p-8 bg-gray-50 dark:bg-gray-800 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 text-gray-500">
        <svg class="w-8 h-8 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
        <span>Chưa có hình ảnh chụp thực tế nào cho cây vợt này.</span>
    </div>
<?php else: ?>
    <div class="space-y-4">
        <div class="text-xs text-gray-500 dark:text-gray-400 font-medium">
            Click vào ảnh để phóng to toàn màn hình và kiểm tra chi tiết vết xước, khung vợt, tem chống giả.
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" x-data="{ activeModal: null }">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $img): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $url = asset('storage/' . $img->image_path);
                ?>
                <div class="group relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm hover:shadow-md transition-all">
                    <!-- Thumbnail preview -->
                    <div class="aspect-square bg-gray-100 dark:bg-gray-900 overflow-hidden cursor-pointer" @click="activeModal = '<?php echo e($url); ?>'">
                        <img 
                            src="<?php echo e($url); ?>" 
                            alt="<?php echo e($img->alt_text ?? 'Ảnh chi tiết vợt'); ?>"
                            class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-300"
                            loading="lazy"
                        />
                    </div>

                    <!-- Badges & info overlay -->
                    <div class="p-2.5 flex items-center justify-between text-xs border-t border-gray-100 dark:border-gray-700">
                        <span class="text-gray-600 dark:text-gray-300 font-medium truncate">
                            <?php echo e($img->alt_text ?: 'Ảnh #' . ($loop->index + 1)); ?>

                        </span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($img->is_primary): ?>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200">
                                ★ Ảnh chính
                            </span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>

                    <!-- Open in new tab link -->
                    <a 
                        href="<?php echo e($url); ?>" 
                        target="_blank" 
                        rel="noopener noreferrer" 
                        class="absolute top-2 right-2 p-1.5 bg-black/60 hover:bg-black/80 text-white rounded-lg opacity-0 group-hover:opacity-100 transition"
                        title="Mở ảnh gốc trong tab mới"
                        @click.stop
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                    </a>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <!-- Lightbox Modal -->
            <div 
                x-show="activeModal" 
                x-cloak 
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm"
                @keydown.escape.window="activeModal = null"
                @click.self="activeModal = null"
            >
                <button 
                    type="button" 
                    @click="activeModal = null" 
                    class="absolute top-4 right-4 text-white hover:text-gray-300 p-2 bg-black/50 rounded-full"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>

                <img 
                    :src="activeModal" 
                    alt="Ảnh phóng to" 
                    class="max-w-full max-h-[90vh] object-contain rounded-lg shadow-2xl" 
                />
            </div>
        </div>
    </div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /Users/nguyenbaongoc/Documents/racketbadminton2hand/resources/views/filament/resources/product/gallery.blade.php ENDPATH**/ ?>