<?php

namespace App\Helpers;

use App\Models\Store;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImageHelper
{
    /**
     * Upload an image, optionally resize, convert to WebP, and sync to stores.
     *
     * @param  \Illuminate\Http\UploadedFile|mixed  $file
     * @param  string  $folder
     * @param  string|null  $update
     * @param  int|null  $width
     * @param  int|null  $height
     * @param  bool  $convertToWebp
     * @param  array|string|null  $storeIds
     * @return string|null
     */
    public static function uploadImage($file, string $folder = 'uploads', $update = null, $width = null, $height = null, bool $convertToWebp = true, $storeIds = null): ?string
    {
        if (!$file) {
            if ($update && $storeIds) {
                self::sendImageToStoreWebsites($update, $storeIds);
            }
            return $update ?: null;
        }

        // Delete existing file if $update is provided
        if ($update) {
            self::deleteImage($update);
        }

        $folder = trim($folder, '/');
        $directory = public_path($folder);

        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0777, true, true);
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = strtolower($file->getClientOriginalExtension());
        $baseName = Str::slug($originalName) . '_' . uniqid();
        $sourcePath = $file->getRealPath() ?: $file->getPathname();

        $convertToWebp = $convertToWebp && function_exists('imagewebp');
        $written = false;
        $uniqueName = null;

        if ($convertToWebp || ($width && $height)) {
            $imageInfo = @getimagesize($sourcePath);
            if ($imageInfo) {
                [$origWidth, $origHeight, $type] = $imageInfo;
                $image = null;

                switch ($type) {
                    case IMAGETYPE_JPEG:
                        $image = @imagecreatefromjpeg($sourcePath);
                        break;
                    case IMAGETYPE_PNG:
                        $image = @imagecreatefrompng($sourcePath);
                        break;
                    case IMAGETYPE_GIF:
                        $image = @imagecreatefromgif($sourcePath);
                        break;
                    case IMAGETYPE_WEBP:
                        $image = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null;
                        break;
                }

                if ($image) {
                    $targetWidth = ($width && $height) ? (int) $width : (int) $origWidth;
                    $targetHeight = ($width && $height) ? (int) $height : (int) $origHeight;

                    $newImage = imagecreatetruecolor($targetWidth, $targetHeight);

                    if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP])) {
                        imagealphablending($newImage, false);
                        imagesavealpha($newImage, true);
                        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
                        imagefilledrectangle($newImage, 0, 0, $targetWidth, $targetHeight, $transparent);
                    }

                    imagecopyresampled(
                        $newImage,
                        $image,
                        0, 0, 0, 0,
                        $targetWidth,
                        $targetHeight,
                        $origWidth,
                        $origHeight
                    );

                    if ($convertToWebp) {
                        $uniqueName = $baseName . '.webp';
                        $destinationPath = $directory . '/' . $uniqueName;
                        $written = imagewebp($newImage, $destinationPath, 90);
                    } else {
                        $uniqueName = $baseName . '.' . $extension;
                        $destinationPath = $directory . '/' . $uniqueName;

                        switch ($type) {
                            case IMAGETYPE_JPEG:
                                $written = imagejpeg($newImage, $destinationPath, 90);
                                break;
                            case IMAGETYPE_PNG:
                                $written = imagepng($newImage, $destinationPath);
                                break;
                            case IMAGETYPE_GIF:
                                $written = imagegif($newImage, $destinationPath);
                                break;
                            case IMAGETYPE_WEBP:
                                $written = imagewebp($newImage, $destinationPath, 90);
                                break;
                        }
                    }

                    imagedestroy($image);
                    imagedestroy($newImage);

                    if ($written && file_exists($destinationPath)) {
                        @chmod($destinationPath, 0644);
                    }
                }
            }
        }

        if (!$written) {
            $uniqueName = $baseName . '.' . ($convertToWebp ? 'webp' : $extension);
            $destinationPath = $directory . '/' . $uniqueName;

            if (!@copy($sourcePath, $destinationPath)) {
                $file->move($directory, $uniqueName);
            } else {
                @chmod($destinationPath, 0644);
            }
        }

        $resultUrl = "{$folder}/{$uniqueName}";

        if ($storeIds) {
            self::sendImageToStoreWebsites(public_path($resultUrl), $storeIds, $update);
        }

        return $resultUrl;
    }

    /**
     * Upload multiple gallery images.
     *
     * @param  array|null  $files
     * @param  string  $folder
     * @param  array|string|null  $storeIds
     * @return array
     */
    public static function uploadGallery($files, string $folder = 'uploads', $storeIds = null, ?int $width = null, ?int $height = null): array
    {
        $gallery = [];
        if (is_array($files)) {
            foreach ($files as $file) {
                if ($file && $file->isValid()) {
                    $path = self::uploadImage($file, $folder, null, $width, $height, true, $storeIds);
                    if ($path) {
                        $gallery[] = $path;
                    }
                }
            }
        }
        return $gallery;
    }

    /**
     * Delete an image or an array of images.
     *
     * @param  string|array|null  $imagePath
     * @return bool
     */
    public static function deleteImage($imagePath): bool
    {
        if (is_array($imagePath)) {
            foreach ($imagePath as $path) {
                self::deleteImage($path);
            }
            return true;
        }

        if (!$imagePath || preg_match('#^https?://#i', $imagePath)) {
            return false;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $imagePath), '/');
        $file = public_path($cleanPath);

        if (is_file($file)) {
            @unlink($file);
            return true;
        }

        return false;
    }

    /**
     * Forward an uploaded or existing image to associated store websites.
     *
     * @param  string|array|null  $imagePath
     * @param  array|string|null  $storeIds
     * @param  string|null  $oldImagePath
     * @return void
     */
    public static function sendImageToStoreWebsites($imagePath, $storeIds = null, ?string $oldImagePath = null): void
    {
        if (empty($imagePath)) {
            return;
        }

        // Support passing an array of images (e.g. gallery)
        if (is_array($imagePath)) {
            foreach ($imagePath as $singlePath) {
                if (!empty($singlePath)) {
                    self::sendImageToStoreWebsites($singlePath, $storeIds, $oldImagePath);
                }
            }
            return;
        }

        if (is_string($storeIds)) {
            $storeIds = json_decode($storeIds, true) ?: array_map('trim', explode(',', $storeIds));
        }
        $storeIds = array_filter(array_map('intval', (array) $storeIds));

        if (empty($storeIds)) {
            return;
        }

        $imageStr = trim((string) $imagePath);
        $publicPath = rtrim(str_replace('\\', '/', public_path()), '/');
        $cleanImagePath = str_replace('\\', '/', $imageStr);

        // Check if $imagePath is already an external or full HTTP/HTTPS URL
        if (Str::startsWith($cleanImagePath, ['http://', 'https://'])) {
            $imageUrl = $cleanImagePath;
        } else {
            // Find local file: check absolute path first, then relative to public_path
            $resolvedFile = null;
            if (is_file($imageStr)) {
                $resolvedFile = $imageStr;
            } else {
                $cleanRelative = ltrim($cleanImagePath, '/');
                if (Str::startsWith($cleanRelative, 'public/')) {
                    $cleanRelative = substr($cleanRelative, 7);
                }
                $candidate = public_path($cleanRelative);
                if (is_file($candidate)) {
                    $resolvedFile = $candidate;
                }
            }

            if (!$resolvedFile || !is_file($resolvedFile)) {
                Log::warning('[sendImageToStoreWebsites] Image file not found.', ['path' => $imagePath]);
                return;
            }

            $cleanResolved = str_replace('\\', '/', realpath($resolvedFile) ?: $resolvedFile);
            if (Str::startsWith($cleanResolved, $publicPath)) {
                $relative = ltrim(substr($cleanResolved, strlen($publicPath)), '/');
                $imageUrl = asset($relative);
            } else {
                $imageUrl = asset(ltrim($cleanImagePath, '/'));
            }
        }

        $payload = [
            'image_url' => $imageUrl,
        ];

        if (!empty($oldImagePath)) {
            $cleanOldPath = ltrim(str_replace('\\', '/', $oldImagePath), '/');
            if (Str::startsWith($cleanOldPath, $publicPath)) {
                $cleanOldPath = ltrim(substr($cleanOldPath, strlen($publicPath)), '/');
            } elseif (Str::startsWith($cleanOldPath, ['http://', 'https://'])) {
                $parsedOld = parse_url($cleanOldPath, PHP_URL_PATH);
                $cleanOldPath = ltrim($parsedOld ?: $cleanOldPath, '/');
                if (Str::startsWith($cleanOldPath, 'public/')) {
                    $cleanOldPath = substr($cleanOldPath, 7);
                }
            }
            $payload['old_image_url'] = $cleanOldPath;
        }

        foreach ($storeIds as $storeId) {
            $baseUrl = Store::where('id', $storeId)
                ->where('status', 1)
                ->value('base_url');

            if (empty($baseUrl)) {
                Log::warning('[sendImageToStoreWebsites] No base_url for store.', ['store_id' => $storeId]);
                continue;
            }

            $endpoint = rtrim($baseUrl, '/') . '/api/product-image/uploads';

            try {
                $response = Http::withHeaders([
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->timeout(30)
                ->withoutVerifying()
                ->post($endpoint, $payload);

                Log::info('[sendImageToStoreWebsites] Image forwarded.', [
                    'store_id'      => $storeId,
                    'image_url'     => $imageUrl,
                    'old_image_url' => $payload['old_image_url'] ?? null,
                    'endpoint'      => $endpoint,
                    'status'        => $response->status(),
                    'response'      => $response->json(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('[sendImageToStoreWebsites] Forwarding failed.', [
                    'store_id' => $storeId,
                    'endpoint' => $endpoint,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Send all existing images of a product (main, hover, gallery, attribute images) from IMS to store websites.
     *
     * @param  \App\Models\Product|int  $product
     * @param  array|string|null  $storeIds
     * @return void
     */
    public static function sendProductExistingImagesToStores($product, $storeIds = null): void
    {
        if (is_numeric($product)) {
            $product = \App\Models\Product::with('attributeImages')->find($product);
        }

        if (!$product) {
            return;
        }

        $storeIds = $storeIds ?: $product->store_ids;
        if (empty($storeIds)) {
            return;
        }

        // 1. Feature image & Thumbnail
        if (!empty($product->image)) {
            self::sendImageToStoreWebsites($product->image, $storeIds);
        }
        if (!empty($product->thumbnail)) {
            self::sendImageToStoreWebsites($product->thumbnail, $storeIds);
        }

        // 2. Hover image
        if (!empty($product->hover_image)) {
            self::sendImageToStoreWebsites($product->hover_image, $storeIds);
        }

        // 3. Image gallery
        $gallery = $product->image_gallery;
        if (is_string($gallery)) {
            $gallery = json_decode($gallery, true) ?: [$gallery];
        }
        if (is_array($gallery)) {
            foreach ($gallery as $galleryImg) {
                if (!empty($galleryImg)) {
                    self::sendImageToStoreWebsites($galleryImg, $storeIds);
                }
            }
        }

        // 4. Attribute images (e.g. color images)
        $attrImages = $product->relationLoaded('attributeImages')
            ? $product->attributeImages
            : \App\Models\ProductAttributeImage::where('product_id', $product->id)->get();

        if ($attrImages) {
            foreach ($attrImages as $attrImg) {
                if (!empty($attrImg->image)) {
                    self::sendImageToStoreWebsites($attrImg->image, $storeIds);
                }
            }
        }
    }

    /**
     * Extract base64-encoded images from HTML description, save them locally as WebP,
     * and replace their src attributes with the local relative path.
     *
     * @param  string|null  $html
     * @param  string  $folder
     * @return string|null
     */
    public static function processDescriptionImages(?string $html, string $folder = 'uploads/description'): ?string
    {
        if (empty($html) || stripos($html, 'data:image/') === false) {
            return $html;
        }

        $folder = trim($folder, '/');
        $directory = public_path($folder);

        return preg_replace_callback(
            '/<img\b([^>]*?)src\s*=\s*(["\'])(data:image\/([a-zA-Z0-9.+-]+);base64,([^"\']+))\2([^>]*)>/i',
            function ($matches) use ($folder, $directory) {
                $beforeSrc  = $matches[1];
                $quote      = $matches[2];
                $mimeSub    = strtolower($matches[4]);
                $base64Data = $matches[5];
                $afterSrc   = $matches[6];

                $binary = base64_decode(str_replace(' ', '+', $base64Data), true);
                if ($binary === false || $binary === '') {
                    return $matches[0];
                }

                if (!File::isDirectory($directory)) {
                    File::makeDirectory($directory, 0777, true, true);
                }

                $baseName = 'desc_' . uniqid();
                $written  = false;
                $fileName = null;

                if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
                    $img = @imagecreatefromstring($binary);
                    if ($img) {
                        if (function_exists('imagepalettetotruecolor')) {
                            @imagepalettetotruecolor($img);
                        }
                        @imagealphablending($img, true);
                        @imagesavealpha($img, true);

                        $fileName = $baseName . '.webp';
                        $destPath = $directory . '/' . $fileName;
                        $written  = @imagewebp($img, $destPath, 90);
                        imagedestroy($img);
                    }
                }

                if (!$written) {
                    $extMap = [
                        'jpeg'    => 'jpg',
                        'jpg'     => 'jpg',
                        'png'     => 'png',
                        'gif'     => 'gif',
                        'webp'    => 'webp',
                        'svg+xml' => 'svg',
                    ];
                    $ext      = $extMap[$mimeSub] ?? 'png';
                    $fileName = $baseName . '.' . $ext;
                    $destPath = $directory . '/' . $fileName;
                    $written  = @file_put_contents($destPath, $binary) !== false;
                }

                if (!$written || !file_exists($directory . '/' . $fileName)) {
                    return $matches[0];
                }

                @chmod($directory . '/' . $fileName, 0644);
                $publicUrl = '/' . $folder . '/' . $fileName;

                return '<img' . $beforeSrc . 'src=' . $quote . $publicUrl . $quote . $afterSrc . '>';
            },
            $html
        );
    }
}
