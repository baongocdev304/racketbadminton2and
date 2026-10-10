<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImageProcessingService
{
    /**
     * Xử lý ảnh: Resize tối đa 1400px chiều rộng/cao, nén chuẩn WebP,
     * và XÓA HOÀN TOÀN toàn bộ siêu dữ liệu EXIF (GPS, thiết bị, camera) để bảo vệ quyền riêng tư người bán.
     *
     * @param UploadedFile $file
     * @param string $subDirectory
     * @param int $maxWidth
     * @param int $quality
     * @return string Đường dẫn web của file đã lưu (VD: /storage/products/consignments/xxx.webp)
     * @throws \Exception
     */
    public function processAndStripExif(
        UploadedFile $file,
        string $subDirectory = 'products/consignments',
        int $maxWidth = 1400,
        int $quality = 85
    ): string {
        $storageDir = storage_path('app/public/' . trim($subDirectory, '/'));
        if (!File::exists($storageDir)) {
            File::makeDirectory($storageDir, 0755, true);
        }

        $filename = Str::uuid()->toString() . '.webp';
        $targetPath = $storageDir . '/' . $filename;

        $sourcePath = $file->getRealPath();
        $mime = $file->getMimeType();

        // 1. Tạo GD image resource từ file gốc
        $sourceImage = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png'               => @imagecreatefrompng($sourcePath),
            'image/webp'              => @imagecreatefromwebp($sourcePath),
            default                   => @imagecreatefromstring(file_get_contents($sourcePath)),
        };

        if (!$sourceImage) {
            throw new \Exception('Không thể đọc dữ liệu ảnh. Vui lòng tải lên định dạng JPG, PNG hoặc WEBP hợp lệ.');
        }

        $origWidth = imagesx($sourceImage);
        $origHeight = imagesy($sourceImage);

        // 2. Tính toán tỷ lệ resize giữ nguyên aspect ratio
        if ($origWidth > $maxWidth || $origHeight > $maxWidth) {
            $ratio = min($maxWidth / $origWidth, $maxWidth / $origHeight);
            $newWidth = (int) round($origWidth * $ratio);
            $newHeight = (int) round($origHeight * $ratio);
        } else {
            $newWidth = $origWidth;
            $newHeight = $origHeight;
        }

        // 3. Tạo canvas mới truecolor
        // Khi tạo ảnh mới qua GD, toàn bộ EXIF header/metadata từ file gốc bị loại bỏ hoàn toàn 100%
        $targetImage = imagecreatetruecolor($newWidth, $newHeight);

        // Bảo toàn nền trong suốt nếu có
        imagealphablending($targetImage, false);
        imagesavealpha($targetImage, true);

        // Copy và nội suy điểm ảnh cho độ nét cao
        imagecopyresampled(
            $targetImage,
            $sourceImage,
            0, 0, 0, 0,
            $newWidth,
            $newHeight,
            $origWidth,
            $origHeight
        );

        // 4. Lưu ra file WebP mới
        imagewebp($targetImage, $targetPath, $quality);

        // Giải phóng bộ nhớ RAM
        imagedestroy($sourceImage);
        imagedestroy($targetImage);

        return '/storage/' . trim($subDirectory, '/') . '/' . $filename;
    }
}
