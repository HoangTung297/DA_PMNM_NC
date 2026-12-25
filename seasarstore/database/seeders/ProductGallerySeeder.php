<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;

class ProductGallerySeeder extends Seeder
{
    public function run(): void
    {
        $galleryImages = [
            'Áo đấu' => [
                'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1200&q=85',
            ],
            // Ảnh chung cũ là giày sneaker (không phải giày bóng đá) và một link đã hỏng (404).
            'Giày bóng đá' => [],
            // Phụ kiện gồm nhiều loại khác nhau (găng, ba lô, ốp ống đồng...), không dùng ảnh chung.
            'Phụ kiện' => [],
            'Bóng' => [
                'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1551958219-acbc608c6377?auto=format&fit=crop&w=1200&q=85',
            ],
            'Quần áo tập' => [
                'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?auto=format&fit=crop&w=1200&q=85',
                'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1200&q=85',
            ],
        ];

        Product::query()
            ->with(['category', 'productImages'])
            ->orderBy('product_id')
            ->each(function (Product $product) use ($galleryImages): void {
                $categoryName = $product->category?->category_name;

                if (! $categoryName || ! isset($galleryImages[$categoryName])) {
                    return;
                }

                $localImageFiles = array_values(array_filter(
                    [
                        "{$product->product_id}.webp",
                        "{$product->product_id}-2.webp",
                        "{$product->product_id}-3.webp",
                    ],
                    static fn (string $fileName): bool => is_file(public_path("images/products/{$fileName}"))
                ));

                if ($localImageFiles !== []) {
                    // Xóa ảnh minh họa chung (Unsplash) còn sót lại từ lần seed trước,
                    // để thư viện ảnh chỉ còn ảnh thật của sản phẩm.
                    $product->productImages()
                        ->where('image_url', 'like', 'https://images.unsplash.com/%')
                        ->where('is_main', false)
                        ->delete();
                    $product->load('productImages');

                    $mainImage = $product->productImages->first(
                        fn (ProductImage $image): bool => $image->is_main
                    );
                    $mainImageUrl = '/images/products/'.$localImageFiles[0];

                    if ($mainImage) {
                        $mainImage->update(['image_url' => $mainImageUrl]);
                    } else {
                        ProductImage::create([
                            'product_id' => $product->product_id,
                            'image_url' => $mainImageUrl,
                            'is_main' => true,
                        ]);
                    }

                    foreach (array_slice($localImageFiles, 1) as $fileName) {
                        ProductImage::updateOrCreate(
                            [
                                'product_id' => $product->product_id,
                                'image_url' => '/images/products/'.$fileName,
                            ],
                            ['is_main' => false]
                        );
                    }

                    return;
                }

                // Bỏ ảnh minh họa phụ không còn nằm trong danh sách ảnh chung của danh mục.
                $product->productImages()
                    ->where('image_url', 'like', 'https://images.unsplash.com/%')
                    ->where('is_main', false)
                    ->whereNotIn('image_url', $galleryImages[$categoryName])
                    ->delete();
                $product->load('productImages');

                $hasMainImage = $product->productImages->contains(
                    fn (ProductImage $image): bool => $image->is_main
                );

                foreach ($galleryImages[$categoryName] as $imageUrl) {
                    ProductImage::updateOrCreate(
                        [
                            'product_id' => $product->product_id,
                            'image_url' => $imageUrl,
                        ],
                        ['is_main' => ! $hasMainImage]
                    );

                    $hasMainImage = true;
                }
            });
    }
}
