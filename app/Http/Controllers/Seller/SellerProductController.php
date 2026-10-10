<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateConsignmentRequest;
use App\Http\Requests\UpdateConsignmentRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageProcessingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerProductController extends Controller
{
    public function __construct(
        protected ImageProcessingService $imageService
    ) {}

    /**
     * Danh sách tin đăng ký gửi của người bán hiện tại
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Product::with(['brand', 'primaryImage'])
            ->where('seller_id', $user->id);

        // Lọc theo tab trạng thái kiểm duyệt hoặc trạng thái đã bán
        $statusFilter = $request->query('status');
        if ($statusFilter) {
            if ($statusFilter === 'sold') {
                $query->where('status', 'sold');
            } elseif (in_array($statusFilter, [
                Product::APPROVAL_PENDING,
                Product::APPROVAL_APPROVED,
                Product::APPROVAL_NEEDS_CHANGES,
                Product::APPROVAL_REJECTED,
                Product::APPROVAL_DRAFT,
            ])) {
                $query->where('approval_status', $statusFilter);
            }
        }

        $products = $query->latest('submitted_at')->latest('id')->paginate(10)->withQueryString();

        // Thống kê số lượng theo từng nhóm trạng thái
        $counts = [
            'all'           => Product::where('seller_id', $user->id)->count(),
            'pending'       => Product::where('seller_id', $user->id)->where('approval_status', Product::APPROVAL_PENDING)->count(),
            'approved'      => Product::where('seller_id', $user->id)->where('approval_status', Product::APPROVAL_APPROVED)->where('status', '!=', 'sold')->count(),
            'needs_changes' => Product::where('seller_id', $user->id)->where('approval_status', Product::APPROVAL_NEEDS_CHANGES)->count(),
            'rejected'      => Product::where('seller_id', $user->id)->where('approval_status', Product::APPROVAL_REJECTED)->count(),
            'sold'          => Product::where('seller_id', $user->id)->where('status', 'sold')->count(),
        ];

        return view('seller.products.index', compact('products', 'counts', 'statusFilter'));
    }

    /**
     * Giao diện form đăng bán vợt ký gửi
     */
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Giới hạn tối đa 5 tin pending cùng lúc mỗi người
        $pendingCount = Product::where('seller_id', $user->id)
            ->where('approval_status', Product::APPROVAL_PENDING)
            ->count();

        if ($pendingCount >= 5) {
            return redirect()->route('seller.products.index')
                ->with('error', 'Bạn đang có 5 tin chờ duyệt. Vui lòng đợi quản trị viên phê duyệt trước khi tiếp tục đăng tin mới.');
        }

        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('seller.products.create', compact('brands', 'categories', 'pendingCount'));
    }

    /**
     * Xử lý lưu tin đăng mới
     */
    public function store(CreateConsignmentRequest $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Kiểm tra lại giới hạn 5 tin pending
        $pendingCount = Product::where('seller_id', $user->id)
            ->where('approval_status', Product::APPROVAL_PENDING)
            ->count();

        if ($pendingCount >= 5) {
            return back()->withInput()->with('error', 'Bạn đang có 5 tin chờ duyệt. Vui lòng đợi quản trị viên phê duyệt trước khi đăng tin mới.');
        }

        try {
            $product = DB::transaction(function () use ($request, $user) {
                $brand = Brand::findOrFail($request->validated('brand_id'));
                $sellerPrice = (float) $request->validated('seller_price');
                $commissionRate = 10.00;

                // Tính toán giá niêm yết bán thực tế trên website (làm tròn lên bội số 10.000đ)
                // Đảm bảo sau khi trừ 10% hoa hồng sàn, người bán nhận đúng seller_price
                $listingPrice = (int) (round(($sellerPrice / (1 - ($commissionRate / 100))) / 10000) * 10000);

                // Sinh mã định danh SKU và slug duy nhất
                $brandCode = strtoupper(substr(Str::slug($brand->name), 0, 3));
                $randomCode = strtoupper(Str::random(5));
                $sku = "2H-{$brandCode}-{$randomCode}";
                $slug = Str::slug($request->validated('name')) . '-' . strtolower($randomCode);

                // 2. Tạo bản ghi Product với trạng thái pending và submitted_at = now
                $product = Product::create([
                    'seller_id'         => $user->id,
                    'brand_id'          => $brand->id,
                    'category_id'       => $request->validated('category_id'),
                    'name'              => $request->validated('name'),
                    'slug'              => $slug,
                    'sku'               => $sku,
                    'condition_grade'   => $request->validated('condition_grade'),
                    'condition_percent' => $request->validated('condition_percent'),
                    'condition_note'    => $request->validated('condition_note'),
                    'weight_class'      => $request->validated('weight_class'),
                    'grip_size'         => $request->validated('grip_size'),
                    'balance'           => $request->validated('balance'),
                    'flex'              => $request->validated('flex'),
                    'max_tension_lbs'   => $request->validated('max_tension_lbs'),
                    'year'              => $request->validated('year'),
                    'price'             => $listingPrice,
                    'original_price'    => null,
                    'seller_price'      => $sellerPrice,
                    'commission_rate'   => $commissionRate,
                    'is_clearance'      => false,
                    'status'            => 'available',
                    'approval_status'   => Product::APPROVAL_PENDING,
                    'submitted_at'      => now(),
                    'description'       => "<p>Cây vợt ký gửi <strong>{$request->validated('name')}</strong> (mã {$sku}) từ thành viên {$user->name}.</p><p><strong>Tình trạng mô tả từ người bán:</strong> " . e($request->validated('condition_note')) . "</p>",
                    'specifications'    => [
                        'Trọng lượng'     => $request->validated('weight_class'),
                        'Chu vi cán'      => $request->validated('grip_size'),
                        'Điểm cân bằng'   => $request->validated('balance'),
                        'Độ cứng đũa'     => $request->validated('flex'),
                        'Mức căng tối đa' => $request->validated('max_tension_lbs') . ' LBS',
                        'Năm sản xuất'    => (string) ($request->validated('year') ?? 'Chưa rõ'),
                    ],
                ]);

                // 3. Xử lý upload và resize 4-8 ảnh, XÓA HOÀN TOÀN EXIF metadata
                $images = $request->file('images');
                foreach ($images as $index => $uploadedFile) {
                    $savedPath = $this->imageService->processAndStripExif($uploadedFile);

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $savedPath,
                        'alt_text'   => "{$product->name} - Ảnh số " . ($index + 1),
                        'is_primary' => $index === 0, // Ảnh đầu tiên làm ảnh đại diện
                        'sort_order' => $index + 1,
                    ]);
                }

                return $product;
            });

            return redirect()->route('seller.products.index')
                ->with('success', 'Đăng tin ký gửi thành công! Cây vợt của bạn đã được chuyển vào hàng đợi kiểm duyệt (Chờ duyệt). Quản trị viên sẽ kiểm định và thông báo trong vòng 24h.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Có lỗi xảy ra trong quá trình xử lý ảnh: ' . $e->getMessage());
        }
    }

    /**
     * Giao diện chỉnh sửa tin đăng
     */
    public function edit(int $id, Request $request): View
    {
        $user = $request->user();
        $product = Product::with(['images', 'brand', 'category'])->findOrFail($id);

        if ($product->seller_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Bạn không có quyền chỉnh sửa tin đăng này.');
        }

        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('seller.products.edit', compact('product', 'brands', 'categories'));
    }

    /**
     * Xử lý cập nhật tin đăng
     */
    public function update(UpdateConsignmentRequest $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $product = Product::findOrFail($id);

        if ($product->seller_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Bạn không có quyền chỉnh sửa tin đăng này.');
        }

        if ($product->status === 'sold') {
            return redirect()->route('seller.products.index')->with('error', 'Cây vợt này đã được bán thành công, không thể chỉnh sửa.');
        }

        try {
            DB::transaction(function () use ($request, $product) {
                $sellerPrice = (float) $request->validated('seller_price');
                $commissionRate = $product->commission_rate ?? 10.00;
                $listingPrice = (int) (round(($sellerPrice / (1 - ($commissionRate / 100))) / 10000) * 10000);

                // Cập nhật các trường thông tin
                $product->fill([
                    'brand_id'          => $request->validated('brand_id'),
                    'category_id'       => $request->validated('category_id'),
                    'name'              => $request->validated('name'),
                    'condition_grade'   => $request->validated('condition_grade'),
                    'condition_percent' => $request->validated('condition_percent'),
                    'condition_note'    => $request->validated('condition_note'),
                    'weight_class'      => $request->validated('weight_class'),
                    'grip_size'         => $request->validated('grip_size'),
                    'balance'           => $request->validated('balance'),
                    'flex'              => $request->validated('flex'),
                    'max_tension_lbs'   => $request->validated('max_tension_lbs'),
                    'year'              => $request->validated('year'),
                    'seller_price'      => $sellerPrice,
                    'price'             => $listingPrice,
                ]);

                // Nếu tin trước đó bị 'needs_changes' hoặc 'rejected', hoặc tin đã 'approved' mà người bán sửa giá -> Tự động chuyển về 'pending' để admin kiểm duyệt
                if (in_array($product->getOriginal('approval_status'), [Product::APPROVAL_NEEDS_CHANGES, Product::APPROVAL_REJECTED])) {
                    $product->approval_status = Product::APPROVAL_PENDING;
                    $product->submitted_at = now();
                    $product->rejection_reason = null;
                    $product->reviewed_by = null;
                    $product->reviewed_at = null;
                } elseif ($product->getOriginal('approval_status') === Product::APPROVAL_APPROVED && $product->isDirty(['seller_price', 'price'])) {
                    $product->approval_status = Product::APPROVAL_PENDING;
                    $product->submitted_at = now();
                    $product->rejection_reason = null;
                    $product->reviewed_by = null;
                    $product->reviewed_at = null;
                }

                $product->save();

                // Xử lý thêm ảnh mới nếu có
                if ($request->hasFile('new_images')) {
                    $newImages = $request->file('new_images');
                    $currentMaxOrder = (int) $product->images()->max('sort_order') ?? 0;

                    foreach ($newImages as $index => $uploadedFile) {
                        $savedPath = $this->imageService->processAndStripExif($uploadedFile);

                        ProductImage::create([
                            'product_id' => $product->id,
                            'image_path' => $savedPath,
                            'alt_text'   => "{$product->name} - Ảnh bổ sung",
                            'is_primary' => false,
                            'sort_order' => $currentMaxOrder + $index + 1,
                        ]);
                    }
                }
            });

            return redirect()->route('seller.products.index')
                ->with('success', 'Đã lưu thay đổi! Tin đăng đã được cập nhật thành công (chuyển sang trạng thái Chờ duyệt nếu có sửa đổi quan trọng).');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Rút tin đăng (Người bán xóa hoặc hủy tin khi chưa bán)
     */
    public function destroy(int $id, Request $request): RedirectResponse
    {
        $user = $request->user();
        $product = Product::findOrFail($id);

        if ($product->seller_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Bạn không có quyền rút tin đăng này.');
        }

        if ($product->status === 'sold') {
            return back()->with('error', 'Không thể rút tin cây vợt đã bán thành công.');
        }

        // Xóa các bản ghi ảnh và file vật lý
        foreach ($product->images as $img) {
            $relativePath = str_replace('/storage/', '', $img->image_path);
            $fullPath = storage_path('app/public/' . $relativePath);
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
            $img->delete();
        }

        $productName = $product->name;
        $product->delete();

        return redirect()->route('seller.products.index')
            ->with('success', "Đã rút tin đăng cây vợt \"{$productName}\" thành công.");
    }
}
